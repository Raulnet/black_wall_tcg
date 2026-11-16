<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Lexing;

/**
 * **A section of a card, cut into tokens** (one-piece E4/2.1): the language it was read in and its tokens, in order.
 * Nothing is dropped: {@see self::text()} glues them back into the section, character for character.
 */
final readonly class LexedText
{
    /**
     * @param list<Token> $tokens
     */
    public function __construct(
        public string $language,
        public array $tokens,
    ) {
    }

    /** The tokens glued back in order: the section as printed. */
    public function text(): string
    {
        return implode('', array_map(static fn (Token $token): string => $token->text, $this->tokens));
    }

    /** @return list<Token> the tokens of one kind, in order */
    public function ofKind(TokenKind $kind): array
    {
        return array_values(array_filter($this->tokens, static fn (Token $token): bool => $token->kind === $kind));
    }

    /**
     * The parentheses that do not pair up on their line — an opening one never closed, a closing one nothing opened.
     * A parenthesis is always its own token; whether it pairs is reported here, never guessed by the lexer.
     *
     * @return list<Token>
     */
    public function unpairedParentheses(): array
    {
        $unpaired = [];
        $open = [];
        foreach ($this->tokens as $token) {
            if ($token->kind === TokenKind::Newline) {
                array_push($unpaired, ...$open);
                $open = [];
            } elseif ($token->kind === TokenKind::ParenOpen) {
                $open[] = $token;
            } elseif ($token->kind === TokenKind::ParenClose && array_pop($open) === null) {
                $unpaired[] = $token;
            }
        }
        array_push($unpaired, ...$open);
        usort($unpaired, static fn (Token $a, Token $b): int => $a->start <=> $b->start);

        return $unpaired;
    }
}
