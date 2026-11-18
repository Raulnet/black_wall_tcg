<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The contract of `CardAst.schema.json` 1.2: what the parsers WILL write, written by hand ahead of them**
 * (one-piece E4/1.2.1, ADR 0216).
 *
 * Each fixture of `Fixtures/CardAst/contract/` is the compiler's artifact of a real card in which the nodes of one
 * family of the 1.2 (⚖️ E4-11 to E4-19) are written as the schema says — read again against the English text. No
 * stage produces them yet, so no test compares them to the assembler: `producedBy` names the task whose parser will,
 * and that task moves the fixture to `valid/` (or a golden test) the day its output equals it. Until then they hold
 * the schema to the forms it promises: valid, every `source` at its place, no word outside one, every anaphora read
 * backwards. A fixture moved keeps its `family` and stays held here, wherever it lives: since E4/2.4.2 every family is
 * produced and `contract/` is empty.
 */
final class CardAstContractFixturesTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';
    private const SCHEMA = '/src/Plugin/OnePieceCardGame/Resources/Schema/CardAst.schema.json';
    private const CORPUS = '/src/Plugin/OnePieceCardGame/Cards/cards.normalized.json';
    private const CONTRACT = '/tests/Plugin/OnePieceCardGame/Fixtures/CardAst/contract/';
    private const VALID = '/tests/Plugin/OnePieceCardGame/Fixtures/CardAst/valid/';
    private const GOLDEN = '/tests/Plugin/OnePieceCardGame/Fixtures/CardAst/golden/';

    /** Each family of the 1.2 (ADR 0214) and the tasks whose parsers learn it. */
    private const FAMILIES = [
        'E4-11' => ['2.4.1'], 'E4-12' => ['2.4.1'], 'E4-13' => ['2.4.1'], 'E4-14' => ['2.3.2'], 'E4-15' => ['2.3.2'],
        'E4-16' => ['2.3.2', '2.4.2'], 'E4-17' => ['2.3.2'], 'E4-18' => ['2.3.2', '2.4.2'], 'E4-19' => ['2.4.2'],
        'ADR-0221' => ['2.4.3'], 'ADR-0222' => ['2.4.3'], 'ADR-0226' => ['5.1.3'], 'ADR-0227' => ['5.1.5'],
    ];

    /** What the contract fixtures, together, must show: every node and field the 1.2 adds. */
    private const SHOWN = [
        'actor', 'prohibition_actor', 'cause', 'cause_agent', 'window_event_verb', 'object_zone',
        'participle_anaphora', 'past_event', 'alternative_actions', 'filter_any', 'bare_plural', 'count',
        'additional', 'card_value', 'owned_exclusion', 'treat_name_as', 'card_effect',
    ];

    /** @var array<string, array<string, mixed>>|null */
    private static ?array $corpus = null;

    /**
     * @return iterable<string, array{string}>
     */
    public static function contractFixtures(): iterable
    {
        $files = [
            ...(glob(self::ROOT . self::CONTRACT . '*.json') ?: []),
            ...(glob(self::ROOT . self::VALID . '*.json') ?: []),
            ...(glob(self::ROOT . self::GOLDEN . '*/*.json') ?: []),
        ];
        foreach ($files as $file) {
            if (isset(self::json($file)['family'])) {
                yield basename(\dirname($file)) . '/' . basename($file, '.json') => [$file];
            }
        }
    }

    #[DataProvider('contractFixtures')]
    public function test_a_contract_fixture_is_a_valid_artifact_of_its_card(string $file): void
    {
        $fixture = self::json($file);
        $artifact = $fixture['artifact'];
        $english = self::corpus()[$fixture['card']]['english'];

        self::assertSame([], JsonSchemaSubset::validate($artifact, self::schema()));
        self::assertSame([$fixture['card'], basename($file, '.json')], [$artifact['card'], $artifact['card']]);
        self::assertSame(['name' => $english['name'], 'text' => $english['text'],
            'triggerText' => $english['triggerText']], $fixture['english']);
        self::assertSame([], CardAstFixtures::misplacedSources($artifact, $english));
        self::assertSame([], CardAstFixtures::brokenIdentifiers($artifact));
        self::assertSame([], CardAstFixtures::words($artifact));
    }

    #[DataProvider('contractFixtures')]
    public function test_a_contract_fixture_names_its_family_and_the_task_that_will_produce_it(string $file): void
    {
        $fixture = self::json($file);

        self::assertArrayHasKey($fixture['family'], self::FAMILIES);
        self::assertContains($fixture['producedBy'], self::FAMILIES[$fixture['family']]);
        self::assertNotSame([], $fixture['covers']);
    }

    /**
     * A fixture its task's parser produces keeps its `family` and still counts, now compared to the assembler: moved
     * to `valid/` (E4/2.3.2: `OP18-047`), or held by the golden test of its card (`OP01-067`, `OP01-002`, whose golden
     * artifact is the contract's to the byte).
     */
    public function test_every_family_and_every_new_node_has_a_fixture(): void
    {
        [$families, $covered] = [[], []];
        $files = [
            ...(glob(self::ROOT . self::CONTRACT . '*.json') ?: []),
            ...(glob(self::ROOT . self::VALID . '*.json') ?: []),
            ...(glob(self::ROOT . self::GOLDEN . '*/*.json') ?: []),
        ];
        foreach ($files as $file) {
            $fixture = self::json($file);
            if (!isset($fixture['family'])) {
                continue;
            }
            $families[] = $fixture['family'];
            array_push($covered, ...$fixture['covers']);
        }

        self::assertSame([], array_values(array_diff(array_keys(self::FAMILIES), $families)));
        self::assertSame([], array_values(array_diff(self::SHOWN, $covered)));
    }

    /** Schema 1.2 requires `refersTo` of a RESOLVED anaphora only: an open one keeps its category (the 3.1 relevé). */
    public function test_an_anaphora_without_a_referent_is_valid_when_it_says_it_is_not_resolved(): void
    {
        $artifact = self::json(self::ROOT . self::VALID . 'OP01-016.json')['artifact'];
        $artifact['text'][0]['instructions'][2]['target']['refersTo'] = null;
        self::assertNotSame([], JsonSchemaSubset::validate($artifact, self::schema()));

        $artifact['text'][0]['instructions'][2]['target']['resolved'] = false;
        $artifact['text'][0]['instructions'][2]['resolved'] = false;
        $artifact['text'][0]['resolved'] = false;
        self::assertSame([], JsonSchemaSubset::validate($artifact, self::schema()));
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
