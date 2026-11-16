<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Ledger;

/**
 * **What `onepiece:ast:ledger` prints for a question** (one-piece E4/4.3.1): the lines selected, each remainder under
 * its card with its families, then the singletons when asked — in text, markdown or json. Never a count of its own:
 * the counts are the ledger's.
 */
final class LedgerRenderer
{
    public const FORMATS = ['text', 'markdown', 'json'];

    /**
     * @param list<array<string, mixed>>                                                         $lines
     * @param array{forms: list<array<string, mixed>>, families: list<array<string, mixed>>}|null $singletons
     */
    public function render(string $format, array $lines, int $total, ?array $singletons): string
    {
        if ($format === 'json') {
            return json_encode(['cards' => $lines, 'singletons' => $singletons], \JSON_PRETTY_PRINT
                | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR) . "\n";
        }
        $md = $format === 'markdown';
        $out = [($md ? '# ' : '') . \sprintf(
            'Registre par carte (onepiece:ast:ledger) — %d ligne(s) sur %d',
            \count($lines),
            $total,
        ), ''];
        if ($singletons === null || $lines !== []) {
            $out = [...$out, ...$this->cards($lines, $md)];
        }
        if ($singletons !== null) {
            $out = [...$out, ...$this->singletons($singletons, $md)];
        }

        return implode("\n", $out) . "\n";
    }

    /**
     * @param list<array<string, mixed>> $lines
     *
     * @return list<string>
     */
    private function cards(array $lines, bool $md): array
    {
        $out = $md ? ['| carte | Set | état | effets | non résolus | or | restes |', '|---|---|---|---:|---:|---|---|']
            : [];
        foreach ($lines as $line) {
            $rests = array_map(fn (array $r): string => \sprintf(
                '%s %s %s « %s » → %s',
                $r['section'],
                $r['node'] ?? '-',
                $r['kind'],
                $r['text'],
                $this->families($r['families']),
            ), (array) $line['remainders']);
            $head = [(string) $line['number'], (string) $line['set'], (string) $line['state'],
                (string) ($line['effects'] ?? '-'), (string) ($line['unresolved'] ?? '-'),
                $line['golden'] ? 'or' : '-'];
            if ($md) {
                $out[] = '| ' . implode(' | ', $head) . ' | '
                    . str_replace('|', '\|', implode('<br>', $rests)) . ' |';
                continue;
            }
            $out[] = vsprintf('%-10s %-10s %-8s %3s %3s %s', $head);
            foreach ($rests as $rest) {
                $out[] = '    ' . $rest;
            }
        }

        return $out;
    }

    /**
     * @param array{forms: list<array<string, mixed>>, families: list<array<string, mixed>>} $singletons
     *
     * @return list<string>
     */
    private function singletons(array $singletons, bool $md): array
    {
        $out = ['', ($md ? '## ' : '') . \sprintf(
            'Formes non lues portées par une seule carte (%d)',
            \count($singletons['forms']),
        )];
        foreach ($singletons['forms'] as $form) {
            $out[] = \sprintf(
                '%s%s « %s » → %s',
                $md ? '- ' : '  ',
                $form['card'],
                $form['text'],
                $this->families($form['families']),
            );
        }
        $out[] = '';
        $out[] = ($md ? '## ' : '') . \sprintf(
            'Familles portées par une seule carte (%d)',
            \count($singletons['families']),
        );
        foreach ($singletons['families'] as $family) {
            $out[] = \sprintf('%s%s → %s', $md ? '- ' : '  ', $family['family'], $family['card']);
        }

        return $out;
    }

    private function families(mixed $families): string
    {
        return \is_array($families) ? implode(', ', $families) : (string) $families;
    }
}
