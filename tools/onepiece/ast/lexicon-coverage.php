<?php

declare(strict_types=1);

/*
 * What the English lexicon of the One Piece text compiler recognises (one-piece E4/1.4), measured two ways.
 *
 *   docker compose exec -T php php tools/onepiece/ast/lexicon-coverage.php            # Markdown
 *   docker compose exec -T php php tools/onepiece/ast/lexicon-coverage.php --json     # the same, JSON
 *
 * 1. AGAINST THE CENSUS (E4/0.2), family by family: the census is replayed on the English cache
 *    (`var/onepiece/onepiece-cardlist-cache-en/`, no network), each row's normalised form is given back a printed
 *    value (`N` → `1`, `{T}` → `{Navy}`, `[NAME]` → `[Nami]`, `…` → nothing, or `it` inside `set … as active`) and
 *    TILED by the lexicon (`lexicon-tiling.php`). A row is RECOGNISED when every word of it is covered. Share of
 *    occurrences = recognised occurrences / (filed + unfiled); share of cards = the census definition (a card is
 *    recognised when every form it prints in the family is). The card sets are read through reflection on the census
 *    classes, as `dictionary-coverage.php` does.
 * 2. ON THE REAL TEXT: a hundred card numbers drawn at a fixed seed from the same corpus; their text and `[Trigger]`,
 *    notes between parentheses set aside and counted (⚖️ E4-5), tiled; a word not covered is the REST.
 *
 * A measurement, never a test: nothing here is asserted.
 */

use App\Plugin\OnePieceCardGame\Ast\Census\CensusBrackets;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusCoverage;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusFamily;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusForm;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusTallies;
use App\Plugin\OnePieceCardGame\Ast\Census\FormTally;
use App\Plugin\OnePieceCardGame\Ast\Census\OnePieceCensusCorpusReader;
use App\Plugin\OnePieceCardGame\Ast\Census\OnePieceFormCensus;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Command\OnePieceFetchCardsCommand;
use App\Plugin\OnePieceCardGame\Service\Keyword\BracketExclusions;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;

$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';
require __DIR__ . '/lexicon-tiling.php';

const FAMILIES = [
    'headers', 'inline_brackets', 'verbs', 'selector_quantities', 'selector_owners', 'selector_categories',
    'selector_filters', 'zones', 'durations', 'modifiers', 'don_symbols',
];
/** The rows that are the ABSENCE of a part (no quantity, no owner printed): nothing to recognise. */
const ABSENT = '—';
const SEED = 'one-piece-E4-1.4';
const SAMPLE = 100;
const EXAMPLES = 20;

$dictionary = $root . '/src/Plugin/OnePieceCardGame/Resources/Dictionary/';
$table = (new OnePieceLexicon($dictionary))->table('en');
$tiler = new LexiconTiler($table);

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

/** A census form given back a printed value of each class, so that the lexicon can tile it. */
$printed = static function (string $form): string {
    $form = str_replace('set … as active', 'set it as active', $form);
    $form = trim(str_replace('…', '', $form));
    $form = str_replace(['[NAME]', '{T}', '"Q"', '<A>', 'DON(N)', 'COLOR'], ['[Nami]', '{Navy}', '"CP"', '<Slash>', '①', 'red'], $form);

    return (string) preg_replace('/(?<![A-Za-z])N(?![a-z])/', '1', $form);
};
$uncovered = static function (array $tiling): array {
    return array_values(array_map(
        static fn (array $w): string => $w['word'],
        array_filter($tiling['words'], static fn (array $w): bool => !$w['covered']),
    ));
};
$share = static fn (int $part, int $whole): float => $whole === 0 ? 0.0 : round(100 * $part / $whole, 1);

$forms = new ReflectionProperty(FormTally::class, 'forms');
$families = [];
$rest = [];
foreach (FAMILIES as $name) {
    $family = CensusFamily::from($name);
    $rows = [];
    foreach ([$tallies->filed($family), $tallies->unfiled($family)] as $tally) {
        foreach ($forms->getValue($tally) as $form => $data) {
            $rows[] = [(string) $form, $data];
        }
    }
    $total = $recognised = 0;
    $allCards = $missedCards = [];
    $absent = 0;
    $restRows = [];
    foreach ($rows as [$form, $data]) {
        $total += $data['occurrences'];
        $allCards += $data['cards'];
        if ($form === ABSENT) {
            $absent += $data['occurrences'];
            $recognised += $data['occurrences'];
            continue;
        }
        $left = $uncovered($tiler->tile($printed($form)));
        if ($left === []) {
            $recognised += $data['occurrences'];
            continue;
        }
        $missedCards += $data['cards'];
        $restRows[] = ['form' => $form, 'occurrences' => $data['occurrences'], 'words' => $left];
        foreach ($left as $word) {
            $key = CensusForm::normalize($word);
            $rest[$key] = ($rest[$key] ?? 0) + $data['occurrences'];
        }
    }
    usort($restRows, static fn (array $a, array $b): int => [$b['occurrences'], $a['form']] <=> [$a['occurrences'], $b['form']]);
    $families[$name] = [
        'occurrences' => $total,
        'recognised' => $recognised,
        'absent' => $absent,
        'occurrenceShare' => $share($recognised, $total),
        'cards' => count($allCards),
        'cardShare' => $share(count($allCards) - count($missedCards), count($allCards)),
        'rows' => count($rows),
        'rest' => $restRows,
    ];
}
arsort($rest);

