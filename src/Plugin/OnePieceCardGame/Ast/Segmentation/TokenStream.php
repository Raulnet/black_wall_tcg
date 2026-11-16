<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Segmentation;

use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **The tokens of a section with their byte offsets** (one-piece E4/2.2), so that a form of the lexicon, compiled by
 * its reference reading ({@see \App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconFormPattern}), can be matched at a
 * token and its match read back as a run of WHOLE tokens — a form that would end inside a token, or cross a line, does
 * not match.
 */
final readonly class TokenStream
{
    public string $text;
    /** @var list<int> the byte offset of each token, and one past the last */
    private array $bytes;
    /** @var array<int, int> byte offset => token index */
    private array $indexAt;

    /**
     * @param list<Token> $tokens
     */
    public function __construct(public array $tokens)
    {
        $bytes = [];
        $indexAt = [];
        $offset = 0;
        foreach ($tokens as $index => $token) {
            $bytes[] = $offset;
            $indexAt[$offset] = $index;
            $offset += \strlen($token->text);
        }
        $bytes[] = $offset;
        $indexAt[$offset] = \count($tokens);
        $this->bytes = $bytes;
        $this->indexAt = $indexAt;
        $this->text = implode('', array_map(static fn (Token $token): string => $token->text, $tokens));
    }

    public function count(): int
    {
        return \count($this->tokens);
    }

    /**
     * The index of the token after a match of `$pattern` (a PCRE anchored by `\G`) starting at token `$index`, or
     * `null` when it does not match there, ends inside a token, or crosses a line break.
     */
    public function match(string $pattern, int $index): ?int
    {
        if ($index >= \count($this->tokens) || preg_match($pattern, $this->text, $m, 0, $this->bytes[$index]) !== 1) {
            return null;
        }
        $end = $this->indexAt[$this->bytes[$index] + \strlen($m[0])] ?? null;
        if ($end === null || $end <= $index) {
            return null;
        }
        for ($i = $index; $i < $end; ++$i) {
            if ($this->tokens[$i]->kind === TokenKind::Newline) {
                return null;
            }
        }

        return $end;
    }

    public function kind(int $index): ?TokenKind
    {
        return $this->tokens[$index]->kind ?? null;
    }

    /** The index of the first token from `$index` on that is not a horizontal space; the count when none is. */
    public function skipSpace(int $index): int
    {
        while ($index < \count($this->tokens) && $this->tokens[$index]->kind === TokenKind::Space) {
            ++$index;
        }

        return $index;
    }

    /** The index of the closing parenthesis that pairs the one at `$index` on its line, or `null`. */
    public function closingParenthesis(int $index): ?int
    {
        $depth = 0;
        for ($i = $index; $i < \count($this->tokens); ++$i) {
            $kind = $this->tokens[$i]->kind;
            if ($kind === TokenKind::Newline) {
                return null;
            }
            $depth += match ($kind) {
                TokenKind::ParenOpen => 1,
                TokenKind::ParenClose => -1,
                default => 0,
            };
            if ($depth === 0) {
                return $i;
            }
        }

        return null;
    }

    /** @return list<Token> the tokens from `$from` (inclusive) to `$to` (exclusive) */
    public function slice(int $from, int $to): array
    {
        return \array_slice($this->tokens, $from, max(0, $to - $from));
    }
}
