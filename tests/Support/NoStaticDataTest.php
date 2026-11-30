<?php

declare(strict_types=1);

namespace App\Tests\Support;

use PHPUnit\Framework\TestCase;

/**
 * The guard of ADR 0467 — a unit test shares no value with another (task-240, T3): no PHP file under `tests/` declares
 * a `static` property that is not a constant, nor a `static` variable in a function. Both outlive the test that fills
 * them and are how values are shared between tests; a constant and a static method without state stay allowed.
 *
 * It reads the tokens, not the text: `static function`, `static fn`, `static::`, `new static` and a return type
 * `static` are not data.
 *
 * ONE exception, written by its name and not by a pattern (ADR 0478): the property `$corpus` of
 * `tests/Plugin/OnePieceCardGame/Game/Setup/SetupGames.php`. A second exception is a new ADR, not a new line here.
 */
final class NoStaticDataTest extends TestCase
{
    private const array TYPE = [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_ARRAY, T_CALLABLE, T_WHITESPACE,
        T_READONLY, T_COMMENT, T_DOC_COMMENT];

    /** The tokens that, before `static`, make it a property and not a variable of a function. */
    private const array MODIFIER = [T_PUBLIC, T_PROTECTED, T_PRIVATE, T_READONLY, T_VAR];

    /** ADR 0478: the file, relative to `tests/`, and the one property it may keep `static`. */
    private const string EXCEPTION_FILE = 'Plugin/OnePieceCardGame/Game/Setup/SetupGames.php';
    private const string EXCEPTION_PROPERTY = '$corpus';

    public function test_no_file_under_tests_declares_static_data(): void
    {
        $found = [];
        $root = dirname(__DIR__);
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $path = (string) $file;
            if (!str_ends_with($path, '.php') || str_starts_with($path, $root . '/js/')) {
                continue;
            }
            $relative = substr($path, strlen($root) + 1);
            foreach (self::refused($relative, (string) file_get_contents($path)) as $line) {
                $found[] = $relative . ':' . $line;
            }
        }

        self::assertSame([], $found, 'static data under tests/ (ADR 0467): build the value for the test instead');
    }

    public function test_the_exception_still_names_a_static_property(): void
    {
        $code = (string) file_get_contents(dirname(__DIR__) . '/' . self::EXCEPTION_FILE);

        $properties = array_column(array_filter(self::staticData($code), static fn (array $found): bool
            => $found['property']), 'name');

        self::assertContains(
            self::EXCEPTION_PROPERTY,
            $properties,
            'the exception of ADR 0478 covers nothing any more: remove it from the guard',
        );
    }

    public function test_the_guard_sees_a_static_property_and_a_static_variable_and_nothing_else(): void
    {
        $code = <<<'PHP'
            <?php
            final class A {
                private const int ONE = 1;
                private static ?array $cache = null;
                protected static int|string $count;
                public static function make(): static { return new static(); }
                private function read(): int {
                    static $memo = null;
                    $f = static fn (): int => static::ONE;
                    $g = static function (): void {};
                    return self::ONE;
                }
            }
            PHP;

        self::assertSame([4, 5, 8], array_column(self::staticData($code), 'line'));
    }

    public function test_the_exception_covers_the_corpus_property_of_setup_games_and_nothing_else(): void
    {
        $code = <<<'PHP'
            <?php
            final class SetupGames {
                private static ?TrackedCorpus $corpus = null;
                private static ?Referee $referee = null;
                public static function corpus(): TrackedCorpus {
                    static $corpus = null;
                    return self::$corpus ??= new TrackedCorpus();
                }
            }
            PHP;

        self::assertSame([4, 6], self::refused(self::EXCEPTION_FILE, $code));
        self::assertSame([3, 4, 6], self::refused('Plugin/OnePieceCardGame/Game/Setup/OtherGames.php', $code));
    }

    /** @return list<int> the line of each static datum `$code` declares that the exception of ADR 0478 does not cover */
    private static function refused(string $relative, string $code): array
    {
        $lines = [];
        foreach (self::staticData($code) as $found) {
            $excepted = self::EXCEPTION_FILE === $relative && $found['property']
                && self::EXCEPTION_PROPERTY === $found['name'];
            if (!$excepted) {
                $lines[] = $found['line'];
            }
        }

        return $lines;
    }

    /**
     * @return list<array{line: int, name: string, property: bool}> each static property or static variable `$code`
     *                                                                declares, with its name and its kind
     */
    private static function staticData(string $code): array
    {
        $tokens = token_get_all($code);
        $found = [];
        foreach ($tokens as $index => $token) {
            if (!is_array($token) || T_STATIC !== $token[0]) {
                continue;
            }
            $next = $index + 1;
            while (isset($tokens[$next]) && (in_array($tokens[$next], ['?', '|', '&'], true)
                || is_array($tokens[$next]) && in_array($tokens[$next][0], self::TYPE, true))) {
                ++$next;
            }
            if (isset($tokens[$next]) && is_array($tokens[$next]) && T_VARIABLE === $tokens[$next][0]) {
                $property = self::isProperty($tokens, $index);
                $found[] = ['line' => $token[2], 'name' => $tokens[$next][1], 'property' => $property];
            }
        }

        return $found;
    }

    /** @param list<array{0: int, 1: string, 2: int}|string> $tokens */
    private static function isProperty(array $tokens, int $index): bool
    {
        $previous = $index - 1;
        while (isset($tokens[$previous]) && is_array($tokens[$previous])
            && in_array($tokens[$previous][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
            --$previous;
        }

        return isset($tokens[$previous]) && is_array($tokens[$previous])
            && in_array($tokens[$previous][0], self::MODIFIER, true);
    }
}
