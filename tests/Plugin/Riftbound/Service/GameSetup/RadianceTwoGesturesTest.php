<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Channel;
use App\Plugin\Riftbound\Game\Action\Exhaust;
use App\Plugin\Riftbound\Game\Action\StandardMove;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind;
use App\Plugin\Riftbound\Game\Decision\OptionalCost\DrawsUnlessItBurnsOutPolicy;
use App\Plugin\Riftbound\Game\Decision\OptionalCost\OptionalDrawView;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Turn\ProcedureReplacements;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\MainPhaseViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundMoveView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundResolutionCost;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-232 — deux gestes interceptés à leur site** : l'acte d'épuisement (415, 144.3.c, 370.1.a.2) et le Move
 * simultané qui le produit (144.3, ⚖️ n°1 en A), « *Once each turn … you may draw 1* » inscrit à l'acceptation
 * (383.3.e.2.a) et répondu par le CPU « accepter sauf Burn Out » (⚖️ n°2, ADR 0158), le Channel remplacé en un point
 * (431, 370.1.b, ⚖️ n°3 en A) — `Seraphine, Inspiring`, `Seraphic Wyvern`, `Gravity Field`, `Mageseeker Investigator`.
 */
final class RadianceTwoGesturesTest extends KernelTestCase
{
    private const SERAPHINE = 'rad-065-167';

    private const SERAPHINE_ALT = 'rad-065a-167';

    private const WYVERN = 'rad-092-167';

    private const GRAVITY_FIELD = 'rad-062-167';

    private const MAGESEEKER = 'unl-163-219';

    /** `Sandstone Chimera` — « *While I'm at a battlefield, players only channel 1 rune …* » */
    private const CHIMERA = 'ven-036-166';

    /** `Unchecked Power` — « *Exhaust all friendly units, then deal 12 to ALL units at battlefields.* » */
    private const UNCHECKED_POWER = 'ogn-123-298';

    /** `Shipyard Skulker` — 3 Might, sans texte. */
    private const VANILLA = 'ogn-175-298';

    private const RUNE = 'ogn-007-298';

    private const BATTLEFIELD = 'ogn-278-298';

