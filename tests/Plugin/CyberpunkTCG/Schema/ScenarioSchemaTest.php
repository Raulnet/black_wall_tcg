<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Schema;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Schema\ScenarioSchema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Cyberpunk E12/1.2 — the form of a replayable scenario case, held by the cases of `scenarios/`, each written after
 * one test of the engine, and of the books of cards they name, the fixtures of `scenarios/books/`; both refused where they
 * leave it. Nothing here plays: a case is JSON, and this test imports nothing of the engine.
 */
final class ScenarioSchemaTest extends TestCase
{
    private const string CASES = __DIR__ . '/scenarios/';
    private const string BOOKS = 'books/';
    private const string BOOK = 'play-draws-up-to-two.json';
    private const string FICTIONAL = 'effect-executor-up-to.json';
    private const string REFUSED = 'call-not-paid-in-full.json';

    public function test_the_schema_uses_only_the_keywords_the_validator_evaluates(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(ScenarioSchema::schema()));
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(ScenarioSchema::bookSchema()));
    }

    /** @return iterable<string, array{string}> */
    public static function cases(): iterable
    {
        foreach (glob(self::CASES . '*.json') ?: [] as $path) {
            yield basename($path) => [basename($path)];
        }
    }

    #[DataProvider('cases')]
    public function test_a_case_holds_the_schema(string $file): void
    {
        self::assertSame([], ScenarioSchema::violations(self::read($file)));
    }

    public function test_each_book_holds_its_schema_and_each_is_named_by_a_case(): void
    {
        $books = [];
        foreach (glob(self::CASES . self::BOOKS . '*.json') ?: [] as $path) {
            self::assertSame([], ScenarioSchema::bookViolations(self::read(self::BOOKS . basename($path))), $path);
            $books[] = basename($path, '.json');
        }
        $named = [];
        foreach (self::cases() as [$file]) {
            $named[] = self::read($file)['cards'];
        }
        $named = array_values(array_unique(array_filter($named, is_string(...))));
        sort($named);

        self::assertSame($books, $named);
    }

    public function test_the_cases_cover_each_form_of_a_test(): void
    {
        $cards = [];
        $expected = [];
        $declared = 0;
        foreach (self::cases() as [$file]) {
            $case = self::read($file);
            $cards[] = match ($case['cards']) {
                null => 'corpus',
                false => 'no reader',
                default => null === self::read(self::BOOKS . $case['cards'] . '.json')['cards'][0]['ast']
                    ? 'fictional, no CardAst'
                    : 'fictional',
            };
            $declared += (int) (null !== $case['declared']);
            foreach ($case['gestures'] as $gesture) {
                $expected[$gesture['route'] . ' ' . array_key_first($gesture['expected'])] = true;
            }
        }
        sort($cards);
        ksort($expected);

        self::assertSame(['corpus', 'fictional', 'fictional, no CardAst', 'no reader'], $cards);
        self::assertSame(1, $declared);
        self::assertSame(
            ['advance result', 'answer refusal', 'answer result', 'legal-actions result'],
            array_keys($expected),
        );
    }

    /** The forms no written case shows: a concession, its refusal once the game is over, and an engine that raises. */
    public function test_a_concession_its_refusal_and_a_raise_are_read(): void
    {
        $case = self::read(self::REFUSED);
        $case['gestures'] = [
            ['route' => 'concede', 'request' => ['seat' => 0], 'expected' => ['result' => [
                'result' => ['winner' => 1, 'cause' => 'concession', 'rule' => '1.16'],
                'state' => $case['start'],
            ]]],
            ['route' => 'concede', 'request' => ['seat' => 1], 'expected' => ['refusal' => [
                'code' => 'game_over',
                'rule' => '1.16',
                'message' => 'The game has already ended (concession): seat 1 has nothing to concede (1.16).',
            ]]],
            ['route' => 'legal-actions', 'expected' => ['raises' => [
                'exception' => 'LogicException',
                'message' => 'The `choose_targets` request is open with no legal option: 10.7 asks nothing.',
            ]]],
        ];

        self::assertSame([], ScenarioSchema::violations($case));
    }

    /** @return iterable<string, array{string, \Closure(array<string, mixed>): array<string, mixed>, string}> */
    public static function broken(): iterable
    {
        $set = self::set(...);
        $digest = ['version' => '1.17', 'sha256' => str_repeat('0', 64)];

        yield 'an unknown key' => [self::REFUSED, $set('seed', 7), '$.seed'];
        yield 'a name that is no test' => [self::REFUSED, $set('name', 'one'), '$.name'];
        yield 'no gesture' => [self::REFUSED, $set('gestures', []), '$.gestures'];
        yield 'an unknown route' => [self::REFUSED, $set('gestures.0.route', 'settle'), '$.gestures[0]'];
        yield 'two expectations' => [
            self::REFUSED,
            $set('gestures.0.expected.raises', ['exception' => 'LogicException', 'message' => 'no']),
            '$.gestures[0]',
        ];
        yield 'a step refused by a rule' => [
            self::FICTIONAL,
            $set('gestures.1.expected', [
                'refusal' => ['code' => 'action_refused', 'rule' => '8.1', 'message' => 'no'],
            ]),
            '$.gestures[1]',
        ];
        yield 'a start by its digest' => [self::REFUSED, $set('start', $digest), '$.start.payload'];
        yield 'a last state by its digest' => [
            self::FICTIONAL,
            $set('gestures.8.expected.result.state', $digest),
            '$.gestures[8].expected.result.state',
        ];
        yield 'a state off its own schema' => [self::REFUSED, $set('start.payload.turn', 'x'), '$.start.payload.turn'];
        yield 'cards written in the case' => [self::REFUSED, $set('cards', []), '$.cards'];
        yield 'a book named by its path' => [self::REFUSED, $set('cards', 'books/one.json'), '$.cards'];
    }

    public function test_a_book_off_its_form_is_refused_where_it_leaves_it(): void
    {
        $book = self::read(self::BOOKS . self::BOOK);
        $slug = $book['cards'][0]['printed']['slug'];

        foreach ([
            '$.cards : ' => ['cards', []],
            '$.cards[0].printed.card_type : ' => ['cards.0.printed.card_type', 'Hero'],
            '$.cards[0].ast.status : ' => ['cards.0.ast.status', 'x'],
            '$.cards[1].printed.slug : ' => ['cards.1.printed.slug', $slug],
        ] as $start => [$path, $value]) {
            $violations = ScenarioSchema::bookViolations(self::set($path, $value)($book));

            self::assertCount(1, $violations, $start);
            self::assertStringStartsWith($start, $violations[0]);
        }
    }

    /** @return \Closure(array<string, mixed>): array<string, mixed> the document with this value at this path */
    private static function set(string $path, mixed $value): \Closure
    {
        return static function (array $document) use ($path, $value): array {
            $at = &$document;
            foreach (explode('.', $path) as $key) {
                $at = &$at[$key];
            }
            $at = $value;

            return $document;
        };
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $break */
    #[DataProvider('broken')]
    public function test_a_case_off_its_form_is_refused_where_it_leaves_it(
        string $file,
        \Closure $break,
        string $path,
    ): void {
        $violations = ScenarioSchema::violations($break(self::read($file)));

        self::assertNotSame([], $violations);
        self::assertStringStartsWith($path . ' : ', $violations[0]);
    }

    /** @return array<string, mixed> */
    private static function read(string $file): array
    {
        return json_decode((string) file_get_contents(self::CASES . $file), true, 512, JSON_THROW_ON_ERROR);
    }
}
