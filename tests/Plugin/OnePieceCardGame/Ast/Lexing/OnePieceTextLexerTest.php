<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Lexing;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\UnknownLexiconLanguage;
use App\Plugin\OnePieceCardGame\Ast\Lexing\LexedText;
use App\Plugin\OnePieceCardGame\Ast\Lexing\OnePieceTextLexer;
use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The lexer of the One Piece text compiler** (one-piece E4/2.1) on REAL texts: the English face of the ten CardAst
 * fixtures and of the tracked corpus (`Cards/cards.normalized.json`), each kind of token, positions in code points, the
 * gluing back, the cases the census found (a parenthesis inside a name, two headers and a slash, an unbalanced
 * bracket), the unknown language refused, and determinism.
 */
final class OnePieceTextLexerTest extends TestCase
{
    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const FIXTURES = __DIR__ . '/../../Fixtures/CardAst/valid';

    /** @var array<string, array{text: ?string, triggerText: ?string}>|null */
    private ?array $faces = null;

    private static function lexer(): OnePieceTextLexer
    {
        $dictionary = self::PLUGIN . '/Resources/Dictionary';

        return new OnePieceTextLexer(
            new OnePieceLexicon($dictionary),
            new OnePieceKeywordExtractor($dictionary . '/keywords.json'),
        );
    }

    /** The English section of a card of the tracked corpus. */
    private function face(string $number, string $section = 'text'): string
    {
        if ($this->faces === null) {
            $corpus = json_decode((string) file_get_contents(self::PLUGIN . '/Cards/cards.normalized.json'), true);
            $this->faces = [];
            foreach ($corpus['cards'] as $card) {
                $this->faces[$card['number']] = $card['english'] ?? ['text' => null, 'triggerText' => null];
            }
        }
        $text = $this->faces[$number][$section] ?? null;
        self::assertIsString($text, "{$number} has an English {$section}");

        return $text;
    }

    private static function lex(string $text): LexedText
    {
        return self::lexer()->lex($text, 'en');
    }

    /** @return list<array{string, string}> kind => text, spaces left out */
    private static function shape(LexedText $lexed): array
    {
        $shape = [];
        foreach ($lexed->tokens as $token) {
            if ($token->kind !== TokenKind::Space) {
                $shape[] = [$token->kind->value, $token->text];
            }
        }

        return $shape;
    }

    private static function first(LexedText $lexed, TokenKind $kind): Token
    {
        $tokens = $lexed->ofKind($kind);
        self::assertNotEmpty($tokens, "a {$kind->value} token");

        return $tokens[0];
    }

    /** @return iterable<string, array{string}> */
    public static function fixtures(): iterable
    {
        foreach (glob(self::FIXTURES . '/*.json') ?: [] as $path) {
            $fixture = json_decode((string) file_get_contents($path), true);
            foreach (['text', 'triggerText'] as $section) {
                $text = $fixture['english'][$section] ?? null;
                if (\is_string($text) && $text !== '') {
                    yield "{$fixture['card']} {$section}" => [$text];
                }
            }
        }
    }

    #[DataProvider('fixtures')]
    public function test_the_tokens_of_a_fixture_glue_back_into_its_text_and_cover_it_without_gap(string $text): void
    {
        $lexed = self::lex($text);

        self::assertSame($text, $lexed->text());
        $point = 0;
        foreach ($lexed->tokens as $token) {
            self::assertSame($point, $token->start);
            self::assertSame(mb_substr($text, $token->start, $token->length()), $token->text);
            $point = $token->end;
        }
        self::assertSame(mb_strlen($text), $point);
        self::assertSame([], $lexed->ofKind(TokenKind::Unknown));
        self::assertSame([], $lexed->ofKind(TokenKind::Unbalanced));
    }

    public function test_op01_003_cuts_headers_a_don_symbol_a_note_a_cost_colon_types_and_numbers(): void
    {
        $lexed = self::lex($this->face('OP01-003'));
        $shape = self::shape($lexed);

        self::assertSame([
            ['keyword', '[Activate: Main]'], ['keyword', '[Once Per Turn]'], ['don_symbol', '➃'], ['paren_open', '('],
            ['word', 'You'], ['word', 'may'], ['word', 'rest'],
        ], \array_slice($shape, 0, 7));
        self::assertContains(['period', '.'], $shape);
        self::assertContains(['colon', ':'], $shape);
        self::assertContains(['type', '{Straw Hat Crew}'], $shape);
        self::assertContains(['number', '+1000'], $shape);
        $symbol = self::first($lexed, TokenKind::DonSymbol);
        self::assertSame(4, $symbol->value);
        $keyword = self::first($lexed, TokenKind::Keyword);
        self::assertSame(['activate_main', 'Activate: Main'], [$keyword->keyword, $keyword->inner]);
        self::assertSame('Straw Hat Crew', $lexed->ofKind(TokenKind::Type)[1]->inner);
    }

