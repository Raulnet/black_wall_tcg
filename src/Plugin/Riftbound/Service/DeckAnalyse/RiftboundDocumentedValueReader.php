<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

/**
 * Reads the numbers `document/deck-analyse/*.md` publishes about the corpus, so they can be
 * measured again instead of trusted.
 *
 * **The document stays the source.** The alternative — a separate file listing the expected
 * values — was rejected on the one ground that matters here: it would be a second copy, and
 * a second copy drifts. Somebody would fix a table and not the registry, and the check would
 * then certify a number nobody publishes. So the values are read from the tables themselves,
 * and a table only says *how* to measure it through one comment line above it:
 *
 * ```markdown
 * <!-- remeasure: tokenPressure | deck=0 | tokenCopies=1 | tokenMight=2 | mightUplift=3 -->
 * | Deck | Copies token | Might token | `mightUplift` |
 * |---|---|---|---|
 * | **Jayce Aurora Blue 1** | 7 | 21 | **+0,500** |
 * ```
 *
 * `remeasure:` names a property of `DeckAnalyseResult`, then maps a dotted path inside that
 * payload to a **column index** (0-based, the deck name being column `deck`, 0 by default).
 * Paths may reach into nested maps: `byTurn.1.bestRatio`. A column may name a **different**
 * payload with `payload:path` — some tables deliberately put a cost curve and a rune economy
 * side by side, because the reading is the comparison, and splitting such a table to please
 * this reader would damage the document to suit the tool.
 *
 * `coverage()` is the other half, and the more honest one: it counts the corpus columns that
 * carry no mapping at all. A prose column ("`stun` seul, sur 6 cartes") never will, and a
 * value that is the sum of two payload fields does not either. Publishing the ratio keeps
 * "the documentation is checked" from being read as "all of it is".
 */
final class RiftboundDocumentedValueReader
{
    /** The one comment shape that turns a table into something measurable. */
    private const TAG = '/^\s*<!--\s*remeasure:\s*(?<spec>[^>]+?)\s*-->\s*$/';

    /** A heading under which the corpus values of a KPI are published, tagged or not. */
    private const CORPUS_HEADING = '/^#{2,4}\s.*corpus/iu';

    /** Any heading of the same depth — what ends a corpus heading's reach. */
    private const HEADING = '/^#{2,4}\s/u';

    /**
     * Every published value of every document of `$directory`, in reading order.
     *
     * @return list<RiftboundDocumentedValue>
     */
    public function read(string $directory): array
    {
        $values = [];
        foreach ($this->tables($directory) as $table) {
            if ($table['specification'] === null) {
                continue;
            }

            foreach ($table['rows'] as $line => $cells) {
                $values = [...$values, ...$this->values($table['document'], $line, $cells, $table['specification'])];
            }
        }

        return $values;
    }

    /**
     * Every corpus table, with how many of its columns carry a mapping. The deck column is
     * excluded from both counts: it names the row, it is not a published measurement.
     *
     * @return list<array{document: string, line: int, heading: string, columns: int, mapped: int}>
     */
    public function coverage(string $directory): array
    {
        $coverage = [];
        foreach ($this->tables($directory) as $table) {
            if ($table['heading'] === null) {
                continue;
            }

            $coverage[] = [
                'document' => $table['document'],
                'line' => $table['line'],
                'heading' => $table['heading'],
                'columns' => max(0, $table['columns'] - 1),
                'mapped' => \count($table['specification']['fields'] ?? []),
            ];
        }

        return $coverage;
    }

    /**
     * Every markdown table of every document, with its tag when it has one and the corpus
     * heading it sits under when it does. Both public methods read this: a table that
     * `read()` measures and one that `coverage()` counts must be the same table, and two
     * separate scans would eventually disagree about which.
     *
     * @return list<array{
     *     document: string,
     *     line: int,
     *     heading: string|null,
     *     columns: int,
     *     rows: array<int, list<string>>,
     *     specification: array{kpi: string, deck: int, fields: array<string, int>}|null
     * }>
     */
    private function tables(string $directory): array
    {
        $tables = [];
        foreach ($this->documents($directory) as $document) {
            $lines = $this->lines($directory . '/' . $document);
            $heading = null;
            foreach ($lines as $number => $line) {
                if (preg_match(self::HEADING, $line) === 1) {
                    // Tout titre remet le compteur à zéro, et pas seulement un titre de corpus.
                    // Sans cette ligne, un titre « … sur le corpus » revendiquait le premier
                    // tableau venu, **fût-il 254 lignes plus bas et sous sept autres titres** —
                    // trois tableaux de la feuille de route ont ainsi été comptés comme des
                    // colonnes de corpus non mesurées, faisant baisser un indicateur de
                    // vérification sans que rien ne soit moins vérifié.
                    $heading = preg_match(self::CORPUS_HEADING, $line) === 1
                        ? trim($line, "# \t")
                        : null;
                }

                if (!str_starts_with(ltrim($line), '|')) {
                    continue;
                }

                $tables[] = $this->table($document, $lines, $number, $heading);
                $heading = null;
            }
        }

        return $tables;
    }

    /**
     * @param array<int, string> $lines
     *
     * @return array{
     *     document: string,
     *     line: int,
     *     heading: string|null,
     *     columns: int,
     *     rows: array<int, list<string>>,
     *     specification: array{kpi: string, deck: int, fields: array<string, int>}|null
     * }
     */
    private function table(string $document, array $lines, int $header, ?string $heading): array
    {
        $tag = preg_match(self::TAG, $lines[$header - 1] ?? '', $matches) === 1
            ? $this->specification($matches['spec'])
            : null;

        return [
            'document' => $document,
            'line' => $header + 1,
            'heading' => $heading,
            'columns' => \count($this->cells($lines[$header])),
            'rows' => $this->rows($lines, $header),
            'specification' => $tag,
        ];
    }

