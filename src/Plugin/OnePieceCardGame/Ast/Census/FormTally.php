<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census;

/**
 * **The forms of one family: each with its occurrences, its cards and what it was read as** (one-piece E4/0.2).
 *
 * The order is total, so two runs print the same bytes: occurrences descending, then cards descending, then the form
 * by byte comparison. The `detail` of a form is what it was read as (`impératif`, `nom de carte`, `optionnel`…), the
 * most frequent first when one form was read two ways.
 */
final class FormTally
{
    /** @var array<string, array{occurrences: int, cards: array<string, true>, details: array<string, int>}> */
    private array $forms = [];

    public function add(string $form, string $card, string $detail = ''): void
    {
        $this->forms[$form] ??= ['occurrences' => 0, 'cards' => [], 'details' => []];
        ++$this->forms[$form]['occurrences'];
        $this->forms[$form]['cards'][$card] = true;
        if ($detail !== '') {
            $this->forms[$form]['details'][$detail] = ($this->forms[$form]['details'][$detail] ?? 0) + 1;
        }
    }

    public function occurrences(): int
    {
        return array_sum(array_column($this->forms, 'occurrences'));
    }

    /**
     * @return array<string, true>
     */
    public function cards(): array
    {
        $cards = [];
        foreach ($this->forms as $form) {
            $cards += $form['cards'];
        }

        return $cards;
    }

    /**
     * @return list<array{form: string, occurrences: int, cards: int, detail: string, examples: list<string>}>
     */
    public function rows(): array
    {
        $rows = [];
        foreach ($this->forms as $form => $data) {
            $details = $data['details'];
            uksort($details, static fn (string $a, string $b): int => [$details[$b], $a] <=> [$details[$a], $b]);
            $cards = array_map('strval', array_keys($data['cards']));
            sort($cards, \SORT_STRING);
            $rows[] = [
                'form' => (string) $form,
                'occurrences' => $data['occurrences'],
                'cards' => \count($cards),
                'detail' => implode(' / ', array_keys($details)),
                'examples' => \array_slice($cards, 0, 3),
            ];
        }
        usort($rows, static fn (array $a, array $b): int => [$b['occurrences'], $b['cards'], $a['form']]
            <=> [$a['occurrences'], $a['cards'], $b['form']]);

        return $rows;
    }

    /**
     * For each N asked, the share of occurrences and of cards that the N most frequent forms cover — a card is
     * covered when ALL its occurrences of this family are among them and it has none the family could not file.
     *
     * @param list<int>           $steps     the N asked; `0` stands for « every form »
     * @param array<string, true> $unfiled   the cards with an occurrence the family could not file
     * @param int                 $unfiledOccurrences
     *
     * @return list<array{top: int|string, occurrences: float, cards: float}>
     */
    public function coverage(array $steps, array $unfiled, int $unfiledOccurrences): array
    {
        $rank = [];
        foreach ($this->rows() as $index => $row) {
            $rank[$row['form']] = $index;
        }
        $worst = [];
        $counts = [];
        foreach ($this->forms as $form => $data) {
            foreach (array_keys($data['cards']) as $card) {
                $worst[$card] = max($worst[$card] ?? 0, $rank[$form]);
            }
            $counts[$rank[$form]] = $data['occurrences'];
        }
        ksort($counts);
        $allCards = \count($worst + $unfiled);
        $allOccurrences = array_sum($counts) + $unfiledOccurrences;
        $coverage = [];
        foreach ($steps as $step) {
            $top = $step === 0 ? \count($rank) : $step;
            $cards = \count(array_filter(
                $worst,
                static fn (int $r, string $card): bool => $r < $top && !isset($unfiled[$card]),
                \ARRAY_FILTER_USE_BOTH,
            ));
            $coverage[] = [
                'top' => $step === 0 ? 'toutes' : $step,
                'occurrences' => self::share(array_sum(\array_slice($counts, 0, $top)), $allOccurrences),
                'cards' => self::share($cards, $allCards),
            ];
        }

        return $coverage;
    }

    private static function share(int $part, int $whole): float
    {
        return $whole === 0 ? 0.0 : round(100 * $part / $whole, 1);
    }
}
