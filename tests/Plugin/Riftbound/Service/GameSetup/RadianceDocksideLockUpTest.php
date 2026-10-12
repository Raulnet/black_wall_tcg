<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-228 T2 — `Dockside Lock-Up`** (rad-136-167) : « *When you play this, banish a unit here. / When you hold here,
 * kill this to play the banished card, ignoring its cost.* » — le coût de base « *kill this to* » (383.3.b.1,
 * `RiftboundEffectCompiler` `#tuer-la-source`) et la carte bannie PAR LA SOURCE (428.3 / 398), jouée sans coût
 * (420.3.b.1) par le contrôleur de Dockside.
 */
final class RadianceDocksideLockUpTest extends KernelTestCase
{
    private const DOCKSIDE = 'rad-136-167';

    private const VANILLA = 'ogn-175-298';

    private const FIELD_A = 'ogn-278-298';

    private const FIELD_B = 'ogn-275-298';

    public function test_the_hold_ability_pays_kill_this_as_its_base_cost_and_plays_the_banished_card(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->compiler()->compileAbility(self::DOCKSIDE, 2);
        self::assertTrue($compilation->isExecutable, (string) $compilation->detail);
        self::assertSame(ExecutableEffect::Kill, $compilation->baseCost?->steps[0]->effect, 'rule 383.3.b : « kill this to »');
        self::assertTrue($compilation->effect?->steps[0]->play?->eachBanishedWithTheSource, 'rule 428.3 : « the banished card »');
    }

    public function test_play_banishes_a_unit_here_and_marks_it_banished_by_the_source(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->banishedByDockside();

        self::assertTrue($board->player(1)->banishment->contains('p1:vanilla'), 'rule 428 : « banish a unit here »');
        self::assertSame('p0:dock', $board->findCard('p1:vanilla')?->banishedBy(), 'rule 428.3 / 396 : banni PAR la source');
    }

    public function test_holding_here_kills_dockside_and_plays_the_banished_card_for_free_under_its_controller(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->banishedByDockside();
        $board->player(0)->setEnergy(0);
        $this->hold($board, 0);

        self::assertTrue($board->player(0)->trash->contains('p0:dock'), 'rule 383.3.b.1 : tué pour finaliser');
        $this->resolveAndChoose($board, 'battlefield:1');

        $played = $board->findCard('p1:vanilla');
        self::assertSame('battlefield:1', $board->locationOf('p1:vanilla'), 'rule 420.3.b : la destination se choisit');
        self::assertNotNull($played);
        self::assertSame(0, $played->controllerIndex(), 'rule 420.3 : joué par le contrôleur de Dockside');
        self::assertSame(1, $played->ownerIndex(), 'possédé par l’autre');
        self::assertSame(0, $board->player(0)->energy(), 'rule 420.3.b.1 : « ignoring its cost »');
    }

    public function test_an_opponent_holding_here_kills_dockside_by_deploy_and_nothing_is_played(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->banishedByDockside();
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:other', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(0)->setController(1);
        $placed = $this->hold($board, 1);

        self::assertSame([null], array_column($placed, 'abilityIndex'), 'rule 830.1.b : seul [Deploy] part');
        $this->action()->resolve($board);
        self::assertTrue($board->player(0)->trash->contains('p0:dock'), 'rule 830.1.b : « kill this »');
        self::assertTrue($board->player(1)->banishment->contains('p1:vanilla'), 'rien ne se joue');
    }

    public function test_a_second_dockside_does_not_play_the_card_the_first_banished(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->banishedByDockside();
        $board->battlefieldAt(0)->units->remove('p0:dock');
        $board->player(0)->trash->add(new CardInstance('p0:dock', self::DOCKSIDE, 0, 0, ZoneId::Trash));
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:dock2', self::DOCKSIDE, 0, 0, ZoneId::Battlefield));
        $this->hold($board, 0);

        self::assertTrue($board->player(0)->trash->contains('p0:dock2'), 'rule 383.3.b.1 : le coût est payé');
        $this->action()->resolve($board);
        self::assertTrue($board->player(1)->banishment->contains('p1:vanilla'), 'rule 428.3.a : pas bannie par CET objet');
    }

    public function test_nothing_banished_still_pays_the_kill_and_negates_the_play(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:dock', self::DOCKSIDE, 0, 0, ZoneId::Battlefield));
        $board->player(1)->banishment->add(new CardInstance('p1:stray', self::VANILLA, 1, 1, ZoneId::Banishment));
        $this->hold($board, 0);

        self::assertTrue($board->player(0)->trash->contains('p0:dock'), 'rule 383.3.b.1 : payé sans condition (⚖️ n°2)');
        $this->action()->resolve($board);
        self::assertTrue($board->player(1)->banishment->contains('p1:stray'), 'rule 359.3.e.11 : le play est nié');
        self::assertTrue($board->chainIsEmpty());
    }

    /** Dockside posé à `battlefield:0`, puis son premier déclencheur résolu sur l'unité ennemie qui s'y trouve. */
    private function banishedByDockside(): Boardgame
    {
        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:dock', self::DOCKSIDE, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:vanilla', self::VANILLA, 1, 1, ZoneId::Battlefield));

        $effect = $this->compiler()->compileAt(new EffectAddress(self::DOCKSIDE, AbilitySection::RulesText, 1))->effect;
        self::assertInstanceOf(CompiledEffect::class, $effect);
        $this->service(EffectExecutor::class)->execute($board, 0, $effect, [0 => 'p1:vanilla'], sourceInstanceId: 'p0:dock');
        $board->drainEvents();

        return $board;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function hold(Boardgame $board, int $seat): array
    {
        $board->emit(new EmittedEvent(GameEvent::Held, $seat, 'bf:a', [], EventFacts::none()->with(EventFact::At, 'battlefield:0')));
        $placed = $this->service(RiftboundTriggerDetector::class)->detect($board);
        $this->action()->pendingAbility($board);

        return $placed;
    }

    private function resolveAndChoose(Boardgame $board, string $location): void
    {
        $this->action()->resolve($board);
        $locations = $this->action()->pendingLocations($board);
        self::assertContains($location, array_column($locations, 'locationId'));

        foreach ($locations as $offered) {
            if ($offered['locationId'] === $location) {
                $this->action()->chooseLocation($board, 0, (string) $offered['id']);
            }
        }

        $this->action()->resumeResolution($board);
    }

    /** Deux Battlefields contrôlés par le siège 0, aucune unité. */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-228-t2', 'Alice', 'Bo', rngSeed: 228, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:a', self::FIELD_A, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:b', self::FIELD_B, 1, 1, ZoneId::BattlefieldZone)),
        ]);
        $board->battlefieldAt(0)->setController(0);
        $board->battlefieldAt(1)->setController(0);

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::DOCKSIDE) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
