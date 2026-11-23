<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **`CardAst.schema.json` 1.2, the contract of a compiled card, held against real cards and against its dictionaries**
 * (one-piece E4/1.2, 1.1 by E4/1.3.1, 1.2 by E4/1.2.1).
 *
 * Each valid fixture is an artifact written by hand for a real number of the English corpus, next to the English
 * face it reads: the face is checked against `cards.normalized.json`, so a fixture cannot drift from the card it
 * claims to compile, and every `source` against the text at its positions. Each invalid fixture is a valid one with
 * one fault, and its `reason` says which — a valid one of `valid/`, or of `contract/` when `from` says so (the 1.2
 * families, {@see CardAstContractFixturesTest}). Every closed vocabulary of the schema is EQUAL to its dictionary, both
 * ways: an entry added to a dictionary turns this red until the schema follows.
 */
final class CardAstSchemaTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';
    private const SCHEMA = '/src/Plugin/OnePieceCardGame/Resources/Schema/CardAst.schema.json';
    private const DICTIONARIES = '/src/Plugin/OnePieceCardGame/Resources/Dictionary/';
    private const CORPUS = '/src/Plugin/OnePieceCardGame/Cards/cards.normalized.json';
    private const FIXTURES = '/tests/Plugin/OnePieceCardGame/Fixtures/CardAst/';

    /** What the fixtures, together, must show — the list of the task's card. */
    private const COVERED = [
        'automatic', 'activated', 'permanent', 'replacement', 'cost', 'condition', 'then', 'two_windows', 'trigger',
        'anaphora', 'name_reference', 'no_text',
    ];

    /** Each closed vocabulary of the schema: its dictionary, its list, and the entries of it that it holds. */
    private const VOCABULARIES = [
        'EffectCategoryId' => ['effect-categories.json', 'categories', null],
        'WindowId' => ['windows.json', 'windows', null],
        'InstructionId' => ['instructions.json', 'instructions', null],
        'PredicateId' => ['predicates.json', 'predicates', null],
        'QuantityId' => ['selector.json', 'quantities', null],
        'OwnerId' => ['selector.json', 'owners', null],
        'CategoryId' => ['selector.json', 'categories', null],
        'FilterId' => ['selector.json', 'filters', null],
        'ComparatorId' => ['selector.json', 'comparators', null],
        'ZoneId' => ['zones.json', 'zones', ['kind', ['zone', 'zone_group']]],
        'PositionId' => ['zones.json', 'zones', ['kind', ['position']]],
        'OrderId' => ['zones.json', 'zones', ['kind', ['order']]],
        'CardStateId' => ['card-states.json', 'states', null],
        'DurationId' => ['durations.json', 'durations', null],
        'ModifierId' => ['modifiers.json', 'modifiers', null],
        'DonSymbolId' => ['don-symbols.json', 'symbols', null],
        'PhaseId' => ['phases.json', 'phases', null],
        'CauseId' => ['causes.json', 'causes', null],
        'CircumstanceId' => ['circumstances.json', 'circumstances', null],
        'CharacteristicId' => ['selector.json', 'filters', ['comparable', [true]]],
        'DistinctId' => ['values.json', 'values', ['kind', ['distinct']]],
        'BattleId' => ['values.json', 'values', ['kind', ['battle']]],
        'WindowKeyword' => ['keywords.json', 'keywords', ['role', ['automatic_window', 'activation_window']]],
        'RestrictionKeyword' => ['keywords.json', 'keywords', ['role', ['validity_condition']]],
        'EffectKeyword' => ['keywords.json', 'keywords', ['role', ['effect_keyword']]],
        'CostKeyword' => ['keywords.json', 'keywords', ['role', ['cost']]],
        'InstructionKeyword' => ['keywords.json', 'keywords', ['role', ['instruction']]],
        'AnyKeyword' => ['keywords.json', 'keywords', null],
    ];

    /** The vocabularies the schema owns, each value with its rule in its `description` — no dictionary holds them. */
    private const OWN_VOCABULARIES = ['Link', 'Operator', 'ReferenceKind', 'DiagnosticCode'];

    /** @var array<string, array<string, mixed>>|null */
    private static ?array $corpus = null;

    /**
     * @return iterable<string, array{string}>
     */
    public static function validFixtures(): iterable
    {
        foreach (glob(self::ROOT . self::FIXTURES . 'valid/*.json') ?: [] as $file) {
            yield basename($file, '.json') => [$file];
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidFixtures(): iterable
    {
        foreach (glob(self::ROOT . self::FIXTURES . 'invalid/*.json') ?: [] as $file) {
            yield basename($file, '.json') => [$file];
        }
    }

    public function test_the_schema_uses_only_the_keywords_the_subset_validates(): void
    {
        self::assertSame([], JsonSchemaSubset::unsupportedKeywords(self::schema()));
        self::assertSame('1.10', self::schema()['properties']['schemaVersion']['const']);
    }

    #[DataProvider('validFixtures')]
    public function test_a_real_card_validates(string $file): void
    {
        $fixture = self::json($file);
        $artifact = $fixture['artifact'];

        self::assertSame([], JsonSchemaSubset::validate($artifact, self::schema()));
        self::assertSame($fixture['card'], $artifact['card']);
        self::assertSame(basename($file, '.json'), $artifact['card']);
    }

    /**
     * The English face written next to the artifact is the corpus's, every `source` is the fragment at its
     * positions, every identifier is unique and every anaphora names an earlier selector, and no word of a language
     * sits outside `source`, `_unparsed` and a reference's `text`.
     */
    #[DataProvider('validFixtures')]
    public function test_a_fixture_reads_its_card_and_only_its_card(string $file): void
    {
        $fixture = self::json($file);
        $english = self::corpus()[$fixture['card']]['english'];

        self::assertIsArray($english, "{$fixture['card']} has no English face");
        self::assertSame(['name' => $english['name'], 'text' => $english['text'],
            'triggerText' => $english['triggerText']], $fixture['english']);
        self::assertSame([], CardAstFixtures::misplacedSources($fixture['artifact'], $english));
        self::assertSame([], CardAstFixtures::brokenIdentifiers($fixture['artifact']));
        self::assertSame([], CardAstFixtures::words($fixture['artifact']));
    }

    /** The three checks above each catch what they claim to: a shifted source, a word, an anaphora read forward. */
    public function test_the_fixture_checks_refuse_what_the_schema_cannot_see(): void
    {
        $fixture = self::json(self::ROOT . self::FIXTURES . 'valid/OP01-016.json');
        $english = $fixture['english'];
        $shifted = $fixture['artifact'];
        ++$shifted['text'][0]['instructions'][0]['source']['start'];
        $word = $fixture['artifact'];
        $word['text'][0]['instructions'][0]['target']['categories'] = ['five cards'];
        $forward = $fixture['artifact'];
        $forward['text'][0]['instructions'][2]['target']['refersTo'] = 't0.i3.target';

        self::assertCount(1, CardAstFixtures::misplacedSources($shifted, $english));
        self::assertSame(['$.text.0.instructions.0.target.categories.0'], CardAstFixtures::words($word));
        self::assertSame(
            ['t0.i2.target: refers to t0.i3.target, no earlier selector'],
            CardAstFixtures::brokenIdentifiers($forward),
        );
    }

    public function test_the_fixtures_together_cover_what_the_contract_must_show(): void
    {
        $covered = [];
        foreach (self::validFixtures() as [$file]) {
            array_push($covered, ...self::json($file)['covers']);
        }

        self::assertSame([], array_values(array_diff(self::COVERED, $covered)));
        self::assertGreaterThanOrEqual(8, iterator_count(self::validFixtures()));
    }

    #[DataProvider('invalidFixtures')]
    public function test_a_faulty_artifact_is_refused_for_its_reason(string $file): void
    {
        $fixture = self::json($file);
        $source = self::json(self::ROOT . self::FIXTURES . self::source($fixture['from']) . '.json');

        self::assertNotSame('', $fixture['reason']);
        self::assertSame([], JsonSchemaSubset::validate($source['artifact'], self::schema()));
        // The fault named, and not a side effect of it: the error the reason announces is among those raised.
        $errors = JsonSchemaSubset::validate($fixture['artifact'], self::schema());
        self::assertContains($fixture['error'], $errors, $fixture['reason']);
    }

    /**
     * Both ways: an identifier the dictionary does not define is refused by the schema, and an entry of the
     * dictionary the schema does not accept turns this red.
     */
    public function test_every_closed_vocabulary_is_its_dictionary(): void
    {
        $defs = self::schema()['$defs'];
        foreach (self::VOCABULARIES as $name => [$file, $list, $where]) {
            $entries = self::json(self::ROOT . self::DICTIONARIES . $file)[$list];
            if ($where !== null) {
                $entries = array_filter(
                    $entries,
                    static fn (array $e): bool => in_array($e[$where[0]] ?? null, $where[1], true),
                );
            }
            $expected = array_column($entries, 'id');
            $actual = $defs[$name]['enum'];
            sort($expected);
            sort($actual);
            self::assertSame($expected, $actual, $name);
        }
        $colors = array_map(static fn (OnePieceColor $c): string => $c->value, OnePieceColor::cases());
        $attributes = array_map(static fn (OnePieceAttribute $a): string => $a->value, OnePieceAttribute::cases());
        self::assertSame($colors, $defs['Color']['enum']);
        self::assertSame($attributes, $defs['Attribute']['enum']);
    }

    /**
     * Schema 1.1: a player is named one way only — a selector of category `self_player` or `opponent_player` — and a
     * zone's direction (`zones.json`, kind `direction`) is the field that holds the zone, never a value.
     */
    public function test_a_player_is_a_selector_and_a_direction_is_a_field(): void
    {
        $defs = self::schema()['$defs'];
        $categories = array_column(self::json(self::ROOT . self::DICTIONARIES . 'selector.json')['categories'], 'id');
        $directions = array_filter(
            self::json(self::ROOT . self::DICTIONARIES . 'zones.json')['zones'],
            static fn (array $zone): bool => $zone['kind'] === 'direction',
        );

        self::assertArrayNotHasKey('PlayerNode', $defs);
        self::assertArrayNotHasKey('Player', $defs);
        self::assertContains('self_player', $categories);
        self::assertContains('opponent_player', $categories);
        self::assertSame(['source', 'destination', 'location'], array_column($directions, 'id'));
        $zoneRef = ['$ref' => '#/$defs/ZoneRef'];
        self::assertContains($zoneRef, $defs['Instruction']['properties']['from']['anyOf']);
        self::assertContains($zoneRef, $defs['Instruction']['properties']['to']['anyOf']);
        self::assertContains($zoneRef, $defs['Selector']['properties']['zone']['anyOf']);
    }

    /**
     * Every enum of `$defs` is either a dictionary's or one the schema owns and documents: a vocabulary added to the
     * schema must say which.
     */
    public function test_every_closed_vocabulary_says_where_it_comes_from(): void
    {
        $named = [...array_keys(self::VOCABULARIES), ...self::OWN_VOCABULARIES, 'Color', 'Attribute'];
        $withEnum = array_keys(array_filter(self::schema()['$defs'], static fn (array $def): bool => isset($def['enum'])));
        sort($named);
        sort($withEnum);

        self::assertSame($named, $withEnum);
        foreach (self::OWN_VOCABULARIES as $name) {
            self::assertNotSame('', self::schema()['$defs'][$name]['description'] ?? '', $name);
        }
    }

    /**
     * @return array<string, array<string, mixed>> the corpus's cards by number
     */
    private static function corpus(): array
    {
        if (self::$corpus === null) {
            self::$corpus = array_column(self::json(self::ROOT . self::CORPUS)['cards'], null, 'number');
        }

        return self::$corpus;
    }

    /** `OP01-016` is `valid/OP01-016`; `contract/OP01-083` names its folder. */
    private static function source(string $from): string
    {
        return str_contains($from, '/') ? $from : "valid/{$from}";
    }

    /**
     * @return array<string, mixed>
     */
    private static function schema(): array
    {
        return self::json(self::ROOT . self::SCHEMA);
    }

    /**
     * @return array<string, mixed>
     */
    private static function json(string $file): array
    {
        $decoded = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}
