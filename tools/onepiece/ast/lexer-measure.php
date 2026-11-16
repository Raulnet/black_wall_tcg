<?php

declare(strict_types=1);

/*
 * What the lexer of the One Piece text compiler (one-piece E4/2.1) makes of the English corpus, measured.
 *
 *   docker compose exec -T php php tools/onepiece/ast/lexer-measure.php            # Markdown
 *   docker compose exec -T php php tools/onepiece/ast/lexer-measure.php --json     # the same, JSON
 *
 * 1. THE TRACKED CORPUS (`Cards/cards.normalized.json`, the face `english` of each card number — what the compiler
 *    reads, ADR 0208): every section `text` and `triggerText` is lexed in `en`; the tokens per kind, the `unknown`
 *    ones and their characters (with a card), the `[…]` spans filed keyword / card name of the corpus / exclusion /
 *    other, as a header or in the body, the unbalanced delimiters and unpaired parentheses, the gluing back checked on
 *    every section, the time taken.
 * 2. AGAINST THE CENSUS (E4/0.2): the census reads the English CACHE (`var/onepiece/onepiece-cardlist-cache-en/`, no
 *    network), not the tracked corpus. The same lexer is run on the census's own sections (its corpus reader), with
 *    the census's header rule — a run of `[…]` opening a line, separated by spaces or a `/`, stopped by a card name, a
 *    `)` glued to a `[` opening a line —, so that its `headers` / `inline_brackets` counts can be set beside ours, and
 *    the numbers whose sections differ between the two sources are counted.
 *
 * A measurement, never a test: nothing here is asserted.
 */

use App\Plugin\OnePieceCardGame\Ast\Census\OnePieceCensusCorpusReader;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexing\LexedText;
use App\Plugin\OnePieceCardGame\Ast\Lexing\OnePieceTextLexer;
use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Command\OnePieceFetchCardsCommand;
use App\Plugin\OnePieceCardGame\Service\Keyword\BracketExclusions;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;

$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';

const LANGUAGE = 'en';
const EXAMPLES = 5;

$dictionary = $root . '/src/Plugin/OnePieceCardGame/Resources/Dictionary/';
$lexer = new OnePieceTextLexer(new OnePieceLexicon($dictionary), new OnePieceKeywordExtractor($dictionary . 'keywords.json'));
$exclusions = new BracketExclusions($dictionary . 'bracket-exclusions.json');

/** @return array<string, true> */
function nameSet(array $names): array
{
    $set = [];
    foreach ($names as $name) {
        $set[OnePieceKeywordExtractor::normalize((string) $name)] = true;
    }

    return $set;
}

/** keyword | name | exclusion | other */
function bracketClass(Token $token, array $names, BracketExclusions $exclusions): string
{
    return match (true) {
        $token->kind === TokenKind::Keyword => 'keyword',
        isset($names[OnePieceKeywordExtractor::normalize((string) $token->inner)]) => 'name',
        $exclusions->of($token->text) !== null => 'exclusion',
        default => 'other',
    };
}

/**
 * The `[…]` tokens of a section, each marked header or body by the census's rule.
 *
 * @return list<array{Token, bool}>
 */
function brackets(LexedText $lexed, array $names, BracketExclusions $exclusions): array
{
    $marked = [];
    $tokens = $lexed->tokens;
    $lineStart = true;
    $inHeader = false;
    foreach ($tokens as $index => $token) {
        $kind = $token->kind;
        if ($kind === TokenKind::Newline) {
            $lineStart = true;
            $inHeader = false;
            continue;
        }
        if ($kind === TokenKind::ParenClose) {
            // A `)` glued to a `[` opens a new line for the census (CensusSegmenter::GLUE).
            $next = $index + 1;
            while (($tokens[$next] ?? null)?->kind === TokenKind::Space) {
                ++$next;
            }
            $following = $tokens[$next] ?? null;
            if ($following !== null && \in_array($following->kind, [TokenKind::Keyword, TokenKind::CardName], true)) {
                $lineStart = true;
                $inHeader = false;
                continue;
            }
        }
        if ($kind === TokenKind::Keyword || $kind === TokenKind::CardName) {
            $class = bracketClass($token, $names, $exclusions);
            $opens = ($lineStart || $inHeader) && $class !== 'name' && $class !== 'exclusion';
            $marked[] = [$token, $opens];
            $inHeader = $opens;
            $lineStart = false;
            continue;
        }
        if ($kind === TokenKind::Space || ($kind === TokenKind::Slash && $inHeader)) {
            continue;
        }
        $lineStart = false;
        $inHeader = false;
    }

    return $marked;
}

