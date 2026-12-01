<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Plugin\OnePieceCardGame\Game\Effect\EffectKeyword;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalKey;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalText;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\EffectWindow;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\ReplacementSteps;
use PHPUnit\Framework\TestCase;

/**
 * **The pool of the light journal, `onepiece_journal`** (one-piece E5/4.7, ADR 0371).
 *
 * The two files hold the same keys — the closed list `JournalKey`, in its order, then the label of each window of
 * `EffectWindow` (E5/4.19), of each `EffectKeyword` and of each verb of `JournalText::VERBS` (E5/4.21), of each
 * `EffectDuration` (E5/4.21.1), of each fact a replacement takes the place of (`ReplacementSteps::INSTEAD`,
 * E5/4.27.1) — and every template the holes its key declares, no more and no fewer, a label none
 * but the `{subject}` of a duration that names a seat.
 * That the translator renders them, in both languages, on a real game, is
 * `GameSessionOnePieceJournalTest`'s.
 *
 * Static: no kernel.
 */
final class OnePieceJournalTranslationsTest extends TestCase
{
    private const string POOL = __DIR__
        . '/../../../../src/Plugin/OnePieceCardGame/Resources/translations/onepiece_journal+intl-icu.%s.yaml';
    private const string LINE = '/^([a-z_.]+): "((?:[^"\\\\]|\\\\.)*)"$/';

    public function test_each_file_is_one_key_per_line_with_a_double_quoted_value(): void
    {
        foreach (['en', 'fr'] as $locale) {
            foreach (explode("\n", self::read($locale)) as $number => $line) {
                if ('' === trim($line) || str_starts_with($line, '#')) {
                    continue;
                }
                self::assertMatchesRegularExpression(self::LINE, $line, sprintf('%s, line %d', $locale, $number + 1));
                self::assertStringNotContainsString("'{", $line, 'an apostrophe before a hole quotes it in ICU');
            }
        }
    }

    public function test_the_two_files_hold_the_closed_list_and_each_template_its_declared_holes(): void
    {
        $keys = array_map(static fn (JournalKey $key): string => $key->value, JournalKey::cases());
        $labels = [
            ...array_map(static fn (EffectWindow $window): string => $window->label(), EffectWindow::cases()),
            ...array_map(static fn (EffectKeyword $keyword): string => 'keyword.' . $keyword->value, EffectKeyword::cases()),
            ...array_map(static fn (string $verb): string => 'verb.' . $verb, JournalText::VERBS),
            ...array_map(
                static fn (EffectDuration $until): string => 'until.' . $until->value,
                EffectDuration::cases(),
            ),
            'until.' . JournalText::THIS_END_PHASE, // E5/4.21.2: a « next End Phase » that ends this turn
            ...array_map(static fn (string $fact): string => 'instead.' . $fact, ReplacementSteps::INSTEAD),
        ];
        $named = ['until.until_start_of_your_next_turn', 'until.until_end_of_opponents_next_turn',
            'until.until_end_of_opponents_next_end_phase', 'until.next_refresh_phase'];
        foreach (['en', 'fr'] as $locale) {
            $pool = self::pool($locale);
            self::assertSame(
                [...$keys, ...$labels],
                array_keys($pool),
                $locale . ': the keys of JournalKey, then the labels of the windows, keywords, verbs, durations',
            );
            foreach (JournalKey::cases() as $key) {
                self::assertNotSame('', $pool[$key->value]);
                $holes = self::holes($pool[$key->value]);
                self::assertSame($key->holes(), $holes, sprintf('%s: %s', $locale, $key->value));
            }
            foreach ($labels as $label) {
                self::assertNotSame('', $pool[$label]);
                $holes = in_array($label, $named, true) ? ['subject'] : [];
                self::assertSame($holes, self::holes($pool[$label]), sprintf('%s: %s, a label', $locale, $label));
            }
        }
    }

    /** @return array<string, string> key => template, in file order */
    private static function pool(string $locale): array
    {
        $pool = [];
        foreach (explode("\n", self::read($locale)) as $line) {
            if (1 === preg_match(self::LINE, $line, $m)) {
                $pool[$m[1]] = stripcslashes($m[2]);
            }
        }

        return $pool;
    }

    /**
     * @return list<string> the holes of a template, sorted — a plain hole `{subject}` or the argument of an ICU plural,
     *                      `{count, plural, one {# card} other {# cards}}` (E5/4.8)
     */
    private static function holes(string $text): array
    {
        preg_match_all('/\{(\w+)(?:\}|, plural,)/', $text, $m);
        $holes = array_values(array_unique($m[1]));
        sort($holes);

        return $holes;
    }

    private static function read(string $locale): string
    {
        $source = file_get_contents(sprintf(self::POOL, $locale));
        self::assertIsString($source, $locale);

        return $source;
    }
}
