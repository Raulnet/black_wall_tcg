<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use PHPUnit\Framework\TestCase;

/**
 * **The pool of the One Piece board, `onepiece_board`** (one-piece E6/4.2.1, ADR 0370).
 *
 * The board's texts exist in English and in French, in the plugin's own pool. This test holds the two files to the
 * same keys and every key to the same holes, holds the one-key-per-line form the JS unit test reads without a YAML
 * dependency, and holds the template's two lists — the keys it serves to the JS, the holes it leaves named — equal
 * to the files, so that a key added on one side cannot be forgotten on the other. That the translator renders them
 * as written, in both languages, is `SessionOnePiecePagesTest`'s, which reads the rendered page.
 *
 * Static: no kernel.
 */
final class OnePieceBoardTranslationsTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../../../';
    private const string POOL = 'src/Plugin/OnePieceCardGame/Resources/translations/onepiece_board+intl-icu.%s.yaml';
    private const string TEMPLATE = 'templates/session/one_piece/play.html.twig';
    private const string JS = 'public/js/session-onepiece/';
    private const string LINE = '/^([a-z_.]+): "((?:[^"\\\\]|\\\\.)*)"$/';

    public function test_each_file_is_one_key_per_line_with_a_double_quoted_value(): void
    {
        foreach (['en', 'fr'] as $locale) {
            foreach (explode("\n", self::read(sprintf(self::POOL, $locale))) as $number => $line) {
                if ('' === trim($line) || str_starts_with($line, '#')) {
                    continue;
                }
                self::assertMatchesRegularExpression(self::LINE, $line, sprintf('%s, line %d', $locale, $number + 1));
                self::assertStringNotContainsString(
                    "'{",
                    $line,
                    'an apostrophe before a hole quotes it in ICU: reword rather than escape',
                );
            }
        }
    }

    public function test_the_two_files_hold_the_same_keys_and_each_key_the_same_holes(): void
    {
        $english = self::pool('en');
        $french = self::pool('fr');

        self::assertSame(array_keys($english), array_keys($french), 'the same keys, in the same order');
        foreach ($english as $key => $text) {
            self::assertNotSame('', $french[$key], $key);
            self::assertSame(self::holes($text), self::holes($french[$key]), sprintf('the holes of « %s »', $key));
        }
    }

    public function test_the_template_serves_every_key_and_names_every_hole(): void
    {
        $template = self::read(self::TEMPLATE);
        $english = self::pool('en');
        self::assertSame(1, preg_match('/board_text_keys = \[(.*?)\]/s', $template, $list));
        self::assertSame(1, preg_match('/board_text_holes = \{(.*?)\}\s*%\}/s', $template, $holes));
        preg_match_all("/'([a-z_.]+)'/", $list[1], $served);
        preg_match_all("/(\\w+): '\\{(\\w+)\\}'/", $holes[1], $named, PREG_SET_ORDER);

        self::assertSame(array_keys($english), $served[1], 'the catalogue served to the JS is the whole domain');
        $all = array_unique(array_merge(...array_values(array_map(self::holes(...), $english))));
        sort($all);
        self::assertSame($all, array_map(static fn (array $pair): string => $pair[1], $named));
        foreach ($named as $pair) {
            self::assertSame($pair[1], $pair[2], 'a hole is left named as itself');
        }
        preg_match_all("/'([a-z_.]+)'\\|trans\\(/", $template, $used);
        self::assertNotEmpty($used[1]);
        foreach ($used[1] as $key) {
            self::assertArrayHasKey($key, $english, 'a key the template translates');
        }
    }

    public function test_every_key_the_js_names_is_in_the_pool(): void
    {
        $english = self::pool('en');
        $named = [];
        foreach (glob(self::ROOT . self::JS . '*.js') ?: [] as $file) {
            $source = (string) file_get_contents($file);
            preg_match_all("/'((?:seat|hand|ask|clash|board|turn|state|banner|look|log)\\.[a-z_]+)'/", $source, $m);
            preg_match_all("/t\\.(?:text|html)\\('([a-z_.]+)'/", $source, $direct);
            $named = [...$named, ...$m[1], ...$direct[1]];
        }
        self::assertNotEmpty($named);
        foreach (array_unique($named) as $key) {
            self::assertArrayHasKey($key, $english, sprintf('« %s », named by the JS', $key));
        }
        // The keys the JS composes from a closed vocabulary: the phases, the categories, the battle steps, the turn.
        $families = [
            'phase' => self::vocabulary('board-read.js', 'PHASES'),
            'category' => self::vocabulary('board-view.js', 'CATEGORIES'),
            'step' => self::vocabulary('board-mid.js', 'STEPS'),
            'turn' => ['mine', 'mine_first', 'theirs', 'theirs_first'],
        ];
        foreach ($families as $family => $words) {
            self::assertNotEmpty($words, $family);
            foreach ($words as $word) {
                self::assertArrayHasKey($family . '.' . $word, $english);
            }
        }
    }

    /** @return array<string, string> key => text, in file order */
    private static function pool(string $locale): array
    {
        $pool = [];
        foreach (explode("\n", self::read(sprintf(self::POOL, $locale))) as $line) {
            if (1 === preg_match(self::LINE, $line, $m)) {
                $pool[$m[1]] = stripcslashes($m[2]);
            }
        }

        return $pool;
    }

    /** @return list<string> the holes of a text, sorted */
    private static function holes(string $text): array
    {
        preg_match_all('/\{(\w+)\}/', $text, $m);
        $holes = array_values(array_unique($m[1]));
        sort($holes);

        return $holes;
    }

    /** @return list<string> the words of `const NAME = ['a', 'b']` in a board module */
    private static function vocabulary(string $file, string $name): array
    {
        $source = self::read(self::JS . $file);
        if (1 !== preg_match('/const ' . $name . ' = \[([^\]]*)\]/', $source, $m)) {
            return [];
        }
        preg_match_all("/'([a-z]+)'/", $m[1], $words);

        return $words[1];
    }

    private static function read(string $path): string
    {
        $source = file_get_contents(self::ROOT . $path);
        self::assertIsString($source, $path);

        return $source;
    }
}
