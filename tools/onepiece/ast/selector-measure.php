<?php

declare(strict_types=1);

/*
 * What the selector parser of the One Piece text compiler (one-piece E4/2.3) reads of the English corpus, measured.
 *
 *   docker compose exec -T php php tools/onepiece/ast/selector-measure.php            # Markdown
 *   docker compose exec -T php php tools/onepiece/ast/selector-measure.php --json     # the same, JSON
 *
 * THE TRACKED CORPUS (`Cards/cards.normalized.json`, the face `english` of each card number, ADR 0208): every section
 * `text` and `triggerText` is lexed in `en`. There is no instruction parser yet to say where a noun group starts, so
 * this is a BENCH, not the grammar:
 *
 * - a START is a token where a form of QUANTITY or of OWNER of the lexicon opens (`OnePieceSelectorParser::opens()`),
 *   outside a group already read; the parser is run on the rest of the section from there, and the scan resumes after
 *   what it consumed (one token on, when it consumed nothing);
 * - a note between parentheses on one line is set aside and counted (⚖️ E4-5: the segmenter drops it, E4/2.2);
 * - its limits: a group that opens on a category or a pronoun (`Characters`, `it`, `you`) is not a start, unless a
 *   quantity or an owner opens it; an owner that is not a group's (`the` of `the top of`, `this` of `this turn`) is a
 *   start, and comes back as a zone or a determiner — counted apart, never as a group.
 *
 * Published: the starts and what each opened; of the groups (selections and counts) the fully resolved, the resolved
 * with a remainder, the unresolved; the sections whose every group is fully resolved; per part, the forms read and the
 * ones refused; the remainders, most frequent first, with a card; the time. Apart: the groups left unresolved because
 * what their possessive possesses is an effect (`this card's [Main] effect`), which the schema 1.1 has no node for
 * (E4/2.3.1) — recognised by a pattern of this measurement.
 *
 * A measurement, never a test: nothing here is asserted.
 */

use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexing\OnePieceTextLexer;
use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;

$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';

const LANGUAGE = 'en';
const TOP = 30;
const PART_TOP = 12;

$dictionary = $root . '/src/Plugin/OnePieceCardGame/Resources/Dictionary/';
$lexicon = new OnePieceLexicon($dictionary);
$lexer = new OnePieceTextLexer($lexicon, new OnePieceKeywordExtractor($dictionary . 'keywords.json'));
$parser = new OnePieceSelectorParser($lexicon, $dictionary);

/** A printed fragment with its values given back to their class: `N`, `{T}`, `[NAME]`, `"Q"`, `<A>`. */
function shape(string $text): string
{
    $text = (string) preg_replace('/\{[^}]*\}/u', '{T}', $text);
    $text = (string) preg_replace('/"[^"]*"/u', '"Q"', $text);
    $text = (string) preg_replace('/[<＜][^>＞]*[>＞]/u', '<A>', $text);
    $text = (string) preg_replace('/[+\-−－–]?\d+/u', 'N', $text);

    return trim((string) preg_replace('/\s+/u', ' ', $text));
}

/** @param list<Token> $tokens the next words after an index, glued, up to a punctuation mark */
function following(array $tokens, int $from, int $words): string
{
    $text = '';
    $count = 0;
    for ($i = $from; $i < count($tokens) && $count < $words; ++$i) {
        $token = $tokens[$i];
        if (in_array($token->kind, [TokenKind::Period, TokenKind::Comma, TokenKind::Semicolon, TokenKind::Colon,
            TokenKind::Newline], true)) {
            $text .= $token->text;
            break;
        }
        $text .= $token->text;
        if ($token->kind !== TokenKind::Space) {
            ++$count;
        }
    }

    return shape($text) === '' ? '(fin)' : shape($text);
}

/** @param array<string, array{int, string}> $tally */
function bump(array &$tally, string $key, string $card): void
{
    $tally[$key] ??= [0, $card];
    ++$tally[$key][0];
}

/**
 * @param array<string, array{int, string}> $tally
 *
 * @return list<array{string, int, string}>
 */
function top(array $tally, int $limit): array
{
    uksort($tally, static fn (string $a, string $b): int => [$tally[$b][0], $a] <=> [$tally[$a][0], $b]);
    $rows = [];
    foreach (array_slice($tally, 0, $limit, true) as $key => [$count, $card]) {
        $rows[] = [(string) $key, $count, $card];
    }

    return $rows;
}

$corpus = json_decode((string) file_get_contents($root . '/src/Plugin/OnePieceCardGame/Cards/cards.normalized.json'), true);
$began = hrtime(true);

$readings = array_fill_keys(array_map(static fn (SelectorReading $r): string => $r->value, SelectorReading::cases()), 0);
$starts = 0;
$notes = 0;
$groups = ['fully' => 0, 'remainder' => 0, 'unresolved' => 0, 'possessed' => 0];
$sections = ['total' => 0, 'with_groups' => 0, 'all_fully' => 0];
$parts = [];
foreach (['quantity', 'owner', 'category', 'filter', 'zone'] as $part) {
    $parts[$part] = ['read' => [], 'refused' => []];
}
$remainders = [];
$stops = [];
$anaphora = [];
$seen = [];

