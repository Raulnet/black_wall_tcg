<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Combat\CombatProcess;
use App\Plugin\Riftbound\Game\Decision\Belief\Knowledge;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicTurn;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use App\Plugin\Riftbound\Game\Decision\Chain\Gate;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseAudit;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepGoal;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepOutcome;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepResult;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Projection\Projection;
use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\ModeParameters;
use App\Plugin\Riftbound\Scenario\ScenarioPositionKind;
use App\Plugin\Riftbound\Scenario\ScenarioPositionMounter;
use App\Plugin\Riftbound\Scenario\ScenarioReader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use App\Plugin\Riftbound\Service\GameSetup\CopyBudget;
use App\Plugin\Riftbound\Service\GameSetup\CopyStep;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundLookahead;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\SweepStates;
use App\Plugin\Riftbound\Service\GameSetup\TerminalSweep;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Le balayage terminal, portes 1 et 2** (task E3/3.5) — `TerminalSweep` sur la position « porte 1 ouverte » gelée
 * au format Scenario v2 `from_state` (`Fixtures/Scenarios/terminal-sweep-gate-one-open.json`, schéma 1.108), que la
 * 5.3 reprend : le siège 0 a 7 points ; *Draven, Audacious* (6 Might, « *The first time I win a combat each turn, you
 * score 1 point* ») est prêt en Base ; un *Mega-Mech* adverse (8 Might) tient le champ 1 ; *Grim Resolve* (+3 Might,
 * 2 Energy) en main, et deux runes Body prêtes. Les variantes se dérivent de l'état gelé, jamais d'un second fichier.
 *
 * Les copies jouées sont COMPTÉES ICI, par un {@see CopyStep} qui enveloppe l'arbitre : le balayage n'en compte
 * aucune (RFT-IA-007). `TERMINAL_SWEEP_DUMP=1` imprime le temps d'un `sweep()` et ce compte (la fiche les publie).
 */
