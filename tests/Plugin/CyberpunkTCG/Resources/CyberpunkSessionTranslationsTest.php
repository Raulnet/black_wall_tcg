<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Resources;

use PHPUnit\Framework\TestCase;

/**
 * **The pool of the Cyberpunk creation screen, `cyberpunk_session`** (cyberpunk E9/3.2).
 *
 * The two seat partials of `templates/session/cyberpunk_tcg/` read their texts from the plugin's own pool, in English
 * and in French. This test holds the two files to the same keys and every key to the same holes, holds the
 * one-key-per-line form, and holds every key the partials name to a key of the files, so that a text cannot be added
 * on one side and forgotten on the other. That the page renders them is `SessionNewCyberpunkPageTest`'s.
 *
 * Static: no kernel.
 */
final class CyberpunkSessionTranslationsTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../../../';
    private const string POOL = 'src/Plugin/CyberpunkTCG/Resources/translations/cyberpunk_session+intl-icu.%s.yaml';
    private const array PARTIALS = [
        'templates/session/cyberpunk_tcg/_seat_deck.html.twig',
        'templates/session/cyberpunk_tcg/_seat_controller.html.twig',
    ];
    private const string LINE = '/^([a-z_.]+): "((?:[^"\\\\]|\\\\.)*)"$/';

    public function test_each_file_is_one_key_per_line_with_a_double_quoted_value(): void
    {
        foreach (['en', 'fr'] as $locale) {
            foreach (explode("\n", self::read(sprintf(self::POOL, $locale))) as $number => $line) {
                if ('' === trim($line) || str_starts_with($line, '#')) {
                    continue;
                }
                self::assertMatchesRegularExpression(self::LINE, $line, sprintf('%s, line %d', $locale, $number + 1));
                self::assertStringNotContainsString("'{", $line, 'an apostrophe before a hole quotes it in ICU');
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

    public function test_every_key_the_partials_name_is_in_the_pool(): void
    {
        $pool = self::pool('en');
        $named = [];
        foreach (self::PARTIALS as $partial) {
            preg_match_all("/'([a-z_.]+)'\\s*\\)?\\|trans\\(/", self::read($partial), $matches);
            $named = [...$named, ...$matches[1]];
        }
        self::assertCount(8, array_unique($named), 'the keys the partials name literally');
        // `('controller.' ~ controller)|trans` names its two keys by the seat's controller.
        $named = [...$named, 'controller.human', 'controller.cpu'];
        // `_behaviour_description.html.twig` translates the key `CyberpunkSearchExtension` returns.
        $named = [...$named, 'search.budget', 'search.none', 'search.unavailable'];

        foreach (array_unique($named) as $key) {
            self::assertArrayHasKey($key, $pool, sprintf('« %s » is named by a partial', $key));
        }
    }

    /** @return array<string, string> */
    private static function pool(string $locale): array
    {
        $pool = [];
        foreach (explode("\n", self::read(sprintf(self::POOL, $locale))) as $line) {
            if (1 === preg_match(self::LINE, $line, $match)) {
                $pool[$match[1]] = $match[2];
            }
        }

        return $pool;
    }

    /** @return list<string> */
    private static function holes(string $text): array
    {
        preg_match_all('/\{(\w+)\}/', $text, $matches);
        $holes = $matches[1];
        sort($holes);

        return $holes;
    }

    private static function read(string $path): string
    {
        $content = file_get_contents(self::ROOT . $path);
        self::assertIsString($content, $path);

        return $content;
    }
}