    /**
     * @return list<string>
     */
    private function documents(string $directory): array
    {
        $documents = glob($directory . '/*.md') ?: [];
        sort($documents);

        return array_map(static fn (string $path): string => basename($path), $documents);
    }

    /**
     * @return array<int, string> keyed by 0-based line index
     */
    private function lines(string $path): array
    {
        $content = is_readable($path) ? file_get_contents($path) : false;

        return $content === false ? [] : explode("\n", $content);
    }

    /**
     * `tokenPressure | deck=0 | mightUplift=3` → the payload and its column mapping. A
     * malformed comment yields `null` rather than a guess: a mapping nobody can read is not
     * a mapping to invent.
     *
     * @return array{kpi: string, deck: int, fields: array<string, int>}|null
     */
    private function specification(string $specification): ?array
    {
        $parts = array_map('trim', explode('|', $specification));
        $kpi = array_shift($parts);
        if ($kpi === null || preg_match('/^[a-zA-Z][a-zA-Z0-9]*$/', $kpi) !== 1) {
            return null;
        }

        $deck = 0;
        $fields = [];
        foreach ($parts as $part) {
            if (preg_match('/^(?<name>[^=\s]+)=(?<column>\d+)$/', $part, $matches) !== 1) {
                continue;
            }

            if ($matches['name'] === 'deck') {
                $deck = (int) $matches['column'];

                continue;
            }

            $fields[$matches['name']] = (int) $matches['column'];
        }

        return $fields === [] ? null : ['kpi' => $kpi, 'deck' => $deck, 'fields' => $fields];
    }

    /**
     * The data rows of the table whose header is at `$header`: the header and its `|---|`
     * separator are skipped, and the table ends at the first line that is not a row.
     *
     * @param array<int, string> $lines
     *
     * @return array<int, list<string>> keyed by 1-based line number
     */
    private function rows(array $lines, int $header): array
    {
        $rows = [];
        for ($number = $header + 2; isset($lines[$number]); ++$number) {
            if (!str_starts_with(ltrim($lines[$number]), '|')) {
                break;
            }

            $rows[$number + 1] = $this->cells($lines[$number]);
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    private function cells(string $line): array
    {
        return array_map('trim', explode('|', trim(trim($line), '|')));
    }

    /**
     * One row against the mapping. A row naming several decks (`Annie, Jinx, Lee Sin`) yields
     * one value per deck, which is how the tables actually collapse the decks that share a
     * result.
     *
     * @param list<string>                                              $cells
     * @param array{kpi: string, deck: int, fields: array<string, int>} $specification
     *
     * @return list<RiftboundDocumentedValue>
     */
    private function values(string $document, int $line, array $cells, array $specification): array
    {
        $decks = $this->decks($cells[$specification['deck']] ?? '');

        $values = [];
        foreach ($specification['fields'] as $field => $column) {
            $number = $this->number($cells[$column] ?? '');
            if ($number === null) {
                continue;
            }

            // A trailing `%` says the column prints a share the payload carries as a fraction
            // — `17 %` against `0.17`. Converting the *published* value rather than the
            // measured one keeps the tolerance on the side the document chose: `17 %` claims
            // two significant digits of a fraction, not none.
            $scale = str_ends_with($field, '%') ? 0.01 : 1.0;
            $field = rtrim($field, '%');

            [$kpi, $path] = str_contains($field, ':')
                ? explode(':', $field, 2)
                : [$specification['kpi'], $field];

            foreach ($decks as $deck) {
                $values[] = new RiftboundDocumentedValue(
                    $document,
                    $line,
                    $deck,
                    $kpi,
                    $path,
                    $number['value'] * $scale,
                    $number['decimals'] + ($scale === 1.0 ? 0 : 2),
                );
            }
        }

        return $values;
    }

    /**
     * The decks a row is about, by exact name. A row **in italics** names no deck and is
     * skipped: the corpus tables carry summary rows (`*médiane du corpus*`), and those are
     * derived from the decks rather than measured on one. Bold is not the same signal — the
     * tables use it to highlight a deck, and it stays a deck.
     *
     * Anything else that matches no deck is reported rather than ignored, because the common
     * case is a name that drifted (`Jinx Champion Deck` for `Jinx Champion Deck Origin`), and
     * a silently skipped row is a published value nobody checks.
     *
     * @return list<string>
     */
    private function decks(string $cell): array
    {
        $cell = trim($cell);
        if (preg_match('/^(\*|_)[^*_].*\1$/u', $cell) === 1) {
            return [];
        }

        $cell = trim(str_replace(['**', '`', '*'], '', $cell));
        if ($cell === '') {
            return [];
        }

        $decks = array_map('trim', explode(',', $cell));

        return array_values(array_filter($decks, static fn (string $deck): bool => $deck !== ''));
    }

    /**
     * The leading number of a cell, with the number of decimals it was printed with. Cells
     * carry markdown and commentary (`**+0,500**`, `0,000 — que du gear`), and the French
     * decimal comma is the documents' convention throughout.
     *
     * @return array{value: float, decimals: int}|null
     */
    private function number(string $cell): ?array
    {
        $cell = str_replace(['**', '`', ' ', "\u{202f}", "\u{a0}"], '', $cell);
        if (preg_match('/^(?<sign>[+-]?)(?<whole>\d+)(?:,(?<fraction>\d+))?/u', $cell, $matches) !== 1) {
            return null;
        }

        $fraction = $matches['fraction'] ?? '';
        $value = (float) ($matches['sign'] . $matches['whole'] . '.' . ($fraction === '' ? '0' : $fraction));

        return ['value' => $value, 'decimals' => \strlen($fraction)];
    }
}
