<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\CreateToken;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\CreatedToken;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\EntryStateResolver;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\ShownOffNote;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPaymentAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-230 — un fait noté avant l'entrée, que le lecteur reçoit** : ce que la finalisation a noté (832.1.d.1, l'objet
 * montré ; 355.10.c, l'objet rendu pour payer) et la case où l'objet entre (190.4.a) atteignent le lecteur d'entrée
 * (`EntryStateResolver` `#les-faits-de-litem`, `#la-destination`) et la déclenchée de pose (`EventFact::PaidDesignation`).
 */
final class RadianceEntryFactsTest extends KernelTestCase
{
    /** `Incorrigible Construct` — 4 Energy, 4 [M] : « *[Show Off] a Mech. / I enter ready if you showed off.* » */
    private const CONSTRUCT = 'rad-011-167';

    /** `The Exile` (Legend) — « *Units you play to battlefields you control enter ready.* » */
    private const EXILE = 'rad-149-167';

    private const EXILE_REPRINT = 'rad-173-167';

    /** `Spirit of the Forge` — 6 Energy + 1 Power, 4 [M] : rendre un gear ami en coût, « *ready me and give me +[M] …* ». */
    private const FORGE = 'rad-066-167';

    /** `Adaptatron` — un Mech (4 Energy). */
    private const MECH = 'ogn-056-298';

    /** `Shipyard Skulker` — 3 [M], 3 Energy, sans texte. */
    private const VANILLA = 'ogn-175-298';

    /** `Arena Bar` — un gear à 3 Energy. */
    private const GEAR = 'ogn-124-298';

    /** `Gold` — un gear token, sans coût imprimé. */
    private const GOLD = 'sfd-t03';

    /** Le Recruit unit token de la 187.1. */
    private const RECRUIT = 'ogn-271-298';

    private const FIELD_A = 'ogn-278-298';

    private const FIELD_B = 'ogn-275-298';