foreach ($corpus['cards'] as $card) {
    $number = (string) $card['number'];
    if (isset($seen[$number]) || !is_array($card['english'] ?? null)) {
        continue;
    }
    $seen[$number] = true;
    foreach (['text', 'triggerText'] as $field) {
        $text = $card['english'][$field] ?? null;
        if (!is_string($text) || $text === '') {
            continue;
        }
        ++$sections['total'];
        $tokens = $lexer->lex($text, LANGUAGE)->tokens;
        $sectionGroups = 0;
        $sectionFully = 0;
        $i = 0;
        while ($i < count($tokens)) {
            if ($tokens[$i]->kind === TokenKind::Space) {
                ++$i;
                continue;
            }
            if ($tokens[$i]->kind === TokenKind::ParenOpen) {
                $close = $i;
                while ($close < count($tokens) && !in_array($tokens[$close]->kind, [TokenKind::ParenClose, TokenKind::Newline], true)) {
                    ++$close;
                }
                if (($tokens[$close] ?? null)?->kind === TokenKind::ParenClose) {
                    ++$notes;
                    $i = $close + 1;
                    continue;
                }
            }
            $span = array_slice($tokens, $i);
            $opens = $parser->opens($span, LANGUAGE);
            if ($opens === null) {
                ++$i;
                continue;
            }
            ++$starts;
            $read = $parser->parse($span, 't0', 'target', 'text', LANGUAGE);
            ++$readings[$read->reading->value];
            measure($read, $span, $number, $groups, $parts, $remainders, $stops, $anaphora);
            if (in_array('--unresolved', $argv, true) && $read->node !== null && !$read->isFullyResolved()) {
                fwrite(STDERR, "{$number}\t{$read->node['source']['text']}\t→ " . following($span, $read->consumed, 3) . "\n");
            }
            if ($read->node !== null) {
                ++$sectionGroups;
                $sectionFully += $read->isFullyResolved() ? 1 : 0;
            }
            $i += max(1, $read->consumed);
        }
        if ($sectionGroups > 0) {
            ++$sections['with_groups'];
            $sections['all_fully'] += $sectionGroups === $sectionFully ? 1 : 0;
        }
    }
}
$elapsed = (hrtime(true) - $began) / 1e9;

/**
 * @param list<Token>                                          $span
 * @param array<string, int>                                   $groups
 * @param array<string, array<string, array<string, array{int, string}>>> $parts
 * @param array<string, array{int, string}>                    $remainders
 * @param array<string, array{int, string}>                    $stops
 * @param array<string, array{int, string}>                    $anaphora
 */
function measure(ParsedSelector $read, array $span, string $card, array &$groups, array &$parts, array &$remainders,
    array &$stops, array &$anaphora): void
{
    $next = following($span, $read->consumed, 3);
    if ($read->reading === SelectorReading::Determiner) {
        bump($parts['owner']['refused'], "{$read->owner} → {$next}", $card);

        return;
    }
    if ($read->reading === SelectorReading::Zone) {
        bump($parts['zone']['read'], ($read->direction ?? '—') . ' ' . $read->zone['zone'], $card);

        return;
    }
    foreach ($read->filters as $filter) {
        $key = 'hors groupe : ' . $filter['filter'] . ($filter['comparator'] !== null ? ' ' . $filter['comparator'] : '');
        bump($parts['filter'][$filter['resolved'] ? 'read' : 'refused'], $key, $card);
    }
    if ($read->node === null) {
        if ($read->candidates !== []) {
            bump($parts['category']['refused'], 'ambiguë en tête : ' . following($span, 0, 1), $card);
        }

        return;
    }
    $node = $read->node;
    $groups[$read->isFullyResolved() ? 'fully' : ($node['resolved'] ? 'remainder' : 'unresolved')]++;
    // E4/2.3.1: what a possessive possesses (`this card's [Main] effect`) has no node in the schema 1.1 — left
    // unresolved on purpose, counted apart. Recognised by the MEASUREMENT's pattern, never the parser's.
    $possessed = $node['_unparsed'] ?? [];
    if (count($possessed) === 1 && preg_match('/\beffects?$/u', $possessed[0]['text']) === 1) {
        ++$groups['possessed'];
    }
    if ($node['quantity'] !== null) {
        bump($parts['quantity']['read'], $node['quantity']['quantity'] . ' « ' . shape($node['quantity']['source']['text']) . ' »', $card);
    }
    if ($node['owner'] !== null) {
        bump($parts['owner']['read'], $node['owner'], $card);
    }
    if ($node['categories'] === []) {
        bump($parts['quantity']['refused'], 'sans catégorie → ' . $next, $card);
    } else {
        bump($parts['category'][$node['resolved'] || count($node['categories']) < 2 ? 'read' : 'refused'],
            implode(' + ', $node['categories']), $card);
    }
    $filters = [];
    foreach ($node['filters'] as $filter) {
        // E4/2.3.2: an alternative between two characteristics (`FilterAny`) counts each of its filters.
        array_push($filters, ...(isset($filter['filter']) ? [$filter] : $filter['any']));
    }
    foreach ($filters as $filter) {
        $key = $filter['filter'] . ($filter['comparator'] !== null ? ' ' . $filter['comparator'] : '');
        bump($parts['filter'][$filter['resolved'] ? 'read' : 'refused'],
            $filter['resolved'] ? $key : $key . ' « ' . shape($filter['source']['text']) . ' »', $card);
    }
    if ($read->zone !== null) {
        bump($parts['zone']['read'], $read->direction . ' ' . $read->zone['zone'], $card);
    }
    foreach ($node['_unparsed'] ?? [] as $fragment) {
        bump($remainders, shape($fragment['text']), $card);
    }
    if ($read->anaphora !== null) {
        bump($anaphora, $read->anaphora->value, $card);
    }
    bump($stops, $next, $card);
}

