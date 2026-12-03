<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Census;

/**
 * **The census of the forms of the English card text** (cyberpunk E2/0.1): every line of every card is read by every
 * family of {@see CensusFamilies}, and what each reads is counted — the distinct forms, their occurrences, the cards
 * that print them, and the share the most frequent forms cover. Nothing is compiled and nothing is decided.
 *
 * A word is COVERED when a family read every one of its bytes; the words no family covers are the RESIDUE, published
 * line by line, word for word. A line with residue is a line outside every form the census knows.
 *
 * Deterministic: the cards are read in the order of the corpus, the forms sorted by count then by form, so two runs on
 * the same corpus give the same report.
 *
 * @phpstan-type FormRow array{form: string, count: int, cards: list<string>}
 * @phpstan-type CensusReport array{corpus: array<string, mixed>, structure: array<string, array<int, int>>,
 *     families: list<FamilyRow>, residue: array{lines: list<array{card: string, line: string, words: list<string>}>,
 *     without_form: list<array{card: string, line: string}>}}
 * @phpstan-type FamilyRow array{name: string, title: string, occurrences: int, forms: int, cards: int, top: int,
 *     top_share: float, top_cards_share: float, rows: list<FormRow>}
 */
final class CyberpunkFormCensus
{
    /** @var array<string, array<string, array{count: int, cards: array<string, true>}>> */
    private array $forms = [];

    /** @var array<string, mixed> */
    private array $totals = [];

    /**
     * @param list<CensusCard> $cards
     *
     * @return CensusReport
     */
    public function run(array $cards, int $top = 10): array
    {
        $this->forms = array_fill_keys(CensusFamilies::names(), []);
        $this->totals = ['words' => 0, 'covered' => 0, 'lines' => 0, 'clauses' => 0, 'without_text' => [],
            'lines_per_card' => [], 'clauses_per_line' => [], 'residue' => [], 'without_form' => []];
        foreach ($cards as $card) {
            $lines = $card->lines();
            if ($lines === []) {
                $this->totals['without_text'][] = $card->label();
            }
            $n = \count($lines);
            $this->totals['lines_per_card'][$n] = ($this->totals['lines_per_card'][$n] ?? 0) + 1;
            foreach ($lines as $line) {
                $this->readLine($card, $line);
            }
        }

        return $this->report($cards, $top);
    }

    private function readLine(CensusCard $card, string $line): void
    {
        $masked = CensusLineMasker::mask($line);
        $clauses = \count(CensusText::clauses($masked));
        $this->totals['lines']++;
        $this->totals['clauses'] += $clauses;
        $this->totals['clauses_per_line'][$clauses] = ($this->totals['clauses_per_line'][$clauses] ?? 0) + 1;
        $covered = array_fill(0, \strlen($line), false);
        $formed = false;
        foreach (CensusFamilies::all() as $family) {
            $source = $family->leftover ? $this->uncovered($line, $covered) : $masked;
            foreach ($family->read($line, $source) as $match) {
                $this->count($family->name, $match->form, $card->label());
                $covered = array_replace($covered, array_fill($match->offset, $match->length, true));
                $formed = $formed || !$family->leftover;
            }
        }
        $this->residue($card, $line, $covered, $formed);
    }

    /** @param array<int, bool> $covered the line with every covered byte blanked: what a leftover family may read */
    private function uncovered(string $line, array $covered): string
    {
        $bytes = str_split($line);
        foreach ($bytes as $i => $byte) {
            $bytes[$i] = $covered[$i] ? ' ' : $byte;
        }

        return implode('', $bytes);
    }

    private function count(string $family, string $form, string $card): void
    {
        $row = $this->forms[$family][$form] ?? ['count' => 0, 'cards' => []];
        ++$row['count'];
        $row['cards'][$card] = true;
        $this->forms[$family][$form] = $row;
    }

    /** @param array<int, bool> $covered */
    private function residue(CensusCard $card, string $line, array $covered, bool $formed): void
    {
        $left = [];
        foreach (CensusText::words($line) as [$word, $offset]) {
            $this->totals['words']++;
            $whole = !\in_array(false, \array_slice($covered, $offset, \strlen($word)), true);
            $whole ? $this->totals['covered']++ : $left[] = $word;
        }
        if ($left !== []) {
            $this->totals['residue'][] = ['card' => $card->label(), 'line' => $line, 'words' => $left];
        }
        if (!$formed) {
            $this->totals['without_form'][] = ['card' => $card->label(), 'line' => $line];
        }
    }

    /**
     * @param list<CensusCard> $cards
     *
     * @return CensusReport
     */
    private function report(array $cards, int $top): array
    {
        $t = $this->totals;
        ksort($t['lines_per_card']);
        ksort($t['clauses_per_line']);
        $families = [];
        foreach (CensusFamilies::all() as $family) {
            $families[] = CensusFamilyReport::row($family, $this->forms[$family->name], $top);
        }

        return [
            'corpus' => [
                'cards' => \count($cards),
                'cards_with_text' => \count($cards) - \count($t['without_text']),
                'cards_without_text' => $t['without_text'],
                'lines' => $t['lines'],
                'clauses' => $t['clauses'],
                'words' => $t['words'],
                'words_covered' => $t['covered'],
                'lines_with_residue' => \count($t['residue']),
                'lines_without_form' => \count($t['without_form']),
            ],
            'structure' => ['lines_per_card' => $t['lines_per_card'], 'clauses_per_line' => $t['clauses_per_line']],
            'families' => $families,
            'residue' => ['lines' => $t['residue'], 'without_form' => $t['without_form']],
        ];
    }
}
