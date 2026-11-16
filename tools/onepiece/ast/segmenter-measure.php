<?php

declare(strict_types=1);

/*
 * What the effect segmenter of the One Piece text compiler (one-piece E4/2.2) makes of the English corpus, measured.
 *
 *   docker compose exec -T php php tools/onepiece/ast/segmenter-measure.php            # Markdown
 *   docker compose exec -T php php tools/onepiece/ast/segmenter-measure.php --json     # the same, JSON
 *
 * 1. THE TRACKED CORPUS (`Cards/cards.normalized.json`, the face `english` of each card number, ADR 0208): every
 *    section `text` and `triggerText` is lexed and segmented in `en`; the effects per section (distribution), the
 *    sections whose parts tile the text exactly, the parts by kind (windows by role, restrictions bracketed or not,
 *    effect keywords, text windows, conditions of an effect or of a clause, costs optional or not, clauses by link,
 *    options), the notes dropped and kept (each kept text and its count), the unsegmented parts (count, share of
 *    sections, the twenty most frequent forms with a card), the colons that close no cost, by case.
 * 2. AGAINST THE CENSUS (E4/0.2), which reads the English CACHE (`var/onepiece/onepiece-cardlist-cache-en/`, no
 *    network), not the tracked corpus: the same counts on the census's own sections, set beside its
 *    `header_combinations`, `costs` and `parentheses` totals, so that a gap is either the source or the reading.
 *
 * A measurement, never a test: nothing here is asserted.
 */

use App\Plugin\OnePieceCardGame\Ast\Census\OnePieceCensusCorpusReader;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexing\OnePieceTextLexer;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\Clause;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\OnePieceEffectSegmenter;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\PartKind;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\SegmentedSection;
use App\Plugin\OnePieceCardGame\Command\OnePieceFetchCardsCommand;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;

$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';

const LANGUAGE = 'en';
const TOP = 20;

$dictionary = $root . '/src/Plugin/OnePieceCardGame/Resources/Dictionary';
$lexicon = new OnePieceLexicon($dictionary);
$lexer = new OnePieceTextLexer($lexicon, new OnePieceKeywordExtractor($dictionary . '/keywords.json'));
$segmenter = new OnePieceEffectSegmenter($lexicon, $dictionary);
$roles = [];
foreach (json_decode((string) file_get_contents($dictionary . '/keywords.json'), true)['keywords'] as $keyword) {
    $roles[$keyword['id']] = $keyword['role'];
}

function bump(array &$counts, string $key, int $by = 1): void
{
    $counts[$key] = ($counts[$key] ?? 0) + $by;
}

/** A form of a stretch of text: its digits as `N`, its white space as one space. */
function form(string $text): string
{
    return trim((string) preg_replace(['/\d+/', '/\s+/u'], ['N', ' '], $text));
}

/** @param list<Clause> $clauses */
function clauses(array $clauses, array &$m): void
{
    foreach ($clauses as $clause) {
        bump($m['clauses'], $clause->link->value ?? 'aucun');
        bump($m['parts'], 'clauses');
        $clause->condition !== null && bump($m['parts'], 'conditions (d\'une clause)');
        $clause->optional && bump($m['parts'], 'clauses optionnelles (« you may »)');
        $clause->replacement && bump($m['parts'], 'clauses closes par « instead »');
        if ($clause->options !== []) {
            bump($m['parts'], 'listes d\'options');
            bump($m['parts'], 'options', count($clause->options));
            foreach ($clause->options as $option) {
                clauses($option->clauses, $m);
            }
        }
    }
}

/**
 * @param list<array{string, string, string}> $sections card, section, text
 */
