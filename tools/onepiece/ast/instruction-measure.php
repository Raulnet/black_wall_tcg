<?php

declare(strict_types=1);

/*
 * What the instruction parser of the One Piece text compiler (one-piece E4/2.4) makes of the English corpus, measured.
 *
 *   docker compose exec -T php php tools/onepiece/ast/instruction-measure.php            # Markdown
 *   docker compose exec -T php php tools/onepiece/ast/instruction-measure.php --json     # the same, JSON
 *
 * THE TRACKED CORPUS (`Cards/cards.normalized.json`, the face `english` of each card number, ADR 0208): every section
 * `text` and `triggerText` is lexed and segmented in `en`, and every clause the segmenter cuts (its options read with
 * it) is parsed in the context of its effect, the anaphora scope carried from one clause to the next. A header
 * condition is placed the way the assembler (E4/3.1) is expected to: the replaced event of an effect closed by
 * `instead`, the `Effect.condition` of an effect with no window and no cost, the first clause's condition otherwise.
 *
 * Counted: the clauses fully resolved, resolved with text left, unresolved (no verb nor predicate read); the sections
 * and cards all of whose clauses are fully resolved; the instructions by verb and by predicate; the conditions read
 * and unresolved; the anaphoras resolved and left open; the families the schema 1.1 does not represent, recognised in
 * what is LEFT by patterns written HERE, in the measurement and never in the parser (a measurement may name English
 * words; the parser may not); the forty most frequent remainders with a card; every `Instruction` node validated
 * against the schema; whether the instruction sources and remainders cover each body; the time spent in the parser
 * alone; whether a second reading gives the same nodes to the byte.
 *
 * A measurement, never a test: nothing here is asserted.
 */

use App\Plugin\OnePieceCardGame\Ast\Instruction\InstructionContext;
use App\Plugin\OnePieceCardGame\Ast\Instruction\OnePieceInstructionParser;
use App\Plugin\OnePieceCardGame\Ast\Instruction\ParsedClause;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexing\OnePieceTextLexer;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\Clause;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\EffectSegment;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\OnePieceEffectSegmenter;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;

$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';

const LANGUAGE = 'en';
const TOP = 40;

/** The families the schema 1.1 does not represent, recognised in a remainder — patterns of the MEASUREMENT only. */
const FAMILIES = [
    'cause (« by an effect », « in battle »)' => '/\bby (?:an?|your|your opponent\'s|their)?\s*(?:opponent\'s\s+)?(?:\[[^\]]+\]\s+)?effects?\b|\bin battle\b/i',
    '« the number of »' => '/\bthe number of\b/i',
    '« for every / for each »' => '/\bfor (?:every|each)\b/i',
    '« additional »' => '/\badditional\b/i',
    '« treat this card\'s name as »' => '/\btreat\b.*\bname\b/i',
    'compte ou relation comparés (« equal to », « than », « same »)' => '/\b(?:equal to|than|same|different)\b/i',
    'événement passé comme filtre (« played this turn », « that was … »)' => '/\b(?:was|were|has been|this turn)\b/i',
    'négation d\'un prédicat (« don\'t », « do not »)' => '/\b(?:don\'t|do not|does not|doesn\'t)\b|n\'t\b/i',
    'acteur d\'un verbe conjugué ou d\'une interdiction (« Your opponent trashes », « you cannot »)' => '/^(?:your opponent|you|your opponent\'s|they)$/i',
    'ce qu\'un possessif possède (« this card\'s [Main] effect »)' => '/^\[[^\]]+\]\s+effects?\b/i',
    'fenêtre différée dans une clause (« at the end of this turn »)' => '/^at the end of (?:this|the) turn$/i',
    // E4/1.4.2: a validity condition printed without brackets where the schema expects a duration — an option's
    // instruction carries no `restrictions`, and `opponents_turn` is no `DurationId`.
    'condition de validité dans une instruction (« during your opponent\'s turn »)' => '/\bduring your opponent\'s turn\b/i',
    'alternative entre deux groupes ou deux actions (« or up to 1 of … », « or trash »)' => '/^or\b/i',
    // E4/3.1.1: the families the sheets named without filing them, now in `card-ledger.json` 1.2.
    'permission bornée dans le temps (« on the turn in which it is played »)' => '/\bon the turn in which\b/i',
    '« unless »' => '/\bunless\b/i',
    'fenêtre différée (« the next time you … »)' => '/\bthe next time\b/i',
    '« become active in … Refresh Phase »' => '/\bbecome active\b/i',
    '« multicolored »' => '/\bmulticolou?red\b/i',
    'sujet coordonné (« you and your opponent have a total of »)' => '/\byou and your opponent\b/i',
];

