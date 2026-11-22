<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Faq;

/**
 * **The entries of one FAQ PDF, from the `pdftotext -bbox-layout` XHTML of it** (one-piece E4/5.4): the columns come
 * from {@see FaqLayout}, the rows from {@see FaqRows}, and this class checks each row is whole before it becomes an
 * entry — a question, an answer, and exactly one card number (cards) or a category (rules). A row that is not makes
 * the whole PDF a {@see FaqTableUnreadable} naming its page: no entry half read. The one exception is a row the
 * PDF itself prints EMPTY — its label, neither question nor answer —: it is set aside and named (`emptyRows`).
 *
 * The text is kept word for word; only the table's layout goes — the line breaks of a cell become one space (none
 * after a hyphen the line ends on: the table wraps there), and the literal `<br>` some PDFs print is a line break too.
 */
final class OnePieceFaqTableReader
{
    /** A printed card number: `OP06-009`, `ST01-001`, `EB01-012`, `PRB01-001`, `P-001`. */
    public const CARD_NUMBER = '/^[A-Z]{1,4}[0-9]{0,2}-[0-9]{3}$/D';

    /**
     * A line that ends inside a hyphenated word: the table wraps after a hyphen (`face-` / `down`, `OP03-` / `040`),
     * so the next line is joined without a space. A lone `-` is a word of its own and keeps its space.
     */
    private const WRAPPED_HYPHEN = '/\S-$/u';

    /**
     * @return array{kind: string, entries: list<FaqEntry>, emptyRows: list<array<string, string|int>>}
     */
    public function read(string $xhtml, string $pdf): array
    {
        $pages = FaqBboxText::pages($xhtml);
        if ($pages === []) {
            throw new FaqTableUnreadable($pdf, 1, 'aucune page dans la sortie de pdftotext');
        }
        $layout = FaqLayout::of($pages, $pdf);
        $entries = [];
        $empty = [];
        foreach (FaqRows::of($pages, $layout, $pdf) as $row) {
            $entry = $this->entry($row, $layout->kind, $pdf);
            if ($entry instanceof FaqEntry) {
                $entries[] = $entry;
            } else {
                $empty[] = $entry;
            }
        }
        if ($entries === []) {
            throw new FaqTableUnreadable($pdf, 1, 'aucune entrée');
        }

        return ['kind' => $layout->kind, 'entries' => $entries, 'emptyRows' => $empty];
    }

    /**
     * The entry of a whole row, or — for a row whose label stands with neither question nor answer, printed empty by
     * the PDF itself — that label and its page, set aside by name (amended by Fable, 2026-11-22). Any other row
     * missing a part refuses the PDF.
     *
     * @param array{page: int, question: list<FaqWord>, answer: list<FaqWord>, label: list<FaqWord>} $row
     *
     * @return FaqEntry|array<string, string|int>
     */
    private function entry(array $row, string $kind, string $pdf): FaqEntry|array
    {
        $question = self::text($row['question']);
        $answer = self::text($row['answer']);
        [$card, $name, $category] = $this->label($row, $kind, $pdf, $question);
        if ($question === '' && $answer === '') {
            $label = $category !== null
                ? ['category' => $category]
                : ['card' => (string) $card, 'name' => (string) $name];

            return [...$label, 'page' => $row['page']];
        }
        if ($question === '' || $answer === '') {
            throw new FaqTableUnreadable($pdf, $row['page'], \sprintf(
                'la ligne « %s » n\'a pas de %s',
                self::text($row['label']),
                $question === '' ? 'question' : 'réponse',
            ));
        }

        return new FaqEntry($card, $name, $category, $question, $answer, $row['page']);
    }

    /**
     * The label of a row — a card's one number and its name, or a rules category — or the refusal of the PDF.
     *
     * @param array{page: int, question: list<FaqWord>, answer: list<FaqWord>, label: list<FaqWord>} $row
     *
     * @return array{0: ?string, 1: ?string, 2: ?string}
     */
    private function label(array $row, string $kind, string $pdf, string $question): array
    {
        $label = self::text($row['label']);
        $where = $label === '' ? 'une ligne sans libellé' : \sprintf('la ligne « %s »', $label);
        if ($kind === FaqLayout::RULES) {
            if ($label === '') {
                throw new FaqTableUnreadable($pdf, $row['page'], \sprintf('%s, pour « %s »', $where, $question));
            }

            return [null, null, $label];
        }
        [$numbers, $name] = self::card($row['label']);
        if (\count($numbers) !== 1 || $name === '') {
            throw new FaqTableUnreadable($pdf, $row['page'], \sprintf(
                '%s porte %d numéro(s) de carte et %s, pour « %s »',
                $where,
                \count($numbers),
                $name === '' ? 'aucun nom' : 'un nom',
                $question,
            ));
        }

        return [$numbers[0], $name, null];
    }

    /**
     * The card numbers of a label and the rest of it, the name.
     *
     * @param list<FaqWord> $label
     *
     * @return array{0: list<string>, 1: string}
     */
    private static function card(array $label): array
    {
        $numbers = [];
        $name = [];
        foreach ($label as $word) {
            if (preg_match(self::CARD_NUMBER, $word->text) === 1) {
                $numbers[] = $word->text;
            } else {
                $name[] = $word;
            }
        }

        return [$numbers, self::text($name)];
    }

    /**
     * The words of one cell in reading order — line by line, left to right — as one line of text.
     *
     * @param list<FaqWord> $words
     */
    private static function text(array $words): string
    {
        usort($words, static fn (FaqWord $a, FaqWord $b): int => [$a->page, $a->y, $a->x] <=> [$b->page, $b->y, $b->x]);
        $lines = [];
        $top = null;
        foreach ($words as $word) {
            if ($top === null || $word->page !== $top->page || $word->y - $top->y > FaqRowGeometry::SAME_LINE) {
                $top = $word;
                $lines[] = [];
            }
            $lines[\count($lines) - 1][] = $word;
        }
        $text = '';
        foreach ($lines as $line) {
            usort($line, static fn (FaqWord $a, FaqWord $b): int => $a->x <=> $b->x);
            $joint = preg_match(self::WRAPPED_HYPHEN, $text) === 1 ? '' : ' ';
            $text .= $joint . implode(' ', array_map(static fn (FaqWord $word): string => $word->text, $line));
        }
        $text = str_ireplace(['<br>', '<br/>', '<br />'], ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
