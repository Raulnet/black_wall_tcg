<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\SynthesisJourneys;

/**
 * The plans of one position as a person first reads them (cyberpunk E18/3.1, `document/playbook/README.md#lire`): the
 * first plan, then its line, a step a row, to where nobody wrote a longer one. It ranks nothing and adds nothing up:
 * the first plan is the one of the file.
 */
final class PlanTable
{
    public const array HEADERS = ['Pas', 'Intention', 'Tour', 'Parties', 'Victoires', 'Value', 'Ensuite'];

    /**
     * @param array<string, mixed> $answer that of a position, in `plans`
     *
     * @return array{plans: int, once: int, line: list<list<string>>} the plans written, those of a single game, and
     *     the rows of {@see HEADERS}; the numbers of a row are those of the plan that ends there
     */
    public static function of(array $answer): array
    {
        $plans = $answer['plans'] ?? [];

        return [
            'plans' => \count($plans),
            'once' => \count(array_keys(array_column($plans, 'games'), 1, true)),
            'line' => array_map(self::row(...), self::followed($plans)),
        ];
    }

    /** @param array<string, mixed> $step */
    public static function step(array $step): string
    {
        return implode(' + ', $step['pool']);
    }

    /**
     * @param list<array<string, mixed>> $plans
     *
     * @return list<array<string, mixed>> a plan of each length, each going on from the one before
     */
    private static function followed(array $plans): array
    {
        if ([] === $plans) {
            return [];
        }
        $byName = array_column(array_map(
            static fn (array $plan): array => [SynthesisJourneys::steps($plan['steps']), $plan],
            $plans,
        ), 1, 0);
        $steps = $plans[0]['steps'];
        $followed = [];
        for ($length = 1; $length <= \count($steps); ++$length) {
            $plan = $byName[SynthesisJourneys::steps(\array_slice($steps, 0, $length))];
            $followed[] = $plan;
            if ($length === \count($steps)) {
                $steps = $plan['line'] ?? $steps;
            }
        }

        return $followed;
    }

    /**
     * @param array<string, mixed> $plan
     *
     * @return list<string>
     */
    private static function row(array $plan): array
    {
        $last = $plan['steps'][\count($plan['steps']) - 1];
        $outcomes = $plan['outcomes'];

        return [
            str_repeat('  ', \count($plan['steps']) - 1).self::step($last),
            implode(', ', $last['intention']['categories'] ?? ['—']),
            number_format($last['startTurn']['total'] / $plan['games'], 1, ',', ''),
            (string) $plan['games'],
            (string) $plan['wins'],
            (string) $plan['value']['total'],
            \sprintf(
                'tenue %s, DRIFT %d, BREAK %d, fin %d',
                $outcomes['held']['games'] ?? '—',
                array_sum(array_column($outcomes['drifts'], 'games')),
                $outcomes['break']['games'],
                $outcomes['gameOver']['games'],
            ),
        ];
    }
}