$dictionary = $root . '/src/Plugin/OnePieceCardGame/Resources/Dictionary';
$lexicon = new OnePieceLexicon($dictionary);
$lexer = new OnePieceTextLexer($lexicon, new OnePieceKeywordExtractor($dictionary . '/keywords.json'));
$segmenter = new OnePieceEffectSegmenter($lexicon, $dictionary);
$parser = new OnePieceInstructionParser($lexicon, new OnePieceSelectorParser($lexicon, $dictionary), $dictionary);
$plugin = $root . '/src/Plugin/OnePieceCardGame';
$schema = json_decode((string) file_get_contents($plugin . '/Resources/Schema/CardAst.schema.json'), true);

/**
 * A node without what the selector parser hands to the assembler (`_participle`, `_barePlural`, E4/2.3.2): the
 * assembler completes and removes it, so the schema is held against the node without it.
 */
function withoutHandoff(array $node): array
{
    unset($node[ParsedSelector::PARTICIPLE], $node[ParsedSelector::BARE_PLURAL]);
    foreach ($node as $key => $value) {
        if (is_array($value)) {
            $node[$key] = withoutHandoff($value);
        }
    }

    return $node;
}
$instructionSchema = ['$ref' => '#/$defs/Instruction', '$defs' => $schema['$defs']];
$conditionSchema = ['$ref' => '#/$defs/Condition', '$defs' => $schema['$defs']];

function bump(?array &$counts, string $key, int $by = 1): void
{
    $counts[$key] = ($counts[$key] ?? 0) + $by;
}

/** A form of a stretch of text: its digits as `N`, its white space as one space, its names and types elided. */
function form(string $text): string
{
    return trim((string) preg_replace(['/\d+/', '/\s+/u', '/\[[^\]]*\]/u', '/\{[^}]*\}/u'], ['N', ' ', '[…]', '{…}'], $text));
}

/**
 * Every node of one kind under a node (`Instruction` nodes have a `choices` key, conditions a `negated` or
 * `operator` key), depth first.
 *
 * @return list<array<string, mixed>>
 */
function nodes(array $node, string $key): array
{
    $found = array_key_exists($key, $node) && isset($node['id']) ? [$node] : [];
    foreach ($node as $value) {
        if (is_array($value)) {
            array_push($found, ...nodes($value, $key));
        }
    }

    return $found;
}

/** @return list<array{text: string, start: int, end: int}> every `_unparsed` fragment under a node */
function remainders(array $node): array
{
    $found = $node['_unparsed'] ?? [];
    foreach ($node as $key => $value) {
        if ($key !== '_unparsed' && is_array($value)) {
            array_push($found, ...remainders($value));
        }
    }

    return $found;
}

/**
 * Whether the instruction sources and the remainders cover every token of the body that is not white space or a
 * connector joining two instructions (`and`, a comma: the second instruction's `link` carries it).
 *
 * @param list<array<string, mixed>> $instructions
 */
function covers(Clause $clause, array $instructions): bool
{
    $spans = [];
    foreach ($instructions as $node) {
        $spans[] = [$node['source']['start'], $node['source']['end']];
    }
    $uncovered = [];
    foreach ($clause->body() as $token) {
        if (in_array($token->kind, [TokenKind::Space, TokenKind::Newline], true)) {
            continue;
        }
        $in = false;
        foreach ($spans as [$start, $end]) {
            $in = $in || ($token->start >= $start && $token->end <= $end);
        }
        $in || $uncovered[] = $token;
    }
    foreach ($uncovered as $token) {
        $between = false;
        for ($i = 1; $i < count($spans); ++$i) {
            $between = $between || ($token->start >= $spans[$i - 1][1] && $token->end <= $spans[$i][0]
                && ($instructions[$i]['link'] ?? null) !== null);
        }
        if (!$between) {
            return false;
        }
    }

    return true;
}

