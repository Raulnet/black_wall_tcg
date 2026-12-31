<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook\Tables;

use App\Plugin\CyberpunkTCG\Playbook\DeckDraws;
use App\Plugin\CyberpunkTCG\Playbook\HandTable;
use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\Markdown;

/**
 * The opening hand of each list that has its weights, all the opponents together (cyberpunk E18/3.2,
 * `document/playbook/README.md#main`): enough to see that they are written. Their publication is E18/5.1.
 */
final class HandTables
{
    private const int SHOWN = 3;

    private const array POSITIONS = ['first' => 'premier', 'second' => 'second'];

    /** @param list<array<string, mixed>> $playbooks */
    public static function of(array $playbooks): string
    {
        $rows = [];
        foreach ($playbooks as $playbook) {
            foreach (isset($playbook['hands']) ? CampaignCombos::POSITIONS : [] as $position) {
                $answer = $playbook['hands']['generalist'][$position];
                if ('weighed' !== $answer['answer']) {
                    continue;
                }
                $functional = $playbook['hands']['functional'][$position];
                $rows[] = [
                    '`'.$playbook['deck']['list'].'`',
                    self::POSITIONS[$position],
                    self::cards($answer),
                    null === $functional ? '—' : \sprintf(
                        '`%s` (%s %%)',
                        implode(' + ', $functional['pool']),
                        Markdown::number(100 * $functional['chance']),
                    ),
                    (string) $answer['kept']['hands'],
                    BookPage::share($answer['kept']['wins'], $answer['kept']['games']),
                    Markdown::number($answer['redraw'], DeckDraws::VALUE),
                    [] === HandTable::unweighed($answer) ? '—' : '`'.implode('`, `', HandTable::unweighed($answer)).'`',
                ];
            }
        }

        return Markdown::table([
            'Liste', 'Position', 'Ses cartes de plus grand poids', 'Main fonctionnelle', 'Mains', 'Victoires',
            'Repioche', 'Sans poids',
        ], $rows, 4);
    }

    /** @param array<string, mixed> $answer */
    private static function cards(array $answer): string
    {
        return implode(', ', array_map(
            static fn (array $card): string => \sprintf(
                '`%s` %s (%d mains)',
                $card['card'],
                Markdown::number($card['weight'], DeckDraws::VALUE),
                $card['hands'],
            ),
            \array_slice(HandTable::ranked($answer), 0, self::SHOWN),
        ));
    }
}