    public function test_the_three_cards_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::SERAPHINE, self::SERAPHINE_ALT, self::WYVERN, self::MAGESEEKER, self::GRAVITY_FIELD] as $card) {
            $compiled = $this->service(RiftboundEffectCompiler::class)->compile($card);
            self::assertTrue($compiled->isExecutable, $card . ' : ' . $compiled->detail);
        }
    }

    public function test_one_act_of_three_cries_its_size_on_its_last_cry_only(): void
    {
        $board = $this->board();
        $units = [$this->atBase($board, 'p0:a', 0), $this->atBase($board, 'p0:b', 0), $this->atBase($board, 'p0:c', 0)];

        Exhaust::act($board, $units);

        $cries = $this->exhausted($board);
        self::assertCount(3, $cries);
        self::assertSame([null, null, 3], array_map(static fn (EmittedEvent $e): ?int => $e->facts->count(EventFact::ActSize), $cries), 'rule 370.1.a.2');
        self::assertCount(1, array_unique(array_map(static fn (EmittedEvent $e): ?int => $e->act, $cries)), 'un seul acte');
    }

    public function test_two_single_exhausts_are_two_acts_of_one(): void
    {
        $board = $this->board();
        Exhaust::apply($board, $this->atBase($board, 'p0:a', 0));
        Exhaust::apply($board, $this->atBase($board, 'p0:b', 0));

        self::assertSame([1, 1], array_map(static fn (EmittedEvent $e): ?int => $e->facts->count(EventFact::ActSize), $this->exhausted($board)));
    }

    public function test_an_act_performed_by_the_opponent_carries_no_size(): void
    {
        $board = $this->board();
        $units = [$this->atBase($board, 'p0:a', 0), $this->atBase($board, 'p0:b', 0), $this->atBase($board, 'p0:c', 0)];

        Exhaust::act($board, $units, by: 1);

        self::assertSame([null, null, null], array_map(static fn (EmittedEvent $e): ?int => $e->facts->count(EventFact::ActSize), $this->exhausted($board)), '412.1 : « YOU exhaust »');
    }

    public function test_exhaust_all_friendly_units_is_one_act(): void
    {
        $this->skipWithoutArtifacts();
        $board = $this->board();
        foreach (['p0:a', 'p0:b', 'p0:c'] as $id) {
            $this->atBase($board, $id, 0);
        }
        $effect = $this->service(RiftboundEffectCompiler::class)->compile(self::UNCHECKED_POWER)->effect;
        self::assertNotNull($effect);

        $this->service(EffectExecutor::class)->execute($board, 0, $effect, [], 0, 'p0:power');

        $sizes = array_map(static fn (EmittedEvent $e): ?int => $e->facts->count(EventFact::ActSize), $this->exhausted($board));
        self::assertSame([null, null, 3], $sizes, '`Unchecked Power` : une instruction, un acte');
    }

    public function test_the_group_is_offered_per_destination_without_an_exhausted_unit(): void
    {
        $this->skipWithoutArtifacts();
        $board = $this->board();
        foreach (['p0:a', 'p0:b', 'p0:c'] as $id) {
            $this->atBase($board, $id, 0);
        }
        $this->atBase($board, 'p0:tired', 0)->setExhausted(true);

        $groups = $this->service(RiftboundMoveView::class)->simultaneous($board, 0);

        self::assertSame([
            ['instanceIds' => ['p0:a', 'p0:b', 'p0:c'], 'destination' => 'battlefield:0'],
            ['instanceIds' => ['p0:a', 'p0:b', 'p0:c'], 'destination' => 'battlefield:1'],
        ], $groups, 'rule 144.3.a / 144.2 : même destination, unités prêtes');

        $ids = array_column($this->service(RiftboundSeatOffer::class)->legalActions($this->service(RiftboundSeatOffer::class)->of($board, 0)), 'id');
        $group = RiftboundTurnActions::simultaneousMoveActionId(['p0:a', 'p0:b', 'p0:c'], 'battlefield:0');
        self::assertContains($group, $ids);
        self::assertSame(['instanceIds' => ['p0:a', 'p0:b', 'p0:c'], 'destination' => 'battlefield:0'], RiftboundTurnActions::parseSimultaneousMove($group));
        self::assertNull(RiftboundTurnActions::parseMove($group), '`moves:` n’est pas un `move:`');

        $view = $this->service(MainPhaseViewFactory::class)->build(0, [['id' => $group, 'type' => RiftboundTurnActions::TYPE, 'rule' => '144.3']]);
        self::assertSame(MainPhaseActionKind::MoveGroup, $view->actions[0]->kind);
        self::assertSame([], $view->candidates(), 'le CPU ne la choisit pas (ADR 0065)');
    }

    public function test_the_simultaneous_move_pays_in_one_act_moves_each_unit_and_seraphine_draws(): void
    {
        $this->skipWithoutArtifacts();
        $board = $this->board();
        $this->atBase($board, 'p0:seraphine', 0, self::SERAPHINE);
        foreach (['p0:a', 'p0:b', 'p0:c'] as $id) {
            $this->atBase($board, $id, 0);
        }
        $board->drainEvents();

        $moved = $this->move()->performSimultaneous($board, 0, ['p0:a', 'p0:b', 'p0:c'], PlayLocation::battlefield(0));

        self::assertSame(['p0:a', 'p0:b', 'p0:c'], $moved);
        foreach ($moved as $id) {
            self::assertSame('battlefield:0', $board->locationOf($id));
            self::assertTrue($board->findCard($id)?->isExhausted(), 'rule 144.3.c');
        }
        self::assertSame(3, $this->exhausted($board)[2]->facts->count(EventFact::ActSize));
        self::assertCount(3, array_filter($board->pendingEvents(), static fn (EmittedEvent $e): bool => $e->event === GameEvent::MoveCompleted), 'rule 455 : un cri par unité');

        $this->service(RiftboundTriggerDetector::class)->detect($board);
        self::assertCount(1, $this->seraphineItems($board), '« three or more … at the same time » : une fois par acte');
    }

    public function test_two_units_do_not_wake_seraphine(): void
    {
        $this->skipWithoutArtifacts();
        $board = $this->board();
        $this->atBase($board, 'p0:seraphine', 0, self::SERAPHINE);
        $this->atBase($board, 'p0:a', 0);
        $this->atBase($board, 'p0:b', 0);
        $board->drainEvents();

        $this->move()->performSimultaneous($board, 0, ['p0:a', 'p0:b'], PlayLocation::battlefield(0));
        $this->service(RiftboundTriggerDetector::class)->detect($board);

        self::assertSame([], $this->seraphineItems($board), 'un acte de deux');
    }

    public function test_seraphine_does_not_hear_an_act_of_the_opponent(): void
    {
        $this->skipWithoutArtifacts();
        $board = $this->board();
        $this->atBase($board, 'p0:seraphine', 0, self::SERAPHINE);
        $units = [$this->atBase($board, 'p0:a', 0), $this->atBase($board, 'p0:b', 0), $this->atBase($board, 'p0:c', 0)];
        $board->drainEvents();

        Exhaust::act($board, $units, by: 1);
        $this->service(RiftboundTriggerDetector::class)->detect($board);

        self::assertSame([], $this->seraphineItems($board), '412.1 : l’acte est celui de l’adversaire');
    }

    public function test_gravity_field_taxes_the_group_once_and_mageseeker_per_unit_beyond_the_first(): void
    {
        $this->skipWithoutArtifacts();
        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:field', self::GRAVITY_FIELD, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:mage', self::MAGESEEKER, 1, 1, ZoneId::Battlefield));
        foreach (['p0:a', 'p0:b', 'p0:c'] as $id) {
            $this->atBase($board, $id, 0);
        }
        $board->player(0)->setEnergy(1);
        $board->player(0)->addPower('fury', 1);

        self::assertSame(1, $this->move()->taxOf($board, 0, PlayLocation::battlefield(0), 3)?->energy, '« one or more units » : une fois');
        self::assertSame(2, $this->move()->taxOf($board, 0, PlayLocation::battlefield(1), 3)?->anyPower, '« for each unit beyond the first »');
        self::assertNull($this->move()->taxOf($board, 0, PlayLocation::battlefield(1)), 'un Move d’une unité ne doit rien');

        $this->move()->performSimultaneous($board, 0, ['p0:a', 'p0:b'], PlayLocation::battlefield(0));
        self::assertSame(0, $board->player(0)->energy(), 'rule 204.4.b : [1] payé une fois');
        self::assertSame(0, $board->player(0)->powerAvailable('fury'), 'rule 204.4.b : [A] payé une fois');
        self::assertSame(0, $board->battlefieldAt(0)->contestedBy(), 'rule 452 : Contested une fois, par le siège qui bouge');
    }

    public function test_the_turn_use_is_written_on_acceptance_only(): void
    {
        $this->skipWithoutArtifacts();
        $board = $this->board();
        $this->atBase($board, 'p0:seraphine', 0, self::SERAPHINE);
        $this->deck($board, 0, 3);

        $this->pushSeraphine($board);
        $this->action()->resolve($board);
        $decline = RiftboundResolutionCost::declineActionId('p0:seraphine');
        self::assertContains($decline, array_column($this->action()->pendingResolutionCosts($board), 'id'), 'rule 383.3.e.2 : « you may »');
        $this->action()->decideResolutionCost($board, 0, $decline);
        $this->action()->resumeResolution($board);
        self::assertSame(0, $board->turnLedger()->abilityUses('p0:seraphine', 1), 'rule 383.3.e.2.b : décliner n’inscrit rien');

        $hand = $board->player(0)->hand->count();
        $this->pushSeraphine($board);
        $this->action()->resolve($board);
        $this->action()->decideResolutionCost($board, 0, RiftboundResolutionCost::acceptActionId('p0:seraphine'));
        $this->action()->resumeResolution($board);
        self::assertSame($hand + 1, $board->player(0)->hand->count(), '« draw 1 »');
        self::assertSame(1, $board->turnLedger()->abilityUses('p0:seraphine', 1), 'rule 383.3.e.2.a : inscrite à l’acceptation');

        foreach (['p0:a', 'p0:b', 'p0:c'] as $id) {
            $this->atBase($board, $id, 0);
        }
        $board->drainEvents();
        $this->move()->performSimultaneous($board, 0, ['p0:a', 'p0:b', 'p0:c'], PlayLocation::battlefield(1));
        $this->service(RiftboundTriggerDetector::class)->detect($board);
        self::assertSame([], $this->seraphineItems($board), 'rule 383.3.e.1 : déjà accomplie ce tour');
    }

    public function test_the_cpu_draws_unless_the_draw_burns_out(): void
    {
        $this->skipWithoutArtifacts();
        $policy = new DrawsUnlessItBurnsOutPolicy();
        self::assertSame('draws_unless_burn_out', $policy->name());
        self::assertTrue($policy->draws(new OptionalDrawView(1, 1)));
        self::assertFalse($policy->draws(new OptionalDrawView(1, 0)), 'rule 414.4.b / 432 : un point à l’adversaire');

        $board = $this->board();
        $this->atBase($board, 'p0:seraphine', 0, self::SERAPHINE);
        $this->pushSeraphine($board);
        $this->action()->resolve($board);
        $view = $this->action()->optionalDrawOf($board);
        self::assertNotNull($view, 'un « you may draw 1 » nu');
        self::assertSame(1, $view->amount);
        self::assertSame(0, $view->mainDeckSize);
        self::assertTrue($view->burnsOut());
    }

    public function test_seraphic_wyvern_adds_one_exhausted_rune_to_every_channel_of_its_controller(): void
    {
        $this->skipWithoutArtifacts();
        $board = $this->board();
        $this->atBase($board, 'p0:wyvern', 0, self::WYVERN);
        $this->runes($board, 0, 6);
        $this->runes($board, 1, 3);
        $channel = $this->service(Channel::class);

        $phase = $channel->forSeat($board, 0, 2);
        self::assertSame([false, false, true], $this->states($phase), 'rule 431.4.a : 2 + 1 épuisée, la dernière');

        $effect = $channel->forSeat($board, 0, 1);
        self::assertSame([false, true], $this->states($effect), 'rule 431.4.b : un effet aussi (⚖️ n°3 en A)');

        self::assertSame([false, false], $this->states($channel->forSeat($board, 1, 2)), '« you » : pas le Channel adverse');

        self::assertSame([true], $this->states($channel->forSeat($board, 0, 2)), 'rule 431.3 : une rune reste, la dernière du lot, épuisée');
        self::assertSame([], $channel->forSeat($board, 0, 2), 'rule 431.3 : un Rune Deck vide ne channele rien');
    }

    public function test_without_the_wyvern_and_with_the_chimera(): void
    {
        $this->skipWithoutArtifacts();
        $board = $this->board();
        $this->runes($board, 0, 6);
        $channel = $this->service(Channel::class);

        self::assertSame([false, false], $this->states($channel->forSeat($board, 0, 2)), 'sans Wyvern : 2');

        $this->atBase($board, 'p0:wyvern', 0, self::WYVERN);
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:chimera', self::CHIMERA, 1, 1, ZoneId::Battlefield));
        $count = $this->service(ProcedureReplacements::class)->channelCount($board, 0, 2);
        self::assertSame(1, $count, 'Sandstone Chimera : 2 → 1');
        self::assertSame([false, true], $this->states($channel->forSeat($board, 0, $count)), 'puis Seraphic Wyvern : 1 + 1 épuisée (372, ordre fixé)');
    }

    private function pushSeraphine(Boardgame $board): void
    {
        $board->pushChainItem(new ChainItem(
            'p0:seraphine',
            0,
            ChainItemKind::Ability,
            ChainItemStatus::Finalized,
            [],
            sourceAbilityIndex: 1,
        ));
    }

    /** @return list<ChainItem> */
    private function seraphineItems(Boardgame $board): array
    {
        return array_values(array_filter(
            $board->chain()->items(),
            static fn (ChainItem $item): bool => $item->instanceId === 'p0:seraphine',
        ));
    }

    /** @return list<EmittedEvent> */
    private function exhausted(Boardgame $board): array
    {
        return array_values(array_filter(
            $board->pendingEvents(),
            static fn (EmittedEvent $event): bool => $event->event === GameEvent::UnitExhausted,
        ));
    }

    /**
     * @param list<CardInstance> $runes
     *
     * @return list<bool>
     */
    private function states(array $runes): array
    {
        return array_map(static fn (CardInstance $rune): bool => $rune->isExhausted(), $runes);
    }

    private function runes(Boardgame $board, int $seat, int $count): void
    {
        for ($i = 0; $i < $count; ++$i) {
            $board->player($seat)->runeDeck->add(new CardInstance('p' . $seat . ':rune:' . $i, self::RUNE, $seat, $seat, ZoneId::RuneDeck));
        }
    }

    private function deck(Boardgame $board, int $seat, int $count): void
    {
        for ($i = 0; $i < $count; ++$i) {
            $board->player($seat)->mainDeck->add(new CardInstance('p' . $seat . ':deck:' . $i, self::VANILLA, $seat, $seat, ZoneId::MainDeck));
        }
    }

    private function board(): Boardgame
    {
        $this->skipWithoutArtifacts();

        $board = Boardgame::newDuel('m-232', 'Alice', 'Bo', rngSeed: 232, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $board;
    }

    private function atBase(Boardgame $board, string $instanceId, int $seat, string $cardId = self::VANILLA): CardInstance
    {
        $unit = new CardInstance($instanceId, $cardId, $seat, $seat, ZoneId::Base);
        $board->player($seat)->base->add($unit);

        return $unit;
    }

    private function move(): StandardMove
    {
        return $this->service(StandardMove::class);
    }

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::SERAPHINE) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
