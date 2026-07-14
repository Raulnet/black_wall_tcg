<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Segmentation;

/**
 * Structural shape produced by AbilitySegmenter, BEFORE any semantic resolution.
 * An AbilitySegment says "here is a chunk of rules.text and how it is shaped",
 * never "here is what it means". Meaning - which KeywordDictionary/EffectDictionary
 * id a term resolves to, whether a trailer is a Cost or an Effect - is decided by
 * later pipeline stages that have full dictionary access (see class docblock on
 * AbilitySegmenter for the full pipeline).
 */
enum AbilitySegmentKind: string
{
    /**
     * A bracketed term with no attached text on the same line, e.g. "[Reaction]".
     * Multiple comma-separated terms on one line (e.g. "[Assault 2], [Shield 2]")
     * each produce their own segment of this kind, sharing the line's reminder.
     * NOTE: the term is not necessarily a KeywordDictionary id at this stage -
     * e.g. "[Predict]." also produces this shape, even though Predict is later
     * resolved as an EffectDictionary id, not a keyword. Disambiguating that is
     * the VocabularyResolver's job, not the segmenter's.
     */
    case StandaloneReference = 'standalone_reference';

    /**
     * A single KNOWN keyword (verified against KeywordDictionary) immediately
     * followed by trailing text on the same line, e.g. "[Deathknell][>] Channel 1
     * rune exhausted.", "[Deathknell] — Recycle me...", "[Equip] rune_order",
     * "[Repeat] energy_1". The separator ("[>]", an em-dash, a plain hyphen, or
     * nothing but whitespace before a bare cost token) is consumed but not
     * interpreted here - whether the trailer is a Cost or an Effect depends on
     * which specific keyword it is, which only a later stage with
     * KeywordDictionary's full entries (not just ids) can decide.
     */
    case KeywordWithTrailer = 'keyword_with_trailer';

    /**
     * Ordinary sentence content. May still contain bracketed terms MID-sentence
     * (e.g. "Give a unit [Assault 2] this turn.") or even a bracket at the very
     * start of the line when that term is not a known keyword (e.g. "[Stun] a
     * unit." - Stun is an EffectDictionary id, not a KeywordDictionary one, so
     * this is just an ordinary sentence whose first word happens to be bracketed
     * for glossary styling). Those inline brackets are left untouched here and
     * handled later by the Lexer.
     */
    case Content = 'content';
}
