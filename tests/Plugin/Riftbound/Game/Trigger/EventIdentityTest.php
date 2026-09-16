<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Trigger;

use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbility;
use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Delayed\DelayedWindow;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Trigger\EventIdentity;
use App\Plugin\Riftbound\Game\Trigger\PendingTrigger;
use PHPUnit\Framework\TestCase;

/**
 * **L'IDENTITÉ d'un fait, portée jusqu'à la résolution** (task-138 T1, schéma 1.52, ADR 0073).
 *
 * Ce fichier tient les trois porteurs et **rien d'autre** : ce que les lecteurs en font est tenu
 * ailleurs — l'exécuteur pour l'antécédent et le responsable, le compilateur pour les formes que
 * la grammaire écrit.
 */
final class EventIdentityTest extends TestCase
{
    /**
     * **Les deux clefs sont ABSENTES quand rien ne les pose**, jamais `null` servi.
     *
     * C'est la stance de `facts` sur {@see \App\Plugin\Riftbound\Game\Trigger\EmittedEvent} : une
     * clef absente et une valeur nulle diraient deux choses, et un `eventSeat: null` affirmerait
     * qu'on a regardé.
     */
    public function test_an_empty_identity_writes_no_key(): void
    {
        self::assertSame([], EventIdentity::none()->jsonSerialize());
        self::assertTrue(EventIdentity::none()->isEmpty());

        self::assertSame(
            ['eventSeat' => 1, 'eventInstanceId' => 'p1:main-3:0'],
            (new EventIdentity(1, 'p1:main-3:0'))->jsonSerialize(),
        );

        // Un siège SANS objet est une réponse : un fait de phase n'en nomme aucun.
        self::assertSame(['eventSeat' => 0], (new EventIdentity(0))->jsonSerialize());
    }

    /** **411.1** — un item qu'aucun fait n'a fait partir retombe sur son contrôleur. */
    public function test_the_seat_falls_back_to_the_controller(): void
    {
        self::assertSame(1, (new EventIdentity(1))->seatOr(0), 'le siège du fait gagne');
        self::assertSame(1, EventIdentity::none()->seatOr(1), 'aucun fait : le contrôleur');
        // `0` est un siège et non un « rien » : un `?:` l'aurait écrasé.
        self::assertSame(0, (new EventIdentity(0))->seatOr(1));
    }

    /**
     * **Un payload 1.51 se relit comme une identité VIDE**, ce qui est EXACT : aucune capacité ne
     * lisait le siège ni l'objet de son fait.
     */
    public function test_a_1_51_payload_reads_as_an_empty_identity(): void
    {
        $item = ChainItem::fromArray([
            'instanceId' => 'p0:main-1:0',
            'controllerIndex' => 0,
            'kind' => ChainItemKind::Ability->value,
            'status' => 'pending',
            'choices' => [],
            'sourceAbilityIndex' => 0,
            'origin' => null,
            'awaitsController' => false,
            'sourceAbilitySection' => AbilitySection::RulesText->value,
        ]);

        self::assertTrue($item->identity->isEmpty(), 'aucun item de la 1.51 ne portait son fait');
        self::assertArrayNotHasKey('eventSeat', $item->jsonSerialize());
        self::assertArrayNotHasKey('eventInstanceId', $item->jsonSerialize());
    }

    /** L'aller-retour d'un item qui PORTE son fait. */
    public function test_a_chain_item_round_trips_its_identity(): void
    {
        $item = new ChainItem(
            'p0:bf:0',
            0,
            ChainItemKind::Ability,
            sourceAbilityIndex: 0,
            identity: new EventIdentity(1, 'p1:main-7:0'),
        );

        $reread = ChainItem::fromArray($item->jsonSerialize());

        self::assertSame(1, $reread->identity->seat);
        self::assertSame('p1:main-7:0', $reread->identity->instanceId);
    }

    /** Le même aller-retour sur l'autre porteur, celui qui attend d'être ORDONNÉ (383.3.d). */
    public function test_a_pending_trigger_round_trips_its_identity(): void
    {
        $trigger = new PendingTrigger(
            'p0:bf:0',
            0,
            0,
            AbilitySection::RulesText,
            'card_played',
            identity: new EventIdentity(1, 'p1:main-7:0'),
        );

        $reread = PendingTrigger::fromArray($trigger->jsonSerialize());

        self::assertSame(1, $reread->identity->seat);
        self::assertSame('p1:main-7:0', $reread->identity->instanceId);
        self::assertTrue(PendingTrigger::fromArray([
            'instanceId' => 'p0:bf:0',
            'seatIndex' => 0,
            'abilityIndex' => 0,
            'section' => AbilitySection::RulesText->value,
            'event' => 'card_played',
        ])->identity->isEmpty(), 'un payload 1.51 se relit vide');
    }

    /**
     * **La relecture LÈVE sur un `eventInstanceId` qui ne DÉSIGNE rien.**
     *
     * Ce qu'elle contrôle est la FORME et non l'appartenance au plateau : un objet que le fait
     * nommait peut légitimement avoir quitté le Board entre le fait et la résolution, et la
     * 359.3.e.14.a en fait une instruction ignorée ({@see EventIdentity} `#ce-que-la-leve-controle`).
     */
    public function test_a_malformed_event_instance_raises(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/383\.4\.a/');

        EventIdentity::fromArray(['eventInstanceId' => 42]);
    }

    /** La chaîne vide non plus ne désigne rien, et elle ne se relit pas en silence. */
    public function test_an_empty_event_instance_raises(): void
    {
        $this->expectException(\LogicException::class);

        EventIdentity::fromArray(['eventInstanceId' => '']);
    }

    /**
     * **392 — « surveillé » n'est pas « visé »**, et les deux champs voyagent séparément.
     *
     * `Hostile Takeover` surveille un fait de PHASE — `ending_step_started`, qui ne concerne aucun
     * objet — et VISE l'unité que le sort a prise. Les confondre ferait lire la phase comme
     * « concerne cette unité », c'est-à-dire une capacité qui ne partirait jamais.
     */
    public function test_a_delayed_ability_carries_what_it_targets_apart_from_what_it_watches(): void
    {
        $entry = new DelayedAbility(
            'd:0',
            0,
            new EffectAddress('sfd-202-221', AbilitySection::RulesText, 1, []),
            2,
            DelayedWindow::ThisTurn,
            DelayedQuantifier::First,
            boundToInstanceId: null,
            targetInstanceId: 'p1:main-4:0',
        );

        $reread = DelayedAbility::fromArray($entry->jsonSerialize());

        self::assertNull($reread->boundToInstanceId, 'elle ne surveille aucun objet');
        self::assertSame('p1:main-4:0', $reread->targetInstanceId, 'elle en vise un');

        $payload = $entry->jsonSerialize();
        unset($payload['targetInstanceId']);

        self::assertNull(
            DelayedAbility::fromArray($payload)->targetInstanceId,
            'un payload 1.51 se relit « aucun effet retardé ne visait ce que son sort avait désigné »',
        );
    }
}
