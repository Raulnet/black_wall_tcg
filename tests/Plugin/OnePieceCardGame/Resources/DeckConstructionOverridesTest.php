<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Core\Rule\Import\ParsedRule;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\RuleImport\OnePieceRulebookParser;
use PHPUnit\Framework\TestCase;

/**
 * **The tracked list of the cards whose text replaces a deck-building rule** (one-piece E2/1.3, ⚖️ E2-4; schema 1.1
 * since E2/3.1, ADR 0195, which lists `OP15-058` against the DON!! deck of 5.1.2).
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
     * Read and set aside by E2/1.3, each with its reason in its task file (§ Mesures): none touches a rule of 5.1.2.
     * `OP15-058`, doubtful there, is listed since E2/3.1 (schema 1.1, ADR 0195). The eight that the English supplement
     * brought (E1/2.1.6) are set aside for the same reasons, none touching 5.1.2: a name also considered as another
     * (`OP01-121`, `OP03-122`, `OP02-042`, `OP04-099`, `P-027`), a Counter granted (`EB01-001`), a Life card sent to
     * the deck (`ST13-003`), a game won on an empty deck (`OP03-040`, as `OP15-022`) — measured in its § Mesures.
     */
    private const SET_ASIDE = [
        'EB01-001', 'EB02-016', 'EB02-024', 'EB04-038', 'OP01-121', 'OP02-042', 'OP03-040', 'OP03-122', 'OP04-099',
        'OP15-022', 'OP18-045', 'P-027', 'ST13-003',
    ];

    /** The formula a card prints to say it changes the rules, in the language of the card (2.1.6). */
    private const FORMULAS = ['fr' => 'selon les règles', 'en' => 'according to the rules'];

    public function test_the_schema_uses_only_the_keywords_this_test_validates(): void
    {
        self::assertSame([], JsonSchemaSubset::unsupportedKeywords(self::json(self::SCHEMA)));
    }

    public function test_the_list_validates_its_schema(): void
    {
        self::assertSame([], JsonSchemaSubset::validate(self::json(self::LIST), self::json(self::SCHEMA)));
        self::assertSame('1.1', self::json(self::LIST)['version']);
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
            'DON!! deck rule with a kind of 5.1.2.4.1' => ['rule' => '5.1.2'] + $entry,
            'resizes on a rule of the deck' => ['kind' => 'resizes'] + $entry,
            'unknown kind' => ['kind' => 'replaces'] + $entry,
            'printed missing' => $missing,
        ];

        foreach ($broken as $case => $override) {
            $document = ['overrides' => [$override]] + self::json(self::LIST);
            self::assertNotSame([], JsonSchemaSubset::validate($document, $schema), $case);
        }
    }

    public function test_the_don_deck_entry_is_accepted_only_as_resizes(): void
    {
        $dons = array_values(array_filter(self::overrides(), static fn (array $o): bool => $o['rule'] === '5.1.2'));

        self::assertSame(['OP15-058'], array_column($dons, 'number'));
        self::assertSame('resizes', $dons[0]['kind']);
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
            if (str_contains($texts, self::FORMULAS[$card['language']])) {
                $printing[] = $card['number'];
            }
        }
        $read = [...array_column(self::overrides(), 'number'), ...self::SET_ASIDE];
        sort($printing, \SORT_STRING);
        sort($read, \SORT_STRING);

        // Measured on the tracked corpus (2 941 cards, E1/2.1.6): 19 cards, 6 listed, 13 set aside.
        self::assertSame($read, $printing);
        self::assertCount(19, $printing);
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
