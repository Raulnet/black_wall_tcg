<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Core\Math\Hypergeometric;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurnModel;

/**
 * The chances to draw given cards of ONE deck list (cyberpunk E18/2.3, `document/playbook/README.md#calcul-main`),
 * exact: the hands that hold them are counted, never listed.
 *
 * A Legend is not drawn (rules 4.3 and 4.4): it is not of the copies given here, and no draw ever brings it.
 */
final readonly class DeckDraws
{
    /** A chance is written to the millionth, a weight and a value to the hundredth. */
    public const int CHANCE = 6;
    public const int VALUE = 2;

    private int $size;

    /**
     * @param array<string, int> $copies the main deck, by card, in byte order (`hands.cards`)
     *
     * @throws \InvalidArgumentException it has fewer cards than an opening hand
     */
    public function __construct(
        public array $copies,
        private Hypergeometric $hypergeometric = new Hypergeometric(),
    ) {
        $this->size = array_sum($copies);
        if ($this->size < CyberpunkTurnModel::OPENING_HAND) {
            throw new \InvalidArgumentException(\sprintf(
                'Un main deck de %d cartes ne donne pas une main de %d.',
                $this->size,
                CyberpunkTurnModel::OPENING_HAND,
            ));
        }
    }

    /** @param list<string> $cards the chance that an opening hand holds one copy of each at least, not rounded */
    public function opening(array $cards): float
    {
        return $this->holding($cards, $this->size, CyberpunkTurnModel::OPENING_HAND);
    }

    /**
     * @param list<string> $cards none of which is in the hand
     * @param int          $turn  of this seat: it has drawn that many cards of the deck its hand leaves (rule 8.6.4)
     *
     * @return float the chance to have drawn one copy of each at least, not rounded; 0 with fewer draws than cards
     */
    public function by(array $cards, int $turn): float
    {
        $left = $this->size - CyberpunkTurnModel::OPENING_HAND;

        return $this->holding($cards, $left, min($left, CyberpunkTurnModel::DRAW_PER_TURN * $turn));
    }

    /**
     * What `hands.functional` holds at a position.
     *
     * @param array<string, mixed>|null $plan    the first of the generalist ones, `null` when none is written
     * @param list<string>              $legends of the list: they are on the board from the start
     *
     * @return array{pool: list<string>, chance: int|float}|null
     */
    public function functional(?array $plan, array $legends): ?array
    {
        if (null === $plan) {
            return null;
        }
        $pool = $plan['steps'][0]['pool'];

        return [
            'pool' => $pool,
            'chance' => self::written($this->opening(array_values(array_diff($pool, $legends))), self::CHANCE),
        ];
    }

    /** A number as JSON reads it back: a whole one has no decimal part. */
    public static function written(float|int $number, int $decimals): int|float
    {
        $rounded = round($number, $decimals);

        return $rounded === floor($rounded) ? (int) $rounded : $rounded;
    }

    /**
     * Card after card, the ways to take one copy of each at least, by how many cards that takes; the rest of the draw
     * is any other card. No subtraction: a chance that is nil is 0, not a rounding error.
     *
     * @param list<string> $cards
     */
    private function holding(array $cards, int $population, int $drawn): float
    {
        $ways = [0 => 1.0];
        $others = $population;
        foreach (array_unique($cards) as $card) {
            $copies = $this->copies[$card] ?? 0;
            $others -= $copies;
            $next = [];
            foreach ($ways as $taken => $count) {
                for ($more = 1; $more <= min($copies, $drawn - $taken); ++$more) {
                    $next[$taken + $more] = ($next[$taken + $more] ?? 0.0)
                        + $count * $this->hypergeometric->binomial($copies, $more);
                }
            }
            $ways = $next;
        }
        $held = 0.0;
        foreach ($ways as $taken => $count) {
            $held += $count * $this->hypergeometric->binomial($others, $drawn - $taken);
        }

        return $held / $this->hypergeometric->binomial($population, $drawn);
    }
}
