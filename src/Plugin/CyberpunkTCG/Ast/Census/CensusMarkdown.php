<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Census;

/**
 * The census report → the Markdown of `document/ast/census.md` (cyberpunk E2/0.1). Everything in it comes from the
 * report: the document is regenerated, never edited by hand. `$limit` bounds the forms listed per family (0 = all);
 * the counts above each list are never truncated.
 */
final class CensusMarkdown
{
    /** @param array<string, mixed> $report */
    public static function render(array $report, int $limit): string
    {
        $out = [self::head($report)];
        foreach ($report['families'] as $family) {
            $out[] = self::family($family, $limit);
        }
        if (isset($report['references'])) {
            $out[] = self::references($report['references']);
        }
        $out[] = self::residue($report['residue']);

        return implode("\n", $out);
    }

    /** @param array<string, mixed> $report */
    private static function head(array $report): string
    {
        $c = $report['corpus'];
        $lines = [
            '# Le recensement des formes du texte anglais — Cyberpunk TCG',
            '',
            '*Généré par `cyberpunk:ast:census --format=markdown` : ne pas éditer à la main. Une mesure, rien n\'y est'
                .' décidé — aucun schéma, aucun AST, aucun dictionnaire.*',
            '',
            '```bash',
            'make cyberpunk-ast-census ARGS="--format=markdown --limit=0'
                .' --output=src/Plugin/CyberpunkTCG/document/ast/census.md"',
            '```',
            '',
            '**Ce qu\'il lit** : le texte anglais de chaque carte du corpus suivi (`Cards/cards.json`), une fois par'
                .' carte et jamais par impression, ligne par ligne. Chaque famille compte ses formes indépendamment des'
                .' autres : un mot peut appartenir à deux familles. Une parenthèse, un terme entre accolades et le'
                .' texte d\'ambiance ne sont lus que par leur famille.',
            '',
            '**Ce qu\'il ne voit pas** : ce qu\'une forme VEUT DIRE (le mode d\'un verbe se lit des mots qui le'
                .' précèdent, jamais d\'un sens) ; le texte français des impressions ; les formes qu\'aucune famille'
                .' ne cherche, qui restent dans le résidu, publié mot pour mot à la fin.',
            '',
            '## Le corpus',
            '',
            '| | |',
            '|---|---|',
            \sprintf(
                '| cartes · avec texte · sans texte | %d · %d · %d |',
                $c['cards'],
                $c['cards_with_text'],
                \count($c['cards_without_text']),
            ),
            \sprintf('| lignes · clauses | %d · %d |', $c['lines'], $c['clauses']),
            \sprintf(
                '| mots · couverts par une forme | %d · %d (%s) |',
                $c['words'],
                $c['words_covered'],
                self::share($c['words_covered'], $c['words']),
            ),
            \sprintf(
                '| lignes hors de toute forme (au moins un mot non lu) | %d sur %d (%s) |',
                $c['lines_with_residue'],
                $c['lines'],
                self::share($c['lines_with_residue'], $c['lines']),
            ),
            \sprintf('| lignes où aucune famille (hors mots-outils) ne lit rien | %d |', $c['lines_without_form']),
            '',
            '**Les cartes sans texte** : '.($c['cards_without_text'] === [] ? 'aucune.' : implode(', ', array_map(
                static fn (string $card): string => '`'.$card.'`',
                $c['cards_without_text'],
            )).'.'),
            '',
            '## La structure d\'une carte',
            '',
            '| lignes par carte | cartes |',
            '|---|---|',
        ];
        foreach ($report['structure']['lines_per_card'] as $n => $count) {
            $lines[] = \sprintf('| %d | %d |', $n, $count);
        }
        $lines = [...$lines, '', '| clauses par ligne | lignes |', '|---|---|'];
        foreach ($report['structure']['clauses_per_line'] as $n => $count) {
            $lines[] = \sprintf('| %d | %d |', $n, $count);
        }

        return implode("\n", [...$lines, '', self::summary($report['families'])]);
    }

    /** @param list<array<string, mixed>> $families */
    private static function summary(array $families): string
    {
        $lines = ['## Les familles', '', '| famille | occurrences | formes | cartes | N premières'
            .' | part des occurrences | part des cartes |', '|---|---|---|---|---|---|---|'];
        foreach ($families as $f) {
            $lines[] = \sprintf(
                '| `%s` — %s | %d | %d | %d | %d | %s | %s |',
                $f['name'],
                $f['title'],
                $f['occurrences'],
                $f['forms'],
                $f['cards'],
                $f['top'],
                self::pct($f['top_share']),
                self::pct($f['top_cards_share']),
            );
        }

        return implode("\n", [...$lines, '']);
    }

