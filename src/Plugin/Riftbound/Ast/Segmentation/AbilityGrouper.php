<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Segmentation;

/**
 * Stage 1b of the CardAst generation pipeline, consuming AbilitySegmenter's
 * output: rules.text -> [AbilitySegment] -> [AbilityGroup] -> Lexer -> ...
 *
 * Decides which segments merge into a single future AbilityNode versus become
 * several separate ones. Grounded in two confirmed rules:
 *
 *   - Rule 351.2 / 359.3.d: a Spell executes the game effect of its ENTIRE rules
 *     text, top to bottom, as one resolution when it resolves. So all of a
 *     Spell's Content segments (and any non-keyword StandaloneReference segment
 *     riding along with them, e.g. "[Predict]." - Predict is an EffectDictionary
 *     id, not a keyword) merge into exactly one ContentAbility group.
 *   - Rule 359.2.b / 803: a Permanent's separate rules-text paragraphs are
 *     genuinely independent abilities (triggered, activated, static), each
 *     executed/checked on its own. So each Content segment becomes its own
 *     single-segment ContentAbility group.
 *
 * A KeywordWithTrailer segment, or a StandaloneReference segment whose term IS a
 * known KeywordDictionary id, is ALWAYS its own group regardless of card type -
 * confirmed empirically: 0 out of 952 corpus cards have a non-keyword standalone
 * bracket outside of a Spell, so there is no ambiguous case to arbitrate there.
 *
 * CAVEAT: Rune cards are neither "Spell" nor, per GameStructure.json, "permanents"
 * (they are Channeled, not Played - rule 430 vs rule 349). The corpus has no Rune
 * with multi-line rules text to test against, so this class defaults Runes to the
 * Independent (permanent-like) behavior. Revisit if a counter-example appears.
 *
 * Validated against all 932 non-empty rules.text entries of the corpus during
 * design: 0 exceptions, 1.59 groups/card on average, 4 groups on the richest card.
 * As with AbilitySegmenter, the underlying logic was proven in Python (no PHP
 * runtime available here) and transcribed carefully, not independently executed
 * in PHP - run AbilityGrouperTest before trusting this in production.
 */
final class AbilityGrouper
{
    public function __construct(
        private readonly KeywordIdLookupInterface $keywordLookup,
    ) {
    }

    /**
     * @param list<AbilitySegment> $segments
     * @return list<AbilityGroup>
     */
    public function group(array $segments, bool $isSpell): array
    {
        $groups = [];
        $pendingContent = [];
        $groupIndex = 0;

        foreach ($segments as $segment) {
            if ($this->isRealKeyword($segment)) {
                if (!$isSpell && $pendingContent !== []) {
                    $groups[] = AbilityGroup::content($groupIndex++, $pendingContent);
                    $pendingContent = [];
                }
                $groups[] = AbilityGroup::keyword($groupIndex++, $segment);
                continue;
            }

            // Either genuine Content, or a non-keyword StandaloneReference (e.g.
            // "[Predict].") folding into the surrounding content sequence at its
            // original position.
            $pendingContent[] = $segment;

            if (!$isSpell) {
                $groups[] = AbilityGroup::content($groupIndex++, $pendingContent);
                $pendingContent = [];
            }
        }

        if ($pendingContent !== []) {
            $groups[] = AbilityGroup::content($groupIndex++, $pendingContent);
        }

        return $groups;
    }

    private function isRealKeyword(AbilitySegment $segment): bool
    {
        return match ($segment->kind) {
            AbilitySegmentKind::KeywordWithTrailer => true,
            AbilitySegmentKind::StandaloneReference => $this->keywordLookup->isKnownKeywordId(
                $this->normalizeTerm($segment->term ?? '')
            ),
            AbilitySegmentKind::Content => false,
        };
    }

    /** "Quick-Draw" -> quick_draw ; "Level 3" -> level ; "Assault 2" -> assault */
    private function normalizeTerm(string $term): string
    {
        $base = preg_replace('/\s*\d+\s*$/u', '', $term) ?? $term;
        $base = preg_replace('/[\s\-]+/u', '_', trim($base)) ?? $base;

        return mb_strtolower($base);
    }
}
