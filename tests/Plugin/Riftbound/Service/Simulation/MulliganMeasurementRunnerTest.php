<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Simulation;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Domain;
use App\Core\Game\Entity\Game;
use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Action\Draw;
use App\Plugin\Riftbound\Game\Action\PerformMulligan;
use App\Plugin\Riftbound\Game\Action\Recycle;
use App\Plugin\Riftbound\Game\Decision\Mulligan\DeclaredMulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\KeepHandPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\TurnOnePlayability;
use App\Plugin\Riftbound\Game\Decision\Mulligan\UnplayableFirstTurnPolicy;
use App\Plugin\Riftbound\Kpi\RiftboundResourceKpi;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundRecursionProfiler;
use App\Plugin\Riftbound\Service\GameSetup\MulliganViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use App\Plugin\Riftbound\Service\Simulation\MulliganMeasurementRunner;
use PHPUnit\Framework\TestCase;

/**
 * The measurement, held to **deterministic** answers rather than statistical ones.
 *
 * A test that asserts a sampled rate lands near a computed one is a test that fails on somebody
 * else's Tuesday. The decks here are built so the criterion has one answer: every card payable, or
 * none of them. What is then checked is that the machinery reports it — the distribution of m, the
 * per-seat separation, the labels that make a value comparable — not that a random number behaved.
 */
final class MulliganMeasurementRunnerTest extends TestCase
{
    private const MAIN_DECK_SIZE = 39;

    /** Every card costs 1 with no Power, so two Runes always pay and the answer is exactly 1. */
    public function test_a_wholly_playable_deck_holds_a_play_in_every_run(): void
    {
        $measurements = $this->measure($this->keepBoth(), runs: 40, cost: 1);

        foreach ([0, 1] as $seat) {
            self::assertSame(1.0, $measurements[$seat]->keepableSimulated);
            self::assertSame(1.0, $measurements[$seat]->keepableClosedForm, 'the closed form agrees exactly');
        }
    }

    /** Nothing costs less than nine, so no opening hand can play and the answer is exactly 0. */
    public function test_a_wholly_unplayable_deck_never_holds_a_play(): void
    {
        $measurements = $this->measure($this->keepBoth(), runs: 40, cost: 9);

        foreach ([0, 1] as $seat) {
            self::assertSame(0.0, $measurements[$seat]->keepableSimulated);
            self::assertSame(0.0, $measurements[$seat]->keepableClosedForm);
        }
    }

    /** `keep` sets nothing aside, so the distribution has exactly one bucket. */
    public function test_keeping_gives_a_single_bucket_at_zero(): void
    {
        $measurement = $this->measure($this->keepBoth(), runs: 25, cost: 1)[0];

        self::assertSame([0 => 25], $measurement->setAsideDistribution);
        self::assertSame(0.0, $measurement->meanSetAside());
    }

    /**
     * The quantity no KPI can give: **m chosen rather than imposed**. On a deck nothing can play,
     * the policy sets aside its cap every time, so the mean is exactly two.
     */
    public function test_the_distribution_of_m_is_observed_not_imposed(): void
    {
        $policies = [0 => new UnplayableFirstTurnPolicy(), 1 => new UnplayableFirstTurnPolicy()];
        $measurement = $this->measure($policies, runs: 30, cost: 9)[0];

        self::assertSame([2 => 30], $measurement->setAsideDistribution, 'rule 117.1 caps it at two');
        self::assertSame(2.0, $measurement->meanSetAside());
    }

    /** One block per seat, never a mean of the two — each has its own deck and its own policy. */
    public function test_each_seat_is_reported_separately_with_its_own_policy(): void
    {
        $policies = [0 => new KeepHandPolicy(), 1 => new DeclaredMulliganPolicy([1 => [0, 1]])];
        $measurements = $this->measure($policies, runs: 12, cost: 1);

        self::assertSame('keep', $measurements[0]->policyName);
        self::assertSame('declared', $measurements[1]->policyName);
        self::assertSame([0 => 12], $measurements[0]->setAsideDistribution);
        self::assertSame([2 => 12], $measurements[1]->setAsideDistribution);
        self::assertSame(0, $measurements[0]->seatIndex);
        self::assertSame(1, $measurements[1]->seatIndex);
    }

