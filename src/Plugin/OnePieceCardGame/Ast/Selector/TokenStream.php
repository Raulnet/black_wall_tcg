<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **A span of tokens, glued back into its text so that a form of the lexicon can be matched on it** (one-piece
 * E4/2.3). The forms are read by their reference reading ({@see \App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconFormPattern})
 * on the text the tokens print; a match counts only when it starts and ends on a token boundary, so that a form is
 * always a whole run of tokens.
 */
final readonly class TokenStream
{
    public string $text;

    /** @var list<int> the byte offset at which each token starts in {@see self::$text} */
    private array $byteStarts;

    /** @var array<int, int> byte offset just after a token => that token's index */
    private array $byteEnds;

    /**
     * @param list<Token> $tokens
     */
    public function __construct(public array $tokens)
    {
        $text = '';
        $starts = [];
        $ends = [];
        foreach ($tokens as $index => $token) {
            $starts[] = \strlen($text);
            $text .= $token->text;
            $ends[\strlen($text)] = $index;
        }
        $this->text = $text;
        $this->byteStarts = $starts;
        $this->byteEnds = $ends;
    }

    public function count(): int
    {
        return \count($this->tokens);
    }

    public function byteStart(int $index): int
    {
        return $this->byteStarts[$index];
    }

    /** The index of the token that ends exactly at this byte offset, or null when the offset is inside a token. */
    public function tokenEndingAt(int $byte): ?int
    {
        return $this->byteEnds[$byte] ?? null;
    }

    /** The first token at or after `$index` that is not white space, or null at the end of the span. */
    public function nextWord(int $index): ?int
    {
        for ($i = $index; $i < \count($this->tokens); ++$i) {
            if ($this->tokens[$i]->kind !== TokenKind::Space) {
                return $i;
            }
        }

        return null;
    }

    /** The last token before `$index` that is not white space, or null at the start of the span. */
    public function previousWord(int $index): ?int
    {
        for ($i = $index - 1; $i >= 0; --$i) {
            if ($this->tokens[$i]->kind !== TokenKind::Space) {
                return $i;
            }
        }

        return null;
    }

    /**
     * The `source` of tokens `$from` to `$to`, both included: the exact text, positions in code points.
     *
     * @return array{text: string, start: int, end: int}
     */
    public function source(int $from, int $to): array
    {
        $text = '';
        for ($i = $from; $i <= $to; ++$i) {
            $text .= $this->tokens[$i]->text;
        }

        return ['text' => $text, 'start' => $this->tokens[$from]->start, 'end' => $this->tokens[$to]->end];
    }

    /**
     * The `source` between two positions in code points that start and end a token (a `FilterAny` spans its filters).
     *
     * @return array{text: string, start: int, end: int}
     */
    public function between(int $start, int $end): array
    {
        $text = '';
        foreach ($this->tokens as $token) {
            if ($token->start >= $start && $token->end <= $end) {
                $text .= $token->text;
            }
        }

        return ['text' => $text, 'start' => $start, 'end' => $end];
    }

    /**
     * The tokens `$from` to `$to` of a kind, in order.
     *
     * @return list<Token>
     */
    public function ofKind(int $from, int $to, TokenKind $kind): array
    {
        $found = [];
        for ($i = $from; $i <= $to; ++$i) {
            if ($this->tokens[$i]->kind === $kind) {
                $found[] = $this->tokens[$i];
            }
        }

        return $found;
    }
}
