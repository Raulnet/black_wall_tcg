<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurn;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurnModel;

/**
 * P(a card can be sold on EVERY turn 1 to T) — cyberpunk E5/2.4, exact, on the sequence of draws.
 *
 * One "Sell for Turn" per turn (8.11.1, ADR 0580) sells a card of the hand that prints a Sell Tag (3.12.1), and a
 * sold card leaves the hand (11.12.1.1). Selling on each of the turns 1 to T is therefore possible exactly when, at
 * every turn t ≤ T, the Sell Tag cards among the cards seen so far ({@see CyberpunkTurn::$cardsSeen}, 6 + t) number
 * at least the sales made so far ({@see CyberpunkTurn::$eddies}, t): a card seen early can wait in the hand, a turn
 * short of one cannot be made up.
 *
 * The events of two turns are not independent — they read the same draws —, so no product of per-turn probabilities
 * is taken. The walk is a Markov chain on the number of Sell Tag cards seen: the opening hand's law is the
 * hypergeometric one ({@see Hypergeometric::exactly()}), each further draw takes one card of the rest without
 * replacement, and at the end of each turn the states below the sales made are dropped. What remains is the answer
 * for that turn. The kept opening hand is the first one: no mulligan policy is assumed.
 */
final readonly class CyberpunkSellCurve
{
    public function __construct(private Hypergeometric $hypergeometric = new Hypergeometric())
    {
    }

    /**
     * @param int                $population the main deck's size
     * @param int                $wanted     its Sell Tag copies
     * @param list<CyberpunkTurn> $turns      the turns of one seat, turn 1 first
     *
     * @return list<float> for each turn T of `$turns`, P(selling on every turn 1 to T), unrounded
     */
    public function onCurve(int $population, int $wanted, array $turns): array
    {
        $seen = min(CyberpunkTurnModel::OPENING_HAND, $population);
        $states = [];
        for ($hits = 0; $hits <= min($wanted, $seen); ++$hits) {
            $states[$hits] = $this->hypergeometric->exactly($population, $wanted, $seen, $hits);
        }
        $curve = [];
        foreach ($turns as $turn) {
            for (; $seen < min($turn->cardsSeen, $population); ++$seen) {
                $states = self::draw($states, $population - $seen, $wanted);
            }
            $states = array_filter($states, static fn (int $hits): bool => $hits >= $turn->eddies, \ARRAY_FILTER_USE_KEY);
            $curve[] = array_sum($states);
        }

        return $curve;
    }

    /**
     * One more card drawn from the `$remaining` cards of the deck.
     *
     * @param array<int, float> $states Sell Tag cards seen => probability
     *
     * @return array<int, float>
     */
    private static function draw(array $states, int $remaining, int $wanted): array
    {
        $next = [];
        foreach ($states as $hits => $probability) {
            $left = $wanted - $hits;
            if ($left > 0) {
                $next[$hits + 1] = ($next[$hits + 1] ?? 0.0) + $probability * $left / $remaining;
            }
            if ($remaining > $left) {
                $next[$hits] = ($next[$hits] ?? 0.0) + $probability * ($remaining - $left) / $remaining;
            }
        }

        return $next;
    }
}