// 2. A hundred real texts at a fixed seed.
$numbers = [];
foreach ($corpus->cards as $card) {
    if ($card->sections() !== []) {
        $numbers[] = $card->number;
    }
}
sort($numbers);
$randomizer = new Random\Randomizer(new Random\Engine\Mt19937(crc32(SEED)));
$sample = array_slice($randomizer->shuffleArray($numbers), 0, SAMPLE);
sort($sample);
$byNumber = [];
foreach ($corpus->cards as $card) {
    $byNumber[$card->number] = $card;
}
$words = $left = $notes = $clean = 0;
$textRest = [];
$examples = [];
foreach ($sample as $number) {
    $text = implode("\n", $byNumber[$number]->sections());
    $text = (string) preg_replace_callback('/\([^()]*\)/u', static function () use (&$notes): string {
        ++$notes;

        return ' ';
    }, $text);
    $tiling = $tiler->tile($text);
    $missing = $uncovered($tiling);
    $words += count($tiling['words']);
    $left += count($missing);
    if ($missing === []) {
        ++$clean;
    }
    foreach ($missing as $word) {
        $key = CensusForm::normalize($word);
        $textRest[$key] = ($textRest[$key] ?? 0) + 1;
    }
    $examples[] = ['card' => $number, 'missing' => $missing];
}
arsort($textRest);

$ambiguities = ['choice' => 0, 'compound' => 0];
foreach ($table->ambiguities as $ambiguity) {
    ++$ambiguities[$ambiguity->relation];
}
$byDictionary = [];
$formCount = 0;
foreach ($table->entries() as $entry) {
    $count = count($table->forms($entry));
    $byDictionary[$entry->dictionary] = ($byDictionary[$entry->dictionary] ?? 0) + $count;
    $formCount += $count;
}
$result = [
    'forms' => $formCount,
    'distinctForms' => count($table->table()),
    'formsByDictionary' => $byDictionary,
    'ambiguities' => $ambiguities,
    'unprinted' => array_map(static fn ($u): string => $u->entry->key(), $table->unprinted),
    'families' => $families,
    'censusRest' => array_slice($rest, 0, 40, true),
    'sample' => [
        'seed' => SEED,
        'texts' => count($sample),
        'words' => $words,
        'uncovered' => $left,
        'wordShare' => $share($words - $left, $words),
        'textsWithoutRest' => $clean,
        'notesSetAside' => $notes,
        'rest' => array_slice($textRest, 0, 40, true),
        'examples' => array_slice(array_values(array_filter($examples, static fn (array $e): bool => $e['missing'] !== [])), 0, EXAMPLES),
    ],
];

if (in_array('--json', $argv, true)) {
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
    exit(0);
}
$tick = static fn (string $s): string => '`' . str_replace('`', "'", $s) . '`';
printf("Formes : **%d** (%d distinctes) — ambiguïtés déclarées : %d `choice`, %d `compound`.\n\n", $formCount, $result['distinctForms'], $ambiguities['choice'], $ambiguities['compound']);
echo "| dictionnaire | formes |\n|---|---|\n";
foreach ($byDictionary as $name => $count) {
    echo "| `{$name}` | {$count} |\n";
}
echo "\nSans forme imprimée : " . implode(' · ', array_map($tick, $result['unprinted'])) . "\n\n";
echo "| famille | lignes | occ. | reconnues | dont absence `—` | part des occ. | cartes | part des cartes | lignes en reste |\n";
echo "|---|---|---|---|---|---|---|---|---|\n";
foreach ($families as $name => $f) {
    printf("| `%s` | %d | %d | %d | %d | %s %% | %d | %s %% | %d |\n", $name, $f['rows'], $f['occurrences'], $f['recognised'], $f['absent'], $f['occurrenceShare'], $f['cards'], $f['cardShare'], count($f['rest']));
}
foreach ($families as $name => $f) {
    if ($f['rest'] === []) {
        continue;
    }
    echo "\n**`{$name}`** — en reste : ";
    echo implode(' · ', array_map(
        static fn (array $r): string => $tick($r['form']) . " {$r['occurrences']} (" . implode(' ', $r['words']) . ')',
        array_slice($f['rest'], 0, 15),
    ));
    echo count($f['rest']) > 15 ? ' · … (' . (count($f['rest']) - 15) . ' de plus)' : '', "\n";
}
echo "\n**Mots non couverts dans les lignes du recensement, pondérés par occurrence** : ";
echo implode(' · ', array_map(static fn (string $w, int $n): string => $tick($w) . " {$n}", array_keys($result['censusRest']), $result['censusRest'])), "\n";
$s = $result['sample'];
printf(
    "\n**Cent textes réels** (graine `%s`) : %d mots, %d non couverts — **%s %%** des mots couverts ; %d textes sans aucun reste ; %d notes entre parenthèses écartées.\n\n",
    $s['seed'], $s['words'], $s['uncovered'], $s['wordShare'], $s['textsWithoutRest'], $s['notesSetAside'],
);
echo "Mots non couverts, les plus fréquents : ";
echo implode(' · ', array_map(static fn (string $w, int $n): string => $tick($w) . " {$n}", array_keys($s['rest']), $s['rest'])), "\n\n";
echo "| carte | mots non couverts |\n|---|---|\n";
foreach ($s['examples'] as $e) {
    echo "| {$e['card']} | " . implode(' ', array_map($tick, $e['missing'])) . " |\n";
}
