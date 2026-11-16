<?php

declare(strict_types=1);

/*
 * What the closed dictionaries of the One Piece text compiler cover of the census (one-piece E4/1.3).
 *
 *   docker compose exec -T php php tools/onepiece/ast/dictionary-coverage.php            # Markdown
 *   docker compose exec -T php php tools/onepiece/ast/dictionary-coverage.php --json     # the same, JSON
 *
 * It replays the census of E4/0.2 on the English cache (`var/onepiece/onepiece-cardlist-cache-en/`, no network) and
 * reads, family by family, which census rows an entry's `evidence` names. A row is COVERED when an entry names it,
 * when the census reads it as a keyword of `keywords.json` (`headers`, `inline_brackets`), or when it is covered BY
 * CONSTRUCTION — the absence `—` of a quantity or an owner, a card name resolved against the corpus (⚖️ E4-6), as a
 * category (`[NAME]`) or inline (a bracket the census reads as `nom de carte`), or a COMPOSITION of entries that
 * `selector.json` declares (`Leader or Stage cards`, E4/1.3.1): a row naming two entries is the evidence of neither.
 * The connectors are the segmenter's grammar (E4/2.2), not a dictionary of this task: they are not measured.
 *
 * Share of occurrences = covered occurrences / (filed + unfiled occurrences). Share of cards = the census definition:
 * a card is covered when EVERY form it prints in the family is covered and it prints no unfiled form. The census
 * keeps, per form, the set of cards printing it, but publishes three examples only: this script reads that set
 * through reflection on the census classes, which nothing else does. A measurement, never a test.
 */

use App\Plugin\OnePieceCardGame\Ast\Census\CensusBrackets;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusCoverage;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusFamily;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusTallies;
use App\Plugin\OnePieceCardGame\Ast\Census\FormTally;
use App\Plugin\OnePieceCardGame\Ast\Census\OnePieceCensusCorpusReader;
use App\Plugin\OnePieceCardGame\Ast\Census\OnePieceFormCensus;
use App\Plugin\OnePieceCardGame\Command\OnePieceFetchCardsCommand;
use App\Plugin\OnePieceCardGame\Service\Keyword\BracketExclusions;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;

$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';

const FAMILIES = [
    'headers', 'inline_brackets', 'verbs', 'selector_quantities', 'selector_owners', 'selector_categories',
    'selector_filters', 'zones', 'durations', 'modifiers', 'don_symbols',
];
/** The rows no entry names on purpose, and why. */
const BY_CONSTRUCTION = [
    'selector_quantities' => ['—' => 'aucune quantité imprimée'],
    'selector_owners' => ['—' => 'aucun déterminant imprimé'],
    'selector_categories' => ['[NAME]' => 'nom de carte, résolu contre le corpus (E4-6)'],
];

$dictionary = $root . '/src/Plugin/OnePieceCardGame/Resources/Dictionary/';
$census = new OnePieceFormCensus(new CensusBrackets(
    new OnePieceKeywordExtractor($dictionary . 'keywords.json'),
    new BracketExclusions($dictionary . 'bracket-exclusions.json'),
    $dictionary . 'keywords.json',
));
$corpus = (new OnePieceCensusCorpusReader())->read($root . OnePieceFetchCardsCommand::ENGLISH_CACHE_DIR);
[$lines, $readers] = (new ReflectionMethod($census, 'prepare'))->invoke($census, $corpus);
$tallies = new CensusTallies();
foreach ($lines as $line) {
    $coverage = new CensusCoverage($line->raw);
    foreach ($readers as $reader) {
        $reader->read($line, $tallies, $coverage);
    }
}

