<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service;

use App\Plugin\CyberpunkTCG\Service\CyberpunkGlyphColon;
use PHPUnit\Framework\TestCase;

/**
 * Which glyphs of `Cards/symbol-manifest.json` draw their own colon (cyberpunk E1/1.5): read from the SVG of the
 * tracked manifest, never from a list of names.
 */
final class CyberpunkGlyphColonTest extends TestCase
{
    private const MANIFEST = __DIR__ . '/../../../../src/Plugin/CyberpunkTCG/Cards/symbol-manifest.json';

    public function test_only_the_two_spend_icons_of_the_manifest_draw_a_colon(): void
    {
        $symbols = json_decode((string) file_get_contents(self::MANIFEST), true, 512, \JSON_THROW_ON_ERROR)['symbols'];
        $drawing = [];
        foreach ($symbols as $key => $symbol) {
            if (CyberpunkGlyphColon::draws($symbol['svg'])) {
                $drawing[] = $key;
            }
        }

        self::assertSame(['spend-outline', 'spend'], $drawing);
    }

    public function test_two_squares_away_from_the_right_edge_are_no_colon(): void
    {
        $colon = 'M8,3h1v1H8z M8,5h1v1H8z';

        self::assertTrue(CyberpunkGlyphColon::draws('<svg viewBox="0 0 10 8"><path d="' . $colon . '"/></svg>'));
        self::assertFalse(CyberpunkGlyphColon::draws('<svg viewBox="0 0 12 8"><path d="' . $colon . '"/></svg>'));
    }

    public function test_side_by_side_squares_a_rectangle_or_an_unclosed_path_are_no_colon(): void
    {
        $svg = static fn (string $d): string => '<svg viewBox="0 0 10 8"><path d="' . $d . '"/></svg>';

        self::assertFalse(CyberpunkGlyphColon::draws($svg('M7,3h1v1H7z M8,3h1v1H8z')), 'side by side');
        self::assertFalse(CyberpunkGlyphColon::draws($svg('M8,3h1v2H8z M8,6h1v2H8z')), 'not squares');
        self::assertFalse(CyberpunkGlyphColon::draws($svg('M8,3h1v1H8 M8,5h1v1H8')), 'never closed');
        self::assertFalse(CyberpunkGlyphColon::draws($svg('M8,3l1,0v1H8z M8,5h1v1H8z')), 'a line is no H/V');
        self::assertFalse(CyberpunkGlyphColon::draws('<svg><path d="M8,3h1v1H8z M8,5h1v1H8z"/></svg>'), 'no viewBox');
    }
}
