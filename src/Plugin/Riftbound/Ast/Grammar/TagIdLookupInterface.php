<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

/**
 * Whether a word is a known tag (see TagDictionary.json for why this is a
 * flat, open string vocabulary rather than a closed KeywordId-style enum -
 * champion names, regions, creature types, and categories printed verbatim
 * on cards). Only used by TargetPhraseParser, unlike KeywordIdLookupInterface
 * (App\Plugin\Riftbound\Ast\Segmentation), which also serves the segmentation
 * layer - kept in this namespace rather than that one since nothing outside
 * Grammar needs it.
 */
interface TagIdLookupInterface
{
    /**
     * @param string $lowercasedSingular already lowercased and singularized
     *     (trailing 's' stripped) by the caller
     * @return string|null the tag in its printed casing (e.g. "Mech", not
     *     "mech") if known, null otherwise
     */
    public function lookupTag(string $lowercasedSingular): ?string;
}
