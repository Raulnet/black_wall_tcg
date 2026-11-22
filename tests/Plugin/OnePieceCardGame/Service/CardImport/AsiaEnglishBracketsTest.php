<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Service\CardImport\AsiaEnglishBrackets;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E1/4.1.3: the `【…】` an Asian English page prints around a keyword are read `[…]` — on an Asian Set's
 * printing only, around a declared keyword only —, and every corrected printing is counted.
 */
final class AsiaEnglishBracketsTest extends TestCase
{
    private const DICTIONARY = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json';
    private const SETS = [
        ['seriesId' => '569901', 'label' => 'Promotion card', 'source' => 'en'],
        ['seriesId' => '556801', 'label' => 'Limited Product Card', 'source' => 'asia-en'],
    ];

    public function test_the_japanese_brackets_around_a_keyword_are_read_on_an_asian_printing(): void
    {
        [$printings, $corrected] = self::read([
            self::printing('P-159', '556801', "\u{3010}On K.O.\u{3011}If you have any DON!! cards, play.", null),
            self::printing('P-159_p1', '556801', "\u{3010}On K.O.\u{3011}Play.", "[Trigger] \u{3010}Rush\u{3011}"),
        ]);

        self::assertSame('[On K.O.]If you have any DON!! cards, play.', $printings[0]['text']);
        self::assertSame('[Trigger] [Rush]', $printings[1]['trigger']);
        self::assertSame(['P-159' => 1, 'P-159_p1' => 2], $corrected);
    }

    public function test_a_span_that_is_no_keyword_and_a_printing_of_another_list_are_left_as_printed(): void
    {
        $unknown = "\u{3010}Straw Hat Crew\u{3011} gains +1000.";
        [$printings, $corrected] = self::read([
            self::printing('P-160', '556801', $unknown, null),
            self::printing('P-002', '569901', "\u{3010}On K.O.\u{3011}Draw 1 card.", null),
        ]);

        self::assertSame($unknown, $printings[0]['text']);
        self::assertSame("\u{3010}On K.O.\u{3011}Draw 1 card.", $printings[1]['text']);
        self::assertSame([], $corrected);
    }

    /**
     * @param list<array<string, mixed>> $printings
     *
     * @return array{0: list<array<string, mixed>>, 1: array<string, int>}
     */
    private static function read(array $printings): array
    {
        return (new AsiaEnglishBrackets(new OnePieceKeywordExtractor(self::DICTIONARY)))->read(self::SETS, $printings);
    }

    /**
     * @return array<string, mixed>
     */
    private static function printing(string $id, string $series, string $text, ?string $trigger): array
    {
        return ['seriesId' => $series, 'language' => 'en', 'id' => $id, 'text' => $text, 'trigger' => $trigger];
    }
}
