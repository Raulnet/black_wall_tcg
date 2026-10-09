<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Delayed;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Delayed\DelayedWindow;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Trigger\PendingTrigger;
use PHPUnit\Framework\TestCase;

/**
 * **391.2 / 393 — le PORTEUR d'un déclencheur retardé : un Chain Item sans source** (task-90).
 *
 * ```
 * 393. Delayed Abilities are not associated with Units or Gear; they are created by other
 *      Abilities or Spells. As such they are executed when their condition and/or specified time
 *      occurs regardless of whether the source of the Delayed Ability is still on the board or
 *      not.
 * ```
 *
 * Ces tests portent sur le **contrat de l'état** (schéma 1.39) et sur les invariants qui le
 * gardent, jamais sur la grammaire — celle-ci a ses propres tests, sur des nœuds du corpus.
 */
final class DelayedTriggerTest extends TestCase
{
    /**
     * **Un item RETARDÉ fait l'aller-retour**, recette comprise, et sans source.
     */
    public function test_a_delayed_chain_item_round_trips_with_its_recipe(): void
    {
        $item = new ChainItem(
            instanceId: null,
            controllerIndex: 1,
            kind: ChainItemKind::Ability,
            delayedAddress: new EffectAddress('unl-073-219', AbilitySection::RulesText, 0, []),
            delayedStepIndex: 1,
        );

        $read = ChainItem::fromArray(json_decode(json_encode($item, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR));

        self::assertNull($read->instanceId, '393 — une capacité retardée n’a aucune source');
        $address = $read->delayedAddress ?? self::fail('391.2 — la recette accompagne l’item');
        self::assertSame('unl-073-219', $address->cardId);
        self::assertSame(0, $address->abilityIndex);
        self::assertSame(1, $read->delayedStepIndex);
    }

    /**
     * **Un état 1.38 se relit EXACTEMENT** : tout item de la Chain y avait une source.
     */
    public function test_a_1_38_item_reads_as_having_a_source(): void
    {
        $read = ChainItem::fromArray([
            'instanceId' => 'p0:spell:0',
            'controllerIndex' => 0,
            'kind' => 'spell',
            'status' => 'pending',
        ]);

        self::assertSame('p0:spell:0', $read->instanceId);
        self::assertNull($read->delayedAddress, '1.38 — aucune capacité retardée ne pouvait partir');
        self::assertNull($read->delayedStepIndex);
    }

    /** **393 — un item sans source qui ne serait pas une capacité retardée est un item MUET.** */
    public function test_an_item_with_neither_a_source_nor_a_recipe_is_refused(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Rule 393');

        new ChainItem(instanceId: null, controllerIndex: 0, kind: ChainItemKind::Ability);
    }

    /** **La recette arrive ENTIÈRE ou pas du tout** — une adresse sans rang ne se relit pas. */
    public function test_half_a_recipe_is_refused(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Rule 391.2');

        new ChainItem(
            instanceId: null,
            controllerIndex: 0,
            kind: ChainItemKind::Ability,
            delayedAddress: new EffectAddress('unl-073-219', AbilitySection::RulesText, 0, []),
        );
    }

    /** **Un `PendingTrigger` retardé porte la même recette**, et fait l'aller-retour avec. */
    public function test_a_pending_trigger_carries_the_recipe(): void
    {
        $trigger = new PendingTrigger(
            instanceId: null,
            seatIndex: 1,
            abilityIndex: null,
            section: AbilitySection::RulesText,
            event: 'permanent_killed',
            delayedAddress: new EffectAddress('unl-095-219', AbilitySection::RulesText, 0, []),
            delayedStepIndex: 1,
        );

        $read = PendingTrigger::fromArray(
            json_decode(json_encode($trigger, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR),
        );

        self::assertNull($read->instanceId);
        self::assertSame('unl-095-219', $read->delayedAddress?->cardId);
        self::assertSame(1, $read->delayedStepIndex);
        self::assertSame(1, $read->seatIndex, '393 / 740.1.a — le contrôleur est celui de l’ENTRÉE');
    }

    /**
     * **317.2.c — le filtre d'expiration, et ce qu'il ne referme PAS** (`DelayedWindow`
     * `#deux-valeurs`).
     *
     * Une fenêtre qui traverse un tour est la seule chose que ce pas doit laisser en place ; tant
     * que l'énumération n'avait qu'une valeur, la comparaison aurait été une tautologie.
     */
    public function test_only_a_this_turn_window_expires_at_the_cleanup(): void
    {
        $board = Boardgame::newDuel('m-delayed', 'Alice', 'Bo', rngSeed: 3);

        $board->addDelayedAbility(
            0,
            new EffectAddress('ogn-289-298', AbilitySection::RulesText, 0, []),
            0,
            DelayedWindow::ThisTurn,
            DelayedQuantifier::First,
        );
        $crossing = $board->addDelayedAbility(
            0,
            new EffectAddress('unl-050-219', AbilitySection::RulesText, 0, []),
            0,
            DelayedWindow::UntilNextMainPhase,
            DelayedQuantifier::First,
        );

        $expired = $board->expireDelayedAbilities();

        self::assertCount(1, $expired, '317.2.c — seule la fenêtre du TOUR tombe');
        self::assertSame(
            [$crossing->id],
            array_map(static fn ($entry): string => $entry->id, $board->delayedAbilities()),
            '391.2 — « at the start of your next Main Phase » traverse le ménage de fin de tour',
        );
    }

    /**
     * <a id="la-cible-dune-retardee"></a>
     * **355.5.b / 393 — une retardée qui CIBLE s'arrête sans source, et le plateau le relit**
     * (task-147, schéma 1.56).
     *
     * `Targon's Peak` (ogn-289-298) inscrit « *ready 2 runes at the end of this turn* » : son item
     * n'a aucune instance, et son étape 2 demande deux runes. La frame porte un `instanceId` NUL,
     * TOUJOURS écrit dans le payload — une clef absente ne dirait pas « la cible d'une retardée ».
     */
    public function test_a_delayed_ability_suspends_for_its_target_with_no_source(): void
    {
        $board = Boardgame::newDuel('m-delayed-target', 'Alice', 'Bo', rngSeed: 3);
        $board->pushChainItem(new ChainItem(
            instanceId: null,
            controllerIndex: 0,
            kind: ChainItemKind::Ability,
            delayedAddress: new EffectAddress('ogn-289-298', AbilitySection::RulesText, 0, []),
            delayedStepIndex: 0,
        ));
        $board->suspendResolution(new SuspendedResolution(null, 0, 0, 1, SuspensionStage::Target));

        $payload = json_decode(json_encode($board, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('instanceId', $payload['continuations'][0], '1.56 — la clef est écrite, `null` compris');
        self::assertNull($payload['continuations'][0]['instanceId']);

        $read = Boardgame::fromArray($payload)->suspendedResolution() ?? self::fail('la frame survit à la relecture');
        self::assertNull($read->instanceId, '393 — la retardée se retrouve par sa recette, pas par une instance');
        self::assertSame(SuspensionStage::Target, $read->stage);
    }

    /** **Un `null` sur un autre arrêt est un moteur qui a perdu l'item** — la construction LÈVE. */
    public function test_a_sourceless_suspension_is_only_ever_a_target(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Rule 393');

        new SuspendedResolution(null, 0, 0, 1, SuspensionStage::Resolution);
    }

    /** **Une frame muette devant un item QUI A une source ne se relit pas.** */
    public function test_a_sourceless_frame_over_a_sourced_item_is_refused_on_reading(): void
    {
        $board = Boardgame::newDuel('m-delayed-mute', 'Alice', 'Bo', rngSeed: 3);
        $board->pushChainItem(new ChainItem(
            instanceId: 'p0:ogn-185-298:1',
            controllerIndex: 0,
            kind: ChainItemKind::Ability,
            sourceAbilityIndex: 0,
        ));
        $board->suspendResolution(new SuspendedResolution('p0:ogn-185-298:1', 0, 0, 1, SuspensionStage::Target));

        $payload = json_decode(json_encode($board, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        $payload['continuations'][0]['instanceId'] = null;

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Rule 393');

        Boardgame::fromArray($payload);
    }
}
