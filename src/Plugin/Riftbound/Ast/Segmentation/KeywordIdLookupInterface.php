<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Segmentation;

/**
 * Minimal read access to KeywordDictionary.json needed by AbilitySegmenter: only
 * "does this normalized term correspond to a known keyword id" - not the full
 * dictionary entry (category, restrictions, etc.). Kept as a narrow interface so
 * the segmenter does not depend on the whole dictionary-loading machinery, and so
 * it stays trivially testable with a stub.
 */
interface KeywordIdLookupInterface
{
    /**
     * @param string $normalizedTerm already lowercased, digits/spaces/hyphens
     *     normalized to underscores (e.g. "Level 3" -> "level", "Quick-Draw" -> "quick_draw")
     */
    public function isKnownKeywordId(string $normalizedTerm): bool;
}
