<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;

/**
 * Splits a token run on '.' PUNCT boundaries, dropping the periods themselves
 * and any empty runs between them.
 *
 * Extracted from SequenceEffectParser and PlayCostAbilityParser, which each
 * carried a byte-identical private copy: a sentence boundary is a property of
 * the token stream, not of either parser's grammar, and two copies of it are
 * two places to fix when (say) an abbreviation ever needs excluding. Static
 * rather than injected, matching the existing precedent of
 * ModifierGrantParser::stripPunctuationKeepSigns() - the pipeline is
 * hand-wired with no DI, so a stateless helper should not become a
 * constructor argument.
 */
final class SentenceSplitter
{
    /**
     * @param list<LexicalToken> $tokens
     * @return list<list<LexicalToken>>
     */
    public static function split(array $tokens): array
    {
        $sentences = [];
        $current = [];
        foreach ($tokens as $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === '.') {
                if ($current !== []) {
                    $sentences[] = $current;
                }
                $current = [];
                continue;
            }
            $current[] = $token;
        }
        if ($current !== []) {
            $sentences[] = $current;
        }

        return $sentences;
    }
}
