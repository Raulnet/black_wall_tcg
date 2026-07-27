<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;

/**
 * Builds the UnresolvedNode every parser emits when it cannot make sense of a
 * token run: the node report-unresolved counts and the diagnostics summary
 * groups by, so its shape is effectively part of the tooling contract.
 *
 * Extracted from the byte-identical private unresolved() copies in
 * EffectWrapperParser, FirstTimeTriggerParser, PhaseTriggerParser and
 * StaticAbilityParser. Static for the same reason as SentenceSplitter: the
 * pipeline is hand-wired, and a stateless node builder should not become a
 * constructor argument on every parser that reports a failure.
 */
final class UnresolvedNodeFactory
{
    /**
     * @param list<LexicalToken> $tokens the tokens the caller failed to make sense of
     * @return array an UnresolvedNode-shaped array
     */
    public static function fromTokens(array $tokens, string $reason): array
    {
        return [
            'kind' => 'unresolved',
            'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $tokens)),
            'reason' => $reason,
        ];
    }
}