    /** @param array<string, mixed> $family */
    private static function family(array $family, int $limit): string
    {
        $rows = $limit > 0 ? \array_slice($family['rows'], 0, $limit) : $family['rows'];
        $lines = ['## `'.$family['name'].'` — '.$family['title'], '', '| forme | occ. | cartes |', '|---|---|---|'];
        foreach ($rows as $row) {
            $lines[] = \sprintf(
                '| %s | %d | %s |',
                self::code($row['form']),
                $row['count'],
                self::cards($row['cards']),
            );
        }
        if (\count($rows) < \count($family['rows'])) {
            $lines[] = \sprintf('| … %d formes de plus | | |', \count($family['rows']) - \count($rows));
        }

        return implode("\n", [...$lines, '']);
    }

    /** @param array{braces: list<array<string, mixed>>, verbs: list<array<string, mixed>>} $references */
    private static function references(array $references): string
    {
        $lines = ['## Le rapprochement au règlement', '', 'Lu dans `document/RULE_Cyberpunk_TCG_EN_2026.md` par trois'
            .' formes imprimées (`titre`, `guillemets`, `ouverture`) ; « aucune » quand aucune ne trouve le terme,'
            .' avec le nombre de règles numérotées qui emploient seulement le mot.', ''];
        foreach (['braces' => 'Termes entre accolades', 'verbs' => 'Verbes'] as $key => $title) {
            $lines = [...$lines, '### '.$title, '', '| terme | occ. | impératif | règles | emplois |'];
            $lines[] = '|---|---|---|---|---|';
            foreach ($references[$key] as $row) {
                $lines[] = \sprintf(
                    '| `%s` | %d | %s | %s | %d |',
                    $row['term'],
                    $row['occurrences'],
                    $key === 'verbs' ? (string) $row['imperative'] : '—',
                    self::refs($row['references']),
                    $row['mentions'],
                );
            }
            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    /** @param array{lines: list<array<string, mixed>>, without_form: list<array<string, mixed>>} $residue */
    private static function residue(array $residue): string
    {
        $lines = ['## Les lignes hors de toute forme', '', 'Mot pour mot, avec leur carte et les mots qu\'aucune'
            .' famille n\'a lus.', '', '| carte | ligne | mots non lus |', '|---|---|---|'];
        foreach ($residue['lines'] as $row) {
            $words = self::cell(implode(' ', $row['words']));
            $lines[] = \sprintf('| %s | %s | %s |', $row['card'], self::cell($row['line']), $words);
        }
        $lines = [...$lines, '', '### Les lignes où aucune famille ne lit rien', ''];
        foreach ($residue['without_form'] as $row) {
            $lines[] = '- '.$row['card'].' — '.self::cell($row['line']);
        }
        if ($residue['without_form'] === []) {
            $lines[] = 'Aucune.';
        }

        return implode("\n", [...$lines, '']);
    }

    /** @param list<array{number: string, shape: string, line: string}> $refs */
    private static function refs(array $refs): string
    {
        if ($refs === []) {
            return 'aucune';
        }

        return implode('<br>', array_map(
            static fn (array $r): string => \sprintf(
                '%s (%s) « %s »',
                $r['number'],
                $r['shape'],
                self::cell($r['line']),
            ),
            $refs,
        ));
    }

    /** @param list<string> $cards */
    private static function cards(array $cards): string
    {
        $shown = \array_slice($cards, 0, 4);

        return self::cell(implode(', ', $shown)).(\count($cards) > 4 ? \sprintf(' … (+%d)', \count($cards) - 4) : '');
    }

    private static function code(string $text): string
    {
        return '`'.str_replace(['`', '|'], ['\'', '\\|'], $text).'`';
    }

    private static function cell(string $text): string
    {
        return str_replace('|', '\\|', $text);
    }

    private static function share(int $part, int $whole): string
    {
        return self::pct($whole === 0 ? 0.0 : $part / $whole);
    }

    private static function pct(float $share): string
    {
        return number_format($share * 100, 1, ',', '').' %';
    }
}