    public function test_positions_are_code_points_not_bytes(): void
    {
        $text = $this->face('OP01-003');
        $symbol = self::first(self::lex($text), TokenKind::DonSymbol);

        self::assertSame(33, $symbol->start);
        self::assertSame(34, $symbol->end);
        // `➃` is three bytes: the parenthesis after it is byte 37 and code point 35.
        self::assertSame(37, strpos($text, '('));
        $after = self::lex($text)->tokens[6];
        self::assertSame([TokenKind::ParenOpen, 35, 36], [$after->kind, $after->start, $after->end]);
    }

    public function test_a_keyword_with_a_value_and_the_don_minus_cost(): void
    {
        $lexed = self::lex($this->face('EB04-030'));
        $cost = self::first($lexed, TokenKind::DonMinus);

        self::assertSame(['DON!! −2', 2, 'don_minus_x'], [$cost->text, $cost->value, $cost->keyword]);
        self::assertContains(['keyword', '[Rush]'], self::shape($lexed));
        self::assertContains(['word', "K.O.'d"], self::shape($lexed));
        $don = self::first(self::lex($this->face('OP01-001')), TokenKind::Keyword);
        self::assertSame(['don_x', 1], [$don->keyword, $don->value]);
    }

    public function test_two_headers_separated_by_a_slash(): void
    {
        self::assertSame(
            [['keyword', '[Main]'], ['slash', '/'], ['keyword', '[Counter]'], ['word', 'Rest']],
            \array_slice(self::shape(self::lex($this->face('OP04-038'))), 0, 4),
        );
    }

    public function test_the_trigger_section_opens_with_its_heading_and_a_newline_is_a_token(): void
    {
        $trigger = self::first(self::lex($this->face('OP01-029', 'triggerText')), TokenKind::Keyword);
        self::assertSame(['trigger', 0], [$trigger->keyword, $trigger->start]);

        $newline = self::first(self::lex($this->face('EB01-001')), TokenKind::Newline);
        self::assertSame("\n", $newline->text);
    }

    public function test_a_card_name_keeps_its_parenthesis_its_quotes_its_point_and_its_apostrophe(): void
    {
        $cases = [
            'OP09-056' => '[Mr.3(Galdino)]',
            'OP01-051' => '[Eustass"Captain"Kid]',
            'OP06-090' => '[Dr. Hogback]',
            'OP10-026' => "[Kin'emon]",
            'OP04-051' => "[Who's.Who]",
            'EB02-032' => '[Galley-La Company]',
        ];
        foreach ($cases as $number => $name) {
            $names = array_map(static fn (Token $t): string => $t->text, self::lex($this->face($number))
                ->ofKind(TokenKind::CardName));
            self::assertContains($name, $names, $number);
        }
        $galdino = self::lex($this->face('OP09-056'));
        self::assertSame([], $galdino->ofKind(TokenKind::ParenOpen), 'the parenthesis stays inside the name');
    }

    public function test_an_ampersand_inside_a_name_stays_in_the_name(): void
    {
        // No card text prints a bracketed name with `&`, but the corpus has such names (« Kid & Killer »): the text
        // of OP01-016 with that name in place of [Nami].
        $text = str_replace('[Nami]', '[Kid & Killer]', $this->face('OP01-016'));
        $name = self::first(self::lex($text), TokenKind::CardName);

        self::assertSame(['[Kid & Killer]', 'Kid & Killer'], [$name->text, $name->inner]);
        self::assertSame([], self::lex($text)->ofKind(TokenKind::Unknown));
    }

    public function test_quote_and_attribute_in_both_widths(): void
    {
        $quote = self::first(self::lex($this->face('EB02-028')), TokenKind::Quote);
        self::assertSame(['"Whitebeard Pirates"', 'Whitebeard Pirates'], [$quote->text, $quote->inner]);

        $full = self::first(self::lex($this->face('OP01-024')), TokenKind::Attribute);
        self::assertSame(['＜Strike＞', 'Strike', 8], [$full->text, $full->inner, $full->length()]);
    }

    public function test_the_four_minus_signs_are_kept_as_printed_and_folded_in_the_view(): void
    {
        $cases = ['OP13-003' => '−2000', 'P-076' => '－1', 'OP09-089' => '–2'];
        foreach ($cases as $number => $printed) {
            $numbers = self::lex($this->face($number))->ofKind(TokenKind::Number);
            $token = array_values(array_filter($numbers, static fn (Token $t): bool => $t->value < 0))[0];
            self::assertSame($printed, $token->text, $number);
            self::assertSame('−' . mb_substr($printed, 1), $token->folded, $number);
            self::assertSame(-(int) mb_substr($printed, 1), $token->value, $number);
        }
        $hyphen = self::first(self::lex('give −1000 or -1000 power'), TokenKind::Number);
        self::assertSame(-1000, $hyphen->value);
    }

