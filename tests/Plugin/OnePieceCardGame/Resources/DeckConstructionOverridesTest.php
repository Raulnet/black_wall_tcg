<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Core\Rule\Import\ParsedRule;
use App\Plugin\OnePieceCardGame\Service\RuleImport\OnePieceRulebookParser;
use App\Tests\Plugin\OnePieceCardGame\JsonSchemaSubset;
use PHPUnit\Framework\TestCase;

/**
 * **The tracked list of the cards whose text replaces a deck-building rule** (one-piece E2/1.3, ⚖️ E2-4).
 *
 * Each entry is an affirmation read card by card: the cited sentence is printed by that card of the tracked corpus,
 * and the rule it names is a rule of the converted rulebook. The list is DATA — nothing applies the effect.
 *
 * The last test replays the survey of the task: every card that prints « selon les règles » is either listed here or
 * set aside with its reason in the task file. A new card printing it makes the test red, and that is the result to
 * read: it is re-read, then listed or set aside — never added to the set-aside list in silence.
 */
final class DeckConstructionOverridesTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';
    private const PLUGIN = self::ROOT . '/src/Plugin/OnePieceCardGame';
    private const LIST = self::PLUGIN . '/Resources/Dictionary/deck-construction-overrides.json';
    private const SCHEMA = self::PLUGIN . '/Resources/Schema/DeckConstructionOverrides.schema.json';
    private const CORPUS = self::PLUGIN . '/Cards/cards.normalized.json';
    private const DOCUMENT = self::PLUGIN . '/document/OnePiece_Regles_completes_fr_FR.md';

    /**
     * Read and set aside by the task, each with its reason in the task file (§ Mesures) — `OP15-058` is the doubtful
     * one (the DON!! deck is not « the deck » of 5.1.2.4.1), the others touch no rule of 5.1.2.
     */
    private const SET_ASIDE = ['EB02-016', 'EB02-024', 'EB04-038', 'OP15-022', 'OP15-058', 'OP18-045'];

    public function test_the_schema_uses_only_the_keywords_this_test_validates(): void
    {
        self::assertSame([], JsonSchemaSubset::unsupportedKeywords(self::json(self::SCHEMA)));
    }

    public function test_the_list_validates_its_schema(): void
    {
        self::assertSame([], JsonSchemaSubset::validate(self::json(self::LIST), self::json(self::SCHEMA)));
        self::assertSame('1.0', self::json(self::LIST)['version']);
    }

    public function test_the_schema_rejects_what_it_closes(): void
    {
        $schema = self::json(self::SCHEMA);
        $entry = self::overrides()[0];
        $missing = $entry;
        unset($missing['printed']);
        $broken = [
            'extra property' => ['note' => 'x'] + $entry,
            'printing id instead of a number' => ['number' => 'OP12-001_p1'] + $entry,
            'DON!! deck rule' => ['rule' => '5.1.2'] + $entry,
            'kind outside 5.1.2.4.1' => ['kind' => 'replaces'] + $entry,
            'printed missing' => $missing,
        ];

        foreach ($broken as $case => $override) {
            $document = ['overrides' => [$override]] + self::json(self::LIST);
            self::assertNotSame([], JsonSchemaSubset::validate($document, $schema), $case);
        }
    }

    public function test_every_entry_is_a_card_of_the_corpus_that_prints_the_cited_sentence(): void
    {
        $cards = array_column(self::json(self::CORPUS)['cards'], null, 'number');
        foreach (self::overrides() as $override) {
            $number = $override['number'];
            self::assertArrayHasKey($number, $cards, $number);
            self::assertSame($cards[$number]['name'], $override['name'], $number);
            self::assertStringContainsString($override['printed'], (string) $cards[$number]['text'], $number);
        }
    }

    public function test_every_rule_cited_is_a_rule_of_the_rulebook(): void
    {
        $rules = self::rules();
        foreach (self::overrides() as $override) {
            self::assertArrayHasKey($override['rule'], $rules, $override['number']);
        }
        self::assertArrayHasKey('5.1.2.4.1', $rules);
    }

    public function test_the_entries_are_sorted_by_number_and_none_appears_twice(): void
    {
        $numbers = array_column(self::overrides(), 'number');
        $sorted = $numbers;
        sort($sorted, \SORT_STRING);

        self::assertSame($sorted, $numbers);
        self::assertSame(array_values(array_unique($numbers)), $numbers);
    }

    public function test_every_card_printing_selon_les_regles_is_listed_or_set_aside(): void
    {
        $printing = [];
        foreach (self::json(self::CORPUS)['cards'] as $card) {
            $texts = ($card['text'] ?? '') . "\n" . ($card['triggerText'] ?? '');
            if (str_contains($texts, 'selon les règles')) {
                $printing[] = $card['number'];
            }
        }
        $read = [...array_column(self::overrides(), 'number'), ...self::SET_ASIDE];
        sort($printing, \SORT_STRING);
        sort($read, \SORT_STRING);

        // Measured on the tracked corpus (1 647 cards): 11 cards, 5 listed, 6 set aside.
        self::assertSame($read, $printing);
        self::assertCount(11, $printing);
        self::assertSame([], array_intersect(array_column(self::overrides(), 'number'), self::SET_ASIDE));
    }

    /**
     * @return list<array<string, string>>
     */
    private static function overrides(): array
    {
        return self::json(self::LIST)['overrides'];
    }

    /**
     * @return array<string, ParsedRule> the parsed rulebook, by number
     */
    private static function rules(): array
    {
        $rules = [];
        $parsed = (new OnePieceRulebookParser())->parse((string) file_get_contents(self::DOCUMENT));
        foreach ($parsed->rules as $rule) {
            $rules[$rule->ruleIndex] = $rule;
        }

        return $rules;
    }

    /**
     * @return array<string, mixed>
     */
    private static function json(string $path): array
    {
        $decoded = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}
