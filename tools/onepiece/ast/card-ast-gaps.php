<?php

declare(strict_types=1);

/*
 * How often the English card text prints a form that `CardAst.schema.json` 1.1 (as 1.0) does not represent, or
 * represents only as a node it says it could not read (one-piece E4/1.2 ; two rows added by E4/1.3.1).
 *
 *   docker compose exec -T php php tools/onepiece/ast/card-ast-gaps.php
 *
 * It reads the English face of every number of the tracked corpus (`Cards/cards.normalized.json`, key `english`), text
 * and `[Trigger]` together, and counts each pattern below: occurrences, numbers that print it, three examples. A
 * pattern is a regular expression on the printed text, not a grammar: it over-counts what it cannot tell apart (a
 * past participle followed by `by` is both a replacement's cause and a past event), and the figure is a ceiling. A
 * measurement, never a test — `docs/tasks/one-piece/E4-compilateur/1.2-cardast-schema-json.md#mesures-e4-1-2`
 * publishes its output.
 */

const PATTERNS = [
    'a count compared to a count' => '/(equal to or (less|more) than|less than|more than|equal to) the number/',
    '« the number of » (a count as a value)' => '/\bthe number of\b/',
    // E4/1.3.1, point 8: the comparisons to a COMPUTED quantity, counted and left as a named rest.
    '« equal to or less than the number of » (a value bounded by a count)' => '/equal to or less than the number of/',
    '« there is / there are » (an existence, often counted)' => '/\b[Tt]here (is|are)\b/',
    '« for every / for each » (an amount per item)' => '/\bfor (every|each)\b/',
    'a cause (« by an effect », « in battle »)' => "/(by (an|your opponent's|your) effects?|in battle)/",
    'a past event as a filter (« played this turn », « K.O.\'d by »)'
        => "/\\b(played|placed|trashed|returned|K\\.O\\.'d|revealed|removed) (during|this turn|by|from)/",
    'a relation between two cards (« the same card name as »)'
        => '/(the same (card name|name|cost|type)|different (color|card name))/',
    '« additional » (a cumulative gain)' => '/\badditional\b/',
    '« treat this card\'s name as » (a characteristic rewritten)' => '/treat this card/',
    '« Apply each of the following » (conditional options)' => '/[Aa]pply each of the following/',
];

$corpus = json_decode(
    (string) file_get_contents(__DIR__ . '/../../../src/Plugin/OnePieceCardGame/Cards/cards.normalized.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);

echo "| forme | occ. | numéros | exemples |\n|---|---|---|---|\n";
foreach (PATTERNS as $label => $pattern) {
    [$occurrences, $numbers, $examples] = [0, 0, []];
    foreach ($corpus['cards'] as $card) {
        $face = $card['english'];
        if ($face === null) {
            continue;
        }
        $found = preg_match_all($pattern, ($face['text'] ?? '') . "\n" . ($face['triggerText'] ?? ''));
        if ($found > 0) {
            $occurrences += $found;
            ++$numbers;
            if (count($examples) < 3) {
                $examples[] = $card['number'];
            }
        }
    }
    printf("| %s | %d | %d | %s |\n", $label, $occurrences, $numbers, implode(', ', $examples));
}
