<?php

declare(strict_types=1);

/*
 * What the cost parser of the One Piece text compiler (one-piece E4/2.5) makes of the English corpus, measured.
 *
 *   docker compose exec -T php php tools/onepiece/ast/cost-measure.php            # Markdown
 *   docker compose exec -T php php tools/onepiece/ast/cost-measure.php --json     # the same, JSON
 *
 * 1. THE TRACKED CORPUS (`Cards/cards.normalized.json`, the face `english` of each card number, ADR 0208): every
 *    section `text` and `triggerText` is lexed and segmented in `en`, and every cost the segmenter cuts is parsed:
 *    the costs (optional or not), fully resolved, resolved with text or a node left, unresolved (no action read);
 *    the actions by kind (circled symbol, `DON!! −X`, instruction by verb, instruction with no verb), the objects of
 *    an elided verb, the anaphoras; the `Cost` nodes the schema 1.1 accepts; the twenty most frequent forms of a cost
 *    not fully resolved, with a card; the time spent in the cost parser alone (lexing and segmenting excluded), and
 *    whether a second reading gives the same node to the byte.
 * 2. AGAINST THE CENSUS (E4/0.2), which reads the English CACHE (`var/onepiece/onepiece-cardlist-cache-en/`, no
 *    network): the same counts on the census's own sections, beside its `costs` family.
 *
 * A measurement, never a test: nothing here is asserted.
 */

use App\Plugin\OnePieceCardGame\Ast\Census\OnePieceCensusCorpusReader;
use App\Plugin\OnePieceCardGame\Ast\Cost\OnePieceCostParser;
use App\Plugin\OnePieceCardGame\Ast\Cost\ParsedCost;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexing\OnePieceTextLexer;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\OnePieceEffectSegmenter;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Command\OnePieceFetchCardsCommand;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;

$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';

const LANGUAGE = 'en';
const TOP = 20;

$dictionary = $root . '/src/Plugin/OnePieceCardGame/Resources/Dictionary';
$lexicon = new OnePieceLexicon($dictionary);
$lexer = new OnePieceTextLexer($lexicon, new OnePieceKeywordExtractor($dictionary . '/keywords.json'));
$segmenter = new OnePieceEffectSegmenter($lexicon, $dictionary);
$parser = new OnePieceCostParser($lexicon, new OnePieceSelectorParser($lexicon, $dictionary), $dictionary);
$plugin = $root . '/src/Plugin/OnePieceCardGame';
$schema = json_decode((string) file_get_contents($plugin . '/Resources/Schema/CardAst.schema.json'), true);
$costSchema = ['$ref' => '#/$defs/Cost', '$defs' => $schema['$defs']];

function bump(array &$counts, string $key, int $by = 1): void
{
    $counts[$key] = ($counts[$key] ?? 0) + $by;
}

/** A form of a stretch of text: its digits as `N`, its white space as one space. */
function form(string $text): string
{
    return trim((string) preg_replace(['/\d+/', '/\s+/u'], ['N', ' '], $text));
}

function tallyAction(array $action, array &$m): void
{
    if (isset($action['symbol'])) {
        bump($m['actions'], 'symbole cerclé (`' . $action['symbol'] . '`)');

        return;
    }
    if (isset($action['keyword'])) {
        bump($m['actions'], '`' . $action['keyword'] . '`');

        return;
    }
    $instruction = $action['instruction'];
    bump($m['actions'], 'instruction');
    bump($m['verbs'], $instruction['verb'] ?? '(aucun verbe lu)');
    $instruction['optional'] && bump($m['parts'], 'instructions optionnelles dans un coût (« you may » au milieu)');
    $instruction['link'] === 'and' && bump($m['parts'], 'actions liées par `and`');
    $target = $instruction['target'];
    $target !== null && $target['source']['start'] === $instruction['source']['start']
        && bump($m['parts'], 'objets d\'un verbe élidé (« … and this Character »)');
    isset($instruction['_unparsed']) && bump($m['parts'], 'instructions avec texte laissé (`_unparsed`)');
    $instruction['resolved'] || bump($m['parts'], 'instructions non résolues');
}

