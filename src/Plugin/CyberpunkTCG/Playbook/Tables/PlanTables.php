<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook\Tables;

use App\Plugin\CyberpunkTCG\Playbook\PlanTable;
use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\Markdown;

/**
 * The default plan of each list that has plans (cyberpunk E18/3.1, `document/playbook/README.md#generaliste`): enough
 * to see that they are written. Their publication, opponent by opponent, is E18/5.1.
 */
final class PlanTables
{
    private const array POSITIONS = ['first' => 'premier', 'second' => 'second'];

    /** @param list<array<string, mixed>> $playbooks */
    public static function of(array $playbooks): string
    {
        $rows = [];
        foreach ($playbooks as $playbook) {
            foreach (isset($playbook['plans']) ? CampaignCombos::POSITIONS : [] as $position) {
                $answer = $playbook['plans']['generalist'][$position];
                $plan = $answer['plans'][0] ?? null;
                if (null !== $plan) {
                    $of = PlanTable::of($answer);
                    $rows[] = [
                        '`'.$playbook['deck']['list'].'`',
                        self::POSITIONS[$position],
                        self::steps($plan['steps']),
                        null === $plan['line']
                            ? '—'
                            : self::steps(\array_slice($plan['line'], \count($plan['steps']))),
                        BookPage::share($plan['games'], $answer['games']),
                        (string) $plan['wins'],
                        (string) $plan['value']['total'],
                        (string) $of['plans'],
                        BookPage::share($of['once'], $of['plans']),
                    ];
                }
            }
        }

        return Markdown::table([
            'Liste', 'Position', 'Plan par défaut', 'Sa ligne, ensuite', 'Parties', 'Victoires', 'Value', 'Plans écrits',
            'joués une seule fois',
        ], $rows, 4);
    }

    /** @param array<array<string, mixed>> $steps */
    private static function steps(array $steps): string
    {
        return implode(', puis ', array_map(
            static fn (array $step): string => '`'.PlanTable::step($step).'`',
            $steps,
        ));
    }
}