    public function test_the_four_printings_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::CONSTRUCT, self::EXILE, self::EXILE_REPRINT, self::FORGE] as $cardId) {
            $compilation = $this->compiler()->compile($cardId);
            self::assertTrue($compilation->isExecutable, $cardId . ' : ' . $compilation->refusal?->value . ' ' . $compilation->detail);
        }

        self::assertSame('355.10.c', EventFact::PaidDesignation->rule());
    }

    /** 832.1.d.1 / 369.3 — montré un Mech de la MAIN : la condition se lit sur les faits de l'item, il entre prêt. */
    public function test_incorrigible_construct_enters_ready_when_a_mech_from_hand_was_shown(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->constructBoard();
        $this->action()->play($board, 0, 'p0:construct', $this->base($board, 0), 'base');
        self::assertContains('show_off:0:p0:hand-mech', array_column($this->action()->pendingShowOffs($board), 'id'), 'rule 832.1.c : « a Mech »');
        self::assertNotContains('show_off:0:p0:skulker', array_column($this->action()->pendingShowOffs($board), 'id'), 'un Mech, pas une unité');

        $this->action()->chooseShowOff($board, 0, 'show_off:0:p0:hand-mech', $this->base($board, 0));
        $this->resolveAll($board);

        self::assertFalse($board->player(0)->base->find('p0:construct')?->isExhausted(), 'rule 369.3 : « I enter ready if you showed off »');
    }

    /** 832.1.c — « *or pick another friendly Mech* » : un Mech ami du Board suffit aussi. */
    public function test_incorrigible_construct_enters_ready_when_a_friendly_mech_on_the_board_was_shown(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->constructBoard();
        $this->action()->play($board, 0, 'p0:construct', $this->base($board, 0), 'base');
        $this->action()->chooseShowOff($board, 0, 'show_off:0:p0:board-mech', $this->base($board, 0));
        $this->resolveAll($board);

        self::assertFalse($board->player(0)->base->find('p0:construct')?->isExhausted());
    }

    /** 178.1.a.1 — rien de montré : la condition est fausse, le défaut de la 359.2.c reprend la main. */
    public function test_incorrigible_construct_enters_exhausted_when_nothing_was_shown(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->constructBoard();
        $this->action()->play($board, 0, 'p0:construct', $this->base($board, 0), 'base');
        $this->action()->chooseShowOff($board, 0, 'show_off:0:decline', $this->base($board, 0));
        $this->resolveAll($board);

        self::assertTrue($board->player(0)->base->find('p0:construct')?->isExhausted(), 'rule 359.2.c');
    }

    /**
     * 832.1.c.4 / 832.1.d.1 — le Mech montré QUITTE la main avant l'entrée : la NOTE reste, l'unité entre prête. Un
     * permanent résout à sa finalisation (337.2), donc la fenêtre se construit sur l'item lui-même — noté à l'étape 2,
     * relu d'un snapshot (`ChainItem::fromArray()`), le Mech parti — et ses faits passés au lecteur d'entrée.
     */
    public function test_the_noted_fact_survives_the_shown_mech_leaving_and_a_snapshot(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->constructBoard();
        $item = new ChainItem('p0:construct', 0, ChainItemKind::Permanent);
        $item->recordShownOff(0, new ShownOffNote('p0:hand-mech', 3, 4, 0, ['unit']));
        $item = ChainItem::fromArray(json_decode((string) json_encode($item), true));
        $board->player(0)->hand->remove('p0:hand-mech');

        $entry = $this->service(EntryStateResolver::class);
        $construct = new CardInstance('p0:construct', self::CONSTRUCT, 0, 0, ZoneId::Chain);

        self::assertTrue($entry->writtenFor($board, 0, $construct, false, $item->playFacts(), PlayLocation::base()), 'rule 832.1.d.1');
        self::assertNull($entry->writtenFor($board, 0, $construct, false, EventFacts::none(), PlayLocation::base()), '#absente-repond-non');
    }

    /** 355.2 / 190.4.a — joué à un Battlefield qu'il contrôle : prêt ; à sa Base : épuisé. Les deux impressions. */
    public function test_the_exile_readies_units_played_to_a_controlled_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::EXILE, self::EXILE_REPRINT] as $legend) {
            $board = $this->exileBoard($legend);
            $this->action()->play($board, 0, 'p0:skulker', $this->base($board, 0), 'battlefield:1');
            $this->resolveAll($board);
            self::assertFalse($board->battlefieldAt(1)->units->find('p0:skulker')?->isExhausted(), $legend . ' : rule 174.6 / 369.3');

            $board = $this->exileBoard($legend);
            $this->action()->play($board, 0, 'p0:skulker', $this->base($board, 0), 'base');
            $this->resolveAll($board);
            self::assertTrue($board->player(0)->base->find('p0:skulker')?->isExhausted(), $legend . ' : rule 141.1.a.1 — la Base n’est pas un Battlefield');
        }
    }

    /**
     * `#la-destination` lue à l'instant de l'entrée (370.1.c) : un Battlefield sans contrôleur ou contrôlé par l'autre
     * siège — celui où l'entrant appliquerait Contested (190.3.a.1) — n'est pas « *a battlefield you control* ».
     * L'adversaire n'est pas visé (740.1.a). Un token UNIT créé à la case contrôlée entre prêt (⚖️ n°1 tranché B),
     * un token GEAR non (« *units* »).
     */
    public function test_the_destination_is_read_at_the_instant_of_entry(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->exileBoard(self::EXILE);
        $entry = $this->service(EntryStateResolver::class);
        $entering = new CardInstance('p0:new', self::VANILLA, 0, 0, ZoneId::Hand);
        $at = PlayLocation::battlefield(1);

        self::assertTrue($entry->writtenFor($board, 0, $entering, false, EventFacts::none(), $at));
        self::assertNull($entry->writtenFor($board, 0, $entering, false, EventFacts::none(), PlayLocation::base()));
        self::assertNull($entry->writtenFor($board, 0, $entering, false), 'aucune case : aucun Battlefield');

        $board->battlefieldAt(1)->setController(null);
        self::assertNull($entry->writtenFor($board, 0, $entering, false, EventFacts::none(), $at), 'rule 190.2.b : non contrôlé');

        $board->battlefieldAt(1)->setController(1);
        $board->battlefieldAt(1)->applyContested(0);
        self::assertNull($entry->writtenFor($board, 0, $entering, false, EventFacts::none(), $at), 'rule 190.3.a.1 : contesté, pas contrôlé');

        $board->battlefieldAt(1)->clearContested();
        self::assertNull(
            $entry->writtenFor($board, 1, new CardInstance('p1:new', self::VANILLA, 1, 1, ZoneId::Hand), false, EventFacts::none(), $at),
            'rule 740.1.a : la passive ne parle que des unités de son contrôleur',
        );

        $board->battlefieldAt(1)->setController(0);
        $recruit = $this->service(CreateToken::class)->forSeat($board, 0, new CreatedToken(self::RECRUIT, false), $at);
        self::assertFalse($recruit->isExhausted(), '⚖️ n°1 tranché B : un token UNIT créé à la case contrôlée');
        $recruitAtBase = $this->service(CreateToken::class)->forSeat($board, 0, new CreatedToken(self::RECRUIT, false), PlayLocation::base());
        self::assertTrue($recruitAtBase->isExhausted(), 'à la Base : le défaut de l’effet');
        $gold = $this->service(CreateToken::class)->forSeat($board, 0, new CreatedToken(self::GOLD, false), PlayLocation::base());
        self::assertTrue($gold->isExhausted(), '« units » : un token gear reste hors population par le TYPE');
        self::assertNull($entry->writtenFor($board, 0, new CardInstance('p0:gear', self::GEAR, 0, 0, ZoneId::Hand), true, EventFacts::none(), $at));
    }

    /**
     * 337.2 / 370.1.c — un permanent RÉSOUT à sa finalisation : aucune réponse ne s'intercale entre la finalisation et
     * l'entrée, et le contrôle lu est celui de cet instant-là. Un contrôle qui a changé AVANT (ici posé à la main,
     * comme une conquête l'aurait fait) fait entrer l'unité épuisée.
     */
    public function test_control_is_read_when_the_unit_enters(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->exileBoard(self::EXILE);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:raider', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(0)->setController(0);
        $this->action()->play($board, 0, 'p0:skulker', $this->base($board, 0), 'battlefield:0');
        self::assertTrue($board->chainIsEmpty() || $board->chain()->oldestPending() === null, 'rule 337.2 : résolu à la finalisation');
        $this->resolveAll($board);
        self::assertFalse($board->battlefieldAt(0)->units->find('p0:skulker')?->isExhausted(), 'contrôlé à l’instant de l’entrée');
    }

    /**
     * 356.2.b / 355.10.c — coût payé en rendant un gear à 3 : la déclenchée de pose relit l'objet rendu par le fait du
     * cri, redresse et donne +3 [M] ce tour ; le gear est dans la main de son propriétaire (124). Relu après un
     * snapshot pris entre la pose et la résolution de la déclenchée.
     */
    public function test_spirit_of_the_forge_reads_the_returned_gear(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->forgeBoard();
        $board->player(0)->base->add(new CardInstance('p0:bar', self::GEAR, 0, 0, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:bar', self::GEAR, 1, 1, ZoneId::Base));

        $this->action()->play($board, 0, 'p0:forge', $this->base($board, 0), 'base', 'additional');
        $outstanding = $this->costChoice()->outstanding($board);
        self::assertNotNull($outstanding, 'rule 357.2');
        self::assertSame(['p0:bar'], array_column($outstanding['actions'], 'instanceId'), 'rule 740.1.a : « a friendly gear »');
        $this->action()->chooseDiscard($board, 0, $outstanding['actions'][0]['id']);
        self::assertNotNull($board->player(0)->hand->find('p0:bar'), 'rule 124');
        $this->payment()->completeActivationCost($board);

        $played = array_values(array_filter(
            $board->pendingEvents(),
            static fn ($event): bool => $event->event === GameEvent::CardPlayed && $event->sourceInstanceId === 'p0:forge',
        ));
        self::assertCount(1, $played);
        self::assertSame('p0:bar', $played[0]->facts->paidDesignation(), 'schéma 1.106 : le cri porte l’objet du coût');

        // Le détecteur draine la file avant tout snapshot (`Boardgame::hasPendingEvents()`) : la déclenchée de pose est
        // posée, puis le plateau est relu.
        $this->detector()->detect($board);
        $board = Boardgame::fromArray(json_decode((string) json_encode($board), true));
        $this->resolveAll($board);

        $forge = $board->player(0)->base->find('p0:forge');
        self::assertNotNull($forge);
        self::assertFalse($forge->isExhausted(), 'rule 416 : « ready me »');
        self::assertSame(7, $this->service(LayersResolver::class)->of($board, $forge), '4 + le coût imprimé du gear rendu (356.1.c)');
    }

    /** 356.4.f.1 — coût non payé : ni ready ni Might. */
    public function test_spirit_of_the_forge_without_the_cost_does_nothing(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->forgeBoard();
        $board->player(0)->base->add(new CardInstance('p0:bar', self::GEAR, 0, 0, ZoneId::Base));
        $this->action()->play($board, 0, 'p0:forge', $this->base($board, 0), 'base');
        $this->resolveAll($board);

        $forge = $board->player(0)->base->find('p0:forge');
        self::assertNotNull($forge);
        self::assertTrue($forge->isExhausted());
        self::assertSame(4, $this->service(LayersResolver::class)->of($board, $forge));
        self::assertNotNull($board->player(0)->base->find('p0:bar'));
    }

    /** 186 / 359.3.f.2.a — un gear TOKEN rendu cesse d'exister : rien à lire, +0 ; le ready, lui, a lieu. */
    public function test_a_returned_gear_token_gives_nothing(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->forgeBoard();
        $board->player(0)->base->add(new CardInstance('t1:' . self::GOLD, self::GOLD, 0, 0, ZoneId::Base, isToken: true));
        $this->action()->play($board, 0, 'p0:forge', $this->base($board, 0), 'base', 'additional');
        $outstanding = $this->costChoice()->outstanding($board);
        self::assertNotNull($outstanding);
        $this->action()->chooseDiscard($board, 0, $outstanding['actions'][0]['id']);
        $this->payment()->completeActivationCost($board);
        $this->resolveAll($board);

        $forge = $board->player(0)->base->find('p0:forge');
        self::assertNotNull($forge);
        self::assertFalse($forge->isExhausted());
        self::assertSame(4, $this->service(LayersResolver::class)->of($board, $forge));
    }

    /** `ChainItem` `#lobjet-du-cout` — la déclenchée relit l'objet du coût du play par son fait ; le sien l'emporte. */
    public function test_a_trigger_item_reads_the_paid_designation_of_its_cry(): void
    {
        $item = new ChainItem('p0:forge', 0, ChainItemKind::Ability, facts: new EventFacts([EventFact::PaidDesignation->value => 'p0:bar']));
        self::assertSame('p0:bar', $item->paidDesignation(), 'le fait du cri');
        self::assertSame('p0:bar', ChainItem::fromArray(json_decode((string) json_encode($item), true))->paidDesignation(), 'relu');

        $item->recordPaidDesignation('p0:own');
        self::assertSame('p0:own', $item->paidDesignation(), 'la clef de l’item l’emporte');

        $this->expectException(\InvalidArgumentException::class);
        new EventFacts([EventFact::PaidDesignation->value => '']);
    }

    private function resolveAll(Boardgame $board): void
    {
        for ($guard = 0; $guard < 20 && (!$board->chainIsEmpty() || $board->hasPendingEvents()); ++$guard) {
            $this->detector()->detect($board);

            if (!$board->chainIsEmpty()) {
                $this->action()->resolve($board);
            }
        }
    }

    private function constructBoard(): Boardgame
    {
        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:construct', self::CONSTRUCT, 0, 0, ZoneId::Hand));
        $board->player(0)->hand->add(new CardInstance('p0:hand-mech', self::MECH, 0, 0, ZoneId::Hand));
        $board->player(0)->hand->add(new CardInstance('p0:skulker-hand', self::VANILLA, 0, 0, ZoneId::Hand));
        $board->battlefieldAt(1)->units->add(new CardInstance('p0:board-mech', self::MECH, 0, 0, ZoneId::Battlefield));
        $board->player(0)->setEnergy(4);

        return $board;
    }

    private function exileBoard(string $legend): Boardgame
    {
        $board = $this->board();
        $board->player(0)->legendZone->add(new CardInstance('p0:exile', $legend, 0, 0, ZoneId::LegendZone));
        $board->player(0)->hand->add(new CardInstance('p0:skulker', self::VANILLA, 0, 0, ZoneId::Hand));
        $board->battlefieldAt(1)->units->add(new CardInstance('p0:occupant', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->player(0)->setEnergy(3);

        return $board;
    }

    private function forgeBoard(): Boardgame
    {
        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:forge', self::FORGE, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(6);
        $board->player(0)->addPower('mind', 1);

        return $board;
    }

    /** Battlefield 0 : contrôlé par le siège 1 ; battlefield 1 : contrôlé par le siège 0. */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-230', 'Alice', 'Bo', rngSeed: 230, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:a', self::FIELD_A, 1, 1, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:b', self::FIELD_B, 0, 0, ZoneId::BattlefieldZone)),
        ]);
        $board->battlefieldAt(0)->setController(1);
        $board->battlefieldAt(1)->setController(0);

        return $board;
    }

    /**
     * @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>}
     */
    private function base(Boardgame $board, int $seat): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, $seat)['base'];

        return $base;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
    }

    private function detector(): RiftboundTriggerDetector
    {
        return $this->service(RiftboundTriggerDetector::class);
    }

    private function costChoice(): RiftboundActivationCostChoice
    {
        return $this->service(RiftboundActivationCostChoice::class);
    }

    private function payment(): RiftboundPaymentAction
    {
        return $this->service(RiftboundPaymentAction::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $class): object
    {
        $service = static::getContainer()->get($class);
        \assert($service instanceof $class);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::FORGE) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