/**
 * @param list<array{string, string, string}> $sections number, section, text
 *
 * @return array<string, mixed>
 */
function measure(OnePieceTextLexer $lexer, array $sections, array $names, BracketExclusions $exclusions): array
{
    $kinds = array_fill_keys(array_map(static fn (TokenKind $k): string => $k->value, TokenKind::cases()), 0);
    $unknown = [];
    $brackets = ['header' => [], 'body' => []];
    $unbalanced = [];
    $parentheses = [];
    $gluing = [];
    $others = [];
    $cards = [];
    $started = hrtime(true);
    foreach ($sections as [$number, $section, $text]) {
        $cards[$number] = true;
        $lexed = $lexer->lex($text, LANGUAGE);
        if ($lexed->text() !== $text) {
            $gluing[] = "{$number} {$section}";
        }
        foreach ($lexed->tokens as $token) {
            ++$kinds[$token->kind->value];
            if ($token->kind === TokenKind::Unknown) {
                $code = sprintf('U+%04X %s', mb_ord($token->text), $token->text);
                $unknown[$code] ??= ['count' => 0, 'example' => $number];
                ++$unknown[$code]['count'];
            }
            if ($token->kind === TokenKind::Unbalanced) {
                $unbalanced[] = "{$number} {$section} « {$token->text} » @{$token->start}";
            }
        }
        foreach ($lexed->unpairedParentheses() as $token) {
            $parentheses[] = "{$number} {$section} « {$token->text} » @{$token->start}";
        }
        foreach (brackets($lexed, $names, $exclusions) as [$token, $header]) {
            $class = bracketClass($token, $names, $exclusions);
            $place = $header ? 'header' : 'body';
            $brackets[$place][$class] = ($brackets[$place][$class] ?? 0) + 1;
            if ($class === 'other') {
                $others[$token->text] ??= $number;
            }
        }
    }
    $elapsed = (hrtime(true) - $started) / 1e6;
    ksort($unknown);

    return [
        'cards' => count($cards),
        'sections' => count($sections),
        'tokens' => array_sum($kinds),
        'kinds' => $kinds,
        'unknown' => $unknown,
        'brackets' => $brackets,
        'otherBrackets' => $others,
        'unbalanced' => $unbalanced,
        'unpairedParentheses' => $parentheses,
        'gluingMismatches' => $gluing,
        'milliseconds' => round($elapsed, 1),
    ];
}

// 1. The tracked corpus.
$corpus = json_decode((string) file_get_contents($root . '/src/Plugin/OnePieceCardGame/Cards/cards.normalized.json'), true, 512, \JSON_THROW_ON_ERROR);
$sections = [];
$englishNames = [];
$tracked = [];
foreach ($corpus['cards'] as $card) {
    $face = $card['english'] ?? null;
    if (!is_array($face)) {
        continue;
    }
    $englishNames[] = $face['name'];
    $tracked[$card['number']] = [$face['text'] ?? null, $face['triggerText'] ?? null];
    foreach (['text' => $face['text'] ?? null, 'triggerText' => $face['triggerText'] ?? null] as $section => $text) {
        if (is_string($text) && $text !== '') {
            $sections[] = [$card['number'], $section, $text];
        }
    }
}
$faces = count($tracked);
$result = ['faces' => $faces, 'corpus' => measure($lexer, $sections, nameSet($englishNames), $exclusions)];

