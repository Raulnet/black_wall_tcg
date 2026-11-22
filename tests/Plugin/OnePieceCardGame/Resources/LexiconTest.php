<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconFormPattern;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconTable;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The English lexicon, held against its schema, the dictionaries, the corpus and itself** (one-piece E4/1.4).
 *
 * - every form leads to an entry that EXISTS in a dictionary, and every entry of every dictionary has a form or is in
 *   the "without a printed form" list held HERE ({@see self::UNPRINTED}): a new dictionary entry fails this test
 *   until the lexicon says how the cards print it;
 * - every form is printed by the cards it cites, on the English face of the tracked corpus (⚖️ E4-7);
 * - a form listed under two entries is DECLARED ({@see self::test_a_form_shared_by_two_entries_is_declared()}), and a
 *   declaration names exactly the entries that list it: no form leads to two identifiers by accident;
 * - every LISTED fold is its base form plus one of its suffixes, and every READ fold does what it says on a printed
 *   case;
 * - the values of the `color` and `attribute` variables are the cases of `OnePieceColor` and `OnePieceAttribute`,
 *   both ways, each printed one with its cards; a circled digit of `don-symbols` carries its value (E4/1.4.1).
 *
 * What the lexicon RECOGNISES of the census and of real texts is a measurement on the English cache, outside the
 * repository: `tools/onepiece/ast/lexicon-coverage.php`, never asserted here.
 */