function headerPlace(EffectSegment $segment): string
{
    foreach ($segment->clauses as $clause) {
        if ($clause->replacement) {
            return 'replaces';
        }
    }

    return $segment->windows === [] && $segment->cost === null && $segment->textWindow === null ? 'effect' : 'clause';
}

/** @return array{list<ParsedClause>, list<array<string, mixed>>} the clauses of a section, and its header conditions */
function readSection(OnePieceInstructionParser $parser, $segmented, string $section, string $text): array
{
    $clauses = [];
    $headers = [];
    foreach ($segmented->segments as $segment) {
        $context = new InstructionContext(($section === 'text' ? 't' : 'g') . $segment->index, $section, $text, LANGUAGE);
        $header = null;
        if ($segment->condition !== null) {
            $place = headerPlace($segment);
            if ($place === 'replaces') {
                $headers[] = ['kind' => 'replaces', 'node' => $parser->replaced($segment->condition->tokens, "{$context->prefix}.r", $context)];
            } elseif ($place === 'effect') {
                $node = $parser->condition($segment->condition->tokens, "{$context->prefix}.c", $context)[0];
                $headers[] = ['kind' => 'condition', 'node' => $node];
                $context = new InstructionContext($context->prefix, $section, $text, LANGUAGE, 0, $context->scope->withCondition($node));
            } else {
                $header = $segment->condition;
            }
        }
        foreach ($segment->clauses as $index => $clause) {
            $parsed = $parser->parse($clause, $context, $index === 0 ? $header : null);
            $clauses[] = [$clause, $parsed];
            $context = $parsed->next;
        }
    }

    return [$clauses, $headers];
}

$m = ['sections' => 0, 'cards' => [], 'clauses' => 0, 'status' => [], 'verbs' => [], 'predicates' => [],
    'instructions' => 0, 'conditions' => 0, 'conditionsUnresolved' => 0, 'anaphoraResolved' => 0, 'anaphoraOpen' => 0,
    'families' => [], 'familyCards' => [], 'forms' => [], 'schemaValid' => 0, 'schemaErrors' => [], 'covered' => 0,
    'sectionsClean' => 0, 'nanoseconds' => 0, 'deterministic' => true, 'replaces' => 0, 'replacesResolved' => 0,
    'byVerb' => [], 'unrepresentedClauses' => 0, 'references' => 0, 'choices' => 0];