$attempted = $groups['fully'] + $groups['remainder'] + $groups['unresolved'];
$report = [
    'sections' => $sections,
    'starts' => $starts,
    'notes_set_aside' => $notes,
    'readings' => $readings,
    'groups' => $groups + ['total' => $attempted],
    'parts' => array_map(static fn (array $p): array => ['read' => top($p['read'], PART_TOP),
        'refused' => top($p['refused'], PART_TOP), 'read_total' => array_sum(array_column($p['read'], 0)),
        'refused_total' => array_sum(array_column($p['refused'], 0))], $parts),
    'remainders' => top($remainders, TOP),
    'remainder_total' => array_sum(array_column($remainders, 0)),
    'stops' => top($stops, 15),
    'anaphora' => top($anaphora, 5),
    'seconds' => round($elapsed, 2),
];

if (in_array('--json', $argv, true)) {
    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
    exit(0);
}

$pct = static fn (int $a, int $b): string => $b === 0 ? '—' : number_format(100 * $a / $b, 1, ',', ' ') . ' %';
echo "# Le parseur de sélecteurs sur le corpus suivi\n\n";
echo "Sections anglaises : {$sections['total']} · notes entre parenthèses écartées : {$notes} · départs repérés : {$starts} · temps : {$report['seconds']} s\n\n";
echo "| ce que le départ ouvre | départs |\n|---|---|\n";
foreach ($readings as $reading => $count) {
    echo "| `{$reading}` | {$count} |\n";
}
echo "\n| groupes (sélections et comptes) | nombre | part |\n|---|---|---|\n";
echo "| tentés | {$attempted} | 100 % |\n";
echo "| entièrement résolus | {$groups['fully']} | {$pct($groups['fully'], $attempted)} |\n";
echo "| résolus avec reste | {$groups['remainder']} | {$pct($groups['remainder'], $attempted)} |\n";
echo "| non résolus | {$groups['unresolved']} | {$pct($groups['unresolved'], $attempted)} |\n";
echo "| … dont ce qu'un possessif possède (« this card's [Main] effect », schéma 1.1) | {$groups['possessed']} | "
    . "{$pct($groups['possessed'], $attempted)} |\n\n";
echo "Sections à au moins un groupe : {$sections['with_groups']} ; dont tous les groupes sont entièrement résolus : "
    . "{$sections['all_fully']} ({$pct($sections['all_fully'], $sections['with_groups'])}).\n\n";
foreach ($report['parts'] as $part => $data) {
    echo "## {$part} — lues {$data['read_total']}, refusées {$data['refused_total']}\n\n";
    echo "| lue | occ. | exemple | refusée | occ. | exemple |\n|---|---|---|---|---|---|\n";
    for ($r = 0; $r < max(count($data['read']), count($data['refused'])); ++$r) {
        $a = $data['read'][$r] ?? ['', '', ''];
        $b = $data['refused'][$r] ?? ['', '', ''];
        echo "| {$a[0]} | {$a[1]} | {$a[2]} | {$b[0]} | {$b[1]} | {$b[2]} |\n";
    }
    echo "\n";
}
echo "## Les restes (`_unparsed`) — {$report['remainder_total']} fragments\n\n| reste | occ. | exemple |\n|---|---|---|\n";
foreach ($report['remainders'] as [$form, $count, $card]) {
    echo "| `{$form}` | {$count} | {$card} |\n";
}
echo "\n## Ce qui suit un groupe lu\n\n| suite | occ. | exemple |\n|---|---|---|\n";
foreach ($report['stops'] as [$form, $count, $card]) {
    echo "| `{$form}` | {$count} | {$card} |\n";
}
echo "\n## Anaphores\n\n| sorte | occ. | exemple |\n|---|---|---|\n";
foreach ($report['anaphora'] as [$form, $count, $card]) {
    echo "| `{$form}` | {$count} | {$card} |\n";
}
