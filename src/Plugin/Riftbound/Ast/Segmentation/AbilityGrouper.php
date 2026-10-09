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
 * (they are Channeled, not Played - rule 431 vs rule 349). The corpus has no Rune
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
        $expectingChoiceContinuation = false;

        foreach ($segments as $segment) {
            // "When I become ready, choose one to give me this turn —
            // [Assault 2] / [Deflect 2] / [Ganking]" (Jayce, Hammer in Hand
            // ven-088-166/ven-088a-166) - the bulleted OPTIONS are bare
            // keywords here, not sentences. Without this, each one is flushed
            // as its own top-level KeywordAbilityNode by the branch below,
            // which reads as "this card permanently HAS Assault 2, Deflect 2
            // and Ganking" - schema-valid, silently wrong, and the exact
            // opposite of "choose ONE of them this turn". Scoped strictly to
            // the inside of an already-open choice list, so a keyword
            // paragraph anywhere else is untouched; this replaces the
            // assumption stated below that only a keyword segment ends such
            // a list early.
            if ($expectingChoiceContinuation && $this->isRealKeyword($segment)) {
                $pendingContent[] = $segment;
                continue;
            }

            if ($this->isRealKeyword($segment)) {
                if (!$isSpell && $pendingContent !== []) {
                    $groups[] = AbilityGroup::content($groupIndex++, $pendingContent);
                    $pendingContent = [];
                }
                $groups[] = AbilityGroup::keyword($groupIndex++, $segment);
                $expectingChoiceContinuation = false;
                continue;
            }

            // Either genuine Content, or a non-keyword StandaloneReference (e.g.
            // "[Predict].") folding into the surrounding content sequence at its
            // original position.
            $pendingContent[] = $segment;

            // "Do one of the following based on its domain:" (ogn-200-298) /
            // "Spend my buff: Choose one you've not chosen this turn —"
            // (ogn-164-298) - a line ENDING in ':' or an em-dash introduces
            // a bulleted list of OPTIONS belonging to THIS SAME ability, not
            // a run of independent Permanent paragraphs (rule 359.2.b/803
            // still holds for genuinely separate abilities, just not for
            // this specific shape). Each bulleted <li> now lands on its own
            // AbilitySegment line (see RiftboundCardNormalizer's own <li>
            // fix), so without this check every option would wrongly become
            // its own top-level ability the moment !$isSpell auto-flushes
            // below - found by fixing that normalizer bug and watching a
            // "Choose one" card's 4 options scatter into 4 broken separate
            // abilities instead of the one ChooseOptionEffectNode-shaped
            // ability they actually are. Once triggered, stays true for
            // EVERY remaining segment (not re-evaluated per bullet, which
            // would immediately flip back false the moment a bullet line
            // itself ends in '.') - the bulleted list runs to the natural
            // end of the paragraph in every corpus occurrence, only a
            // keyword segment (handled above) legitimately ends it early.
            if ($expectingChoiceContinuation) {
                continue;
            }
            if ($this->endsWithChoiceIntroducer($segment)) {
                $expectingChoiceContinuation = true;
                continue;
            }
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

    private function endsWithChoiceIntroducer(AbilitySegment $segment): bool
    {
        if ($segment->kind !== AbilitySegmentKind::Content || $segment->text === null) {
            return false;
        }
        $trimmed = rtrim($segment->text);

        return str_ends_with($trimmed, ':') || str_ends_with($trimmed, '—') || str_ends_with($trimmed, '-');
    }

    private function isRealKeyword(AbilitySegment $segment): bool
    {
        return match ($segment->kind) {
            AbilitySegmentKind::KeywordWithTrailer => true,
            AbilitySegmentKind::StandaloneReference => $this->keywordLookup->isKnownKeywordId(
                TermNormalizer::normalize($segment->term ?? ''),
            ),
            AbilitySegmentKind::Content => false,
        };
    }

}