$named = [];
$composed = [];
$walk = static function (mixed $node, string $owner) use (&$walk, &$named, &$composed): void {
    if (!is_array($node)) {
        return;
    }
    foreach ($node['compositions'] ?? [] as $composition) {
        foreach ($composition['evidence'] ?? [] as $row) {
            $composed[$row['family']][$row['censusForm']] = true;
        }
    }
    unset($node['compositions']);
    if (isset($node['family'], $node['censusForm'])) {
        $named[$node['family']][$node['censusForm']][] = $owner;

        return;
    }
    $owner = (string) ($node['id'] ?? $node['keyword'] ?? $owner);
    foreach ($node as $child) {
        $walk($child, $owner);
    }
};
foreach (glob($dictionary . '*.json') ?: [] as $file) {
    $walk(json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR), basename($file));
}

$forms = new ReflectionProperty(FormTally::class, 'forms');
$result = [];
foreach (FAMILIES as $name) {
    $family = CensusFamily::from($name);
    /** @var array<string, array{occurrences: int, cards: array<string, true>, details: array<string, int>}> $filed */
    $filed = $forms->getValue($tallies->filed($family));
    $unfiled = $forms->getValue($tallies->unfiled($family));
    $unfiledCards = [];
    $unfiledOccurrences = 0;
    foreach ($unfiled as $data) {
        $unfiledCards += $data['cards'];
        $unfiledOccurrences += $data['occurrences'];
    }
    $total = $unfiledOccurrences;
    $covered = 0;
    $byConstruction = 0;
    $rest = [];
    $uncoveredCards = $unfiledCards;
    $allCards = $unfiledCards;
    foreach ($filed as $form => $data) {
        $form = (string) $form;
        $total += $data['occurrences'];
        $allCards += $data['cards'];
        $keyword = $name === 'headers' || $name === 'inline_brackets'
            ? array_filter(array_keys($data['details']), static fn (string $d): bool => str_starts_with($d, 'mot-clef '))
            : [];
        $cardName = in_array('nom de carte', array_keys($data['details']), true);
        if (isset($named[$name][$form]) || $keyword !== []) {
            $covered += $data['occurrences'];
        } elseif (
            isset(BY_CONSTRUCTION[$name][$form]) || isset($composed[$name][$form])
            || ($name === 'inline_brackets' && $cardName)
        ) {
            $byConstruction += $data['occurrences'];
        } else {
            $rest[] = ['form' => $form, 'occurrences' => $data['occurrences'], 'cards' => count($data['cards'])];
            $uncoveredCards += $data['cards'];
        }
    }
    usort($rest, static fn (array $a, array $b): int => [$b['occurrences'], $a['form']] <=> [$a['occurrences'], $b['form']]);
    $share = static fn (int $part, int $whole): float => $whole === 0 ? 0.0 : round(100 * $part / $whole, 1);
    $result[$name] = [
        'occurrences' => $total,
        'covered' => $covered,
        'byConstruction' => $byConstruction,
        'unfiled' => $unfiledOccurrences,
        'occurrenceShare' => $share($covered + $byConstruction, $total),
        'cards' => count($allCards),
        'cardShare' => $share(count($allCards) - count($uncoveredCards), count($allCards)),
        'rest' => $rest,
    ];
}

if (in_array('--json', $argv, true)) {
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
    exit(0);
}
echo "| famille | occ. | couvertes par une entrée | par construction | non rangées | part des occ. | cartes | part des cartes | restes rangés (formes · occ.) |\n";
echo "|---|---|---|---|---|---|---|---|---|\n";
foreach ($result as $name => $r) {
    printf(
        "| `%s` | %d | %d | %d | %d | %s %% | %d | %s %% | %d · %d |\n",
        $name,
        $r['occurrences'],
        $r['covered'],
        $r['byConstruction'],
        $r['unfiled'],
        $r['occurrenceShare'],
        $r['cards'],
        $r['cardShare'],
        count($r['rest']),
        array_sum(array_column($r['rest'], 'occurrences')),
    );
}
foreach ($result as $name => $r) {
    if ($r['rest'] === []) {
        continue;
    }
    echo "\n**`{$name}`** — restes : ";
    echo implode(' · ', array_map(static fn (array $x): string => "`{$x['form']}` {$x['occurrences']}", $r['rest'])), "\n";
}
