<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Simulation;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Domain;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Action\Draw;
use App\Plugin\Riftbound\Game\Action\PerformMulligan;
use App\Plugin\Riftbound\Game\Action\Recycle;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Decision\Mulligan\KeepHandPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\TurnOnePlayability;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\GameSetup\MulliganViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use App\Plugin\Riftbound\Service\Simulation\MulliganCounterfactual;
use App\Plugin\Riftbound\Service\Simulation\MulliganCounterfactualRunner;
use App\Plugin\Riftbound\Service\Simulation\ProjectedPlayability;
use PHPUnit\Framework\TestCase;

/**
 * The counterfactual, and above all **the proof that it can report something other than zero**.
 *
 * On the corpus it reports a cost of exactly 0.0000, which is a finding rather than a bug — but a
 * machine that always answers zero and a machine that correctly answers zero look identical from
 * the outside. So one case here is built for the gap to be real, and the assertion is that it is.
 */
final class MulliganCounterfactualRunnerTest extends TestCase
{
    private const MAIN_DECK_SIZE = 39;

    /** Every card is playable, so no choice can do better than any other. */
    public function test_a_deck_the_mulligan_cannot_improve_costs_nothing(): void
    {
        foreach ($this->replay($this->keepBoth(), runs: 20, cheapCopies: self::MAIN_DECK_SIZE) as $result) {
            self::assertSame(1.0, $result->policyHolds[1], $result->side());
            self::assertSame(1.0, $result->oracleHolds[1]);
            self::assertSame(0.0, $result->costOfNotKnowing()[1]);
        }
    }

    /** Nothing is playable, so no choice can find anything: zero for the opposite reason. */
    public function test_a_deck_no_mulligan_can_save_costs_nothing_either(): void
    {
        foreach ($this->replay($this->keepBoth(), runs: 20, cheapCopies: 0) as $result) {
            self::assertSame(0.0, $result->policyHolds[1], $result->side());
            self::assertSame(0.0, $result->oracleHolds[1]);
            self::assertSame(0.0, $result->costOfNotKnowing()[1]);
        }
    }

    /**
     * **The discriminating case.** Six playable cards in thirty-nine: an opening hand often misses
     * them, and a redraw sometimes finds one. `keep` never redraws, so the ceiling must beat it.
     *
     * The assertion is `> 0` and not a rate, and it is not a loose test: over 300 runs the chance
     * that no hand at all was improvable is far below anything that could flake. What is being
     * checked is that the enumeration reaches branches the policy did not take — a machine that
     * always answered zero would fail here.
     */
    public function test_a_policy_that_never_redraws_falls_short_of_the_ceiling(): void
    {
        $improvable = 0.0;
        foreach ($this->replay($this->keepBoth(), runs: 300, cheapCopies: 6) as $result) {
            self::assertGreaterThanOrEqual(
                $result->policyHolds[1],
                $result->oracleHolds[1],
                'the ceiling considers the policy own branch, so it can never be lower',
            );
            $improvable += $result->costOfNotKnowing()[1];
        }

        self::assertGreaterThan(0.0, $improvable, 'no branch ever beat "keep", which cannot be right');
    }

    /** The ceiling includes the policy's own branch, so the gap is never negative — on any turn. */
    public function test_the_ceiling_is_never_below_the_policy(): void
    {
        foreach ($this->replay($this->keepBoth(), runs: 60, cheapCopies: 6) as $result) {
            foreach ($result->costOfNotKnowing() as $turn => $cost) {
                self::assertGreaterThanOrEqual(0.0, $cost, sprintf('turn %d, %s', $turn, $result->side()));
            }
        }
    }

    /** Eleven branches on a hand of four: keep, any one of four, any two of six. */
    public function test_every_mulligan_the_rule_allows_is_replayed(): void
    {
        foreach ($this->replay($this->keepBoth(), runs: 5, cheapCopies: 6) as $result) {
            self::assertSame(11, $result->branchesPerRun);
        }
    }

    /** Split by side, like every other measurement — 485.7 makes them two different problems. */
    public function test_each_seat_is_reported_on_both_sides(): void
    {
        $results = $this->replay($this->keepBoth(), runs: 40, cheapCopies: 6);

        self::assertCount(4, $results);
        foreach ([0, 1] as $seat) {
            $forSeat = array_filter($results, static fn ($r): bool => $r->seatIndex === $seat);
            self::assertSame(40, array_sum(array_map(static fn ($r): int => $r->runs, $forSeat)));
        }
    }

    /** Paired on the deck: the same seeds replay to the same numbers, branches included. */
    public function test_the_same_seed_replays_identically(): void
    {
        self::assertEquals(
            $this->replay($this->keepBoth(), runs: 25, cheapCopies: 6, seed: 11),
            $this->replay($this->keepBoth(), runs: 25, cheapCopies: 6, seed: 11),
        );
    }

    /**
     * @param array<int, MulliganPolicy> $policies
     *
     * @return list<MulliganCounterfactual>
     */
    private function replay(array $policies, int $runs, int $cheapCopies, int $seed = 0): array
    {
        $compositions = new RiftboundDeckCompositionBuilder();
        $runner = new MulliganCounterfactualRunner(
            new RiftboundGameSetup(
                $compositions,
                new MulliganViewFactory(),
                new PerformMulligan(new Draw(), new Recycle(new ZoneTransfer())),
                new Draw(),
            ),
            $compositions,
            new MulliganViewFactory(),
            new PerformMulligan(new Draw(), new Recycle(new ZoneTransfer())),
            new ProjectedPlayability(new TurnOnePlayability()),
        );

        return $runner->run(
            $this->buildDeck(0, $cheapCopies),
            $this->buildDeck(1, $cheapCopies),
            $policies,
            $runs,
            $seed,
            [1, 2],
        );
    }

    /** @return array<int, KeepHandPolicy> */
    private function keepBoth(): array
    {
        return [0 => new KeepHandPolicy(), 1 => new KeepHandPolicy()];
    }

    /** `$cheapCopies` cost 1 and are playable on turn 1; the rest cost 9 and never are. */
    private function buildDeck(int $suffix, int $cheapCopies): Deck
    {
        $deck = (new Deck())
            ->setName("Test deck {$suffix}")
            ->setGame((new Game())->setSlug('riftbound'))
        ;

        if ($cheapCopies > 0) {
            $this->add($deck, 'main', $cheapCopies, "cheap-{$suffix}", 'fury', 1);
        }
        if ($cheapCopies < self::MAIN_DECK_SIZE) {
            $this->add($deck, 'main', self::MAIN_DECK_SIZE - $cheapCopies, "dear-{$suffix}", 'fury', 9);
        }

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
