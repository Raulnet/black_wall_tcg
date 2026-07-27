<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Segmentation;

/**
 * Normalizes a raw rules-text term into the snake_case form the closed
 * dictionaries are keyed by: drops a trailing numeric rank, collapses spaces
 * and hyphens to underscores, lower-cases.
 *
 *     "Quick-Draw" -> quick_draw ; "Level 3" -> level ; "Assault 2" -> assault
 *
 * Extracted from the byte-identical private normalizeTerm() copies in
 * AbilitySegmenter, AbilityGrouper and KeywordAbilityResolver. This is the
 * lookup key contract for KeywordDictionary.json - three private copies meant
 * three places a dictionary-key rule could silently drift apart, which is
 * exactly the failure mode TargetPhraseParser's own docblock records for the
 * pre-unification target parsers.
 */
final class TermNormalizer
{
    public static function normalize(string $term): string
    {
        $base = preg_replace('/\s*\d+\s*$/u', '', $term) ?? $term;
        $base = preg_replace('/[\s\-]+/u', '_', trim($base)) ?? $base;

        return mb_strtolower($base);
    }
}
