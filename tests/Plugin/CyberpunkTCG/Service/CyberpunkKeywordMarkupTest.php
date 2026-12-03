<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service;

use App\Plugin\CyberpunkTCG\Service\CyberpunkKeywordMarkup;
use PHPUnit\Framework\TestCase;

/**
 * The braced keywords of a Cyberpunk TCG text drawn as the glyphs of `Cards/symbol-manifest.json` (cyberpunk E1/1.4,
 * the design guide's § 5): no kernel, the tracked manifest itself.
 */
final class CyberpunkKeywordMarkupTest extends TestCase
{
    private const MANIFEST = __DIR__ . '/../../../../src/Plugin/CyberpunkTCG/Cards/symbol-manifest.json';

    private const CORPUS = __DIR__ . '/../../../../src/Plugin/CyberpunkTCG/Cards/cards.json';

    public function test_two_keywords_become_two_glyphs_in_their_tones_and_a_line_break(): void
    {
        $html = (new CyberpunkKeywordMarkup())->markup("{Go Solo} (x)\n{Blocker} (y)");

        self::assertSame(2, substr_count($html, 'class="cp-kw '));
        self::assertMatchesRegularExpression(
            '/class="cp-kw cp-kw--primary" role="img" aria-label="Go Solo".*class="cp-kw cp-kw--accent" role="img" '
            . 'aria-label="Blocker"/s',
            $html,
        );
        self::assertSame(1, substr_count($html, '<br>'));
        self::assertStringNotContainsString('{', $html);
        self::assertStringNotContainsString('}', $html);
    }

    public function test_the_lookup_ignores_case_and_reads_the_aliases(): void
    {
        $markup = new CyberpunkKeywordMarkup();
        $glyph = $markup->markup('{Go Solo}');

        self::assertStringStartsWith('<span class="cp-kw cp-kw--primary"', $glyph);
        self::assertSame($glyph, $markup->markup('{go solo}'));
        self::assertSame($glyph, $markup->markup('{GO SOLO}'));
    }

    public function test_a_term_the_manifest_does_not_know_stays_a_label_without_its_braces(): void
    {
        self::assertSame(
            '<span class="rb-keyword">Unknown Thing</span>',
            (new CyberpunkKeywordMarkup())->markup('{Unknown Thing}'),
        );
    }

    public function test_the_text_is_escaped_and_the_glyph_kept_intact(): void
    {
        $html = (new CyberpunkKeywordMarkup())->markup('<script>{Blocker}&');

        self::assertStringStartsWith('&lt;script&gt;<span class="cp-kw cp-kw--accent"', $html);
        self::assertStringEndsWith('</svg></span>&amp;', $html);
        self::assertStringNotContainsString('<script', $html);
    }

    public function test_no_text_gives_no_markup(): void
    {
        $markup = new CyberpunkKeywordMarkup();

        self::assertSame('', $markup->markup(null));
        self::assertSame('', $markup->markup(''));
    }

    public function test_every_symbol_of_the_manifest_has_a_known_tone_or_none_and_an_svg(): void
    {
        $markup = new CyberpunkKeywordMarkup();
        $symbols = json_decode((string) file_get_contents(self::MANIFEST), true, 512, \JSON_THROW_ON_ERROR)['symbols'];

        self::assertNotEmpty($symbols);
        foreach ($symbols as $key => $symbol) {
            self::assertTrue(
                $symbol['color'] === null
                    || \array_key_exists(strtolower($symbol['color']), CyberpunkKeywordMarkup::TONES),
                \sprintf('the colour of « %s » has a tone', $key),
            );
            self::assertStringStartsWith('<svg', $symbol['svg'], $key);
            self::assertDoesNotMatchRegularExpression('/<script|\son\w+\s*=/i', $symbol['svg'], $key);
            $glyph = $markup->markup('{' . $symbol['name'] . '}');
            self::assertStringContainsString('aria-label="' . $symbol['name'] . '"', $glyph, $key);
        }
    }

    public function test_a_symbol_of_scale_one_is_the_small_size_without_a_tone(): void
    {
        self::assertStringStartsWith(
            '<span class="cp-kw cp-kw--sm" role="img" aria-label="Spend"',
            (new CyberpunkKeywordMarkup())->markup('{Spend}'),
        );
    }