$corpus = json_decode((string) file_get_contents($plugin . '/Cards/cards.normalized.json'), true);
foreach ($corpus['cards'] as $card) {
    $number = $card['number'];
    foreach (['text' => 'text', 'triggerText' => 'trigger'] as $field => $section) {
        $text = $card['english'][$field] ?? null;
        if ($text === null) {
            continue;
        }
        ++$m['sections'];
        $segmented = $segmenter->segment($lexer->lex($text, LANGUAGE));
        foreach ($segmented->segments as $segment) {
            $m['optionClauses'] = ($m['optionClauses'] ?? 0) + count($segment->allClauses()) - count($segment->clauses);
        }
        $started = hrtime(true);
        [$clauses, $headers] = readSection($parser, $segmented, $section, $text);
        $m['nanoseconds'] += hrtime(true) - $started;
        if (json_encode(readSection($parser, $segmented, $section, $text)[0]) !== json_encode($clauses)) {
            $m['deterministic'] = false;
        }
        $clean = true;
        foreach ($headers as ['kind' => $kind, 'node' => $node]) {
            if ($kind === 'replaces') {
                ++$m['replaces'];
                $node['resolved'] === true && !isset($node['_unparsed']) && ++$m['replacesResolved'];
            } else {
                ++$m['conditions'];
                $node['resolved'] !== true && ++$m['conditionsUnresolved'];
                $errors = JsonSchemaSubset::validate(withoutHandoff($node), $conditionSchema);
                $errors === [] || $m['schemaErrors'][] = "{$number} {$node['id']} (Condition) : " . $errors[0];
            }
            foreach (remainders($node) as $left) {
                bump($m['forms'], form($left['text']));
                $m['examples'][form($left['text'])] ??= $number;
            }
        }
        foreach ($clauses as [$clause, $parsed]) {
            ++$m['clauses'];
            $status = $parsed->status();
            bump($m['status'], $status);
            $clean = $clean && $status === ParsedClause::RESOLVED;
            covers($clause, $parsed->instructions) && ++$m['covered'];
            $m['anaphoraOpen'] += count($parsed->anaphora);
            $m['references'] += count($parsed->references);
            $parsed->replaces !== null && ++$m['replaces'];
            $families = [];
            foreach ($parsed->instructions as $top) {
                foreach (nodes($top, 'choices') as $node) {
                    ++$m['instructions'];
                    bump($m['verbs'], $node['verb'] ?? '(aucun verbe)');
                    bump($m['predicates'], $node['predicate'] ?? '(aucun prédicat)');
                    // An alternative's container (E4/2.4.2) reads its options, not nothing: its own row (E4/3.1.1).
                    $read = $node['verb'] ?? $node['predicate'] ?? ($node['choices'] !== [] ? '(alternative)' : '(rien lu)');
                    bump($m['byVerb'][$read], $status);
                    $node['choices'] !== [] && ++$m['choices'];
                    $errors = JsonSchemaSubset::validate(withoutHandoff($node), $instructionSchema);
                    $errors === [] ? ++$m['schemaValid'] : $m['schemaErrors'][] = "{$number} {$node['id']} : " . $errors[0];
                    foreach (['target', 'recipient'] as $role) {
                        $selector = $node[$role] ?? null;
                        is_array($selector) && is_string($selector['refersTo'] ?? null) && ++$m['anaphoraResolved'];
                    }
                }
                foreach (nodes($top, 'negated') as $condition) {
                    if (($condition['id'] ?? '') !== '' && str_ends_with((string) $condition['id'], '.c')) {
                        ++$m['conditions'];
                        $condition['resolved'] !== true && ++$m['conditionsUnresolved'];
                    }
                }
                foreach (nodes($top, 'operator') as $condition) {
                    ++$m['conditions'];
                    $condition['resolved'] !== true && ++$m['conditionsUnresolved'];
                }
                foreach (remainders($top) as $left) {
                    $key = form($left['text']);
                    bump($m['forms'], $key);
                    $m['examples'][$key] ??= $number;
                    foreach (FAMILIES as $family => $pattern) {
                        if (preg_match($pattern, $left['text']) === 1) {
                            $families[$family] = true;
                        }
                    }
                }
            }
            foreach (array_keys($families) as $family) {
                bump($m['families'], $family);
                $m['familyCards'][$family][$number] = true;
            }
            $families !== [] && ++$m['unrepresentedClauses'];
        }
        $clean && ++$m['sectionsClean'];
        $m['cards'][$number] = ($m['cards'][$number] ?? true) && $clean;
    }
}

if (in_array('--json', $argv, true)) {
    echo json_encode($m, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), "\n";

    exit(0);
}

$share = static fn (int $part, int $all): string => $all === 0 ? '—'
    : number_format(100 * $part / $all, 1, ',', ' ') . ' %';
$line = static fn (array $cells): string => '| ' . implode(' | ', $cells) . " |\n";
$cards = count($m['cards']);
$cleanCards = count(array_filter($m['cards']));
$resolved = $m['status'][ParsedClause::RESOLVED] ?? 0;

