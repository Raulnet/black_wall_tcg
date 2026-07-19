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