function measure(OnePieceTextLexer $lexer, OnePieceEffectSegmenter $segmenter, array $roles, array $sections): array
{
    $m = ['sections' => 0, 'segments' => 0, 'covered' => 0, 'notCovered' => [], 'perSection' => [], 'parts' => [],
        'windows' => [], 'clauses' => [], 'kept' => [], 'dropped' => [], 'unsegmented' => [], 'reasons' => [],
        'withUnsegmented' => 0, 'colons' => [], 'headed' => 0, 'costs' => 0, 'parentheses' => 0, 'colonTokens' => 0,
        'milliseconds' => 0];
    $started = hrtime(true);
    foreach ($sections as [$card, $section, $text]) {
        $lexed = $lexer->lex($text, LANGUAGE);
        $segmented = $segmenter->segment($lexed);
        ++$m['sections'];
        bump($m['perSection'], (string) count($segmented->segments));
        $m['segments'] += count($segmented->segments);
        $segmented->covers($text) ? ++$m['covered'] : $m['notCovered'][] = "{$card} {$section}";
        tally($segmented, $card, $roles, $m);
        foreach ($lexed->tokens as $token) {
            $token->kind === TokenKind::Colon && ++$m['colonTokens'];
            if ($token->kind === TokenKind::Keyword && str_contains($token->text, ':')) {
                bump($m['colons'], 'dans un mot-clef entre crochets (`[Activate: Main]`)');
            }
        }
    }
    $m['milliseconds'] = intdiv(hrtime(true) - $started, 1_000_000);
    ksort($m['perSection'], SORT_NUMERIC);
    foreach (['kept', 'dropped', 'unsegmented'] as $key) {
        uasort($m[$key], static fn (array $a, array $b): int => $b['count'] <=> $a['count']);
    }

    return $m;
}

function tally(SegmentedSection $segmented, string $card, array $roles, array &$m): void
{
    $unsegmented = false;
    foreach ($segmented->segments as $segment) {
        $segment->windows !== [] || $segment->restrictions !== [] || $segment->effectKeywords !== []
            ? ++$m['headed'] : null;
        foreach ($segment->windows as $window) {
            bump($m['windows'], $roles[$window->keyword] ?? '?');
        }
        foreach ($segment->restrictions as $restriction) {
            bump($m['parts'], $restriction->tokens[0]->kind === TokenKind::Keyword
                ? 'restrictions entre crochets' : 'restrictions sans crochets');
        }
        bump($m['parts'], 'mots-clefs d\'effet seuls', count($segment->effectKeywords));
        count($segment->windows) > 1 && bump($m['parts'], 'effets à plusieurs fenêtres');
        $segment->textWindow !== null && bump($m['parts'], 'fenêtres sans crochets');
        $segment->condition !== null && bump($m['parts'], 'conditions (d\'en-tête)');
        $segment->accordingToRules && bump($m['parts'], 'effets « according to the rules »');
        if ($segment->cost !== null) {
            ++$m['costs'];
            bump($m['parts'], $segment->cost->optional ? 'coûts optionnels' : 'coûts non optionnels');
        }
        $segment->clauses === [] && bump($m['parts'], 'effets sans clause');
        clauses($segment->clauses, $m);
        foreach ($segment->parts as $part) {
            $text = $part->text();
            match ($part->kind) {
                PartKind::NoteKept => tallyForm($m['kept'], $text, $card),
                PartKind::NoteDropped => tallyForm($m['dropped'], $part->keyword ?? $part->symbol ?? '?', $card),
                PartKind::Unsegmented => tallyForm($m['unsegmented'], $part->reason?->value . ' · ' . form($text),
                    $card),
                PartKind::ListColon => bump($m['colons'], 'annonce une liste d\'options'),
                default => null,
            };
            if ($part->kind === PartKind::Unsegmented) {
                $unsegmented = true;
                bump($m['reasons'], (string) $part->reason?->value);
                str_contains($text, ':') && bump($m['colons'], 'non rangé (`stray_colon`)');
            }
            if (in_array($part->kind, [PartKind::NoteKept, PartKind::NoteDropped], true)) {
                ++$m['parentheses'];
                str_contains($text, ':') && bump($m['colons'], 'dans une note entre parenthèses');
            }
        }
    }
    $unsegmented && ++$m['withUnsegmented'];
}

function tallyForm(array &$forms, string $form, string $card): void
{
    $forms[$form] ??= ['count' => 0, 'example' => $card];
    ++$forms[$form]['count'];
}

// 1. The tracked corpus.
$corpusFile = $root . '/src/Plugin/OnePieceCardGame/Cards/cards.normalized.json';
$corpus = json_decode((string) file_get_contents($corpusFile), true);
$sections = [];
foreach ($corpus['cards'] as $card) {
    foreach (['text' => 'text', 'triggerText' => 'trigger'] as $field => $name) {
        $text = $card['english'][$field] ?? null;
        if ($text !== null) {
            $sections[] = [$card['number'], $name, $text];
        }
    }
}
$result = ['corpus' => measure($lexer, $segmenter, $roles, $sections)];