printf(
    "## Corpus suivi — %d sections, %d clauses (et %d clauses d'option lues dans `choices`), %d ms de lecture des clauses\n\n",
    $m['sections'],
    $m['clauses'],
    $m['optionClauses'] ?? 0,
    intdiv($m['nanoseconds'], 1_000_000),
);
echo $line(['clauses', 'nombre', 'part']), $line(['---', '---:', '---:']);
echo $line(['entièrement résolues', $resolved, $share($resolved, $m['clauses'])]);
foreach ([ParsedClause::PARTIAL => 'résolues avec reste', ParsedClause::UNRESOLVED => 'non résolues (ni verbe ni prédicat lu)'] as $status => $label) {
    echo $line([$label, $m['status'][$status] ?? 0, $share($m['status'][$status] ?? 0, $m['clauses'])]);
}
echo $line(['sections dont toutes les clauses sont entièrement résolues', $m['sectionsClean'], $share($m['sectionsClean'], $m['sections'])]);
echo $line(['cartes dont toutes les clauses sont entièrement résolues', $cleanCards, $share($cleanCards, $cards)]);
echo $line(['clauses dont les sources et les restes recouvrent le corps', $m['covered'], $share($m['covered'], $m['clauses'])]);
echo $line(['nœuds `Instruction` acceptés par le schéma', "{$m['schemaValid']} / {$m['instructions']}", $share($m['schemaValid'], $m['instructions'])]);
echo $line(['conditions lues (instruction, effet, composées)', $m['conditions'], '']);
echo $line(['… dont non résolues', $m['conditionsUnresolved'], $share($m['conditionsUnresolved'], $m['conditions'])]);
echo $line(['événements remplacés (`replaces`)', $m['replaces'], '']);
echo $line(['anaphores résolues (`refersTo` rempli)', $m['anaphoraResolved'], '']);
echo $line(['anaphores sans référent', $m['anaphoraOpen'], '']);
echo $line(['références à résoudre par l\'assembleur', $m['references'], '']);
echo $line(['instructions à options (`choices`)', $m['choices'], '']);
echo $line(['déterministe (deux lectures égales à l\'octet)', $m['deterministic'] ? 'oui' : 'NON', '']);

echo "\n", $line(['verbe ou prédicat (le verbe d\'abord)', 'instructions', 'clauses entières', 'avec reste', 'non résolues']);
echo $line(['---', '---:', '---:', '---:', '---:']);
uasort($m['byVerb'], static fn (array $a, array $b): int => array_sum($b) <=> array_sum($a));
foreach ($m['byVerb'] as $verb => $statuses) {
    echo $line(["`{$verb}`", array_sum($statuses), $statuses[ParsedClause::RESOLVED] ?? 0, $statuses[ParsedClause::PARTIAL] ?? 0,
        $statuses[ParsedClause::UNRESOLVED] ?? 0]);
}
echo "\n", $line(['prédicat', 'instructions']), $line(['---', '---:']);
arsort($m['predicates']);
foreach ($m['predicates'] as $predicate => $count) {
    echo $line(["`{$predicate}`", $count]);
}

echo "\n", $line(['famille que le schéma ne représente pas (reconnue dans un reste)', 'clauses', 'cartes']);
echo $line(['---', '---:', '---:']);
arsort($m['families']);
foreach ($m['families'] as $family => $count) {
    echo $line([$family, $count, count($m['familyCards'][$family])]);
}
echo $line(['clauses portant au moins une de ces familles', $m['unrepresentedClauses'], '']);

echo "\n", $line(['les ' . TOP . ' restes les plus fréquents', 'occ.', 'exemple']), $line(['---', '---:', '---']);
arsort($m['forms']);
foreach (array_slice($m['forms'], 0, TOP, true) as $form => $count) {
    echo $line(['`' . str_replace('|', '\|', (string) $form) . '`', $count, $m['examples'][$form]]);
}
printf("\nFormes de reste distinctes : %d, %d fragments.\n", count($m['forms']), array_sum($m['forms']));
if ($m['schemaErrors'] !== []) {
    $reasons = [];
    foreach ($m['schemaErrors'] as $error) {
        bump($reasons, (string) preg_replace('/^\S+ \S+ (?:\(Condition\) )?: /', '', $error));
    }
    arsort($reasons);
    echo "\n", $line(['refus du schéma, par raison', 'nœuds']), $line(['---', '---:']);
    foreach (array_slice($reasons, 0, 10, true) as $reason => $count) {
        echo $line(['`' . str_replace('|', '\|', $reason) . '`', $count]);
    }
    echo "\nExemples : " . implode(' ; ', array_slice($m['schemaErrors'], 0, 5)) . "\n";
}