final class LexiconTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';
    private const DICTIONARIES = '/src/Plugin/OnePieceCardGame/Resources/Dictionary/';
    private const SCHEMA = '/src/Plugin/OnePieceCardGame/Resources/Schema/Lexicon.schema.json';
    private const CORPUS = '/src/Plugin/OnePieceCardGame/Cards/cards.normalized.json';

    /** Every dictionary of the compiler, and the lists of entries it carries. */
    private const FILES = [
        'effect-categories' => ['categories'],
        'windows' => ['windows'],
        'instructions' => ['instructions'],
        'predicates' => ['predicates'],
        'selector' => ['quantities', 'owners', 'categories', 'filters', 'comparators'],
        'zones' => ['zones'],
        'card-states' => ['states'],
        'durations' => ['durations'],
        'modifiers' => ['modifiers'],
        'don-symbols' => ['symbols'],
        'phases' => ['phases'],
        'connectors' => ['connectors'],
        'causes' => ['causes'],
        'circumstances' => ['circumstances'],
        'values' => ['values'],
        'keywords' => ['keywords'],
    ];

    /** The entries that print no form of their own in English — the list this test holds. */
    private const UNPRINTED = [
        'effect-categories:automatic',
        'effect-categories:activated',
        'effect-categories:permanent',
        'keywords:end_of_opponents_turn',
        'selector:state',
        'selector:chosen',
        'causes:player',
    ];

    /** @var array<string, string>|null card number => English text and [Trigger] */
    private static ?array $texts = null;

    public function test_the_schema_uses_only_the_keywords_the_subset_validates(): void
    {
        self::assertSame([], JsonSchemaSubset::unsupportedKeywords(self::json(self::SCHEMA)));
    }

    public function test_the_lexicon_validates_its_schema(): void
    {
        $document = self::json(self::DICTIONARIES . 'lexicon.en.json');

        self::assertSame([], JsonSchemaSubset::validate($document, self::json(self::SCHEMA)));
        self::assertSame('en', $document['language']);
    }

    /**
     * @return iterable<string, array{callable(array<mixed>): array<mixed>}>
     */
    public static function brokenDocuments(): iterable
    {
        yield 'a variable outside the closed list' => [static function (array $d): array {
            $d['entries'][0]['forms'][0]['form'] = 'up to {count}';

            return $d;
        }];
        yield 'two spaces in a form' => [static function (array $d): array {
            $d['entries'][0]['forms'][0]['form'] = 'up  to';

            return $d;
        }];
        yield 'a form without a card' => [static function (array $d): array {
            $d['entries'][0]['forms'][0]['cards'] = [];

            return $d;
        }];
        yield 'a fold without the form it folds' => [static function (array $d): array {
            $d['entries'][0]['forms'][0]['fold'] = 'plural';
            unset($d['entries'][0]['forms'][0]['of']);

            return $d;
        }];
        yield 'an ambiguity with one candidate' => [static function (array $d): array {
            $d['ambiguities'][0]['candidates'] = [$d['ambiguities'][0]['candidates'][0]];

            return $d;
        }];
        yield 'an unknown dictionary' => [static function (array $d): array {
            $d['entries'][0]['dictionary'] = 'bracket-exclusions';

            return $d;
        }];
    }

    /** @param callable(array<mixed>): array<mixed> $break */
    #[DataProvider('brokenDocuments')]
    public function test_the_schema_rejects_what_it_closes(callable $break): void
    {
        $document = $break(self::json(self::DICTIONARIES . 'lexicon.en.json'));

        self::assertNotSame([], JsonSchemaSubset::validate($document, self::json(self::SCHEMA)));
    }

    public function test_every_entry_the_lexicon_names_exists_in_its_dictionary(): void
    {
        $known = self::dictionaryEntries();
        $table = self::table();
        $named = [
            ...$table->entries(),
            ...array_map(static fn ($u): LexiconEntry => $u->entry, $table->unprinted),
        ];
        foreach ($table->ambiguities as $ambiguity) {
            array_push($named, ...$ambiguity->candidates);
        }

        foreach ($named as $entry) {
            self::assertArrayHasKey($entry->key(), $known, "{$entry->key()} is in no dictionary");
        }
    }

    public function test_every_dictionary_entry_has_a_form_or_is_listed_without_one(): void
    {
        $table = self::table();
        $printed = array_map(static fn (LexiconEntry $e): string => $e->key(), $table->entries());
        $unprinted = array_map(static fn ($u): string => $u->entry->key(), $table->unprinted);

        self::assertSame(self::UNPRINTED, $unprinted);
        self::assertSame([], array_values(array_intersect($printed, $unprinted)), 'an entry is both printed and not');
        $missing = array_diff(array_keys(self::dictionaryEntries()), $printed, $unprinted);
        self::assertSame([], array_values($missing), 'entries the lexicon says nothing about');
        self::assertSame(array_values(array_unique($printed)), $printed, 'an entry is listed twice');
    }

    public function test_every_form_is_printed_by_the_cards_it_cites(): void
    {
        $table = self::table();
        $texts = self::texts();
        $checked = 0;
        foreach ($table->entries() as $entry) {
            foreach ($table->forms($entry) as $form) {
                $pattern = LexiconFormPattern::compile($form, $table, $entry);
                foreach ($form->cards as $card) {
                    self::assertArrayHasKey($card, $texts, "{$card} has no English text in the corpus");
                    $message = "{$card} does not print « {$form->text} »";
                    self::assertMatchesRegularExpression($pattern, $texts[$card], $message);
                    ++$checked;
                }
            }
        }

        self::assertGreaterThan(200, $checked);
    }

    public function test_a_form_shared_by_two_entries_is_declared(): void
    {
        $table = self::table();
        foreach ($table->table() as $form => $candidates) {
            $keys = array_map(static fn (LexiconEntry $e): string => $e->key(), $candidates);
            self::assertSame(array_values(array_unique($keys)), $keys, "« {$form} » is listed twice in one entry");
            if (\count($candidates) === 1) {
                self::assertArrayNotHasKey($form, $table->ambiguities, "« {$form} » is declared but not shared");
                continue;
            }
            self::assertArrayHasKey($form, $table->ambiguities, "« {$form} » leads to two entries undeclared");
            $declared = array_map(
                static fn (LexiconEntry $e): string => $e->key(),
                $table->ambiguities[$form]->candidates,
            );
            sort($declared);
            sort($keys);
            self::assertSame($declared, $keys, "« {$form} » is declared with other candidates");
        }
        foreach ($table->ambiguities as $form => $ambiguity) {
            self::assertGreaterThan(1, \count($table->candidates($form)), "« {$form} » is declared but listed once");
        }
    }

    public function test_the_declared_ambiguities_are_the_ones_the_lexicon_knows(): void
    {
        $relations = array_map(static fn ($a): string => $a->relation, self::table()->ambiguities);

        self::assertSame([
            'during the turn in which' => 'compound',
            'than' => 'choice',
            'with a cost of {n} to {m}' => 'compound',
            'with {n} to {m} power' => 'compound',
            'give' => 'choice',
            'trash' => 'choice',
            'rest' => 'choice',
            'Life cards' => 'choice',
            'attack' => 'choice',
            '{n} or less power' => 'compound',
            '{n} or more power' => 'compound',
            'with {n} or more power' => 'compound',
            'any' => 'choice',
            'with a DON!! card given' => 'compound',
            'with {n} or more DON!! cards given' => 'compound',
            '{n} or more DON!! cards given' => 'compound',
        ], $relations);
        self::assertSame(
            ['instructions:give_don', 'instructions:give_modifier'],
            array_map(static fn (LexiconEntry $e): string => $e->key(), self::table()->candidates('give')),
        );
    }

    public function test_every_listed_fold_is_its_base_form_and_a_suffix(): void
    {
        $table = self::table();
        $listed = [];
        foreach ($table->folds as $fold) {
            if ($fold->kind === 'listed') {
                $listed[$fold->id] = $fold->suffixes;
            }
        }
        $folded = 0;
        foreach ($table->entries() as $entry) {
            $texts = array_map(static fn (LexiconForm $f): string => $f->text, $table->forms($entry));
            foreach ($table->forms($entry) as $form) {
                if ($form->fold === null) {
                    continue;
                }
                self::assertArrayHasKey($form->fold, $listed, "« {$form->text} » names an unknown listed fold");
                self::assertContains($form->of, $texts, "« {$form->of} » is not a form of {$entry->key()}");
                $suffixes = array_map(static fn (string $s): string => $form->of . $s, $listed[$form->fold]);
                // The irregular forms, a closed list: each declares the form it folds (lexicon 1.31, E4/5.1.28).
                if ((['chosen' => 'choose'][$form->text] ?? null) === $form->of) {
                    $suffixes[] = $form->text;
                }
                self::assertContains($form->text, $suffixes, "« {$form->text} » is not « {$form->of} » + a suffix");
                ++$folded;
            }
        }

        self::assertGreaterThan(30, $folded);
    }

    /**
     * @return iterable<string, array{string, string, string, string, bool}>
     */
    public static function readFolds(): iterable
    {
        yield 'sentence_case: a sentence opens capitalised' => ['selector', 'up_to_n', 'up to {n} of', 'Up to 1 of',
            true];
        yield 'sentence_case: never the other way' => ['selector', 'character', 'Character', 'character', false];
        yield 'minus_sign: the full-width minus' => ['modifiers', 'power_decrease', '−{n} power', '－2000 power', true];
        yield 'minus_sign: the hyphen' => ['modifiers', 'power_decrease', '−{n} power', '-2000 power', true];
        yield 'minus_sign: the en dash' => ['modifiers', 'power_decrease', '−{n} power', '–2000 power', true];
        yield 'typography: the curly apostrophe' => ['selector', 'opponents', "your opponent's", 'your opponent’s',
            true];
        yield 'typography: the no-break space' => ['durations', 'this_turn', 'during this turn',
            "during\u{A0}this turn", true];
        yield 'optional: may before an instruction' => ['instructions', 'add', 'add', 'you may add', true];
        yield 'possessive: a selector part' => ['selector', 'leader', 'Leader', "your Leader's power", true];
        yield 'negation: without a before a filter' => ['selector', 'has_counter', 'Counter', 'without a Counter', true];
        yield 'negation: without an before a keyword' => ['selector', 'name', '{name}', 'without an [On Play]', true];
        yield 'optional: can before an instruction' => ['keywords', 'trash', 'trash', 'You can trash', true];
        yield 'predicate_negation: don\'t before a predicate' => ['predicates', 'has', 'have', "don't have", true];
        yield 'predicate_negation: do not before a predicate' => ['predicates', 'has', 'have', 'do not have', true];
        yield 'next: next before a phase' => ['phases', 'refresh_phase', 'Refresh Phase', 'next Refresh Phase', true];
        yield 'a form never starts inside a word' => ['keywords', 'trash', 'trash', 'trashed', false];
        yield 'plural is listed, never read' => ['selector', 'card', 'card', 'cards', false];
    }

    #[DataProvider('readFolds')]
    public function test_a_read_fold_holds(
        string $dictionary,
        string $id,
        string $form,
        string $printed,
        bool $match,
    ): void {
        $table = self::table();
        $entry = new LexiconEntry($dictionary, $id);
        self::assertContains($form, array_map(static fn (LexiconForm $f): string => $f->text, $table->forms($entry)));
        $pattern = LexiconFormPattern::compile(new LexiconForm($form, []), $table, $entry);

        self::assertSame($match, preg_match($pattern, $printed) === 1);
    }

    /**
     * The lexicon says which printed word leads to which value of the plugin's enums — both ways: every case is a
     * printed value or listed without one, and every printed value has cards that print it in an effect text.
     *
     * @return iterable<string, array{string, list<string>, string}>
     */
    public static function valuedVariables(): iterable
    {
        yield 'color' => ['color', array_map(static fn (OnePieceColor $c): string => $c->value, OnePieceColor::cases()),
            '/(?<![\p{L}])%s(?![\p{L}])/u'];
        yield 'attribute' => ['attribute', array_map(
            static fn (OnePieceAttribute $a): string => $a->value,
            OnePieceAttribute::cases(),
        ), '/[<＜]%s[>＞]/u'];
    }

    /** @param list<string> $cases */
    #[DataProvider('valuedVariables')]
    public function test_a_valued_variable_is_its_enum_both_ways(string $name, array $cases, string $printed): void
    {
        $variable = self::table()->variables[$name];
        $raw = self::json(self::DICTIONARIES . 'lexicon.en.json')['variables'][$name];
        $values = array_values($variable->values);
        $all = [...$values, ...array_keys($variable->unprintedValues)];
        sort($all);
        sort($cases);

        self::assertSame($cases, $all);
        self::assertSame(array_values(array_unique($values)), $values, 'two words lead to one value');
        self::assertSame([], array_intersect($values, array_keys($variable->unprintedValues)));
        if ($variable->kind === 'words') {
            self::assertSame($variable->words, array_keys($variable->values));
        }
        foreach ($raw['values'] as $value) {
            foreach ($value['cards'] as $card) {
                $pattern = sprintf($printed, preg_quote($value['printed'], '/'));
                self::assertMatchesRegularExpression($pattern, self::texts()[$card] ?? '', "{$card}: {$value['printed']}");
            }
        }
    }

    /**
     * A circled digit is a one-character form of `don-symbols` that carries its value — the Unicode numeric value of
     * the character —, and the only other forms that carry one are the words printed in place of a number in a
     * quantity (`one` 1, `no` 0, E4/1.4.2): the lexer reads the digit, and its value, from here; the selector parser
     * reads the word's.
     */
    public function test_a_circled_digit_carries_its_value_and_no_other_form_does(): void
    {
        $table = self::table();
        $digits = 0;
        $words = [];
        $compounds = [];
        foreach ($table->entries() as $entry) {
            foreach ($table->forms($entry) as $form) {
                if ($entry->key() === 'selector:exactly_n' && $form->value !== null) {
                    self::assertMatchesRegularExpression('/^\p{L}+(?: \p{L}+)*$/u', $form->text);
                    $words[$form->text] = $form->value;
                    continue;
                }
                $compound = \in_array($entry->key(), ['selector:given_don', 'selector:or_more', 'values:turn_number'], true);
                if ($form->value !== null && $compound) {
                    // A word printed for the number of a compound filter (lexicon 1.27): « a » is 1 ; the rank of a turn
                    // (lexicon 1.28): « second » is 2.
                    $compounds[$entry->key()][$form->text] = $form->value;
                    continue;
                }
                if ($entry->dictionary !== 'don-symbols') {
                    self::assertNull($form->value, "« {$form->text} » carries a value");
                    continue;
                }
                self::assertSame(1, mb_strlen($form->text));
                self::assertSame((int) \IntlChar::getNumericValue($form->text), $form->value, $form->text);
                ++$digits;
            }
        }

        self::assertSame(6, $digits);
        self::assertSame(['one' => 1, 'one of' => 1, 'no' => 0], $words);
        self::assertSame(['selector:given_don' => ['with a DON!! card given' => 1],
            'selector:or_more' => ['with a DON!! card given' => 1],
            'values:turn_number' => ['it is your second turn' => 2]], $compounds);
    }

    /** The dash printed for a bullet is equivalent to it at the head of a line only, never in the global folding. */
    public function test_the_option_dash_holds_at_the_head_of_a_line_only(): void
    {
        $positional = array_values(array_filter(self::table()->folds, static fn ($f): bool => !$f->everywhere()));

        self::assertCount(1, $positional);
        self::assertSame(['line_start', [['•', '-']]], [$positional[0]->position, $positional[0]->equivalents]);
        $minus = LexiconFormPattern::compile(
            new LexiconForm('−{n} power', []),
            self::table(),
            new LexiconEntry('modifiers', 'power_decrease'),
        );
        self::assertSame(1, preg_match($minus, '-2000 power'), 'the hyphen is still a minus sign');
    }

    public function test_a_bracketed_keyword_prints_what_keywords_json_says(): void
    {
        $table = self::table();
        foreach (self::json(self::DICTIONARIES . 'keywords.json')['keywords'] as $keyword) {
            if ($keyword['bracketed'] !== true || $keyword['english'] === null) {
                continue;
            }
            $printed = str_replace('X', '{n}', $keyword['english']['printed']);
            $forms = array_map(
                static fn (LexiconForm $f): string => $f->text,
                $table->forms(new LexiconEntry('keywords', $keyword['id'])),
            );
            self::assertContains($printed, $forms, "{$keyword['id']}: « {$printed} » is not in the lexicon");
        }
    }

    private static function table(): LexiconTable
    {
        return (new OnePieceLexicon(self::ROOT . self::DICTIONARIES))->table('en');
    }

    /** @return array<string, true> `dictionary:id` of every entry of every dictionary */
    private static function dictionaryEntries(): array
    {
        $entries = [];
        foreach (self::FILES as $dictionary => $lists) {
            $document = self::json(self::DICTIONARIES . $dictionary . '.json');
            foreach ($lists as $list) {
                foreach ($document[$list] as $entry) {
                    $entries["{$dictionary}:{$entry['id']}"] = true;
                }
            }
        }

        return $entries;
    }

    /** @return array<string, string> */
    private static function texts(): array
    {
        if (self::$texts === null) {
            self::$texts = [];
            foreach (self::json(self::CORPUS)['cards'] as $card) {
                $english = $card['english'] ?? null;
                if (\is_array($english)) {
                    self::$texts[$card['number']] = ($english['text'] ?? '') . "\n" . ($english['triggerText'] ?? '');
                }
            }
        }

        return self::$texts;
    }

    /** @return array<mixed> */
    private static function json(string $path): array
    {
        $decoded = json_decode((string) file_get_contents(self::ROOT . $path), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}
