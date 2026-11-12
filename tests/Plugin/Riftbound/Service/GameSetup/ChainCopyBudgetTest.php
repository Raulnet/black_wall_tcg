<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Chain\Gate;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepResult;
use App\Plugin\Riftbound\Game\Decision\Evaluation\StateEvaluator;
use App\Plugin\Riftbound\Game\Decision\MainPhase\ChainMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use App\Plugin\Riftbound\Scenario\ScenarioPositionMounter;
use App\Plugin\Riftbound\Scenario\ScenarioReader;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\GameSetup\ChainArrivals;
use App\Plugin\Riftbound\Service\GameSetup\ChainBuild;
use App\Plugin\Riftbound\Service\GameSetup\ChainGates;
use App\Plugin\Riftbound\Service\GameSetup\ChainMainPhaseArbiter;
use App\Plugin\Riftbound\Service\GameSetup\ChainViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\CopyBudget;
use App\Plugin\Riftbound\Service\GameSetup\MainPhaseViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\PlayGameContextFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Plugin\Riftbound\Service\Playbook\PlayStore;
use App\Repository\SessionDecisionRepository;
use Psr\Log\AbstractLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Le budget de copies d'une décision, sur la position « porte 2 explosive »** (task E3/3.5.1, ADR 0174).
 *
 * La fixture `Fixtures/Scenarios/chain-gate-two-explosive.json` (Scenario v2 `from_state`, schéma 1.108) est le rang
 * 482 de la graine 1 d'une mesure `deck_plan` contre `deck_plan` Azir / Viktor : tour 18, Main Phase d'Azir, 0 point
 * contre 7, aucun champ contrôlé, Viktor avec quatre unités et huit cartes — la position de la 3.7 (graine 1, tour 18,
 * 0 contre 7, le pas de 8 h 54). Les deux listes (Utrecht Rq 1 Azir, Rq 2 Viktor) sont posées sur ses sièges, comme le
 * contexte de jeu l'exige (`ScenarioPositionMounter` monte sans liste). Sa variante « Viktor à 6 points » garde un arbre
 * adverse non vide sous le but restreint : c'est là que le budget s'atteint.
 *
 * `CHAIN_BUDGET_DUMP=1` imprime ce que la fiche publie : copies jouées, états reconnus, temps d'un `build()`. Le temps
 * est pris par le TEST ; l'arbitre ne lit pas l'heure (`RiftboundTimeDeclarationTest`).
 */
