<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **The tokens of a span with their byte offsets** (one-piece E4/2.5, moved here by E4/2.4), so that a form of the
 * lexicon, compiled by its reference reading ({@see \App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconFormPattern}) and
 * anchored by `\G`, can be matched at a token and read back as a run of WHOLE tokens.
 *
 * A `source` is the exact fragment of the section between two positions. When the section's text is given, it is cut
 * from it — a dropped note that the span leaves out, but that lies between two of its tokens, is then in the fragment,
 * as the section prints it; without it, the fragment is the span's own tokens glued back.
 */
final readonly class TokenSpan
{
    public string $text;

    /** @var array<int, int> token index => byte offset, and one past the last */
    private array $bytes;

    /** @var array<int, int> byte offset => token index */
    private array $indexAt;

    /**
     * @param list<Token> $tokens
     * @param string|null $section the whole section's text, which the tokens' positions index (code points)
     */
    public function __construct(public array $tokens, private ?string $section = null)
    {
        $bytes = [];
        $indexAt = [];
        $offset = 0;
        foreach ($tokens as $index => $token) {
            $bytes[$index] = $offset;
            $indexAt[$offset] = $index;
            $offset += \strlen($token->text);
        }
        $bytes[\count($tokens)] = $offset;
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
     * The index after a match of `$pattern` (anchored by `\G`) at token `$index`, or `null` when it does not match
     * there or ends inside a token.
     */
    public function match(string $pattern, int $index): ?int
    {
        if ($index >= \count($this->tokens) || preg_match($pattern, $this->text, $m, 0, $this->bytes[$index]) !== 1) {
            return null;
        }
        $end = $this->indexAt[$this->bytes[$index] + \strlen($m[0])] ?? null;

        return $end === null || $end <= $index ? null : $end;
    }

    /** The first index from `$index` on whose token is not white space; the count when none is. */
    public function skipSpace(int $index): int
    {
        while ($index < \count($this->tokens) && \in_array($this->tokens[$index]->kind, [TokenKind::Space,
            TokenKind::Newline], true)) {
            ++$index;
        }

        return $index;
    }

    /** The index after the last token before `$end` that is not white space (`$from` when there is none). */
    public function trimEnd(int $from, int $end): int
    {
        while ($end > $from && \in_array($this->tokens[$end - 1]->kind, [TokenKind::Space, TokenKind::Newline], true)) {
            --$end;
        }

        return $end;
    }

    /** @return list<Token> the tokens from `$from` (inclusive) to `$to` (exclusive) */
    public function slice(int $from, int $to): array
    {
        return \array_slice($this->tokens, $from, max(0, $to - $from));
    }

    /**
     * The `source` of the tokens `$from` (inclusive) to `$to` (exclusive): the exact text, positions in code points.
     *
     * @return array{text: string, start: int, end: int}
     */
    public function source(int $from, int $to): array
    {
        return $this->between($this->tokens[$from]->start, $this->tokens[$to - 1]->end);
    }

    /**
     * The `source` between two positions of the section (code points), cut from the section's text when it was given.
     *
     * @return array{text: string, start: int, end: int}
     */
    public function between(int $start, int $end): array
    {
        if ($this->section !== null) {
            return ['text' => mb_substr($this->section, $start, $end - $start), 'start' => $start, 'end' => $end];
        }
        $text = '';
        foreach ($this->tokens as $token) {
            if ($token->start >= $start && $token->end <= $end) {
                $text .= $token->text;
            }
        }

        return ['text' => $text, 'start' => $start, 'end' => $end];
    }

    /** The index of the token that starts at a position (code points), or `null`. */
    public function indexOf(int $position): ?int
    {
        foreach ($this->tokens as $index => $token) {
            if ($token->start === $position) {
                return $index;
            }
        }

        return null;
    }
}
