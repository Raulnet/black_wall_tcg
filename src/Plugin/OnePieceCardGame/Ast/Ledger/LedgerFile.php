<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Ledger;

use App\Plugin\OnePieceCardGame\Ast\Report\JsonLeaves;

/**
 * **The tracked ledger, `resources/ast-coverage/one_piece.cards.json`** (one-piece E4/4.3.1): written with its counts
 * pretty-printed and **one card per line**, so that a card that moves is one line of the diff; no clock, no path, so
 * the same artifacts and attributions give the same bytes.
 *
 * {@see differences()} names what moved CARD BY CARD — a card missing from the tracked file, one written twice, a
 * number out of the corpus, a state or a column changed, a remainder gone, a new remainder with no attribution
 * (`unnamed`) — and the count leaves that moved; « octets différents » when only the bytes do.
 */
final class LedgerFile
{
    private const INDENT = '        ';

    /** @param array<string, mixed> $document {@see CardLedger::build()} */
    public function encode(array $document): string
    {
        $cards = (array) $document['cards'];
        $document['cards'] = [];
        $head = json_encode($document, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE
            | \JSON_THROW_ON_ERROR);
        $lines = array_map(static fn (mixed $line): string => self::INDENT . json_encode($line, \JSON_UNESCAPED_SLASHES
            | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR), $cards);
        $body = $lines === [] ? '[]' : "[\n" . implode(",\n", $lines) . "\n    ]";

        return substr($head, 0, -\strlen('[]' . "\n}")) . $body . "\n}\n";
    }

    /** @return list<string> empty when the two are the same */
    public function differences(string $tracked, string $produced): array
    {
        $before = json_decode($tracked, true);
        $after = (array) json_decode($produced, true);
        if (!\is_array($before) || !\is_array($before['cards'] ?? null)) {
            return ['le registre suivi est illisible, ou n\'a pas de liste `cards`'];
        }
        $lines = $this->cards((array) $before['cards'], (array) $after['cards']);
        unset($before['cards'], $after['cards']);
        $old = JsonLeaves::of($before);
        $new = JsonLeaves::of($after);
        foreach (array_keys($old + $new) as $path) {
            if (($old[$path] ?? 'absent') !== ($new[$path] ?? 'absent')) {
                $lines[] = "{$path} : " . ($old[$path] ?? 'absent') . ' (suivi) → ' . ($new[$path] ?? 'absent')
                    . ' (produit)';
            }
        }
        if ($lines === [] && $tracked !== $produced) {
            $lines[] = 'mêmes valeurs, octets différents : le fichier a été réécrit à la main'
                . ' (ordre ou mise en forme)';
        }

        return $lines;
    }

    /**
     * @param array<mixed> $tracked
     * @param array<mixed> $produced
     *
     * @return list<string>
     */
    private function cards(array $tracked, array $produced): array
    {
        $lines = [];
        $old = [];
        foreach ($tracked as $line) {
            $number = (string) ($line['number'] ?? '?');
            if (isset($old[$number])) {
                $lines[] = "{$number} : figure plus d'une fois au registre suivi";
            }
            $old[$number] = (array) $line;
        }
        $new = [];
        foreach ($produced as $line) {
            $new[(string) $line['number']] = (array) $line;
        }
        foreach ($new as $number => $line) {
            $lines = [...$lines, ...(isset($old[$number])
                ? $this->card((string) $number, $old[$number], $line)
                : ["{$number} : carte manquante au registre suivi"])];
        }
        foreach (array_diff_key($old, $new) as $number => $line) {
            $lines[] = "{$number} : au registre suivi, mais hors du corpus";
        }

        return $lines;
    }

    /**
     * @param array<mixed> $old
     * @param array<mixed> $new
     *
     * @return list<string>
     */
    private function card(string $number, array $old, array $new): array
    {
        if ($old === $new) {
            return [];
        }
        $lines = [];
        foreach (['set', 'state', 'effects', 'unresolved', 'golden'] as $column) {
            if (($old[$column] ?? null) !== ($new[$column] ?? null)) {
                $lines[] = \sprintf(
                    '%s : %s %s (suivi) → %s (produit)',
                    $number,
                    $column,
                    json_encode($old[$column] ?? null),
                    json_encode($new[$column] ?? null),
                );
            }
        }
        $before = $this->remainders((array) ($old['remainders'] ?? []));
        $after = $this->remainders((array) ($new['remainders'] ?? []));
        foreach (array_diff_key($after, $before) as $key => $remainder) {
            $lines[] = $remainder['families'] === CardLedger::UNNAMED
                ? "{$number} : reste nouveau sans attribution (unnamed) — {$key}"
                : "{$number} : reste nouveau — {$key}";
        }
        foreach (array_diff_key($before, $after) as $key => $remainder) {
            $lines[] = "{$number} : reste disparu (la carte a progressé) — {$key}";
        }
        foreach (array_intersect_key($before, $after) as $key => $remainder) {
            if ($remainder !== $after[$key]) {
                $lines[] = "{$number} : reste changé (nœud ou familles) — {$key}";
            }
        }

        return $lines === [] ? ["{$number} : la ligne diffère (ordre ou forme de ses restes)"] : $lines;
    }

    /**
     * @param array<mixed> $remainders
     *
     * @return array<string, array<mixed>> « section kind « text » » => the remainder
     */
    private function remainders(array $remainders): array
    {
        $keyed = [];
        foreach ($remainders as $remainder) {
            $remainder = (array) $remainder;
            $keyed[\sprintf(
                '%s %s « %s »',
                $remainder['section'] ?? '?',
                $remainder['kind'] ?? '?',
                $remainder['text'] ?? '',
            )] = $remainder;
        }

        return $keyed;
    }
}
