<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Core\Rule\Import\ParsedRule;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\RuleImport\OnePieceRulebookParser;
use PHPUnit\Framework\TestCase;

/**
 * **The closed keyword dictionary of One Piece, held against the rulebook it cites** (one-piece E1/1.3).
 *
 * Every rule number, every heading and every count is read from the converted rulebook through
 * {@see OnePieceRulebookParser} — never from a list copied here. The counts asserted below are
 * MEASUREMENTS of chapter 10 (7 effect keywords, 17 keywords): a revision of the rules that adds a
 * keyword makes the reciprocal test red, and that is the result to read.
 *
 * No JSON Schema validator runs in the code (`NoopJsonSchemaValidator`): the schema is held by
 * {@see JsonSchemaSubset}, the plugin's shared validator of the few Draft 2020-12 keywords its
 * schemas use, and a test refuses any other keyword in the schema, so that subset cannot
 * silently stop covering it.
 */
final class KeywordDictionaryTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';
    private const DICTIONARY = '/src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json';
    private const SCHEMA = '/src/Plugin/OnePieceCardGame/Resources/Schema/Keywords.schema.json';
    private const DOCUMENT = '/src/Plugin/OnePieceCardGame/document/';
    /** The replayed OP-16 measure of task 0.1: each bracketed form the card texts print. */
    private const CARD_FORMS = __DIR__ . '/../Fixtures/op16-bracketed-forms.json';
    /** The English witness cards of task 1.3.1, replayed from the harvest outside the repository. */
    private const EN_WITNESSES = __DIR__ . '/../Fixtures/en-keyword-witnesses.json';

    /** @var array<string, ParsedRule>|null */
    private static ?array $rules = null;

    public function test_the_schema_uses_only_the_keywords_this_test_validates(): void
    {
        self::assertSame([], JsonSchemaSubset::unsupportedKeywords(self::json(self::SCHEMA)));
    }

    public function test_the_dictionary_validates_its_schema(): void
    {
        self::assertSame([], JsonSchemaSubset::validate(self::json(self::DICTIONARY), self::json(self::SCHEMA)));
        self::assertSame('1.3', self::json(self::DICTIONARY)['version']);
    }

    public function test_the_schema_rejects_what_it_closes(): void
    {
        $schema = self::json(self::SCHEMA);
        $entry = self::keywords()[0];
        $broken = [
            'extra property' => ['note' => 'x'] + $entry,
            'family outside the enum' => ['family' => 'ability'] + $entry,
            'rule with a trailing dot' => ['rule' => '10.1.1.'] + $entry,
            'id not snake_case' => ['id' => 'Rush-Character'] + $entry,
            'defined false' => ['defined' => false] + $entry,
        ];
        $missing = $entry;
        unset($missing['rule']);
        $broken['rule missing'] = $missing;

        foreach ($broken as $case => $keyword) {
            $document = ['keywords' => [$keyword]] + self::json(self::DICTIONARY);
            self::assertNotSame([], JsonSchemaSubset::validate($document, $schema), $case);
        }
    }

    public function test_the_source_is_the_tracked_rulebook_at_its_declared_revision(): void
    {
        $source = self::json(self::DICTIONARY)['source'];
        $contents = (string) file_get_contents(self::ROOT . self::DOCUMENT . $source['document']);

        self::assertStringContainsString('Version ' . $source['revision'], $contents);
        self::assertSame('10', $source['chapter']);
    }

    public function test_every_entry_cites_a_rule_of_the_rulebook_whose_text_prints_its_form(): void
    {
        $rules = self::rules();
        foreach (self::keywords() as $keyword) {
            $id = $keyword['id'];
            self::assertArrayHasKey($keyword['rule'], $rules, $id);
            self::assertStringContainsString($keyword['printed'], $rules[$keyword['rule']]->text, $id);
            self::assertSame(
                str_starts_with($keyword['rule'], '10.1.') ? 'effect_keyword' : 'keyword',
                $keyword['family'],
                $id,
            );
            self::assertSame(
                str_starts_with($keyword['printed'], '[') && str_ends_with($keyword['printed'], ']'),
                $keyword['bracketed'],
                $id,
            );
            foreach ($keyword['seeAlso'] ?? [] as $other) {
                self::assertArrayHasKey($other, $rules, "{$id} seeAlso {$other}");
            }
            if (isset($keyword['parameter'])) {
                self::assertStringContainsString($keyword['parameter']['symbol'], $keyword['printed'], $id);
            }
        }
    }

    public function test_every_variant_is_printed_where_it_says(): void
    {
        $rules = self::rules();
        $variants = 0;
        foreach (self::keywords() as $keyword) {
            foreach ($keyword['variants'] as $variant) {
                ++$variants;
                self::assertNotSame($keyword['printed'], $variant['form']);
                foreach ($variant['rules'] ?? [] as $number) {
                    self::assertArrayHasKey($number, $rules);
                    self::assertStringContainsString($variant['form'], $rules[$number]->text, $number);
                }
            }
        }

        // Measured: one variant in the whole rulebook, `[DON!! xX]` without the space of 10.2.9, and one on the cards,
        // `[DON!!xX]` without either space (`P-083`, PRB-02 — the card enters the corpus with E1/4.1.2).
        self::assertSame(2, $variants);
    }

    public function test_every_level_three_entry_of_ten_one_and_ten_two_has_exactly_one_entry(): void
    {
        $byRule = array_count_values(array_column(self::keywords(), 'rule'));
        $headings = ['10.1' => 0, '10.2' => 0];
        foreach (self::rules() as $number => $rule) {
            if ($rule->depth !== 3 || !isset($headings[(string) $rule->parentIndex])) {
                continue;
            }
            ++$headings[(string) $rule->parentIndex];
            self::assertSame(1, $byRule[$number] ?? 0, "{$number} « {$rule->text} »");
            self::assertSame($rule->text, self::byRule()[$number]['printed'], $number);
        }

        // Measured on the « Règles complètes » 1.2.1: 7 effect keywords, 17 keywords, 24 in all.
        self::assertSame(['10.1' => 7, '10.2' => 17], $headings);
        self::assertCount(24, self::keywords());
        self::assertCount(24, $byRule);
    }

    public function test_no_id_nor_printed_form_appears_twice(): void
    {
        $keywords = self::keywords();
        $forms = array_column($keywords, 'printed');
        foreach ($keywords as $keyword) {
            foreach ($keyword['variants'] as $variant) {
                $forms[] = $variant['form'];
            }
        }

        self::assertSame(array_unique(array_column($keywords, 'id')), array_column($keywords, 'id'));
        self::assertSame(array_values(array_unique($forms)), $forms);
    }

    public function test_the_card_forms_of_the_measure_are_recognised_and_the_cited_names_are_not(): void
    {
        $measure = self::json(self::CARD_FORMS);

        foreach (array_keys($measure['keywords']) as $form) {
            self::assertNotNull(self::recognise((string) $form), (string) $form);
        }
        foreach (array_keys($measure['names']) as $form) {
            self::assertNull(self::recognise((string) $form), (string) $form);
        }

        // Measured on OP-16, replayed: 35 bracketed forms, 18 keywords and 17 cited names (2.1.2).
        self::assertCount(18, $measure['keywords']);
        self::assertCount(17, $measure['names']);
    }

    /**
     * Schema 1.1 (one-piece E1/1.3.1): every entry carries `english`, and its shape follows the French one — the same
     * brackets, the same parameter symbol printed once. Measured on the English harvest (25 pages, 2 120 printings):
     * three keywords were printed by no English card. Schema 1.2 (one-piece E4/1.3): the whole English list (62 pages)
     * prints `[Rush: Character]` and `[Unblockable]`; `[End of Your Opponent's Turn]` is printed by none, and keeps
     * `null` rather than a guessed translation.
     */
    public function test_every_entry_has_its_english_form_or_an_avowed_null(): void
    {
        $absent = [];
        $forms = [];
        foreach (self::keywords() as $keyword) {
            self::assertArrayHasKey('english', $keyword, $keyword['id']);
            if ($keyword['english'] === null) {
                $absent[] = $keyword['id'];
                continue;
            }
            $shapes = [$keyword['english']['printed'], ...array_column($keyword['english']['variants'], 'form')];
            foreach ($shapes as $shape) {
                $forms[] = $shape;
                self::assertSame($keyword['bracketed'], str_starts_with($shape, '[') && str_ends_with($shape, ']'));
                if (isset($keyword['parameter'])) {
                    self::assertSame(1, substr_count($shape, $keyword['parameter']['symbol']), $shape);
                }
            }
        }

        self::assertSame(['end_of_opponents_turn'], $absent);
        self::assertSame(array_values(array_unique($forms)), $forms, 'no English form twice');
        self::assertCount(24, $forms, '23 English forms and one variant');
    }

    /**
     * Each English form is printed by the witness card it names — its text and trigger replayed from the English
     * harvest in a tracked fixture, since the harvest itself is outside the repository.
     */
    public function test_every_english_form_is_printed_by_its_witness_card(): void
    {
        $witnesses = self::json(self::EN_WITNESSES)['cards'];
        foreach (self::keywords() as $keyword) {
            $shapes = $keyword['english'] === null ? [] : [$keyword['english'], ...$keyword['english']['variants']];
            foreach ($shapes as $shape) {
                $form = (string) ($shape['printed'] ?? $shape['form']);
                self::assertArrayHasKey($shape['card'], $witnesses, $form);
                $card = $witnesses[$shape['card']];
                $pattern = preg_quote($form, '/');
                if (isset($keyword['parameter'])) {
                    $pattern = str_replace($keyword['parameter']['symbol'], '[0-9]+', $pattern);
                }
                $text = str_replace("\u{A0}", ' ', $card['text'] . "\n" . $card['trigger']);
                self::assertMatchesRegularExpression('/' . $pattern . '/u', $text, "{$form} on {$shape['card']}");
            }
        }
    }

    /**
     * **A long form is declared, never guessed** (ADR 0221, E4/2.4.3): every long form `keywords.json` declares is a
     * form of the same keyword in the lexicon, marked `longForm`, and the other way round; and its card prints it
     * OUTSIDE any parenthesis — a keyword's reminder is never its long form.
     */
    public function test_every_long_form_is_the_lexicons_and_printed_outside_a_reminder(): void
    {
        [$declared, $lexicon] = [[], []];
        $cards = self::json('/src/Plugin/OnePieceCardGame/Cards/cards.normalized.json')['cards'];
        $corpus = array_column($cards, null, 'number');
        foreach (self::keywords() as $keyword) {
            foreach ($keyword['english']['longForms'] ?? [] as $long) {
                $declared[] = "{$keyword['id']}: {$long['form']}";
                self::assertStringStartsWith($long['stem'] . ' ', $long['form']);
                $text = (string) $corpus[$long['card']]['english']['text'];
                $outside = (string) preg_replace('/\([^()]*\)/u', ' ', $text);
                self::assertStringContainsString($long['form'], $outside, $long['card']);
            }
        }
        $document = self::json('/src/Plugin/OnePieceCardGame/Resources/Dictionary/lexicon.en.json');
        foreach ($document['entries'] as $entry) {
            foreach ($entry['forms'] as $form) {
                if (($form['longForm'] ?? false) === true) {
                    self::assertSame('keywords', $entry['dictionary']);
                    $lexicon[] = "{$entry['id']}: {$form['form']}";
                }
            }
        }

        self::assertSame($declared, $lexicon);
        self::assertSame([
            'rush_character: can attack Characters on the turn in which it is played',
            'rush_character: can attack Characters on the turn in which they are played',
        ], $declared);
    }

    /**
     * The id of the entry whose printed form or a variant matches, the parameter read as an integer.
     */
    private static function recognise(string $form): ?string
    {
        foreach (self::keywords() as $keyword) {
            $shapes = [$keyword['printed'], ...array_column($keyword['variants'], 'form')];
            foreach ($shapes as $shape) {
                $pattern = preg_quote($shape, '/');
                if (isset($keyword['parameter'])) {
                    $pattern = str_replace($keyword['parameter']['symbol'], '[0-9]+', $pattern);
                }
                if (preg_match('/^' . $pattern . '$/u', $form) === 1) {
                    return $keyword['id'];
                }
            }
        }

        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function keywords(): array
    {
        return self::json(self::DICTIONARY)['keywords'];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function byRule(): array
    {
        return array_column(self::keywords(), null, 'rule');
    }

    /**
     * @return array<string, ParsedRule> the parsed rulebook, by number
     */
    private static function rules(): array
    {
        if (self::$rules === null) {
            $source = self::json(self::DICTIONARY)['source']['document'];
            $contents = (string) file_get_contents(self::ROOT . self::DOCUMENT . $source);
            self::$rules = [];
            foreach ((new OnePieceRulebookParser())->parse($contents)->rules as $rule) {
                self::$rules[$rule->ruleIndex] = $rule;
            }
        }

        return self::$rules;
    }

    /**
     * @return array<string, mixed>
     */
    private static function json(string $file): array
    {
        $path = str_starts_with($file, '/src/') ? self::ROOT . $file : $file;
        $decoded = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}
