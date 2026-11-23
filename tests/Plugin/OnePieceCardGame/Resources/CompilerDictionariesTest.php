<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\RuleImport\OnePieceRulebookParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The closed dictionaries of the text compiler, held against their schemas, against each other and against the
 * rulebook** (one-piece E4/1.3, ADR 0209 ; remis d'accord par E4/1.3.1, ADR 0210, et E4/1.4.1, ADR 0211).
 *
 * Each dictionary names what the English card text prints — a verb, a window, a selector part, a zone — and says what
 * it does; none carries a printed form (that is the lexicon, E4/1.4). Every identifier is defined ONCE across all of
 * them and `keywords.json`: what the keyword dictionary already defines (`K.O.`, `trash`, `DON!! −X`, the bracketed
 * windows) is referenced by its id, never redefined. Every rule number is looked up in the converted rulebook through
 * {@see OnePieceRulebookParser}, never in a copied list.
 *
 * What the entries cover of the census is a MEASUREMENT that needs the English cache, outside the repository: it is
 * replayed by `tools/onepiece/ast/dictionary-coverage.php`, not asserted here.
 */
final class CompilerDictionariesTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';
    private const DICTIONARIES = '/src/Plugin/OnePieceCardGame/Resources/Dictionary/';
    private const SCHEMAS = '/src/Plugin/OnePieceCardGame/Resources/Schema/';
    private const RULEBOOK = '/src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md';

    /** Each dictionary, its schema and the lists of entries it carries. */
    private const FILES = [
        'effect-categories.json' => ['EffectCategories.schema.json', ['categories']],
        'windows.json' => ['Windows.schema.json', ['windows']],
        'instructions.json' => ['Instructions.schema.json', ['instructions']],
        'predicates.json' => ['Predicates.schema.json', ['predicates']],
        'selector.json' => ['Selector.schema.json', ['quantities', 'owners', 'categories', 'filters', 'comparators']],
        'zones.json' => ['Zones.schema.json', ['zones']],
        'card-states.json' => ['CardStates.schema.json', ['states']],
        'durations.json' => ['Durations.schema.json', ['durations']],
        'modifiers.json' => ['Modifiers.schema.json', ['modifiers']],
        'don-symbols.json' => ['DonSymbols.schema.json', ['symbols']],
        'phases.json' => ['Phases.schema.json', ['phases']],
        'connectors.json' => ['Connectors.schema.json', ['connectors']],
        'causes.json' => ['Causes.schema.json', ['causes']],
        'values.json' => ['Values.schema.json', ['values']],
        'circumstances.json' => ['Circumstances.schema.json', ['circumstances']],
    ];

    /**
     * The version each file carries: E4/1.3.1 (ADR 0210) took four to 1.1, E4/1.4.1 (ADR 0211) `selector` to 1.2,
     * E4/1.2.1 (ADR 0216) `instructions` and `connectors` to 1.1, `selector` to 1.3, and wrote `causes` 1.0; E4/1.4.3
     * (ADR 0217) `instructions` to 1.2 and wrote `values` 1.0; E4/2.4.3 (ADR 0222) `connectors` to 1.2 and wrote
     * `circumstances` 1.0; E4/5.1.3 (ADR 0226) `selector` to 1.4 and `values` to 1.2; E4/5.1.6 (ADR 0232) `values`
     * to 1.4; E4/5.1.30 (ADR 0351) `connectors` to 1.4.
     */
    private const VERSIONS = [
        'effect-categories.json' => '1.0', 'windows.json' => '1.1', 'instructions.json' => '1.3',
        'predicates.json' => '1.0', 'selector.json' => '1.6', 'zones.json' => '1.1', 'card-states.json' => '1.0',
        'durations.json' => '1.1', 'modifiers.json' => '1.1', 'don-symbols.json' => '1.0', 'phases.json' => '1.0',
        'connectors.json' => '1.4', 'causes.json' => '1.1', 'values.json' => '1.10', 'circumstances.json' => '1.0',
    ];

    /** The links of `CardAst.schema.json` (`Link`), each a connector — the schema keeps its own vocabulary. */
    private const LINKS = ['then', 'if', 'and', 'or'];

    /** @var array<string, true>|null */
    private static ?array $rules = null;

    /**
     * @return iterable<string, array{string}>
     */
    public static function dictionaries(): iterable
    {
        foreach (array_keys(self::FILES) as $file) {
            yield $file => [$file];
        }
    }

    #[DataProvider('dictionaries')]
    public function test_the_schema_uses_only_the_keywords_the_subset_validates(string $file): void
    {
        self::assertSame([], JsonSchemaSubset::unsupportedKeywords(self::schema($file)));
    }

    #[DataProvider('dictionaries')]
    public function test_the_dictionary_validates_its_schema(string $file): void
    {
        $document = self::json(self::DICTIONARIES . $file);

        self::assertSame([], JsonSchemaSubset::validate($document, self::schema($file)));
        self::assertSame(self::VERSIONS[$file], $document['version']);
        self::assertSame(self::VERSIONS[$file], self::schema($file)['properties']['version']['const']);
        $source = ['document' => 'OnePiece_Regles_completes_fr_FR.md', 'revision' => '1.2.1'];
        self::assertSame($source, $document['source']);
    }

    #[DataProvider('dictionaries')]
    public function test_the_schema_rejects_what_it_closes(string $file): void
    {
        $document = self::json(self::DICTIONARIES . $file);
        $list = self::FILES[$file][1][0];
        $entry = $document[$list][0];
        $evidence = $entry['evidence'][0];
        $broken = [
            'extra property' => ['note' => 'x'] + $entry,
            'id not snake_case' => ['id' => 'Draw-Card'] + $entry,
            'rule with a trailing dot' => ['rule' => '4.5.1.'] + $entry,
            'no evidence' => ['evidence' => []] + $entry,
            'evidence outside the census families' => ['evidence' => [['family' => 'lexicon'] + $evidence]] + $entry,
            'evidence with no occurrence' => ['evidence' => [['occurrences' => 0] + $evidence]] + $entry,
        ];
        $missing = $entry;
        unset($missing['definition']);
        $broken['definition missing'] = $missing;

        foreach ($broken as $case => $bad) {
            $copy = $document;
            $copy[$list] = [$bad];
            self::assertNotSame([], JsonSchemaSubset::validate($copy, self::schema($file)), "{$file}: {$case}");
        }
    }

    public function test_no_identifier_is_defined_twice_across_the_dictionaries_and_the_keywords(): void
    {
        $ids = array_column(self::keywords(), 'id');
        foreach (array_keys(self::FILES) as $file) {
            array_push($ids, ...array_column(self::entries($file), 'id'));
        }
        $counts = array_count_values($ids);

        self::assertSame([], array_keys(array_filter($counts, static fn (int $n): bool => $n > 1)));
        // Measured: 24 keywords, the 120 entries of the 1.3, `phases.json` (5), the five of E4/1.3.1
        // (`source`, `destination`, `location`, `self_player`, `has_counter`), `connectors.json` (5, E4/1.4.1), and
        // the four of E4/1.2.1 (`treat_name_as`, `past_event`, `causes.json`'s `battle` and `card_effect`), and the
        // four of E4/1.4.3 (`attack`, `values.json`'s `count`, `for_every` and `additional`), and the two of E4/2.4.2
        // (`leave`, `values.json`'s `also`), and the two of E4/2.4.3 (`connectors.json`'s `unless`,
        // `circumstances.json`'s `turn_played`), and the three of E4/5.1.3 (`selector.json`'s `multicolored` and
        // `counter_symbol`, `values.json`'s `card_name`), and the four of E4/5.1.5 (`selector.json`'s `chosen`,
        // `values.json`'s `fewer_by` and `same_number`, `connectors.json`'s `until`), and the one of E4/5.1.6
        // (`values.json`'s `fewer_than`), and the one of E4/5.1.8 (`values.json`'s `more_than`), and the five of
        // E4/5.1.24 (`selector.json`'s `name_including`, `no_base_effect` and `given_don`, `values.json`'s `same_as`
        // and `chosen_value`), and the five of E4/5.1.25 (`values.json`'s `sum`, `turn_number`, `outside_phase`,
        // `past_turn` and `during_phase`), and the six of E4/5.1.26 (`values.json`'s `limit_once_per_turn`,
        // `reorganized`, `instead_of` and `play_cost`, `modifiers.json`'s `play_cost_decrease`, `causes.json`'s
        // `player`), and the two of E4/5.1.26.1 (`values.json`'s `none_of` and `each_time`), and the one of E4/5.1.30
        // (`connectors.json`'s `activation`), and the two of E4/5.1.31 (`values.json`'s `attacking_card` and `battled_card`).
        self::assertCount(24 + 120 + 5 + 5 + 5 + 4 + 4 + 2 + 2 + 3 + 4 + 1 + 1 + 5 + 5 + 6 + 2 + 1 + 2, $ids);
    }

    public function test_every_rule_cited_exists_in_the_rulebook(): void
    {
        $rules = self::rules();
        $cited = 0;
        foreach (array_keys(self::FILES) as $file) {
            foreach (self::entries($file) as $entry) {
                if ($entry['rule'] !== null) {
                    ++$cited;
                    self::assertArrayHasKey($entry['rule'], $rules, "{$file} {$entry['id']}");
                }
            }
        }
        foreach (self::keywords() as $keyword) {
            self::assertArrayHasKey($keyword['roleRule'], $rules, "keywords.json {$keyword['id']} roleRule");
        }

        // Measured: 74 entries cite a rule, 56 name none — the rulebook does not define them. E4/1.3.1 added
        // 4.2.1 (`self_player`) and 2.10 (`has_counter`), and withdrew 2.2.4.2 from `character_card`, which the
        // English text prints for a Character in any zone; the five phases cite 6.2 to 6.6. E4/1.4.1 added 4.10.2
        // (`then`), 4.10.1 (`if`) and 8.1.3.3.3 (`according_to_rules`); `and` and `or` name none. E4/1.2.1 added
        // 2.1.3 (`treat_name_as`), 7.1.4.1.2 (`battle`) and 8.1.1 (`card_effect`), and withdrew 2.2.6.2 from
        // `stage_card`, printed for a Stage on the field (OP10-057) — `past_event` names none. E4/1.4.3 added 7.1
        // (`attack`) and 1.3.6 (`for_every`); `count` and `additional` name none. E4/2.4.3 added 3.7.4
        // (`turn_played`); `unless` names none. E4/5.1.3 added 2.3.6 (`multicolored`), 2.10 (`counter_symbol`) and 2.1
        // (`card_name`). E4/5.1.6 added 1.3.6 (`fewer_than`), E4/5.1.8 1.3.6 (`more_than`). E4/5.1.24 added 2.1.2.1
        // (`name_including`), 2.8.5 (`no_base_effect`), 6.5.5.1 (`given_don`), 4.9.2 (`same_as`) and 1.3.5
        // (`chosen_value`). E4/5.1.25 added 1.3.6 (`sum`), 6.1.1 (`turn_number`, `past_turn`), 6.3.1 (`outside_phase`)
        // and 6.4.1 (`during_phase`). E4/5.1.26 added 10.2.13 (`limit_once_per_turn`), 3.1.7 (`reorganized`),
        // 8.1.3.4.4 (`instead_of`), 1.3.9.1 (`play_cost`, `play_cost_decrease`) and 10.2.1.3 (`player`). E4/5.1.26.1
        // added 1.3.3 (`none_of`) and 7.1.1.1 (`each_time`). E4/5.1.30 added 8.3.1 (`activation`). E4/5.1.31 added
        // 7.1.1.1 (`attacking_card`) and 7.1.5.2 (`battled_card`).
        self::assertSame(112, $cited);
    }

    public function test_a_reference_names_a_keyword_of_the_role_its_dictionary_holds(): void
    {
        $roles = array_column(self::keywords(), 'role', 'id');
        // `durations.json` refers to a validity condition: « during your opponent's turn » (OP15-092), which the
        // census files as a duration, is `opponents_turn` printed without brackets (10.2.12.1).
        $expected = [
            'instructions.json' => 'instruction', 'durations.json' => 'validity_condition', 'don-symbols.json' => 'cost',
        ];
        $referenced = [];
        foreach ($expected as $file => $role) {
            foreach (self::json(self::DICTIONARIES . $file)['keywordReferences'] as $reference) {
                self::assertSame($role, $roles[$reference['keyword']] ?? null, "{$file} {$reference['keyword']}");
                $referenced[] = $reference['keyword'];
            }
        }

        self::assertSame(['ko', 'trash', 'opponents_turn', 'don_minus_x'], $referenced);
    }

    /**
     * Schema 1.2 of `keywords.json`: each keyword says what it is for the compiler, by the rule that places it there.
     * The windows of 8.1.3.1.1 and 8.1.3.2.1, the validity conditions of 8.3.2 and 10.2.13, the seven effect keywords
     * of 10.1, one cost and two instructions — read from the rulebook, not chosen.
     */
    public function test_every_keyword_role_is_the_one_its_rule_gives(): void
    {
        $byRole = [];
        foreach (self::keywords() as $keyword) {
            $byRole[$keyword['role']][] = $keyword['id'];
            if ($keyword['role'] === 'effect_keyword') {
                self::assertSame($keyword['rule'] . '.1', $keyword['roleRule'], $keyword['id']);
            }
        }

        self::assertSame([
            'effect_keyword' => [
                'rush', 'double_attack', 'banish', 'blocker', 'trigger', 'rush_character', 'unblockable',
            ],
            'instruction' => ['ko', 'trash'],
            'activation_window' => ['activate_main', 'main', 'counter'],
            'automatic_window' => [
                'when_attacking', 'on_play', 'end_of_your_turn', 'end_of_opponents_turn', 'on_block',
                'on_opponents_attack', 'on_ko',
            ],
            'validity_condition' => ['don_x', 'your_turn', 'opponents_turn', 'once_per_turn'],
            'cost' => ['don_minus_x'],
        ], $byRole);
    }

    public function test_a_window_opens_a_category_of_effect_categories(): void
    {
        $categories = array_column(self::entries('effect-categories.json'), 'id');

        self::assertSame(['automatic', 'activated', 'permanent', 'replacement'], $categories);
        foreach (self::entries('windows.json') as $window) {
            self::assertContains($window['category'], $categories, $window['id']);
        }
    }

    public function test_a_comparable_filter_is_one_a_comparator_reads(): void
    {
        $selector = self::json(self::DICTIONARIES . 'selector.json');
        $comparable = array_filter($selector['filters'], static fn (array $f): bool => $f['comparable']);

        $ids = array_column($comparable, 'id');
        self::assertSame(['cost', 'base_cost', 'power', 'base_power', 'counter_symbol', 'given_don'], $ids);
        self::assertSame(['or_less', 'or_more', 'equal', 'between'], array_column($selector['comparators'], 'id'));
    }

    /**
     * A window that reads a phase says so (`parameter: phase`) and names none in its identifier: the phase is an entry
     * of `phases.json`, read from the text (E4/1.3.1).
     */
    public function test_a_window_names_no_phase_and_says_when_it_reads_one(): void
    {
        $phases = array_column(self::entries('phases.json'), 'id');
        $reading = [];
        foreach (self::entries('windows.json') as $window) {
            foreach ($phases as $phase) {
                self::assertStringNotContainsString($phase, $window['id']);
            }
            if ($window['parameter'] === 'phase') {
                $reading[] = $window['id'];
            }
        }

        self::assertSame(['at_start_of_phase'], $reading);
    }

    /**
     * A census row that names two categories is a COMPOSITION of entries, never the evidence of each; and a filter
     * whose values are another dictionary's entries (`state`, `card-states.json`) carries no census row of its own.
     */
    public function test_a_composed_category_and_a_borrowed_filter_are_said_as_such(): void
    {
        $selector = self::json(self::DICTIONARIES . 'selector.json');
        $categories = array_column($selector['categories'], 'id');
        $composed = [];
        foreach ($selector['compositions'] as $composition) {
            self::assertSame([], array_values(array_diff($composition['parts'], $categories)));
            array_push($composed, ...array_column($composition['evidence'] ?? [], 'censusForm'));
        }
        foreach ($selector['categories'] as $category) {
            $forms = array_column($category['evidence'], 'censusForm');
            self::assertSame([], array_values(array_intersect($forms, $composed)), $category['id']);
        }
        $borrowed = array_filter($selector['filters'], static fn (array $f): bool => $f['valuesFrom'] !== null);

        self::assertSame(['state' => 'card-states'], array_column($borrowed, 'valuesFrom', 'id'));
        self::assertSame([], $borrowed[array_key_first($borrowed)]['evidence']);
        $states = self::json(self::DICTIONARIES . 'card-states.json')['states'];
        $printed = [];
        foreach ($states as $state) {
            array_push($printed, ...array_column($state['evidence'], 'censusForm'));
        }
        self::assertSame([], array_values(array_diff(['rested', 'active', 'face-up'], $printed)));
    }

    /**
     * A composition the census counts on no line of its own (it counts « Leader » and « Characters » apart) cites the
     * cards that print it: each prints a form of the first part, the coordinator, then a form of the second.
     */
    public function test_a_composition_without_a_census_row_is_printed_by_its_cards(): void
    {
        $table = (new OnePieceLexicon(self::ROOT . self::DICTIONARIES))->table('en');
        $forms = static fn (string $id): string => implode('|', array_map(
            static fn (LexiconForm $form): string => preg_quote($form->text, '/'),
            $table->forms(new LexiconEntry('selector', $id)),
        ));
        $or = $table->forms(new LexiconEntry('connectors', 'or'))[0]->text;
        $texts = [];
        foreach (self::json('/src/Plugin/OnePieceCardGame/Cards/cards.normalized.json')['cards'] as $card) {
            $texts[$card['number']] = ($card['english']['text'] ?? '') . "\n" . ($card['english']['triggerText'] ?? '');
        }
        $cited = 0;
        foreach (self::json(self::DICTIONARIES . 'selector.json')['compositions'] as $composition) {
            [$first, $second] = $composition['parts'];
            $pattern = "/(?<!\\p{L})(?:{$forms($first)}) {$or} (?:{$forms($second)})(?!\\p{L})/u";
            foreach ($composition['cards'] ?? [] as $card) {
                self::assertMatchesRegularExpression($pattern, $texts[$card] ?? '', "{$card}: {$first} {$or} {$second}");
                ++$cited;
            }
        }

        self::assertSame(9, $cited);
    }

    /**
     * `CardAst.schema.json` keeps `Link` as its own vocabulary — a LINK is how an instruction relates to the previous
     * one, and `or` (a coordination) and `according_to_rules` (a marker) are connectors that link no instruction —,
     * but each value of it is an entry of `connectors.json`, with the same rule.
     */
    public function test_every_link_of_the_artifact_is_a_connector_with_its_rule(): void
    {
        $connectors = array_column(self::json(self::DICTIONARIES . 'connectors.json')['connectors'], 'rule', 'id');
        $schema = self::json(self::SCHEMAS . 'CardAst.schema.json')['$defs']['Link'];

        self::assertSame(self::LINKS, $schema['enum']);
        self::assertSame(
            ['4.10.2', '4.10.1', null, null],
            array_map(static fn (string $id): ?string => $connectors[$id], self::LINKS),
        );
    }

    /**
     * @return list<array<string, mixed>> every entry of a dictionary, its lists concatenated
     */
    private static function entries(string $file): array
    {
        $document = self::json(self::DICTIONARIES . $file);
        $entries = [];
        foreach (self::FILES[$file][1] as $list) {
            array_push($entries, ...$document[$list]);
        }

        return $entries;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function keywords(): array
    {
        return self::json(self::DICTIONARIES . 'keywords.json')['keywords'];
    }

    /**
     * @return array<string, mixed>
     */
    private static function schema(string $file): array
    {
        return self::json(self::SCHEMAS . self::FILES[$file][0]);
    }

    /**
     * @return array<string, true> every number of the rulebook
     */
    private static function rules(): array
    {
        if (self::$rules === null) {
            $contents = (string) file_get_contents(self::ROOT . self::RULEBOOK);
            self::$rules = [];
            foreach ((new OnePieceRulebookParser())->parse($contents)->rules as $rule) {
                self::$rules[$rule->ruleIndex] = true;
            }
        }

        return self::$rules;
    }

    /**
     * @return array<string, mixed>
     */
    private static function json(string $file): array
    {
        $decoded = json_decode((string) file_get_contents(self::ROOT . $file), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}