/**
 * @param list<array{string, string, string}> $sections card, section, text
 */
function measure(
    OnePieceTextLexer $lexer,
    OnePieceEffectSegmenter $segmenter,
    OnePieceCostParser $parser,
    array $costSchema,
    array $sections,
): array {
    $m = ['sections' => 0, 'costs' => 0, 'optional' => 0, 'status' => [ParsedCost::RESOLVED => 0,
        ParsedCost::PARTIAL => 0, ParsedCost::UNRESOLVED => 0], 'actions' => [], 'verbs' => [], 'parts' => [],
        'perCost' => [], 'anaphora' => 0, 'schemaValid' => 0, 'schemaErrors' => [], 'forms' => [],
        'milliseconds' => 0, 'nanoseconds' => 0, 'deterministic' => true];
    foreach ($sections as [$card, $section, $text]) {
        ++$m['sections'];
        $segmented = $segmenter->segment($lexer->lex($text, LANGUAGE));
        foreach ($segmented->segments as $index => $segment) {
            if ($segment->cost === null) {
                continue;
            }
            $prefix = ($section === 'text' ? 't' : 'g') . $index;
            $started = hrtime(true);
            $parsed = $parser->parse($segment->cost, $prefix, $section, LANGUAGE);
            $m['nanoseconds'] += hrtime(true) - $started;
            tallyCost($parsed, $card, $costSchema, $m);
            $again = $parser->parse($segment->cost, $prefix, $section, LANGUAGE);
            $m['deterministic'] = $m['deterministic'] && json_encode($again->node) === json_encode($parsed->node);
        }
    }
    $m['milliseconds'] = intdiv($m['nanoseconds'], 1_000_000);
    foreach (['actions', 'verbs'] as $key) {
        arsort($m[$key]);
    }
    ksort($m['perCost'], SORT_NUMERIC);
    uasort($m['forms'], static fn (array $a, array $b): int => $b['count'] <=> $a['count']);

    return $m;
}

function tallyCost(ParsedCost $parsed, string $card, array $costSchema, array &$m): void
{
    ++$m['costs'];
    $parsed->node['optional'] && ++$m['optional'];
    ++$m['status'][$parsed->status()];
    bump($m['perCost'], (string) count($parsed->actions()));
    foreach ($parsed->actions() as $action) {
        tallyAction($action, $m);
    }
    $m['anaphora'] += count($parsed->anaphora);
    $errors = JsonSchemaSubset::validate($parsed->node, $costSchema);
    if ($errors === []) {
        ++$m['schemaValid'];
    } else {
        $m['schemaErrors'][] = "{$card} {$parsed->node['id']}: " . $errors[0];
    }
    if ($parsed->status() !== ParsedCost::RESOLVED) {
        $key = $parsed->status() . ' · ' . form($parsed->node['source']['text']);
        $m['forms'][$key] ??= ['count' => 0, 'card' => $card];
        ++$m['forms'][$key]['count'];
    }
}

// 1. The tracked corpus.
$corpus = json_decode((string) file_get_contents($plugin . '/Cards/cards.normalized.json'), true);
$sections = [];
foreach ($corpus['cards'] as $card) {
    foreach (['text' => 'text', 'triggerText' => 'trigger'] as $field => $name) {
        $text = $card['english'][$field] ?? null;
        if ($text !== null) {
            $sections[] = [$card['number'], $name, $text];
        }
    }
}
$result = ['corpus' => measure($lexer, $segmenter, $parser, $costSchema, $sections)];

