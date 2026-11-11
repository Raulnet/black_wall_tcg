<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Core\Session\Entity\GameSession;
use App\Plugin\Riftbound\Exception\DeclaredInputsOutsideTests;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\Zone;
use App\Plugin\Riftbound\Scenario\Scenario;
use App\Plugin\Riftbound\Scenario\ScenarioConfidence;
use App\Plugin\Riftbound\Scenario\ScenarioLine;
use App\Plugin\Riftbound\Scenario\ScenarioPosition;
use App\Plugin\Riftbound\Scenario\ScenarioPositionMounter;
use App\Plugin\Riftbound\Scenario\ScenarioReader;
use App\Plugin\Riftbound\Scenario\ScenarioRunner;
use App\Plugin\Riftbound\Scenario\ScenarioVerdict;
use App\Plugin\Riftbound\Scenario\ScenarioVerdictStatus;
use App\Plugin\Riftbound\Service\GameSetup\DeclaredInputs;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Plugin\Riftbound\Service\Simulation\RiftboundInMemoryStateWriter;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use App\Repository\GameSessionRepository;
use App\Repository\GameSnapshotRepository;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Le coureur de scénario contre la fiche 3.10 : une position `from_start` jouée jusqu'au verdict, une position
 * `from_snapshot` sur un plateau pré-monté, les deux verdicts (`matches`, `differs`), l'explication qui porte les
 * termes de `StateEvaluator` (task E3/3.4), rien de persisté, le siège sous test sans `Boardgame`, et la fabrique
 * déclarée qui refuse hors `APP_ENV=test` sur le chemin du coureur.
 *
 * Les deux listes (`Lux Proving Grounds`, `Garen Proving Grounds`) sont importées par {@see PlayedSessionFixture},
 * dans la transaction que le trait annule.
 */
