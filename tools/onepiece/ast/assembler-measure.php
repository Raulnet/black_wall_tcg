<?php

declare(strict_types=1);

/*
 * What the assembler of the One Piece text compiler (one-piece E4/3.1) makes of the tracked corpus, measured.
 *
 *   docker compose exec -T php php tools/onepiece/ast/assembler-measure.php            # Markdown
 *   docker compose exec -T php php tools/onepiece/ast/assembler-measure.php --json     # the same, JSON
 *
 * Every card NUMBER of `Cards/cards.normalized.json` (its face `english`, ADR 0208) is assembled once — never once per
 * printing (ADR 0206) — with the names and the types of the same corpus as the reference port, and every artifact is
 * passed to `OnePieceAstValidator` (the schema, then the named checks).
 *
 * Counted, from the artifacts alone: the artifacts produced and valid, the violations left by rule with an example;
 * the cards with no diagnostic, the cards all of whose effects are resolved; the effects by category, `null` included;
 * the diagnostics by code; the references resolved and dangling, by kind, with the twenty most frequent dangling ones
 * and how many of those a case-insensitive comparison would have resolved; the clauses and the costs fully resolved,
 * beside the stages' own benches; the time in total and per card; whether a second pass gives the same bytes.
 *
 * A measurement, never a test: nothing here is asserted.
 */

use App\Plugin\OnePieceCardGame\Ast\Assembly\TrackedCardCorpus;
use App\Plugin\OnePieceCardGame\Ast\Cost\OnePieceCostParser;
use App\Plugin\OnePieceCardGame\Ast\Instruction\OnePieceInstructionParser;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexing\OnePieceTextLexer;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstAssembler;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstValidator;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\OnePieceEffectSegmenter;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;

$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';

const TOP = 20;

$plugin = $root . '/src/Plugin/OnePieceCardGame';
$dictionary = $plugin . '/Resources/Dictionary';
$lexicon = new OnePieceLexicon($dictionary);
$selectors = new OnePieceSelectorParser($lexicon, $dictionary);
$corpus = new TrackedCardCorpus($plugin . '/Cards/cards.normalized.json', $dictionary);
$assembler = new OnePieceAstAssembler(
    $lexicon,
    new OnePieceTextLexer($lexicon, new OnePieceKeywordExtractor($dictionary . '/keywords.json')),
    new OnePieceEffectSegmenter($lexicon, $dictionary),
    new OnePieceInstructionParser($lexicon, $selectors, $dictionary),
    new OnePieceCostParser($lexicon, $selectors, $dictionary),
    $corpus,
    $dictionary,
);
$validator = new OnePieceAstValidator($plugin . '/Resources/Schema/CardAst.schema.json');

function bump(array &$counts, string $key, int $by = 1): void
{
    $counts[$key] = ($counts[$key] ?? 0) + $by;
}

/** Whether a node and everything under it is resolved with no text left. */
function clean(mixed $node): bool
{
    if (!is_array($node)) {
        return true;
    }
    if (isset($node['_unparsed']) || (array_key_exists('resolved', $node) && $node['resolved'] !== true)) {
        return false;
    }
    foreach ($node as $key => $value) {
        if ($key !== 'source' && !clean($value)) {
            return false;
        }
    }

    return true;
}

/** @return list<array{string, array<string, mixed>}> every reference under a node, with its filter id */
function references(mixed $node): array
{
    if (!is_array($node)) {
        return [];
    }
    $found = [];
    if (array_key_exists('filter', $node) && is_array($node['value'] ?? null)) {
        $value = $node['value'];
        foreach (isset($value['reference']) ? [$value] : (array) ($value['any'] ?? []) as $reference) {
            $found[] = [(string) $node['filter'], $reference];
        }
    }
    foreach ($node as $key => $value) {
        if ($key !== 'source' && $key !== 'value') {
            array_push($found, ...references($value));
        }
    }

    return $found;
}

/**
 * The selectors the assembler rendered as not read because they were an anaphora with no referent: their whole
 * source in `_unparsed`, and a pronoun or a demonstrative as text — the words are the MEASUREMENT's, never a class's.
 *
 * @return list<array<string, mixed>>
 */
function closedAnaphoras(mixed $node): array
{
    if (!is_array($node)) {
        return [];
    }
    $found = [];
    if (array_key_exists('refersTo', $node) && ($node['_unparsed'] ?? null) === [$node['source']]
        && preg_match('/^(?:it|them|they|the rest|that\b.*|those\b.*)$/i', $node['source']['text']) === 1) {
        $found[] = $node;
    }
    foreach ($node as $key => $value) {
        if ($key !== 'source' && $key !== '_unparsed') {
            array_push($found, ...closedAnaphoras($value));
        }
    }

    return $found;
}

