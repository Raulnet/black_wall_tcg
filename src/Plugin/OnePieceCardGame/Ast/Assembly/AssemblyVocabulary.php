<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconTable;
use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\SegmenterVocabulary;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\TokenStream;

/**
 * **What the assembler reads of the dictionaries and of a language** (one-piece E4/3.1): the role of each keyword
 * (`keywords.json`, ADR 0209), the category and the parameter of each window written without brackets
 * (`windows.json`), and the printed forms of those windows, compiled by the segmenter's own vocabulary
 * ({@see SegmenterVocabulary}) — so that a window is recognised by the same forms that cut it.
 *
 * No word of a language is written here: dictionary identifiers and keyword roles only.
 */
final readonly class AssemblyVocabulary
{
    /**
     * @param array<string, string>      $roles      keyword id => role
     * @param array<string, string>      $categories window id => effect category
     * @param array<string, string|null> $parameters window id => parameter (`phase`) or `null`
     */
    public function __construct(
        private array $roles,
        private array $categories,
        private array $parameters,
        private SegmenterVocabulary $forms,
    ) {
    }

    public static function of(LexiconTable $table, string $directory): self
    {
        $roles = [];
        foreach (self::entries($directory, 'keywords') as $keyword) {
            $roles[(string) $keyword['id']] = (string) $keyword['role'];
        }
        $categories = [];
        $parameters = [];
        foreach (self::entries($directory, 'windows') as $window) {
            $categories[(string) $window['id']] = (string) $window['category'];
            $parameter = $window['parameter'] ?? null;
            $parameters[(string) $window['id']] = \is_string($parameter) ? $parameter : null;
        }

        return new self($roles, $categories, $parameters, SegmenterVocabulary::of($table, $roles));
    }

    /** The role of a keyword (`automatic_window`, `activation_window`, `effect_keyword`…), `null` when unknown. */
    public function role(?string $keyword): ?string
    {
        return $keyword === null ? null : $this->roles[$keyword] ?? null;
    }

    /** The category an unbracketed window gives its effect (`windows.json`), `null` for an unknown id. */
    public function windowCategory(string $window): ?string
    {
        return $this->categories[$window] ?? null;
    }

    /** The parameter an unbracketed window reads (`phase`), `null` when it reads none. */
    public function windowParameter(string $window): ?string
    {
        return $this->parameters[$window] ?? null;
    }

    /**
     * The window form that starts at the first token of `$tokens` that is not white space: the index after it and
     * the window id, or `null`.
     *
     * @param list<Token> $tokens
     *
     * @return array{int, string}|null
     */
    public function window(array $tokens, int $from = 0): ?array
    {
        $stream = new TokenStream($tokens);

        return $this->forms->match(SegmenterVocabulary::WINDOW, $stream, $stream->skipSpace($from));
    }

    /**
     * The first token of `$tokens` at which a window form starts, `null` when none does: a « When … » written in the
     * body of a clause.
     *
     * @param list<Token> $tokens
     */
    public function windowIn(array $tokens): ?int
    {
        $stream = new TokenStream($tokens);
        foreach ($tokens as $index => $token) {
            if ($token->kind === TokenKind::Word
                && $this->forms->match(SegmenterVocabulary::WINDOW, $stream, $index) !== null) {
                return $index;
            }
        }

        return null;
    }

    /**
     * Where the window `$window` is printed AGAIN after `or` in `$tokens` (« …, or when … », schema 1.7): the index of
     * the comma or of `or` that cuts the first event, and the index after the repeated window form; `null` when it is
     * not.
     *
     * @param list<Token> $tokens
     *
     * @return array{int, int}|null
     */
    public function repeatedWindow(array $tokens, string $window): ?array
    {
        $stream = new TokenStream($tokens);
        foreach ($tokens as $index => $token) {
            $or = $token->kind === TokenKind::Comma ? $stream->skipSpace($index + 1) : $index;
            $joined = $this->forms->match(SegmenterVocabulary::OR, $stream, $or);
            $match = $joined === null ? null
                : $this->forms->match(SegmenterVocabulary::WINDOW, $stream, $stream->skipSpace($joined[0]));
            if ($index > 0 && $match !== null && $match[1] === $window) {
                return [$index, $match[0]];
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    private static function entries(string $directory, string $dictionary): array
    {
        $decoded = json_decode(
            (string) file_get_contents("{$directory}/{$dictionary}.json"),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );

        return \is_array($decoded) ? array_values((array) ($decoded[$dictionary] ?? [])) : [];
    }
}