final class ScenarioRunnerTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const FIXTURE = __DIR__ . '/fixtures/runner/lux-first-unit.json';

    /** La décision de la fixture : Lux, au tour 1, pose `Daring Poro` (`#la-decision-du-scenario`). */
    private const PLAYED = 'play:p0:ogn-210-298:2:base';

    public function testAFromStartScenarioIsPlayedToItsVerdict(): void
    {
        $this->importedDecks($this->riftboundGame());

        $outcome = $this->runner()->run($this->fixture());

        self::assertSame(ScenarioVerdictStatus::Matches, $outcome->verdict);
        self::assertSame(self::PLAYED, $outcome->takenAction);
        self::assertSame(self::PLAYED, $outcome->expectedAction);
        self::assertSame('first_play_activate_move', $outcome->decidedBy);
        self::assertNull($outcome->seed, 'a declared game has no seed');
        self::assertGreaterThan(0, $outcome->decisionSequence);
    }

    /**
     * E3/3.4 : l'explication porte les termes de `StateEvaluator` sur l'état de la décision, un seul pas
     * d'historique (`ScenarioRunner#les-deux-niveaux`) — les stocks mesurés, les flux sans tour précédent, les
     * différés et l'espace de décision nommés ; l'issue est `unavailable` pour la raison du premier non mesuré.
     */
    public function testTheExplanationCarriesTheEvaluatorTerms(): void
    {
        $this->importedDecks($this->riftboundGame());

        $outcome = $this->runner()->run($this->fixture());

        self::assertArrayNotHasKey('evaluation', $outcome->terms, 'the E1 avowal is gone');
        self::assertSame(TermStatus::Measured, $outcome->terms['points']->status);
        self::assertSame(TermStatus::Measured, $outcome->terms['hand']->status);
        self::assertSame(TermStatus::Unavailable, $outcome->explanation, 'never a silent green');
        self::assertSame('no_previous_turn', $outcome->explanationReason);
        self::assertEquals(Term::unavailable('plan_damage', 'deferred_to:E5'), $outcome->terms['plan_damage']);
        self::assertSame('requires:decision_space', $outcome->terms['flexibility']->reason);
    }

    public function testAnotherExpectedLineDiffers(): void
    {
        $this->importedDecks($this->riftboundGame());

        $outcome = $this->runner()->run($this->withVerdict($this->fixture(), 'hold'));

        self::assertSame(ScenarioVerdictStatus::Differs, $outcome->verdict);
        self::assertSame(self::PLAYED, $outcome->takenAction);
        self::assertSame('pass', $outcome->expectedAction);
    }

    /**
     * Un plateau pré-monté : le snapshot 0 d'une session persistée (graine 38). Lux y pose `Ravenbloom Student`
     * au tour 1 ; la ligne attendue est de passer, donc le verdict diffère — et la session reprise n'a pas bougé.
     */
    public function testAFromSnapshotScenarioResumesAPersistedBoardAndPersistsNothing(): void
    {
        $session = $this->playedSession(0);
        $sessions = $this->countSessions();
        $snapshots = $session->getSnapshots()->count();
        $read = $this->fixture();
        $scenario = new Scenario(
            $read->slug,
            $read->title,
            $read->source,
            ScenarioPosition::fromSnapshot((int) $session->getId(), 0),
            $read->seatUnderTest,
            $read->opponentAnswers,
            [
                $this->line('develop', 'play:p0:ogn-103-298:1:base', $read->lines[0]),
                $this->line('hold', 'pass', $read->lines[1]),
            ],
            $read->expectedProfile,
            $read->decisiveHypothesis,
            $read->reversalCondition,
            new ScenarioVerdict('hold', ScenarioConfidence::Low),
            $read->revisions,
        );

        $outcome = $this->runner()->run($scenario);

        self::assertSame(ScenarioVerdictStatus::Differs, $outcome->verdict);
        self::assertSame('play:p0:ogn-103-298:1:base', $outcome->takenAction);
        self::assertSame($session->getRngSeed(), $outcome->seed, 'a resumed game keeps its seed');
        self::assertSame(TermStatus::Unavailable, $outcome->explanation);
        self::assertSame($sessions, $this->countSessions(), 'no game_sessions row (B1)');
        self::assertSame($snapshots, $session->getSnapshots()->count(), 'the resumed session is left untouched');
    }

    /**
     * Le siège sous test décide par le profil que son `behaviour` résout — celui que le pas lui donne —, et aucune
     * de ses politiques n'accepte un `Boardgame`, un `Player` ni une `Zone` : il ne reçoit que ses vues.
     */
    public function testTheSeatUnderTestIsNeverHandedTheBoard(): void
    {
        [$lux] = $this->importedDecks($this->riftboundGame());
        $resolver = self::getContainer()->get(RiftboundSeatPolicyResolver::class);
        \assert($resolver instanceof RiftboundSeatPolicyResolver);
        $profile = $resolver->resolve($this->fixture()->seatUnderTest->behaviour, $lux, 0, onThePlay: true);

        foreach ((array) $profile as $policy) {
            if (!\is_object($policy)) {
                continue;
            }
            foreach ((new \ReflectionObject($policy))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                foreach ($method->getParameters() as $parameter) {
                    $type = $parameter->getType();
                    self::assertNotContains(
                        $type instanceof \ReflectionNamedType ? $type->getName() : null,
                        [Boardgame::class, Player::class, Zone::class],
                        sprintf('%s::%s()', $policy::class, $method->getName()),
                    );
                }
            }
        }
    }

    /** Le câblage : le coureur passe par la fabrique déclarée, qui refuse tout sauf `test` (3.6). */
    public function testTheMounterGoesThroughTheDeclaredFactory(): void
    {
        $this->importedDecks($this->riftboundGame());
        $container = self::getContainer();
        $inputs = $container->get(DeclaredInputs::class);
        \assert($inputs instanceof DeclaredInputs);
        $resolver = (new \ReflectionProperty($inputs, 'resolver'))->getValue($inputs);
        \assert($resolver instanceof RiftboundSeatPolicyResolver);
        $mounter = new ScenarioPositionMounter(
            self::service($container->get(GameRepository::class), GameRepository::class),
            self::service($container->get(DeckRepository::class), DeckRepository::class),
            self::service($container->get(GameSessionRepository::class), GameSessionRepository::class),
            self::service($container->get(GameSnapshotRepository::class), GameSnapshotRepository::class),
            self::service($container->get(RiftboundGameSetup::class), RiftboundGameSetup::class),
            new DeclaredInputs('prod', $resolver),
            new RiftboundInMemoryStateWriter(),
        );

        $this->expectException(DeclaredInputsOutsideTests::class);
        $mounter->mount($this->fixture());
    }

    private function runner(): ScenarioRunner
    {
        return self::service(self::getContainer()->get(ScenarioRunner::class), ScenarioRunner::class);
    }

    private function fixture(): Scenario
    {
        return (new ScenarioReader())->read(self::FIXTURE);
    }

    private function withVerdict(Scenario $scenario, string $line): Scenario
    {
        return new Scenario(
            $scenario->slug,
            $scenario->title,
            $scenario->source,
            $scenario->position,
            $scenario->seatUnderTest,
            $scenario->opponentAnswers,
            $scenario->lines,
            $scenario->expectedProfile,
            $scenario->decisiveHypothesis,
            $scenario->reversalCondition,
            new ScenarioVerdict($line, ScenarioConfidence::Low),
            $scenario->revisions,
        );
    }

    private function line(string $name, string $action, ScenarioLine $like): ScenarioLine
    {
        return new ScenarioLine($name, [$action], $like->clean, $like->hindered, $like->punitive);
    }

    private function countSessions(): int
    {
        return $this->fixtureEntityManager()->getRepository(GameSession::class)->count([]);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private static function service(mixed $service, string $class): object
    {
        \assert($service instanceof $class);

        return $service;
    }
}