    public function test_the_curly_apostrophe_is_kept_and_folded_in_the_view(): void
    {
        $words = self::lex($this->face('ST08-013'))->ofKind(TokenKind::Word);
        $curly = array_values(array_filter($words, static fn (Token $t): bool => str_contains($t->text, '’')))[0];

        self::assertSame(['opponent’s', "opponent's"], [$curly->text, $curly->folded]);
    }

    public function test_a_hyphen_opening_an_option_is_a_bullet_and_keeps_its_text(): void
    {
        $lexed = self::lex($this->face('ST07-010'));
        $bullets = $lexed->ofKind(TokenKind::Bullet);

        self::assertSame([], $lexed->ofKind(TokenKind::Unknown));
        self::assertCount(2, $bullets);
        self::assertSame(['-', '•'], [$bullets[0]->text, $bullets[0]->folded]);
        self::assertSame($this->face('ST07-010'), $lexed->text());
    }

    public function test_a_hyphen_anywhere_but_at_the_head_of_a_line_is_never_a_bullet(): void
    {
        $lexed = self::lex("Trash 1 card - then draw 1 card.\n  - Draw 1 card.\n-2000 power");
        $kinds = array_map(static fn (Token $t): string => $t->kind->value . ' ' . $t->text, $lexed->tokens);

        self::assertContains('unknown -', $kinds, 'in the middle of a line, a dash stays what it was');
        self::assertCount(1, $lexed->ofKind(TokenKind::Bullet), 'after white space opening a line, it is one');
        self::assertSame(-2000, self::first(self::lex('-2000 power'), TokenKind::Number)->value);
    }

    public function test_a_circled_digit_is_read_from_the_lexicon_with_its_value(): void
    {
        $symbols = self::lex('➀ ② ➃ ⑤')->ofKind(TokenKind::DonSymbol);

        // `⑤` is printed by no card: no form of the lexicon, so no DON!! symbol (⚖️ E4-7).
        self::assertSame([1, 2, 4], array_map(static fn (Token $t): ?int => $t->value, $symbols));
        self::assertNotSame(TokenKind::DonSymbol, self::lex('⑤')->tokens[0]->kind);
    }

    public function test_an_unclosed_or_nested_bracket_is_reported_not_guessed(): void
    {
        $text = $this->face('OP01-016');
        $texts = static fn (LexedText $lexed): array => array_map(
            static fn (Token $t): string => $t->text,
            $lexed->ofKind(TokenKind::Unbalanced),
        );
        $unclosed = self::lex(str_replace('[Nami]', '[Nami', $text));
        self::assertSame(['['], $texts($unclosed));
        self::assertSame([], $unclosed->ofKind(TokenKind::CardName));
        self::assertSame(str_replace('[Nami]', '[Nami', $text), $unclosed->text());

        $nested = self::lex(str_replace('[Nami]', '[Nami [Usopp] Sanji]', $text));
        self::assertSame(['[', ']'], $texts($nested));
        self::assertSame('[Usopp]', self::first($nested, TokenKind::CardName)->text);
    }

    public function test_an_unpaired_parenthesis_is_reported(): void
    {
        $text = str_replace('.)', '.', $this->face('EB01-017'));
        $unpaired = self::lex($text)->unpairedParentheses();

        self::assertCount(1, $unpaired);
        self::assertSame(['(', 10], [$unpaired[0]->text, $unpaired[0]->start]);
        self::assertSame([], self::lex($this->face('EB01-017'))->unpairedParentheses());
    }

    public function test_a_language_without_a_lexicon_is_refused(): void
    {
        $this->expectException(UnknownLexiconLanguage::class);

        self::lexer()->lex($this->face('OP01-001'), 'fr');
    }

    public function test_the_same_text_gives_the_same_tokens(): void
    {
        $text = $this->face('EB04-030');
        $first = array_map(static fn (Token $t): array => $t->toArray(), self::lexer()->lex($text, 'en')->tokens);
        $second = array_map(static fn (Token $t): array => $t->toArray(), self::lexer()->lex($text, 'en')->tokens);

        self::assertSame(json_encode($first), json_encode($second));
    }

    public function test_the_lexer_writes_no_printed_form_of_the_lexicon(): void
    {
        $code = (string) file_get_contents(self::PLUGIN . '/Ast/Lexing/OnePieceTextLexer.php')
            . (string) file_get_contents(self::PLUGIN . '/Ast/Lexing/LexerAlphabet.php');
        foreach (['DON!!', 'Trigger', 'On Play', 'up to', 'K.O.', 'Counter', 'red', 'may'] as $word) {
            self::assertStringNotContainsString("'{$word}", $code, $word);
            self::assertStringNotContainsString("\"{$word}", $code, $word);
        }
    }
}
