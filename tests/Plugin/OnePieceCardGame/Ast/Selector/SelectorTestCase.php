<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexing\OnePieceTextLexer;
use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use PHPUnit\Framework\TestCase;

/**
 * What the selector parser's tests share: the parser and the lexer on the tracked dictionaries, the English faces of
 * the tracked corpus, and the `Selector` definition of `CardAst.schema.json` 1.1.
 */
abstract class SelectorTestCase extends TestCase
{
    protected const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    protected const FIXTURES = __DIR__ . '/../../Fixtures/CardAst/valid';

    private static ?OnePieceSelectorParser $parser = null;
    private static ?OnePieceTextLexer $lexer = null;

    /** @var array<string, array{text: ?string, triggerText: ?string}>|null */
    private static ?array $faces = null;

    /** @var array<string, mixed>|null */
    private static ?array $schema = null;

    protected static function parser(): OnePieceSelectorParser
    {
        $dictionary = self::PLUGIN . '/Resources/Dictionary';

        return self::$parser ??= new OnePieceSelectorParser(new OnePieceLexicon($dictionary), $dictionary);
    }

    /** @return list<Token> */
    protected static function tokens(string $text): array
    {
        $dictionary = self::PLUGIN . '/Resources/Dictionary';
        self::$lexer ??= new OnePieceTextLexer(
            new OnePieceLexicon($dictionary),
            new OnePieceKeywordExtractor($dictionary . '/keywords.json'),
        );

        return self::$lexer->lex($text, 'en')->tokens;
    }

    /** Reads the group that opens a text, as the node `t0.i0.target` of the section `text`. */
    protected static function read(string $text): ParsedSelector
    {
        return self::parser()->parse(self::tokens($text), 't0.i0', 'target', 'text', 'en');
    }

    /**
     * Reads the group that opens at a printed fragment of a real card's English text.
     */
    protected static function readIn(string $number, string $fragment, string $field = 'text'): ParsedSelector
    {
        $text = self::face($number, $field);
        $start = mb_strpos($text, $fragment);
        self::assertIsInt($start, "{$number} prints « {$fragment} »");

        return self::parser()->parse(self::from(self::tokens($text), $start), 't0.i0', 'target', 'text', 'en');
    }

    /**
     * The tokens of a section from the one that starts at a position (code points).
     *
     * @param list<Token> $tokens
     *
     * @return list<Token>
     */
    protected static function from(array $tokens, int $start): array
    {
        foreach ($tokens as $index => $token) {
            if ($token->start === $start) {
                return \array_slice($tokens, $index);
            }
        }
        self::fail("No token starts at {$start}.");
    }

    /** The English section of a card of the tracked corpus. */
    protected static function face(string $number, string $field = 'text'): string
    {
        if (self::$faces === null) {
            $corpus = json_decode((string) file_get_contents(self::PLUGIN . '/Cards/cards.normalized.json'), true);
            self::$faces = [];
            foreach ($corpus['cards'] as $card) {
                self::$faces[$card['number']] ??= $card['english'] ?? ['text' => null, 'triggerText' => null];
            }
        }
        $text = self::$faces[$number][$field] ?? null;
        self::assertIsString($text, "{$number} has an English {$field}");

        return $text;
    }

    /** @return array<string, array{text: ?string, triggerText: ?string}> */
    protected static function faces(): array
    {
        self::face('OP01-016');

        return self::$faces ?? [];
    }

    /**
     * The schema errors of a node against the `Selector` definition of `CardAst.schema.json`.
     *
     * @param array<string, mixed> $node
     *
     * @return list<string>
     */
    protected static function schemaErrors(array $node, string $definition = 'Selector'): array
    {
        self::$schema ??= (array) json_decode(
            (string) file_get_contents(self::PLUGIN . '/Resources/Schema/CardAst.schema.json'),
            true,
        );

        return JsonSchemaSubset::validate($node, ['$ref' => "#/\$defs/{$definition}", '$defs' => self::$schema['$defs']]);
    }
}
