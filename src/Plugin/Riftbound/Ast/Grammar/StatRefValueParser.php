<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;

/**
 * "the highest/lowest <stat> among <target>" or "the <stat> of <target>" -
 * extracted from EffectWrapperParser (where it was first built, for Sky
 * Splitter's "the highest Might among units you control") into its own
 * class so StaticAbilityParser can reuse it too, for "My Might is increased
 * by the highest Might among..." (a hypothetical corpus shape not currently
 * evidenced, but the SAME grammar as the already-evidenced "your points"/
 * "the number of X" value shapes StaticAbilityParser does handle - Draven,
 * Showboat / Dr. Mundo, Expert). Kept as its own class rather than
 * StaticAbilityParser depending on the whole EffectWrapperParser (which
 * would work, no circular dependency, but pulls in far more than this one
 * narrow method needs).
 */
final class StatRefValueParser
{
    private const STATS = ['might', 'xp', 'hand_size', 'energy_cost', 'power_cost'];

    public function __construct(
        private readonly TargetPhraseParser $targetParser,
    ) {
    }

    /**
     * @param list<LexicalToken> $words
     */
    public function parse(array $words): ?array
    {
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        // "Increase my Might to ITS MIGHT this turn" (Dame the Despoiler,
        // ven-079-166) - a POSSESSIVE stat reference, the short form of "the
        // Might of <that object>" this class already reads. "its"/"their"
        // point at an object bound earlier in the same ability (left dangling
        // for the standard antecedent pass, as everywhere else a bare
        // possessive appears), "my" at the ability's own source.
        $possessives = ['its' => null, 'their' => null, 'my' => 'self'];
        if (count($canon) === 2 && array_key_exists($canon[0], $possessives)
            && in_array($canon[1], self::STATS, true)
        ) {
            $reference = $possessives[$canon[0]] === 'self'
                ? ['role' => 'self']
                : ['role' => 'target_binding', 'targetBindingId' => null];

            return [
                'kind' => 'stat_ref',
                'stat' => $canon[1],
                'of' => TargetNodeFactory::forReference($reference),
                'aggregation' => null,
            ];
        }

        // "deal damage equal to THAT UNIT'S Might" (Primordial Roar rad-082-167, task-224) - a
        // demonstrative naming an object an earlier clause introduced: left dangling like "its",
        // for the clause that knows the antecedent to fill (AstAssembler::shownOffReferences()).
        if (count($canon) === 3 && $canon[0] === 'that' && str_ends_with($canon[1], "'s")
            && in_array($canon[2], self::STATS, true)
        ) {
            return [
                'kind' => 'stat_ref',
                'stat' => $canon[2],
                'of' => TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => null]),
                'aggregation' => null,
            ];
        }

        if (($canon[0] ?? null) !== 'the') {
            return null;
        }

        if (count($canon) >= 4 && in_array($canon[1] ?? null, ['highest', 'lowest'], true)
            && in_array($canon[2] ?? null, self::STATS, true) && ($canon[3] ?? null) === 'among'
        ) {
            $targetMatch = $this->targetParser->parse(array_slice($canon, 4));
            if ($targetMatch !== null) {
                return ['kind' => 'stat_ref', 'stat' => $canon[2], 'of' => $targetMatch['target'], 'aggregation' => $canon[1]];
            }
        }
        if (count($canon) >= 3 && in_array($canon[1] ?? null, self::STATS, true) && ($canon[2] ?? null) === 'of') {
            $targetMatch = $this->targetParser->parse(array_slice($canon, 3));
            if ($targetMatch !== null) {
                return ['kind' => 'stat_ref', 'stat' => $canon[1], 'of' => $targetMatch['target'], 'aggregation' => null];
            }
        }

        return null;
    }
}
