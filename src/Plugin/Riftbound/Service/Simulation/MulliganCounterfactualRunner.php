<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Simulation;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Game\Action\PerformMulligan;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Mulligan\DeclaredMulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganDecision;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicy;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\GameSetup\MulliganViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;

/**
 * Replays every mulligan a hand allowed, on the same shuffled deck, and reports how far the policy
 * fell short of the best of them.
 *
 * **The branches are not "0, 1 or 2 cards".** Setting one card aside means choosing *which*, and
 * two means choosing *which two*: on a hand of four that is 1 + 4 + 6 = **eleven** distinct
 * decisions. The oracle is the best of the eleven, judged after the fact.
 *
 * **One setup per run, eleven restores.** The shared state is serialised once and each branch
 * starts from that payload, which is what makes the comparison paired — every branch reads the
 * same deck, so the difference between them is the decision alone. It also means the branches are
 * nearly free next to the setup, and it exercises `Boardgame::fromArray()` on every single run:
 * a snapshot that could not be resumed would show up here immediately.
 *
 * **Restoring also resets the RNG counters**, so 416.5's random recycle order is identical for
 * every branch that recycles two cards. Without the per-operation streams this could not work at
 * all — a single counter would leave each branch at a different point in one shared sequence, and
 * the branches would differ for bookkeeping reasons rather than because of the decision.
 *
 * The criterion extends task 6's over the analysis window: a seat "has a play by turn T" when its
 * post-mulligan hand plus the **top T cards** of its deck hold a card payable with the runes turn T
 * would have channelled. Peeling is a projection, not a Channel — nothing moves, no phase begins.
 * That window is where the cards sent to the bottom start costing something, which is the one
 * price the closed form never charges.
 */
final class MulliganCounterfactualRunner
{
    private const SEATS = [0, 1];

    /** Rule 315.3.b; rule 485.7 adds one on the draw. */
    private const RUNES_PER_TURN = 2;
    private const EXTRA_RUNE_ON_THE_DRAW = 1;

    public function __construct(
        private readonly RiftboundGameSetup $setup,
        private readonly RiftboundDeckCompositionBuilder $compositions,
        private readonly MulliganViewFactory $views,
        private readonly PerformMulligan $mulligan,
        private readonly ProjectedPlayability $projection,
    ) {
    }

    /**
     * @param array<int, MulliganPolicy> $policies
     * @param list<int>                  $turns    the analysis window, bounded by the caller
     *
     * @return list<MulliganCounterfactual>
     */
    public function run(
        Deck $deckOne,
        Deck $deckTwo,
        array $policies,
        int $runs,
        int $baseSeed,
        array $turns = [1, 2, 3, 4, 5, 6],
    ): array {
        $decks = [$deckOne, $deckTwo];
        $compositions = [0 => $this->compositions->build($deckOne), 1 => $this->compositions->build($deckTwo)];

        $tally = new CounterfactualTally(self::SEATS, $turns);

        for ($i = 0; $i < $runs; $i++) {
            // Stops at 116 on purpose: the shared state every branch forks from must be the one
            // before anybody decided anything.
            $result = $this->setup->setUp(sprintf('oracle-%d', $i), $baseSeed + $i, $deckOne, $deckTwo);
            $payload = json_decode(json_encode($result->game, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

            foreach (self::SEATS as $seat) {
                $this->scoreOneSeat($payload, $seat, $compositions[$seat], $policies[$seat], $result->firstPlayerIndex, $turns, $tally);
            }
        }

        return $tally->measurements($decks, $policies, $baseSeed, $turns);
    }

    /**
     * @param array<string, mixed> $payload
     * @param list<int>            $turns
     */
    private function scoreOneSeat(
        array $payload,
        int $seat,
        RiftboundDeckComposition $composition,
        MulliganPolicy $policy,
        int $firstPlayerIndex,
        array $turns,
        CounterfactualTally $tally,
    ): void {
        $onThePlay = $seat === $firstPlayerIndex;

        $view = $this->views->build(Boardgame::fromArray($payload), $seat, $composition, $firstPlayerIndex);
        $chosen = $policy->decide($view)->handIndices;
        sort($chosen);

        $best = [];
        $policyResult = [];
        foreach ($this->branches($view->handSize()) as $branch) {
            $held = $this->holdsByTurn($payload, $seat, $composition, $branch, $turns, $onThePlay);

            foreach ($turns as $turn) {
                $best[$turn] = ($best[$turn] ?? false) || $held[$turn];
            }

            if ($branch === $chosen) {
                $policyResult = $held;
            }
        }

        $tally->record($seat, $onThePlay, $turns, $policyResult, $best);
    }

    /**
     * Every mulligan rule 117.1 allows on a hand of this size: none, any one card, any two.
     *
     * @return list<list<int>>
     */
    private function branches(int $handSize): array
    {
        /** @var list<list<int>> $branches */
        $branches = [[]];
        for ($a = 0; $a < $handSize; $a++) {
            $branches[] = [$a];
            for ($b = $a + 1; $b < $handSize; $b++) {
                $branches[] = [$a, $b];
            }
        }

        return $branches;
    }

    /**
     * One branch, from the shared payload: restore, apply that mulligan, then read the window.
     *
     * @param array<string, mixed> $payload
     * @param list<int>            $branch
     * @param list<int>            $turns
     *
     * @return array<int, bool>
     */
    private function holdsByTurn(
        array $payload,
        int $seat,
        RiftboundDeckComposition $composition,
        array $branch,
        array $turns,
        bool $onThePlay,
    ): array {
        $game = Boardgame::fromArray($payload);
        $this->mulligan->apply($game, $seat, new MulliganDecision((new DeclaredMulliganPolicy($branch))->name(), $branch));

        $held = [];
        foreach ($turns as $turn) {
            $held[$turn] = $this->projection->holdsAPlayBy(
                $game,
                $seat,
                $composition,
                $turn,
                self::RUNES_PER_TURN * $turn + ($onThePlay ? 0 : self::EXTRA_RUNE_ON_THE_DRAW),
            );
        }

        return $held;
    }
}