// 2. The census's own sections, read from the English cache.
$cache = $root . OnePieceFetchCardsCommand::ENGLISH_CACHE_DIR;
if (is_dir($cache)) {
    $census = (new OnePieceCensusCorpusReader())->read($cache);
    $censusSections = [];
    $onlyCache = [];
    $onlyCacheSections = [];
    $differ = 0;
    foreach ($census->cards as $card) {
        foreach ($card->sections() as $section => $text) {
            $censusSections[] = [$card->number, $section, $text];
            if (!isset($tracked[$card->number])) {
                $onlyCacheSections[] = [$card->number, $section, $text];
            }
        }
        if (!isset($tracked[$card->number])) {
            $onlyCache[] = $card->number;
        } elseif ($tracked[$card->number] !== [$card->text, $card->trigger]) {
            ++$differ;
        }
    }
    $onlyTracked = count(array_diff_key($tracked, array_flip(array_map(static fn ($c): string => $c->number, $census->cards))));
    $result['census'] = measure($lexer, $censusSections, nameSet($census->names), $exclusions);
    $only = measure($lexer, $onlyCacheSections, nameSet($census->names), $exclusions);
    $result['sources'] = [
        'onlyInCache' => $onlyCache,
        'onlyInCacheWithText' => $only['cards'],
        'onlyInCacheBrackets' => $only['brackets'],
        'onlyInCorpus' => $onlyTracked,
        'sectionsDiffer' => $differ,
    ];
}

if (in_array('--json', $argv, true)) {
    echo json_encode($result, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES), "\n";

    exit(0);
}

$line = static fn (array $cells): string => '| ' . implode(' | ', $cells) . " |\n";
$c = $result['corpus'];
echo "## Corpus suivi — {$faces} faces anglaises, {$c['sections']} sections, {$c['tokens']} jetons, {$c['milliseconds']} ms\n\n";
echo $line(['genre', 'jetons']), $line(['---', '---:']);
foreach ($c['kinds'] as $kind => $count) {
    echo $line(["`{$kind}`", number_format($count, 0, ',', ' ')]);
}
echo "\n### `unknown`\n\n";
foreach ($c['unknown'] as $code => $data) {
    echo "- {$code} : {$data['count']} (ex. {$data['example']})\n";
}
echo $c['unknown'] === [] ? "aucun\n" : '';
foreach (['corpus' => 'Corpus suivi', 'census' => 'Sections du recensement (cache)'] as $key => $title) {
    if (!isset($result[$key])) {
        continue;
    }
    $m = $result[$key];
    echo "\n### Crochets — {$title} ({$m['cards']} numéros, {$m['sections']} sections)\n\n";
    echo $line(['place', 'mot-clef', 'nom du corpus', 'exclusion', 'autre', 'total']), $line(['---', '---:', '---:', '---:', '---:', '---:']);
    foreach ($m['brackets'] as $place => $classes) {
        $total = array_sum($classes);
        echo $line([$place, $classes['keyword'] ?? 0, $classes['name'] ?? 0, $classes['exclusion'] ?? 0, $classes['other'] ?? 0, $total]);
    }
    foreach ($m['otherBrackets'] as $text => $number) {
        echo "- autre : `{$text}` ({$number})\n";
    }
}
echo "\n### Non fermés\n\n";
echo '- délimiteurs `unbalanced` : ' . count($c['unbalanced']) . ($c['unbalanced'] === [] ? '' : ' — ' . implode(' ; ', $c['unbalanced'])) . "\n";
echo '- parenthèses sans paire : ' . count($c['unpairedParentheses']) . ($c['unpairedParentheses'] === [] ? '' : ' — ' . implode(' ; ', $c['unpairedParentheses'])) . "\n";
echo '- recollage : ' . count($c['gluingMismatches']) . ' écart(s) sur ' . $c['sections'] . " sections\n";
if (isset($result['sources'])) {
    $s = $result['sources'];
    $sum = static fn (array $classes): int => array_sum($classes);
    echo "\n### Les deux sources\n\n";
    echo '- numéros du cache absents du corpus : ' . count($s['onlyInCache'])
        . " ({$s['onlyInCacheWithText']} avec un texte) — " . implode(', ', $s['onlyInCache']) . "\n";
    echo '- leurs crochets : ' . $sum($s['onlyInCacheBrackets']['header']) . ' en-têtes, '
        . $sum($s['onlyInCacheBrackets']['body']) . " dans le corps\n";
    echo "- numéros du corpus absents du cache : {$s['onlyInCorpus']}\n";
    echo "- numéros communs dont les sections diffèrent : {$s['sectionsDiffer']}\n";
}
