<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast;

use App\Plugin\OnePieceCardGame\Ast\OnePieceAstIntegrity;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstValidation;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstValidator;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstViolation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * `OnePieceAstValidator` (one-piece E4/3.2) against the fixtures of `CardAst.schema.json` 1.2 (E4/1.2, E4/1.2.1): the
 * twenty-one valid artifacts (four moved from the contract by E4/2.4.1, three by E4/2.3.2, three by E4/2.4.2 — the
 * last two of the contract held by their golden test — and two written by E4/2.4.2) and every fixture of a 1.2 family
 * pass, each faulty one is refused at the path its fixture names, and each of the checks the schema cannot hold
 * refuses a fault made for it.
 */
final class OnePieceAstValidatorTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';
    private const SCHEMA = '/src/Plugin/OnePieceCardGame/Resources/Schema/CardAst.schema.json';
    private const FIXTURES = '/tests/Plugin/OnePieceCardGame/Fixtures/CardAst/';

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

    /**
     * @return iterable<string, array{string}>
     */
    public static function contractFixtures(): iterable
    {
        $files = [
            ...(glob(self::ROOT . self::FIXTURES . 'contract/*.json') ?: []),
            ...(glob(self::ROOT . self::FIXTURES . 'valid/*.json') ?: []),
            ...(glob(self::ROOT . self::FIXTURES . 'golden/*/*.json') ?: []),
        ];
        foreach ($files as $file) {
            if (isset(self::json($file)['family'])) {
                yield basename(\dirname($file)) . '/' . basename($file, '.json') => [$file];
            }
        }
    }

    public function test_the_fixtures_are_all_there(): void
    {
        // 21 and 19 until E4/5.1.3, which added one valid and one invalid fixture for each field of the 1.7; 26 and 24
        // until E4/5.1.5, which added four valid and seven invalid ones for the fields of the 1.8.
        self::assertCount(30, iterator_to_array(self::validFixtures()));
        self::assertCount(31, iterator_to_array(self::invalidFixtures()));
        self::assertCount(0, glob(self::ROOT . self::FIXTURES . 'contract/*.json') ?: []);
        // 17 until E4/2.4.3, which added its four golden cards (`producedBy` 2.4.3); 21 until E4/5.1.3 (its five);
        // 26 until E4/5.1.5 (its four).
        self::assertCount(30, iterator_to_array(self::contractFixtures()));
    }

    /**
     * A node of the 1.2 families, written by hand ahead of the parser that produces it, is a valid artifact — in
     * `contract/` while no parser does (empty since E4/2.4.2), then where its task moved it, `valid/` or a golden test.
     */
    #[DataProvider('contractFixtures')]
    public function test_a_contract_fixture_passes(string $file): void
    {
        $result = self::validateFixture(self::json($file));

        self::assertSame([], self::strings($result));
    }

    #[DataProvider('validFixtures')]
    public function test_a_valid_fixture_passes(string $file): void
    {
        $result = self::validateFixture(self::json($file));

        self::assertSame([], self::strings($result));
        self::assertTrue($result->valid);
    }

    #[DataProvider('invalidFixtures')]
    public function test_a_faulty_fixture_is_refused_at_its_path(string $file): void
    {
        $fixture = self::json($file);
        $from = str_contains($fixture['from'], '/') ? $fixture['from'] : "valid/{$fixture['from']}";
        $source = self::json(self::ROOT . self::FIXTURES . "{$from}.json");
        $fixture['english'] = $source['english'];
        $result = self::validateFixture($fixture);

        self::assertFalse($result->valid);
        self::assertContains($fixture['error'], self::strings($result), $fixture['reason']);
        $path = substr($fixture['error'], 0, (int) strrpos($fixture['error'], ': '));
        $at = array_values(array_filter($result->violations, static fn (OnePieceAstViolation $v): bool => $v->path === $path));
        self::assertNotSame([], $at);
        self::assertNotSame('', $at[0]->rule);
    }

    public function test_a_source_that_is_not_its_fragment_is_refused(): void
    {
        $fixture = self::nami();
        ++$fixture['artifact']['text'][0]['instructions'][0]['source']['start'];
        $result = self::validateFixture($fixture);

        self::assertFalse($result->valid);
        self::assertSame(['$.text[0].instructions[0].source'], $result->pathsOf(OnePieceAstIntegrity::SOURCE_FRAGMENT));
        self::assertSame([OnePieceAstIntegrity::SOURCE_FRAGMENT], self::rules($result));
    }

    public function test_a_node_identifier_seen_twice_is_refused(): void
    {
        $fixture = self::nami();
        $fixture['artifact']['text'][0]['instructions'][1]['id'] = 't0.i0';
        $result = self::validateFixture($fixture);

        self::assertSame(['$.text[0].instructions[1].id'], $result->pathsOf(OnePieceAstIntegrity::UNIQUE_ID));
        self::assertSame([OnePieceAstIntegrity::UNIQUE_ID], self::rules($result));
    }

    public function test_an_anaphora_read_forward_is_refused(): void
    {
        $fixture = self::nami();
        $fixture['artifact']['text'][0]['instructions'][2]['target']['refersTo'] = 't0.i3.target';
        $result = self::validateFixture($fixture);

        self::assertSame(
            ['$.text[0].instructions[2].target.refersTo: t0.i2.target refers to t0.i3.target, no earlier selector'],
            self::strings($result),
        );
        self::assertSame([OnePieceAstIntegrity::EARLIER_REFERENT], self::rules($result));
    }

    /** A word of a language where an identifier is expected: the schema refuses the enum, the named check the word. */
    public function test_a_word_outside_a_source_is_refused(): void
    {
        $fixture = self::nami();
        $fixture['artifact']['text'][0]['windows'][0]['keyword'] = 'On Play';
        $fixture['artifact']['text'][0]['instructions'][1]['target']['filters'][0]['value']['text'] = 'Straw Hat';

        $result = self::validateFixture($fixture);

        self::assertFalse($result->valid);
        self::assertSame(['$.text[0].windows[0].keyword'], $result->pathsOf(OnePieceAstIntegrity::NO_WORD));
        self::assertSame(
            ['$.text[0].windows[0].keyword: «On Play» is not an identifier'],
            array_values(array_filter(
                self::strings($result),
                static fn (string $line): bool => str_contains($line, 'identifier'),
            )),
        );
    }

    /** `power_increase` with a negative value: the schema accepts any integer, the named check refuses the sign. */
    public function test_a_modifier_of_the_wrong_sign_is_refused(): void
    {
        $fixture = self::json(self::ROOT . self::FIXTURES . 'valid/OP01-003.json');
        $modifier = $fixture['artifact']['text'][0]['instructions'][1]['modifier'];
        self::assertSame('power_increase', $modifier['modifier']);
        $fixture['artifact']['text'][0]['instructions'][1]['modifier']['value'] = -$modifier['value'];

        $result = self::validateFixture($fixture);

        self::assertSame([OnePieceAstIntegrity::MODIFIER_SIGN], self::rules($result));
        self::assertSame(
            ['$.text[0].instructions[1].modifier.value: power_increase is +, its value is -1000'],
            self::strings($result),
        );
    }

    /** A value computed by a `Count` (schema 1.2) carries the modifier's sign on `multiplier`. */
    public function test_a_count_of_the_wrong_sign_is_refused(): void
    {
        $fixture = self::json(self::ROOT . self::FIXTURES . 'valid/OP01-083.json');
        $fixture['artifact']['text'][0]['instructions'][0]['modifier']['value']['multiplier'] = -1000;

        $result = self::validateFixture($fixture);

        self::assertSame(
            ['$.text[0].instructions[0].modifier.value.multiplier: power_increase is +, its value is -1000'],
            self::strings($result),
        );
    }

    public function test_an_empty_artifact_is_refused_and_says_what_is_missing(): void
    {
        $result = self::validator()->validate([], null, null);

        self::assertFalse($result->valid);
        self::assertSame(
            ['$: missing schemaVersion', '$: missing card', '$: missing language', '$: missing text',
                '$: missing trigger', '$: missing diagnostics'],
            self::strings($result),
        );
        self::assertSame(['required'], array_values(array_unique(self::rules($result))));
    }

    public function test_a_card_without_text_validates_with_no_section(): void
    {
        $fixture = self::json(self::ROOT . self::FIXTURES . 'valid/EB01-005.json');
        self::assertContains('no_text', $fixture['covers']);
        self::assertNull($fixture['english']['text']);

        $result = self::validator()->validate($fixture['artifact'], null, null);

        self::assertTrue($result->valid);
        self::assertSame([], $fixture['artifact']['text']);
    }

    /** Several faults, from both passes: the same list, in the same order, from two validators. */
    public function test_the_violations_come_in_a_stable_order(): void
    {
        $fixture = self::nami();
        $fixture['artifact']['schemaVersion'] = '2.0';
        $fixture['artifact']['text'][0]['instructions'][1]['id'] = 't0.i0';
        ++$fixture['artifact']['text'][0]['instructions'][0]['source']['start'];
        $english = $fixture['english'];

        $first = self::validator()->validate($fixture['artifact'], $english['text'], $english['triggerText']);
        $second = self::validator()->validate($fixture['artifact'], $english['text'], $english['triggerText']);

        self::assertEquals($first, $second);
        self::assertSame(['const', OnePieceAstIntegrity::SOURCE_FRAGMENT, OnePieceAstIntegrity::UNIQUE_ID], self::rules($first));
    }

    /**
     * @param array<string, mixed> $fixture
     */
    private static function validateFixture(array $fixture): OnePieceAstValidation
    {
        return self::validator()->validate(
            $fixture['artifact'],
            $fixture['english']['text'],
            $fixture['english']['triggerText'],
        );
    }

    /**
     * @return list<string>
     */
    private static function strings(OnePieceAstValidation $result): array
    {
        return array_map(static fn (OnePieceAstViolation $v): string => (string) $v, $result->violations);
    }

    /**
     * @return list<string>
     */
    private static function rules(OnePieceAstValidation $result): array
    {
        return array_map(static fn (OnePieceAstViolation $v): string => $v->rule, $result->violations);
    }

    private static function validator(): OnePieceAstValidator
    {
        return new OnePieceAstValidator(self::ROOT . self::SCHEMA);
    }

    /**
     * @return array<string, mixed>
     */
    private static function nami(): array
    {
        return self::json(self::ROOT . self::FIXTURES . 'valid/OP01-016.json');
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