    /** Everything needed to reproduce a simulated value travels with it. */
    public function test_a_measurement_carries_its_policy_its_runs_and_its_seed(): void
    {
        $measurement = $this->measure($this->keepBoth(), runs: 7, cost: 1, seed: 123)[0];

        self::assertSame(7, $measurement->runs);
        self::assertSame(123, $measurement->baseSeed);
        self::assertNotSame('', $measurement->policyName);
        self::assertSame('Test deck 0', $measurement->deckName);
    }

    public function test_the_same_seed_and_policies_measure_identically(): void
    {
        $one = $this->measure($this->keepBoth(), runs: 20, cost: 1, seed: 5)[0];
        $two = $this->measure($this->keepBoth(), runs: 20, cost: 1, seed: 5)[0];

        self::assertEquals($one, $two);
    }

    /**
     * Rule 115 draws turn order per match, so over many runs a seat is on the play about half the
     * time — and the closed form assumes it always is. The share is reported so the gap can be
     * read rather than guessed at.
     */
    public function test_the_share_of_runs_on_the_play_is_reported(): void
    {
        $measurements = $this->measure($this->keepBoth(), runs: 100, cost: 1);

        self::assertSame(
            100,
            $measurements[0]->onThePlayRuns + $measurements[1]->onThePlayRuns,
            'exactly one seat is on the play in each match',
        );
        self::assertGreaterThan(0.0, $measurements[0]->onThePlayShare());
    }

    /**
     * @param array<int, MulliganPolicy> $policies
     *
     * @return array<int, \App\Plugin\Riftbound\Service\Simulation\MulliganMeasurement>
     */
    private function measure(array $policies, int $runs, int $cost, int $seed = 0): array
    {
        $compositions = new RiftboundDeckCompositionBuilder();
        $profiler = new RiftboundRecursionProfiler(new RiftboundCardAstReader(sys_get_temp_dir()));

        $runner = new MulliganMeasurementRunner(
            new RiftboundGameSetup(
                $compositions,
                new MulliganViewFactory(),
                new PerformMulligan(new Draw(), new Recycle()),
                new Draw(),
            ),
            $compositions,
            new MulliganViewFactory(),
            new RiftboundResourceKpi(new Hypergeometric(), $profiler),
            new TurnOnePlayability(),
        );

        return $runner->run($this->buildDeck(0, $cost), $this->buildDeck(1, $cost), $policies, $runs, $seed);
    }

    /** @return array<int, KeepHandPolicy> */
    private function keepBoth(): array
    {
        return [0 => new KeepHandPolicy(), 1 => new KeepHandPolicy()];
    }

    private function buildDeck(int $suffix, int $cost): Deck
    {
        $deck = (new Deck())
            ->setName("Test deck {$suffix}")
            ->setGame((new Game())->setSlug('riftbound'))
        ;

        $this->add($deck, 'main', self::MAIN_DECK_SIZE, "main-{$suffix}", 'fury', $cost);
        $this->add($deck, 'rune', 12, "rune-fury-{$suffix}", 'fury');

        for ($i = 0; $i < 3; $i++) {
            $this->add($deck, 'battlefield', 1, "field-{$suffix}-{$i}");
        }

        $this->add($deck, 'legend', 1, "legend-{$suffix}");
        $this->add($deck, 'champion', 1, "champion-{$suffix}");

        return $deck;
    }

    private function add(
        Deck $deck,
        string $section,
        int $quantity,
        string $originId,
        ?string $domain = null,
        ?int $energy = null,
    ): void {
        $card = (new CardRiftbound())->setName($originId);
        $card->setOriginId($originId);
        $card->setEnergy($energy);
        if ($domain !== null) {
            $card->addDomain((new Domain())->setOriginId($domain)->setName(ucfirst($domain)));
        }

        $deck->addDeckCard(
            (new DeckCard())->setCard($card)->setQuantity($quantity)->setSection($section),
        );
    }
}