// 2. The census's own sections, read from the English cache.
$cache = $root . OnePieceFetchCardsCommand::ENGLISH_CACHE_DIR;
if (is_dir($cache)) {
    $censusSections = [];
    foreach ((new OnePieceCensusCorpusReader())->read($cache)->cards as $card) {
        foreach ($card->sections() as $section => $text) {
            $censusSections[] = [$card->number, $section, $text];
        }
    }
    $result['census'] = measure($lexer, $segmenter, $parser, $costSchema, $censusSections);
}

if (in_array('--json', $argv, true)) {
    echo json_encode($result, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES), "\n";

    exit(0);
}

$line = static fn (array $cells): string => '| ' . implode(' | ', $cells) . " |\n";
$share = static fn (int $part, int $whole): string => $whole === 0 ? '—'
    : str_replace('.', ',', (string) round(100 * $part / $whole, 1)) . ' %';
$c = $result['corpus'];
echo "## Corpus suivi — {$c['sections']} sections, {$c['costs']} coûts ({$c['optional']} optionnels), "
    . "{$c['milliseconds']} ms de lecture des coûts\n\n";
echo $line(['coûts', 'nombre', 'part']), $line(['---', '---:', '---:']);
foreach (['entièrement résolus' => ParsedCost::RESOLVED, 'résolus avec reste' => ParsedCost::PARTIAL,
    'non résolus (aucune action lue)' => ParsedCost::UNRESOLVED] as $label => $status) {
    echo $line([$label, $c['status'][$status], $share($c['status'][$status], $c['costs'])]);
}
echo $line(['nœuds `Cost` acceptés par le schéma 1.1', $c['schemaValid'], $share($c['schemaValid'], $c['costs'])]);
echo $line(['anaphores (`refersTo` à compléter)', $c['anaphora'], '']);
echo $line(['déterministe (deux lectures égales à l\'octet)', $c['deterministic'] ? 'oui' : 'NON', '']);
echo "\n" . $line(['actions par coût', 'coûts']) . $line(['---:', '---:']);
foreach ($c['perCost'] as $count => $costs) {
    echo $line([$count, $costs]);
}
echo "\n" . $line(['action', 'nombre']) . $line(['---', '---:']);
foreach ($c['actions'] as $kind => $count) {
    echo $line([$kind, $count]);
}
echo "\n" . $line(['verbe d\'une instruction de coût', 'nombre']) . $line(['---', '---:']);
foreach ($c['verbs'] as $verb => $count) {
    echo $line([str_starts_with($verb, '(') ? $verb : "`{$verb}`", $count]);
}
echo "\n" . $line(['partie', 'nombre']) . $line(['---', '---:']);
foreach ($c['parts'] as $part => $count) {
    echo $line([$part, $count]);
}
echo "\n### Les " . TOP . " formes de coût non entièrement résolues les plus fréquentes\n\n";
echo $line(['forme', 'occ.', 'exemple']), $line(['---', '---:', '---']);
foreach (array_slice($c['forms'], 0, TOP, true) as $form => ['count' => $count, 'card' => $card]) {
    echo $line(['`' . str_replace('|', '\|', $form) . '`', $count, $card]);
}
if ($c['schemaErrors'] !== []) {
    echo "\nRefusés par le schéma : " . implode(' ; ', array_slice($c['schemaErrors'], 0, 10)) . "\n";
}
if (isset($result['census'])) {
    $s = $result['census'];
    echo "\n## Contre le recensement (cache anglais)\n\n";
    echo $line(['', 'corpus suivi', 'cache']), $line(['---', '---:', '---:']);
    echo $line(['sections', $c['sections'], $s['sections']]);
    echo $line(['coûts', $c['costs'], $s['costs']]);
    echo $line(['dont optionnels', $c['optional'], $s['optional']]);
    foreach ([ParsedCost::RESOLVED, ParsedCost::PARTIAL, ParsedCost::UNRESOLVED] as $status) {
        echo $line([$status, $c['status'][$status], $s['status'][$status]]);
    }
}