$m = ['cards' => 0, 'artifacts' => 0, 'valid' => 0, 'violations' => [], 'violationExamples' => [], 'noDiagnostic' => 0,
    'allResolved' => 0, 'withText' => 0, 'effects' => 0, 'categories' => [], 'nullCategoryExamples' => [],
    'diagnostics' => [], 'diagnosticCards' => [], 'references' => [], 'dangling' => [], 'danglingCaseFold' => 0,
    'clauses' => 0, 'clausesClean' => 0, 'costs' => 0, 'costsClean' => 0, 'nanoseconds' => 0, 'deterministic' => true,
    'failures' => [], 'cleanInstructionCards' => 0, 'cleanCards' => 0, 'effectUnparsed' => [], 'closedAnaphora' => [],
    'violationCards' => 0];

$lowerNames = [];
$lowerTypes = [];
foreach ($corpus->numbers() as $number) {
    $face = $corpus->face($number);
    ++$m['cards'];
    $started = hrtime(true);
    try {
        $artifact = $assembler->assemble($number, $face);
    } catch (Throwable $e) {
        $m['failures'][] = "{$number}: " . $e->getMessage();
        continue;
    }
    $m['nanoseconds'] += hrtime(true) - $started;
    ++$m['artifacts'];
    $bytes = json_encode($artifact, JSON_UNESCAPED_UNICODE);
    if (json_encode($assembler->assemble($number, $face), JSON_UNESCAPED_UNICODE) !== $bytes) {
        $m['deterministic'] = false;
    }
    $validation = $validator->validate($artifact, $face?->text, $face?->triggerText);
    if ($validation->valid) {
        ++$m['valid'];
    }
    foreach ($validation->violations as $violation) {
        bump($m['violations'], $violation->rule);
        $m['violationExamples'][$violation->rule] ??= "{$number} {$violation}";
    }
    $artifact['diagnostics'] === [] && ++$m['noDiagnostic'];
    foreach ($artifact['diagnostics'] as $diagnostic) {
        bump($m['diagnostics'], $diagnostic['code']);
        $m['diagnosticCards'][$diagnostic['code']][$number] = true;
    }
    $resolved = true;
    $cleanInstructions = true;
    $validation->valid || ++$m['violationCards'];
    $effects = [...$artifact['text'], ...$artifact['trigger']];
    $effects !== [] && ++$m['withText'];
    foreach ($effects as $effect) {
        ++$m['effects'];
        bump($m['categories'], $effect['category'] ?? 'null');
        if ($effect['category'] === null && count($m['nullCategoryExamples']) < 40) {
            $m['nullCategoryExamples'][] = "{$number} {$effect['id']}: " . mb_substr($effect['source']['text'], 0, 110);
        }
        $resolved = $resolved && $effect['resolved'];
        foreach ($effect['instructions'] as $instruction) {
            ++$m['clauses'];
            clean($instruction) ? ++$m['clausesClean'] : $cleanInstructions = false;
        }
        if ($effect['cost'] !== null) {
            ++$m['costs'];
            clean($effect['cost']) && ++$m['costsClean'];
        }
        foreach ((array) ($effect['_unparsed'] ?? []) as $fragment) {
            $m['effectUnparsed'][] = "{$number} {$effect['id']}: « {$fragment['text']} »";
        }
        foreach (closedAnaphoras($effect) as $selector) {
            $m['closedAnaphora'][] = "{$number} {$selector['id']} « {$selector['source']['text']} »";
        }
        foreach (references($effect) as [$filter, $reference]) {
            $kind = $filter === 'type_including' ? 'type_including' : $reference['reference'];
            $state = $reference['target'] === null ? 'pendantes' : 'résolues';
            bump($m['references'], "{$kind} {$state}");
            if ($reference['target'] === null) {
                $key = "{$kind} « {$reference['text']} »";
                $m['dangling'][$key]['count'] = ($m['dangling'][$key]['count'] ?? 0) + 1;
                $m['dangling'][$key]['example'] ??= $number;
            }
        }
    }
    $effects !== [] && $resolved && ++$m['allResolved'];
    $effects !== [] && $cleanInstructions && ++$m['cleanInstructionCards'];
    $effects !== [] && clean($effects) && ++$m['cleanCards'];
}

// How many dangling references a comparison without case would have resolved — measured, never applied.
$names = [];
$types = [];
foreach (json_decode((string) file_get_contents($plugin . '/Cards/cards.normalized.json'), true)['cards'] as $card) {
    $names[mb_strtolower((string) ($card['english']['name'] ?? ''))] = true;
    foreach ((array) ($card['english']['types'] ?? []) as $type) {
        $types[mb_strtolower((string) $type)] = true;
    }
}
foreach ($m['dangling'] as $key => $entry) {
    [$kind, $text] = explode(' « ', rtrim($key, ' »'), 2);
    $lower = mb_strtolower(str_replace('’', "'", $text));
    if (($kind === 'name' && isset($names[$lower])) || ($kind === 'type' && isset($types[$lower]))) {
        $m['danglingCaseFold'] += $entry['count'];
    }
}
uasort($m['dangling'], static fn (array $a, array $b): int => $b['count'] <=> $a['count']);