final class TerminalSweepTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const FIXTURE = __DIR__ . '/../../Fixtures/Scenarios/terminal-sweep-gate-one-open.json';

    private const SOURCES = [
        __DIR__ . '/../../../../../src/Plugin/Riftbound/Service/GameSetup/TerminalSweep.php',
        __DIR__ . '/../../../../../src/Plugin/Riftbound/Service/GameSetup/SweepSearch.php',
        __DIR__ . '/../../../../../src/Plugin/Riftbound/Service/GameSetup/SweepStates.php',
    ];

    private const RUNE = 'p0:ogn-126-298:1';

    private const DRAVEN = 'p0:sfd-148-221:0';

    /** Les copies que la 3.5 jouait sur la position gelée, avant le but restreint de la porte 1 (E3/3.5.2). */
    private const COPIES_BEFORE_THE_GOAL = 3;

    /** Le compte des copies jouées, tenu par le test (`#copies` de la fiche). */
    /** @var \ArrayObject<string, int>|null */
    private ?\ArrayObject $copies = null;

    /** Les gestes joués sur les copies, dans l'ordre (E3/3.5.1, le but restreint). */
    /** @var \ArrayObject<int, string>|null */
    private ?\ArrayObject $actions = null;

    public function testTheFrozenPositionIsAFromStateFixtureOfTheCurrentSchema(): void
    {
        $scenario = (new ScenarioReader())->read(self::FIXTURE);

        self::assertSame(ScenarioPositionKind::FromState, $scenario->position->kind);
        self::assertSame('1.108', $scenario->position->state()['schemaVersion']);
        self::assertSame(Boardgame::SCHEMA_VERSION, $scenario->position->state()['schemaVersion']);
        self::assertTrue($scenario->isPlayable());
    }

    public function testGateOneOpenIsFoundWithItsSequence(): void
    {
        [$session, $board] = $this->mounted();

        $started = hrtime(true);
        $result = $this->sweep()->sweep($session, $board, 0, Gate::ForcedWin, $this->mode());
        $elapsed = (hrtime(true) - $started) / 1e6;

        self::assertSame(SweepOutcome::Found, $result->outcome);
        self::assertSame(SweepGoal::OwnPoint, $result->goal);
        self::assertSame(['play:p0:unl-095-219:0', 'move:p0:sfd-148-221:0:battlefield:1'], $result->sequence);
        self::assertFalse($result->uncertain);
        self::assertGreaterThan(0, $this->copiesPlayed());
        self::assertLessThanOrEqual(self::COPIES_BEFORE_THE_GOAL, $this->copiesPlayed());
        $this->dump('porte 1 ouverte', $elapsed);
    }

    /**
     * `TerminalSweep#le-but` (E3/3.5.2) — un Move vers un champ qui ne peut pas donner son point au siège n'entre pas
     * dans l'arbre de la porte 1. Le champ 0 est vide et pas scoré ce tour : le Conquer y serait le dernier point, que
     * la 473.1.b refuse tant que le siège n'a pas scoré chaque champ, et aucun combat ne s'y gagne. Le champ 1 reste au
     * but par le combat que Draven y gagnerait (`combat_won`), et la ligne est trouvée sans jamais aller au champ 0.
     */
    public function testAMoveToAFieldThatCannotScoreDoesNotEnterGateOne(): void
    {
        [$session, $board] = $this->mounted();
        $sweep = $this->sweep();
        $this->copies?->offsetSet('played', 0);
        $this->actions?->exchangeArray([]);

        $result = $sweep->sweep($session, $board, 0, Gate::ForcedWin, $this->mode());

        self::assertTrue($result->isFound());
        self::assertNotContains('move:p0:sfd-148-221:0:battlefield:0', $this->actions?->getArrayCopy() ?? []);
        self::assertSame($result->sequence, array_slice($this->actions?->getArrayCopy() ?? [], -2));
    }

    /**
     * `TerminalSweep#le-but` (E3/3.5.2) — le siège a 7 points, aucun champ où un Conquer lui donnerait le dernier
     * (473.1.b.1), et sans Draven aucune capacité qui écoute `combat_won` : aucun champ du but, aucune action
     * n'entre, et la porte 1 rend `not_found` sans jouer une copie, comme la porte 2 sur la fixture explosive.
     */
    public function testGateOneWithoutAPlaceToScoreIsNotFoundWithoutACopy(): void
    {
        [$session, $board] = $this->mounted(static function (array &$state): void {
            $state['players'][0]['base']['cards'] = array_values(array_filter(
                $state['players'][0]['base']['cards'],
                static fn (array $card): bool => self::DRAVEN !== $card['instanceId'],
            ));
        });
        $sweep = $this->sweep();
        $this->copies?->offsetSet('played', 0);

        $started = hrtime(true);
        $result = $sweep->sweep($session, $board, 0, Gate::ForcedWin, $this->mode());
        $elapsed = (hrtime(true) - $started) / 1e6;

        self::assertSame(SweepOutcome::NotFound, $result->outcome);
        self::assertSame([], $result->sequence);
        self::assertNotSame(SweepResult::REASON_NOT_ACTIVE, $result->reason);
        self::assertSame(0, $this->copiesPlayed());
        $this->dump('porte 1 sans lieu de point', $elapsed);
    }

    public function testOneRuneLessClosesIt(): void
    {
        [$session, $board] = $this->mounted(static function (array &$state): void {
            $state['players'][0]['base']['cards'] = array_values(array_filter(
                $state['players'][0]['base']['cards'],
                static fn (array $card): bool => self::RUNE !== $card['instanceId'],
            ));
        });

        $started = hrtime(true);
        $result = $this->sweep()->sweep($session, $board, 0, Gate::ForcedWin, $this->mode());
        $elapsed = (hrtime(true) - $started) / 1e6;

        self::assertSame(SweepOutcome::NotFound, $result->outcome);
        self::assertSame([], $result->sequence);
        self::assertSame(SweepResult::REASON_BUDGET_EXHAUSTED, $result->reason);
        self::assertSame(TerminalSweep::MIGHT, $result->budgetSpent);
        $this->dump('une rune de moins', $elapsed);
    }

    public function testItIsNotActiveBeyondOneTurnAndSaysSo(): void
    {
        [$session, $board] = $this->mounted(static function (array &$state): void {
            $state['players'][0]['points'] = 5;
        });

        $own = $this->sweep()->sweep($session, $board, 0, Gate::ForcedWin, $this->mode());
        $theirs = $this->sweep()->sweep($session, $board, 0, Gate::LossToPrevent, $this->mode());

        foreach ([$own, $theirs] as $result) {
            self::assertSame(SweepOutcome::NotFound, $result->outcome);
            self::assertSame(SweepResult::REASON_NOT_ACTIVE, $result->reason);
            self::assertNull($result->budgetSpent);
        }
        self::assertSame(SweepGoal::OpponentPoint, $theirs->goal);
        self::assertSame(0, $this->copiesPlayed(), 'an inactive sweep plays no copy');
    }

    public function testAGateThatDoesNotSweepIsRefused(): void
    {
        [$session, $board] = $this->mounted();

        $this->expectException(\InvalidArgumentException::class);
        $this->sweep()->sweep($session, $board, 0, Gate::ResponseAudit, $this->mode());
    }

    public function testGateTwoFindsThePointTheirPublicBoardTakes(): void
    {
        // Le siège 1 a 7 points et tient le champ 1 : sa tenue (471.1) au début de son tour lui donne le dernier.
        [$session, $board] = $this->mounted(static function (array &$state): void {
            $state['players'][1]['points'] = 7;
            $state['players'][0]['points'] = 5;
        });

        $result = $this->sweep()->sweep($session, $board, 0, Gate::LossToPrevent, $this->mode());

        self::assertSame(SweepOutcome::Found, $result->outcome);
        self::assertSame(SweepGoal::OpponentPoint, $result->goal);
        self::assertSame(['pass'], $result->sequence, 'whatever we pass: the sequence starts with our pass');
        self::assertFalse($result->uncertain, 'found on the public board alone is never uncertain');
    }

    public function testAHandThatCouldOpenItIsUncertainNeverFound(): void
    {
        // Le siège 1 a 6 points (N = 1) et aucun champ tenu : son plateau public ne prend pas les deux derniers.
        $variant = static function (array &$state): void {
            $state['players'][1]['points'] = 6;
            $state['players'][0]['points'] = 5;
            $state['battlefields'][1]['controllerIndex'] = null;
            $state['battlefields'][1]['units']['cards'] = [];
        };
        [$session, $board] = $this->mounted($variant);

        $unread = $this->sweep()->sweep($session, $board, 0, Gate::LossToPrevent, $this->mode());
        $withoutTheBox = $this->sweep()->sweep(
            $session,
            $board,
            0,
            Gate::LossToPrevent,
            $this->mode(),
            $this->withoutTheBox(),
        );

        foreach ([$unread, $withoutTheBox] as $result) {
            self::assertSame(SweepOutcome::NotFound, $result->outcome);
            self::assertTrue($result->uncertain);
            self::assertNotSame(SweepResult::REASON_NOT_ACTIVE, $result->reason);
        }

        [$session, $board] = $this->mounted(static function (array &$state) use ($variant): void {
            $variant($state);
            $state['players'][1]['hand']['cards'] = [];
        });
        $emptyHand = $this->sweep()->sweep($session, $board, 0, Gate::LossToPrevent, $this->mode());
        self::assertSame(SweepOutcome::NotFound, $emptyHand->outcome);
        self::assertFalse($emptyHand->uncertain, 'an empty hand opens nothing');
    }

    public function testTheSessionAndItsLastSnapshotAreUnchanged(): void
    {
        [$session, $board] = $this->mounted();
        $snapshot = $session->getSnapshots()->last();
        self::assertNotFalse($snapshot);
        $state = $snapshot->getState();
        $count = $session->getSnapshots()->count();
        $seats = array_map(
            static fn ($seat): array => [$seat->getPosition(), $seat->getController(), $seat->getBehaviour()],
            $session->getSeats()->toArray(),
        );
        $before = json_encode($board, \JSON_THROW_ON_ERROR);

        $this->sweep()->sweep($session, $board, 0, Gate::ForcedWin, $this->mode());
        $this->sweep()->sweep($session, $board, 0, Gate::LossToPrevent, $this->mode());

        self::assertSame($count, $session->getSnapshots()->count());
        self::assertSame($snapshot, $session->getSnapshots()->last());
        self::assertSame($state, $snapshot->getState());
        self::assertSame($seats, array_map(
            static fn ($seat): array => [$seat->getPosition(), $seat->getController(), $seat->getBehaviour()],
            $session->getSeats()->toArray(),
        ));
        self::assertSame($before, json_encode($board, \JSON_THROW_ON_ERROR), 'the board it read is untouched');
    }

    /** RFT-IA-007 — aucune borne en nœuds ni en profondeur : la source le dit, et ce test la lit. */
    public function testNoNodeCountNorDepthInTheSource(): void
    {
        foreach (self::SOURCES as $path) {
            $source = (string) file_get_contents($path);
            self::assertNotSame('', $source);
            self::assertDoesNotMatchRegularExpression(
                '/max_?nodes|depth|limit|node_?count|nodes_?visited|visited|max_?steps|interrupt/i',
                $source,
                basename($path),
            );
        }
    }

    /**
     * `TerminalSweep#etats-distincts` (E3/3.5.1) — deux ordres des mêmes gestes mènent au même plateau, et la clef de
     * `SweepStates` le reconnaît : deux unités prêtes posées sur le champ 0 (retouché pour être le nôtre et déjà
     * scoré ce tour : ni Conquer ni combat), l'une puis l'autre et l'inverse. La Base et les unités d'un champ sont des zones que le moteur déclare
     * non ordonnées ; la graine et les compteurs du hasard ne comptent pas.
     */
    public function testTwoOrdersOfTheSameGesturesReachOneState(): void
    {
        [$session, $board] = $this->mounted(static function (array &$state): void {
            $twin = $state['players'][0]['base']['cards'][2];
            $twin['instanceId'] = 'p0:sfd-148-221:1';
            $state['players'][0]['base']['cards'][] = $twin;
            $state['battlefields'][0]['controllerIndex'] = 0;
            $state['scoredThisTurn'] = [0];
        });
        $lookahead = self::getContainer()->get(RiftboundLookahead::class);
        \assert($lookahead instanceof RiftboundLookahead);
        $first = 'move:p0:sfd-148-221:0:battlefield:0';
        $second = 'move:p0:sfd-148-221:1:battlefield:0';

        $one = $lookahead->step($session, $board, 0, $first);
        self::assertNotNull($one);
        $one = $lookahead->step($session, $one, 0, $second);
        $other = $lookahead->step($session, $board, 0, $second);
        self::assertNotNull($other);
        $other = $lookahead->step($session, $other, 0, $first);
        self::assertNotNull($one);
        self::assertNotNull($other);

        self::assertNotSame(json_encode($one), json_encode($other), 'the two orders differ as raw payloads');
        self::assertSame(SweepStates::key($one), SweepStates::key($other));
        $states = new SweepStates(Gate::ForcedWin, $budget = new CopyBudget());
        self::assertTrue($states->isNew($one));
        self::assertFalse($states->isNew($other));
        self::assertSame(1, $budget->toArray()['known_states']);
        self::assertNotSame(SweepStates::key($board), SweepStates::key($one));
    }

    /**
     * `TerminalSweep#but-de-la-porte-2` (E3/3.5.1) — une action adverse qui ne touche pas un lieu où il peut prendre son
     * point n'entre pas. Garen a 6 points et tient le champ 1 : notre `pass` lui donne sa tenue (7). Le champ 0 est à
     * nous ; le conquérir serait son dernier point, que la 473.1.b refuse tant qu'il n'a pas scoré chaque champ ce tour
     * (`CombatProcess#un-conquer-qui-marque`) : aucun champ ne peut scorer, et le Move du Mega-Mech vers le champ 0
     * — que le but de la 3.5 aurait joué — n'est pas joué. Une seule copie : la passe.
     */
    public function testAnOpponentActionThatTouchesNoScoringPlaceDoesNotEnter(): void
    {
        [$session, $board] = $this->mounted(static function (array &$state): void {
            $state['players'][1]['points'] = 6;
            $state['players'][0]['points'] = 4;
            $state['battlefields'][0]['controllerIndex'] = 0;
        });
        $sweep = $this->sweep();
        $this->copies?->offsetSet('played', 0);
        $this->actions?->exchangeArray([]);

        $result = $sweep->sweep($session, $board, 0, Gate::LossToPrevent, $this->mode());

        self::assertFalse($result->isFound());
        self::assertSame(['pass'], $this->actions?->getArrayCopy());
        self::assertSame(1, $this->copiesPlayed());
    }

    /**
     * La position gelée, montée par le chemin des scénarios (`ScenarioPositionMounter`), éventuellement retouchée.
     *
     * @param (callable(array<string, mixed>&): void)|null $variant
     *
     * @return array{GameSession, Boardgame}
     */
    private function mounted(?callable $variant = null): array
    {
        $this->riftboundGame();
        $payload = json_decode((string) file_get_contents(self::FIXTURE), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($payload));
        if (null !== $variant) {
            $variant($payload['position']['from_state']['state']);
        }
        $path = sys_get_temp_dir() . '/terminal-sweep-' . bin2hex(random_bytes(4));
        mkdir($path);
        $file = $path . '/terminal-sweep-gate-one-open.json';
        file_put_contents($file, json_encode($payload, \JSON_THROW_ON_ERROR));
        try {
            $scenario = (new ScenarioReader())->read($file);
        } finally {
            unlink($file);
            rmdir($path);
        }
        $mounter = self::getContainer()->get(ScenarioPositionMounter::class);
        \assert($mounter instanceof ScenarioPositionMounter);
        $session = $mounter->mount($scenario)->session;
        $snapshot = $session->getSnapshots()->last();
        self::assertNotFalse($snapshot);

        return [$session, Boardgame::fromArray($snapshot->getState())];
    }

    private function sweep(): TerminalSweep
    {
        $container = self::getContainer();
        $lookahead = $container->get(RiftboundLookahead::class);
        \assert($lookahead instanceof RiftboundLookahead);
        $offer = $container->get(RiftboundSeatOffer::class);
        \assert($offer instanceof RiftboundSeatOffer);
        $printed = $container->get(PrintedCharacteristics::class);
        \assert($printed instanceof PrintedCharacteristics);
        $might = $container->get(UnitMight::class);
        \assert($might instanceof UnitMight);
        $this->copies ??= new \ArrayObject(['played' => 0]);
        $this->actions ??= new \ArrayObject();
        $counted = new class ($lookahead, $this->copies, $this->actions) implements CopyStep {
            /**
             * @param \ArrayObject<string, int> $copies
             * @param \ArrayObject<int, string> $actions
             */
            public function __construct(
                private readonly CopyStep $inner,
                private readonly \ArrayObject $copies,
                private readonly \ArrayObject $actions,
            ) {
            }

            public function step(GameSession $session, Boardgame $board, int $seat, string $actionId): ?Boardgame
            {
                ++$this->copies['played'];
                $this->actions->append($actionId);

                return $this->inner->step($session, $board, $seat, $actionId);
            }
        };

        $combat = $container->get(CombatProcess::class);
        \assert($combat instanceof CombatProcess);

        $effects = $container->get(RiftboundEffectCompiler::class);
        \assert($effects instanceof RiftboundEffectCompiler);

        return new TerminalSweep($counted, $offer, $printed, $might, new ResponseAudit(), $combat, $effects);
    }

    private function copiesPlayed(): int
    {
        return $this->copies['played'] ?? 0;
    }

    private function mode(): ModeParameters
    {
        return ModeParameters::of(GameMode::Duel1v1);
    }

    /** Le contexte du siège 0, la case `public_information` cochée et `opponent_decklist` NON cochée. */
    private function withoutTheBox(): PlayGameContext
    {
        $boxes = InformationBoxes::forPlay(InformationBox::PublicInformation);
        $seat = static fn (int $hand): SeatPublicFacts => new SeatPublicFacts(
            $hand,
            30,
            10,
            [],
            [],
            [],
            [],
            [],
            [],
            [],
            [],
            [],
            0,
            0,
            [],
            [],
            [],
        );
        $facts = new PublicFacts([0 => $seat(2), 1 => $seat(4)], [], [], new PublicTurn(3, 0, 'main'), []);
        $own = new RiftboundDeckComposition([], 39, ['body' => 12], 12);

        return new PlayGameContext(
            0,
            $boxes,
            $own,
            new Knowledge($boxes, publicFacts: $facts),
            Projection::none(),
            null,
            null,
            null,
            null,
        );
    }

    private function dump(string $position, float $elapsed): void
    {
        if (false === getenv('TERMINAL_SWEEP_DUMP')) {
            return;
        }
        fwrite(\STDERR, sprintf("| %s | %.1f ms | %d copies |\n", $position, $elapsed, $this->copiesPlayed()));
    }
}
