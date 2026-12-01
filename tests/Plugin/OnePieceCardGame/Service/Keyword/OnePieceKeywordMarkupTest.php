<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\Keyword;

use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordMarkup;
use PHPUnit\Framework\TestCase;

/**
 * **A card's English text, served to the game board already marked up** (one-piece E6/4.12.2, ADR 0458 point 2):
 * each bracketed keyword the closed dictionary knows is its pastille, the rest is escaped — the one escaping boundary
 * of that text. Haruta's is the English text of a real card (OP17-009); the others are short sentences built in
 * the cards' own wording, and the ones carrying `<`, `&` and quotes are built because no card prints them.
 */
final class OnePieceKeywordMarkupTest extends TestCase
{
    private const DICTIONARY = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json';

    private OnePieceKeywordMarkup $markup;

    protected function setUp(): void
    {
        $this->markup = new OnePieceKeywordMarkup(
            new OnePieceKeywordExtractor(self::DICTIONARY),
            new OnePieceKeywordDictionary(self::DICTIONARY),
        );
    }

    public function test_a_window_keyword_is_a_plain_pastille_and_the_rest_is_escaped(): void
    {
        // Haruta (OP17-009), its English text: two keywords of 10.2, and two apostrophes escaped.
        self::assertSame(
            '<span class="op-kw">Opponent&apos;s Turn</span> This Character gains +3000 power.' . "\n"
            . '<span class="op-kw">On Play</span> K.O. up to 1 of your opponent&apos;s Characters with 2000 base '
            . 'power or less.',
            $this->markup->markup("[Opponent's Turn] This Character gains +3000 power.\n[On Play] K.O. up to 1 of "
                . "your opponent's Characters with 2000 base power or less."),
        );
    }

    public function test_an_effect_keyword_the_trigger_and_a_value_take_the_designs_classes(): void
    {
        self::assertSame(
            '<span class="op-kw op-kw--effect">Blocker</span> (After your opponent declares an attack)',
            $this->markup->markup('[Blocker] (After your opponent declares an attack)'),
        );
        self::assertSame(
            '<span class="op-kw op-kw--trigger">Trigger</span> Play this card.',
            $this->markup->markup('[Trigger] Play this card.'),
        );
        self::assertSame(
            '<span class="op-kw">DON!! <span class="op-kw__x">×2</span></span> '
            . '<span class="op-kw">When Attacking</span> Draw 1 card.',
            $this->markup->markup('[DON!! x2] [When Attacking] Draw 1 card.'),
        );
        // Two keywords glued by a slash, as cards print `[On Play]/[On K.O.]`: each its pastille, the slash text.
        self::assertSame(
            '<span class="op-kw">On Play</span>/<span class="op-kw">When Attacking</span> x',
            $this->markup->markup('[On Play]/[When Attacking] x'),
        );
    }

    public function test_an_unknown_bracket_and_an_unbracketed_keyword_stay_in_letters(): void
    {
        // A Type in brackets is no keyword; K.O. and Trash are filed without brackets (the design's § 7.1).
        self::assertSame(
            'Add up to 1 [Whitebeard Pirates] card, K.O. it, then Trash 1.',
            $this->markup->markup('Add up to 1 [Whitebeard Pirates] card, K.O. it, then Trash 1.'),
        );
        self::assertSame('[Rush ]', $this->markup->markup('[Rush ]'), 'a span is matched whole');
    }

    /**
     * One-piece E6/4.12.3 (ADR 0489 point 3): the threshold of `[DON!! xN]` is written « DON!! ×N », « ×N » whole in
     * `.op-kw__x` as the design draws it. Jinbe (OP16-027) and Kouzuki Oden (EB01-001, its second line) are real
     * English texts; the English corpus prints this keyword only as `[DON!! xN]`, N from 1 to 3.
     */
    public function test_the_don_threshold_is_written_as_a_multiplication(): void
    {
        self::assertSame(
            '<span class="op-kw">DON!! <span class="op-kw__x">×1</span></span> This Character gains +2000 power.',
            $this->markup->markup('[DON!! x1] This Character gains +2000 power.'),
        );
        self::assertSame(
            '<span class="op-kw">DON!! <span class="op-kw__x">×1</span></span> '
            . '<span class="op-kw">When Attacking</span> If you have a {Land of Wano} type Character with a cost '
            . 'of 5 or more, this Leader gains +1000 power until the start of your next turn.',
            $this->markup->markup('[DON!! x1] [When Attacking] If you have a {Land of Wano} type Character with a cost '
                . 'of 5 or more, this Leader gains +1000 power until the start of your next turn.'),
        );
        // Only the English form is read (ADR 0206): `[DON!!xX]` is a French variant (PRB-02) no English card prints,
        // so glued it is no pastille and keeps its « x ».
        self::assertSame('[DON!!x3]', $this->markup->markup('[DON!!x3]'));
    }

    public function test_a_text_without_threshold_keeps_every_x_it_prints(): void
    {
        // No threshold: nothing to rewrite, the markup is the 4.12.2 one.
        self::assertSame(
            '<span class="op-kw">On Play</span> Draw 1 card.',
            $this->markup->markup('[On Play] Draw 1 card.'),
        );
        // An « x » that is no threshold stays a letter — in a word, alone, before a digit, in an unknown bracket, and
        // in the text next to a threshold that IS rewritten. Built for the test: no English text prints a lone « x ».
        self::assertSame(
            '<span class="op-kw">DON!! <span class="op-kw__x">×1</span></span> Look at x cards: Exile 2x, x2, '
            . '[DON!! x 1], [x1] and DON!! −1.',
            $this->markup->markup('[DON!! x1] Look at x cards: Exile 2x, x2, [DON!! x 1], [x1] and DON!! −1.'),
        );
    }

    public function test_markup_characters_come_out_escaped_inside_and_outside_a_pastille(): void
    {
        // Built for the test: no card prints `<`, `&` nor a double quote.
        self::assertSame(
            '&lt;b&gt;x&lt;/b&gt; &amp; &quot;y&quot; <span class="op-kw">Main</span> &lt;script&gt;',
            $this->markup->markup('<b>x</b> & "y" [Main] <script>'),
        );
        self::assertSame('[&lt;On Play&gt;]', $this->markup->markup('[<On Play>]'));
        self::assertSame('', $this->markup->markup(''));
    }
}