final class ChainCopyBudgetTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const FIXTURE = __DIR__ . '/../../Fixtures/Scenarios/chain-gate-two-explosive.json';

    private const CHAIN = 'chain:uniform';

    /** Un budget réduit, pour atteindre le budget sans jouer des centaines de copies dans `make test`. */
    private const SMALL = 3;

    /**
     * Le budget de la décision (`CopyBudget::PER_DECISION`) : `build()` finit, et dit s'il l'a atteint — la porte qui
     * l'a atteint porte la raison et son compte ; sinon aucune porte ne la porte.
     */
    public function testTheExplosivePositionIsBuiltUnderItsBudget(): void
    {
        [$session, $snapshot] = $this->position();

        $built = $this->timed('budget de la décision', fn (): ChainBuild => $this->factory()->counted(
            $session,
            $snapshot,
            0,
            $this->offer($snapshot),
            SeatWeights::uniform(),
            $snapshot->getSequence(),
        ));

        $copies = $built->copies;
        self::assertLessThanOrEqual($copies->copies, $copies->toArray()['search']);
        $reasons = $this->reasons($built);
        if (null === $copies->exhaustedAt()) {
            self::assertNotContains(SweepResult::REASON_SEARCH_BUDGET_EXHAUSTED, $reasons);
        } else {
            self::assertContains(SweepResult::REASON_SEARCH_BUDGET_EXHAUSTED, $reasons);
        }
        self::assertFalse($built->view->gates->first(Gate::LossToPrevent)->silent, 'la porte 2 parle');
    }

    /**
     * La même position, Viktor à 6 points : un Conquer lui gagnerait encore un point (pas le dernier), donc les deux
     * champs peuvent scorer et son arbre n'est pas vide — c'est là que la déduplication et le budget travaillent.
     */
    public function testTheSixPointsVariantIsBuiltUnderItsBudget(): void
    {
        [$session, $snapshot] = $this->position(self::sixPoints(...));

        $built = $this->timed('Viktor à 6 points', fn (): ChainBuild => $this->factory()->counted(
            $session,
            $snapshot,
            0,
            $this->offer($snapshot),
            SeatWeights::uniform(),
            $snapshot->getSequence(),
        ));

        self::assertGreaterThan(1, $built->copies->toArray()['search'], 'son arbre n\'est pas vide');
        self::assertFalse($built->view->gates->first(Gate::LossToPrevent)->found(), 'aucun Conquer ne gagne la partie');
    }

    /** @param array<string, mixed> $state */
    private static function sixPoints(array &$state): void
    {
        $state['players'][1]['points'] = 6;
    }

    /**
     * Un budget réduit, à la porte 2 : elle dit `search_budget_exhausted` avec son compte, la décision est prise, la
     * trace porte `detail.copies.exhausted_at`, et le journal du serveur reçoit UNE ligne `warning` (ADR 0174 point 4).
     */
    public function testAnExhaustedBudgetIsSaidByTheGateAndNotedInTheJournal(): void
    {
        [$session, $snapshot] = $this->position(self::sixPoints(...));
        $logger = new class () extends AbstractLogger {
            /** @var list<array{string, string, array<mixed>}> */
            public array $records = [];

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $this->records[] = [(string) $level, (string) $message, $context];
            }
        };
        $arbiter = new ChainMainPhaseArbiter(
            $this->factory(self::SMALL),
            $logger,
            $this->service(SessionDecisionRepository::class),
        );
        $profile = $this->service(RiftboundSeatPolicyResolver::class)
            ->resolve(self::CHAIN, $session->getSeat(0)?->getDeck(), 0, true, 1);
        self::assertInstanceOf(ChainMainPhasePolicy::class, $profile->mainPhase);
        self::assertNotNull($profile->chain);

        $turn = $arbiter->decide($session, $snapshot, $this->offer($snapshot), $profile->mainPhase, $profile->chain);

        self::assertContains($turn->decidedBy, [self::CHAIN, 'chain_fallback:uniform'], 'la décision est prise');
        $copies = $turn->detail['copies'];
        if ('1' === getenv('CHAIN_BUDGET_DUMP')) {
            fwrite(\STDERR, sprintf(
                "\n[budget réduit] %s\n  copies : %s\n  journal : %s\n",
                json_encode($this->gateIn($turn->detail['chain'], Gate::LossToPrevent), \JSON_THROW_ON_ERROR),
                json_encode($copies, \JSON_THROW_ON_ERROR),
                json_encode($logger->records, \JSON_THROW_ON_ERROR),
            ));
        }
        self::assertSame(Gate::LossToPrevent->value, $copies['exhausted_at']);
        self::assertSame(self::SMALL, $copies['budget']);
        $gate = $this->gateIn($turn->detail['chain'], Gate::LossToPrevent);
        self::assertSame('not_found', $gate['result']['outcome']);
        self::assertSame(SweepResult::REASON_SEARCH_BUDGET_EXHAUSTED, $gate['result']['reason']);
        self::assertSame($copies['played'], $gate['result']['copies_played']);
        self::assertCount(1, $logger->records);
        [$level, $message, $context] = $logger->records[0];
        self::assertSame('warning', $level);
        self::assertSame(ChainMainPhaseArbiter::BUDGET_REACHED, $message);
        self::assertSame(
            ['rank' => $snapshot->getSequence(), 'seat' => 0, 'gate' => 'loss_to_prevent', 'budget' => self::SMALL],
            array_intersect_key($context, ['rank' => 1, 'seat' => 1, 'gate' => 1, 'budget' => 1]),
        );
        self::assertSame($copies['played'], $context['copies_played']);
        self::assertArrayHasKey('session', $context);
    }

    /** Sans budget atteint, la trace ne porte ni la raison ni le compte, et le journal ne reçoit rien. */
    public function testWithoutReachingTheBudgetNothingIsSaid(): void
    {
        [$session, $snapshot] = $this->position(static function (array &$state): void {
            $state['players'][1]['points'] = 2;
        });
        $logger = new class () extends AbstractLogger {
            public int $lines = 0;

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                ++$this->lines;
            }
        };
        $profile = $this->service(RiftboundSeatPolicyResolver::class)
            ->resolve(self::CHAIN, $session->getSeat(0)?->getDeck(), 0, true, 1);
        self::assertInstanceOf(ChainMainPhasePolicy::class, $profile->mainPhase);
        self::assertNotNull($profile->chain);

        $journal = $this->service(SessionDecisionRepository::class);
        $turn = (new ChainMainPhaseArbiter($this->factory(), $logger, $journal))
            ->decide($session, $snapshot, $this->offer($snapshot), $profile->mainPhase, $profile->chain);

        self::assertNull($turn->detail['copies']['exhausted_at']);
        $trace = json_encode($turn->detail['chain'], \JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString(SweepResult::REASON_SEARCH_BUDGET_EXHAUSTED, $trace);
        self::assertStringNotContainsString('copies_played', $trace);
        self::assertSame(0, $logger->lines);
    }

    /**
     * @param array<string, mixed> $chain `detail.chain`
     *
     * @return array<string, mixed>
     */
    private function gateIn(array $chain, Gate $gate): array
    {
        foreach ($chain['gates'] as $result) {
            if ($result['gate'] === $gate->value) {
                return $result;
            }
        }
        self::fail(sprintf('No %s gate in the trace.', $gate->value));
    }

    /** @return list<string> les raisons des portes de balayage qui ont parlé */
    private function reasons(ChainBuild $built): array
    {
        $reasons = [];
        foreach ([Gate::ForcedWin, Gate::LossToPrevent] as $gate) {
            $result = $built->view->gates->first($gate)->result;
            if ($result instanceof SweepResult && null !== $result->reason) {
                $reasons[] = $result->reason;
            }
        }

        return $reasons;
    }

    /** La factory du conteneur, son budget seul changé. */
    private function factory(int $copies = CopyBudget::PER_DECISION): ChainViewFactory
    {
        return new ChainViewFactory(
            $this->service(PlayGameContextFactory::class),
            $this->service(StateEvaluator::class),
            $this->service(ChainArrivals::class),
            $this->service(ChainGates::class),
            $this->service(RiftboundSeatOffer::class),
            $this->service(PlayStore::class),
            new RiftboundDeckListParser(),
            $copies,
        );
    }

    /**
     * @param \Closure(): ChainBuild $build
     */
    private function timed(string $label, \Closure $build): ChainBuild
    {
        $started = hrtime(true);
        $built = $build();
        $elapsed = (hrtime(true) - $started) / 1e6;
        if ('1' === getenv('CHAIN_BUDGET_DUMP')) {
            $copies = $built->copies->toArray();
            fwrite(\STDERR, sprintf(
                "\n[budget] %s : %.0f ms, %d copies (%d recherche, %d arrivées), %d états reconnus, budget %d, "
                . "atteint par %s, %d options\n",
                $label,
                $elapsed,
                $copies['played'],
                $copies['search'],
                $copies['arrivals'],
                $copies['known_states'],
                $copies['budget'],
                $copies['exhausted_at'] ?? 'aucune porte',
                \count($built->view->options),
            ));
            foreach ([Gate::ForcedWin, Gate::LossToPrevent] as $gate) {
                fwrite(\STDERR, sprintf(
                    "  %s : %s\n",
                    $gate->value,
                    json_encode($built->view->gates->first($gate)->toArray()['result'], \JSON_THROW_ON_ERROR),
                ));
            }
        }

        return $built;
    }

    private function offer(GameSnapshot $snapshot): MainPhaseView
    {
        $board = Boardgame::fromArray($snapshot->getState());
        $offers = $this->service(RiftboundSeatOffer::class);

        return $this->service(MainPhaseViewFactory::class)
            ->build(0, $offers->legalActions($offers->of($board, 0)), $board);
    }

    /**
     * La position gelée, montée sans liste (`from_state`), éventuellement retouchée ; les listes Azir / Viktor posées
     * sur ses sièges.
     *
     * @param (callable(array<string, mixed>&): void)|null $variant
     *
     * @return array{GameSession, GameSnapshot}
     */
    private function position(?callable $variant = null): array
    {
        [$azir, $viktor] = $this->importedDecks($this->riftboundGame(), ['utrecht_rq_1_azir', 'utrecht_rq_2_viktor']);
        $payload = json_decode((string) file_get_contents(self::FIXTURE), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($payload));
        if (null !== $variant) {
            $variant($payload['position']['from_state']['state']);
        }
        $path = sys_get_temp_dir() . '/chain-budget-' . bin2hex(random_bytes(4));
        mkdir($path);
        $file = $path . '/chain-gate-two-explosive.json';
        file_put_contents($file, json_encode($payload, \JSON_THROW_ON_ERROR));
        try {
            $scenario = (new ScenarioReader())->read($file);
        } finally {
            unlink($file);
            rmdir($path);
        }
        $session = $this->service(ScenarioPositionMounter::class)->mount($scenario)->session;
        $session->getSeat(0)?->setDeck($azir);
        $session->getSeat(1)?->setDeck($viktor);
        $snapshot = $session->getSnapshots()->last();
        self::assertInstanceOf(GameSnapshot::class, $snapshot);

        return [$session, $snapshot];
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
}
