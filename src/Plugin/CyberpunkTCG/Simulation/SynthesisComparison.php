<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboDefinition;

/**
 * Two syntheses side by side (cyberpunk E14/4.1, `document/engine/synthesis.md#cote-a-cote`): every count of either
 * under its path ({@see SynthesisRows}), as the pair of what each one counted. Counts, never a rate nor a difference:
 * two campaigns rarely play as many games, and what divides a count is on another path of the same answer.
 *
 * A row only one of them has counts zero in the other. A PART only one of them counted does not: it is left out and
 * named in `notCompared`. The exact hands are always left out: they are nine tenths of a synthesis, almost all in one
 * campaign only.
 *
 * <a id="combos"></a>
 * **The combos are never among the counts**: their rows are megabytes, and one that is not written is not a zero. They are
 * read one position at a time ({@see CampaignCombos}), from each campaign; here, `notCompared` names them when only one of
 * the two counted them, when their values are not in the same points, or when they
 * are combos in one and chains in the other.
 */
final class SynthesisComparison
{
    private const array BY_POSITION = ['actions', 'measures', 'openingHand'];

    /** Beside the positions; `values` is not written when it is not asked. */
    private const array BY_OPPONENT = ['variants', 'values'];

    /** Under `search`, a part per seat: only one of the two campaigns may have searched for it. */
    private const string BY_SEAT = 'search.';

    /**
     * @param array<string, mixed> $one
     * @param array<string, mixed> $other
     *
     * @return array{counts: array<string, array{int, int}>, notCompared: list<string>}
     */
    public static function of(array $one, array $other): array
    {
        $parts = [self::parts($one), self::parts($other)];
        $shared = array_values(array_intersect(...$parts));
        $counts = [];
        foreach ([$one, $other] as $rank => $synthesis) {
            foreach (SynthesisRows::counts(self::reduced($synthesis, $shared)) as $path => $count) {
                $counts[$path] ??= [0, 0];
                $counts[$path][$rank] = $count;
            }
        }

        return [
            'counts' => $counts,
            'notCompared' => [
                ...array_values(array_diff(array_unique(array_merge(...$parts)), $shared)),
                ...(\in_array('openingHand', $shared, true) ? ['openingHand.hands'] : []),
                ...(self::scale($one) === self::scale($other) ? [] : [SynthesisCombos::PART]),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $synthesis
     *
     * @return array{ComboDefinition, array<string, int>}|null what its combos are and their scale, `null` when it did not
     *                                                         count them
     */
    private static function scale(array $synthesis): ?array
    {
        $combos = $synthesis['opponents'][0]['first']['combos'] ?? null;
        if (null === $combos) {
            return null;
        }
        ksort($combos['points']);

        return [ComboDefinition::ofFormat($synthesis['format']), $combos['points']];
    }

    /**
     * What a synthesis counted: its configuration asked for it, so every row has it or none has.
     *
     * @param array<string, mixed> $synthesis
     *
     * @return list<string>
     */
    private static function parts(array $synthesis): array
    {
        $opponent = $synthesis['opponents'][0];

        return [
            ...array_filter(self::BY_POSITION, static fn (string $part): bool => null !== $opponent['first'][$part]),
            ...array_filter(self::BY_OPPONENT, static fn (string $part): bool => isset($opponent[$part])),
            ...array_map(
                static fn (string $seat): string => self::BY_SEAT.$seat,
                array_keys(array_filter($opponent['first']['search'] ?? [], \is_array(...))),
            ),
        ];
    }

    /**
     * @param array<string, mixed> $synthesis
     * @param list<string> $parts
     *
     * @return array<string, mixed> the synthesis without the other parts, nor its exact hands
     */
    private static function reduced(array $synthesis, array $parts): array
    {
        foreach ($synthesis['opponents'] as &$opponent) {
            foreach (['first', 'second'] as $position) {
                foreach (array_diff(self::BY_POSITION, $parts) as $part) {
                    unset($opponent[$position][$part]);
                }
                unset($opponent[$position]['openingHand']['hands'], $opponent[$position]['combos']);
                foreach (SynthesisSearch::SEATS as $seat) {
                    if (!\in_array(self::BY_SEAT.$seat, $parts, true)) {
                        unset($opponent[$position]['search'][$seat]);
                    }
                }
            }
            foreach (array_diff(self::BY_OPPONENT, $parts) as $part) {
                unset($opponent[$part]);
            }
        }

        return $synthesis;
    }
}
