<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

/**
 * The RAM Limits of a deck and whether a card fits them — cyberpunk E4/2.2, rules 3.20.3 to 3.20.5.2.
 *
 * A pure service: it receives RAM values ({@see CyberpunkRam}, built by the caller from the corpus or the database)
 * and returns values. It does not count the Legends: three is rule 7.3, checked by the legality (E4/3.1), and a deck
 * being built may have fewer — zero Legends is the default limit of 0 in all four colors (3.20.4).
 *
 * - 3.20.3 — « *A deck's 3 Legends provide your deck's "RAM Limits."* »
 * - 3.20.4 — 0 in all colors by default.
 * - 3.20.5 / 3.20.5.1 — each Legend adds its RAM value; the limit in a color is the sum of the Legends' RAM in it. A
 *   Legend that prints no RAM (`null`; two in the corpus, David Martinez and Rebecca) adds nothing.
 * - 3.20.5.2 — a card may be included when its RAM is less than or equal to the limit of its color. A card that
 *   prints no RAM (one in the corpus, Guts) is said {@see CyberpunkRamFit::NoRam}, which is refused (ADR 0571).
 */
final readonly class CyberpunkRamLimits
{
    public const string RULE_DEFAULT = '3.20.4';
    public const string RULE_SUM = '3.20.5.1';
    public const string RULE_FIT = '3.20.5.2';

    /**
     * @param iterable<?CyberpunkRam> $legends the RAM of each Legend of the deck, `null` for a Legend without RAM
     */
    public function limits(iterable $legends): CyberpunkDeckRamLimits
    {
        $limits = array_fill_keys(array_column(CyberpunkColor::cases(), 'value'), 0);
        foreach ($legends as $ram) {
            if (null !== $ram) {
                $limits[$ram->color->value] += $ram->amount;
            }
        }

        return new CyberpunkDeckRamLimits($limits);
    }

    /**
     * Whether a card of this color and RAM (`null` when it prints none) fits the deck's limits.
     */
    public function check(CyberpunkDeckRamLimits $limits, CyberpunkColor $color, ?int $ram): CyberpunkRamVerdict
    {
        $limit = $limits->of($color);
        $fit = match (true) {
            null === $ram => CyberpunkRamFit::NoRam,
            $ram <= $limit => CyberpunkRamFit::Within,
            default => CyberpunkRamFit::Over,
        };

        return new CyberpunkRamVerdict($fit, $color, $ram, $limit);
    }
}