if (in_array('--json', $argv, true)) {
    echo json_encode($m, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), "\n";

    exit(0);
}

$share = static fn (int $part, int $all): string => $all === 0 ? '—'
    : number_format(100 * $part / $all, 1, ',', ' ') . ' %';
$line = static fn (array $cells): string => '| ' . implode(' | ', $cells) . " |\n";

printf("## Corpus suivi — %d numéros, %d artefacts\n\n", $m['cards'], $m['artifacts']);
echo $line(['', 'nombre', 'part']), $line(['---', '---:', '---:']);
echo $line(['artefacts **valides** (schéma et contrôles nommés)', $m['valid'], $share($m['valid'], $m['artifacts'])]);
echo $line(['cartes **sans aucun diagnostic**', $m['noDiagnostic'], $share($m['noDiagnostic'], $m['artifacts'])]);
echo $line(['cartes avec au moins un effet', $m['withText'], '']);
echo $line(['… dont tous les effets sont résolus', $m['allResolved'], $share($m['allResolved'], $m['withText'])]);
echo $line(['… dont toutes les instructions sont entièrement résolues (le compte du banc 2.4)', $m['cleanInstructionCards'],
    $share($m['cleanInstructionCards'], $m['withText'])]);
echo $line(['… dont tout nœud est résolu sans reste', $m['cleanCards'], $share($m['cleanCards'], $m['withText'])]);
echo $line(['effets', $m['effects'], '']);
echo $line(['instructions de premier rang entièrement résolues', "{$m['clausesClean']} / {$m['clauses']}",
    $share($m['clausesClean'], $m['clauses'])]);
echo $line(['coûts entièrement résolus', "{$m['costsClean']} / {$m['costs']}", $share($m['costsClean'], $m['costs'])]);
printf("| temps total d'assemblage | %d ms | %.2f ms par carte |\n", intdiv($m['nanoseconds'], 1_000_000),
    $m['nanoseconds'] / 1_000_000 / max(1, $m['artifacts']));
echo $line(['déterministe (deux passes, mêmes octets)', $m['deterministic'] ? 'oui' : 'NON', '']);
echo $line(['cartes dont l\'assemblage a levé', count($m['failures']), '']);

echo "\n", $line(['violation du validateur, par règle', 'violations', 'exemple']), $line(['---', '---:', '---']);
arsort($m['violations']);
foreach ($m['violations'] as $rule => $count) {
    echo $line(["`{$rule}`", $count, str_replace('|', '\|', $m['violationExamples'][$rule])]);
}

echo "\n", $line(['catégorie', 'effets', 'part']), $line(['---', '---:', '---:']);
arsort($m['categories']);
foreach ($m['categories'] as $category => $count) {
    echo $line(["`{$category}`", $count, $share($count, $m['effects'])]);
}

echo "\n", $line(['diagnostic', 'occurrences', 'cartes']), $line(['---', '---:', '---:']);
arsort($m['diagnostics']);
foreach ($m['diagnostics'] as $code => $count) {
    echo $line(["`{$code}`", $count, count($m['diagnosticCards'][$code])]);
}

echo "\n", $line(['référence', 'nombre']), $line(['---', '---:']);
ksort($m['references']);
foreach ($m['references'] as $key => $count) {
    echo $line([$key, $count]);
}
printf("\nDont %d pendantes qu'une comparaison sans la casse aurait résolues (mesuré, non appliqué).\n",
    $m['danglingCaseFold']);

echo "\n", $line(['les ' . TOP . ' références pendantes les plus fréquentes', 'occ.', 'exemple']);
echo $line(['---', '---:', '---']);
foreach (array_slice($m['dangling'], 0, TOP, true) as $key => $entry) {
    echo $line([str_replace('|', '\|', (string) $key), $entry['count'], $entry['example']]);
}

echo "\nAnaphores sans référent rendues non lues (" . count($m['closedAnaphora']) . ") :\n\n";
foreach ($m['closedAnaphora'] as $example) {
    echo "- {$example}\n";
}
echo "\nTexte laissé au niveau de l'effet (" . count($m['effectUnparsed']) . ") :\n\n";
foreach ($m['effectUnparsed'] as $example) {
    echo "- {$example}\n";
}
echo "\nEffets à catégorie `null`, exemples :\n\n";
foreach ($m['nullCategoryExamples'] as $example) {
    echo "- {$example}\n";
}
foreach (array_slice($m['failures'], 0, 10) as $failure) {
    echo "- ÉCHEC {$failure}\n";
}