// 2. The census's own sections, read from the English cache.
$cache = $root . OnePieceFetchCardsCommand::ENGLISH_CACHE_DIR;
if (is_dir($cache)) {
    $censusSections = [];
    foreach ((new OnePieceCensusCorpusReader())->read($cache)->cards as $card) {
        foreach ($card->sections() as $section => $text) {
            $censusSections[] = [$card->number, $section, $text];
        }
    }
    $result['census'] = measure($lexer, $segmenter, $roles, $censusSections);
}

if (in_array('--json', $argv, true)) {
    echo json_encode($result, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES), "\n";

    exit(0);
}

$line = static fn (array $cells): string => '| ' . implode(' | ', $cells) . " |\n";
$n = static fn (int $value): string => number_format($value, 0, ',', ' ');
$c = $result['corpus'];
echo "## Corpus suivi — {$c['sections']} sections, {$c['segments']} effets, {$c['milliseconds']} ms\n\n";
echo "- sections au recouvrement exact : {$c['covered']} / {$c['sections']}"
    . ($c['notCovered'] === [] ? '' : ' — ' . implode(', ', $c['notCovered'])) . "\n";
$share = round(100 * $c['withUnsegmented'] / max(1, $c['sections']), 1);
echo "- sections avec une partie `unsegmented` : {$c['withUnsegmented']} ({$share} %)\n\n";
echo "### Effets par section\n\n", $line(['effets', 'sections']), $line(['---:', '---:']);
foreach ($c['perSection'] as $count => $sectionsWith) {
    echo $line([$count, $n($sectionsWith)]);
}
echo "\n### Parties\n\n", $line(['partie', 'occurrences']), $line(['---', '---:']);
foreach ($c['windows'] as $role => $count) {
    echo $line(["fenêtres entre crochets `{$role}`", $n($count)]);
}
foreach ($c['parts'] as $kind => $count) {
    echo $line([$kind, $n($count)]);
}
foreach ($c['clauses'] as $link => $count) {
    echo $line(["clauses de lien `{$link}`", $n($count)]);
}
echo "\n### Deux-points qui ne ferment pas un coût\n\n";
echo "Jetons `colon` : {$n($c['colonTokens'])}, dont {$n($c['costs'])} ferment un coût.\n\n", $line(['cas', 'occurrences']), $line(['---', '---:']);
foreach ($c['colons'] as $case => $count) {
    echo $line([$case, $n($count)]);
}
echo "\n### Parenthèses écartées (2.8.4.1), par ce qu'elles expliquent\n\n";
echo $line(['mot-clef ou symbole', 'notes', 'exemple']);
echo $line(['---', '---:', '---']);
foreach ($c['dropped'] as $form => $data) {
    echo $line(["`{$form}`", $n($data['count']), $data['example']]);
}
echo "\n### Parenthèses gardées (2.8.4.2)\n\n";
echo $line(['texte', 'occurrences', 'exemple']), $line(['---', '---:', '---']);
foreach ($c['kept'] as $form => $data) {
    echo $line(["`{$form}`", $n($data['count']), $data['example']]);
}
echo $c['kept'] === [] ? "aucune\n" : '';
echo "\n### Parties `unsegmented` — " . $n(array_sum($c['reasons'])) . " parties\n\n";
foreach ($c['reasons'] as $reason => $count) {
    echo "- `{$reason}` : {$n($count)}\n";
}
echo "\n", $line(['raison · forme', 'occurrences', 'exemple']), $line(['---', '---:', '---']);
foreach (array_slice($c['unsegmented'], 0, TOP, true) as $form => $data) {
    echo $line(['`' . str_replace('|', '\|', $form) . '`', $n($data['count']), $data['example']]);
}
if (isset($result['census'])) {
    $s = $result['census'];
    echo "\n## Sections du recensement (cache) — {$s['sections']} sections, {$s['segments']} effets\n\n";
    echo $line(['', 'corpus suivi', 'cache']), $line(['---', '---:', '---:']);
    echo $line(['sections', $n($c['sections']), $n($s['sections'])]);
    echo $line(['effets à en-tête entre crochets', $n($c['headed']), $n($s['headed'])]);
    echo $line(['coûts', $n($c['costs']), $n($s['costs'])]);
    echo $line(['parenthèses (écartées + gardées)', $n($c['parentheses']), $n($s['parentheses'])]);
    echo $line(['sections au recouvrement exact', $n($c['covered']), $n($s['covered'])]);
}