    /** The two cards of the tracked corpus whose source text serves `{Spend}:` (cyberpunk E1/1.5, ADR 0519). */
    public function test_the_two_cards_serving_spend_colon_render_the_glyph_colon_alone(): void
    {
        $markup = new CyberpunkKeywordMarkup();
        $spend = $markup->markup('{Spend}');
        $texts = [
            '002 Dexter DeShawn: Off the Grid' => ' Increase a Gig by up to 2.',
            '110 Wakako Okada: Peace and Harmony' => ' Decrease a Gig by up to 2.',
        ];

        foreach ($texts as $card => $after) {
            $text = $this->corpusText($card);
            self::assertStringContainsString('{Spend}:', $text, 'the corpus keeps the source text');
            $html = $markup->markup($text);
            self::assertStringEndsWith($spend . $after, $html, $card);
            self::assertSame(1, substr_count($html, 'aria-label="Spend"'), $card);
        }
    }

    /** 074 Padre — Man of the Cross serves `{Spend}` without a colon: its markup is the one of cyberpunk E1/1.4. */
    public function test_a_card_without_a_colon_renders_the_markup_of_before(): void
    {
        self::assertSame(
            'b28d2dd518f447e4fadee1eec273767eb62246b2',
            sha1((new CyberpunkKeywordMarkup())->markup($this->corpusText('074 Padre: Man of the Cross'))),
        );
    }

    /**
     * 004a Lucyna Kushinada — Fresh Beginnings: the source serves `{Call}:`, the printed card shows « CALL Draw 1 »
     * without a colon, and Call's glyph draws none — the colon is dropped all the same (cyberpunk E1/1.6, ADR 0529).
     */
    public function test_the_card_serving_call_colon_renders_call_followed_by_draw_without_a_colon(): void
    {
        $markup = new CyberpunkKeywordMarkup();
        $text = $this->corpusText('004a Lucyna Kushinada: Fresh Beginnings');

        self::assertStringStartsWith('{Call}:', $text, 'the corpus keeps the source text');
        self::assertSame(
            $markup->markup('{Call}') . ' Draw 1. If you control 2 or more min Gigs, draw 2 instead.',
            $markup->markup($text),
        );
    }

    public function test_the_colon_right_after_any_glyph_is_dropped_and_every_other_one_stays(): void
    {
        $markup = new CyberpunkKeywordMarkup();
        $spend = $markup->markup('{Spend}');
        $call = $markup->markup('{Call}');

        self::assertSame($call . ' Draw 1.', $markup->markup('{Call}: Draw 1.'), 'a glyph that draws no colon');
        self::assertSame($call . ':x', $markup->markup('{Call}::x'), 'one colon dropped, not two');
        self::assertSame($spend . ' :x', $markup->markup('{Spend} :x'), 'not immediately after');
        self::assertSame($spend . ' Choose: x', $markup->markup('{Spend} Choose: x'), 'elsewhere in the text');
        self::assertSame($spend . ':x', $markup->markup('{Spend}::x'), 'one colon is the glyph\'s, not two');
        self::assertSame('<span class="rb-keyword">Foo</span>: x', $markup->markup('{Foo}: x'), 'a term without glyph');
        self::assertSame('a: ' . $spend . ' b', $markup->markup('a: {Spend}: b'));
    }

    public function test_a_manifest_entry_whose_svg_is_not_an_svg_is_refused_on_load(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'cp-manifest');
        file_put_contents($path, json_encode(['symbols' => ['bad' => ['name' => 'Bad', 'svg' => '<img src=x>']]]));

        try {
            $this->expectException(\UnexpectedValueException::class);
            new CyberpunkKeywordMarkup($path);
        } finally {
            unlink($path);
        }
    }

    /** The English text of a card of the tracked corpus, by « print_number display_name ». */
    private function corpusText(string $card): string
    {
        $cards = json_decode((string) file_get_contents(self::CORPUS), true, 512, \JSON_THROW_ON_ERROR)['cards'];
        foreach ($cards as $entry) {
            if ($entry['print_number'] . ' ' . $entry['display_name'] === $card) {
                return $entry['official_rules_text_en'];
            }
        }
        self::fail(\sprintf('« %s » is in the tracked corpus', $card));
    }
}
