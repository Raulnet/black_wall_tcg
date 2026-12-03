<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Census;

/**
 * One family's counts → its row of the report: the forms sorted by count then by form, and **the share the N most
 * frequent forms cover** — of the family's occurrences, and of the cards that print the family (a card is covered when
 * every form of the family it prints is among the N).
 *
 * @phpstan-import-type FamilyRow from CyberpunkFormCensus
 */
final class CensusFamilyReport
{
    /**
     * @param array<string, array{count: int, cards: array<string, true>}> $forms
     *
     * @return FamilyRow
     */
    public static function row(CensusFamily $family, array $forms, int $top): array
    {
        uksort(
            $forms,
            static fn (string $a, string $b): int => [$forms[$b]['count'], $a] <=> [$forms[$a]['count'], $b],
        );
        $occurrences = array_sum(array_column($forms, 'count'));
        $topForms = \array_slice($forms, 0, $top, true);
        $cards = [];
        foreach ($forms as $form => $row) {
            foreach (array_keys($row['cards']) as $card) {
                $cards[$card][] = $form;
            }
        }
        $coveredCards = array_filter(
            $cards,
            static fn (array $cardForms): bool => array_diff($cardForms, array_keys($topForms)) === [],
        );
        $rows = [];
        foreach ($forms as $form => $row) {
            $names = array_map('strval', array_keys($row['cards']));
            sort($names);
            $rows[] = ['form' => (string) $form, 'count' => $row['count'], 'cards' => $names];
        }

        return [
            'name' => $family->name,
            'title' => $family->title,
            'occurrences' => $occurrences,
            'forms' => \count($forms),
            'cards' => \count($cards),
            'top' => min($top, \count($forms)),
            'top_share' => $occurrences === 0
                ? 0.0
                : round(array_sum(array_column($topForms, 'count')) / $occurrences, 4),
            'top_cards_share' => $cards === [] ? 0.0 : round(\count($coveredCards) / \count($cards), 4),
            'rows' => $rows,
        ];
    }
}
