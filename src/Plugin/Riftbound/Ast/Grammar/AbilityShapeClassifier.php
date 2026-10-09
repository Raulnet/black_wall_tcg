<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;

/**
 * Stage 3a of the CardAst generation pipeline (the first, coarse slice of
 * "GrammarMatcher"): [LexicalToken] + isSpell -> AbilityShape.
 *
 *   - Spell -> always SpellEffect (rule 351.2 / 359.3.d: a Spell's entire rules
 *     text executes top to bottom as one resolution - see AbilityGrouper).
 *   - Starts with "When"/"Whenever", or "At the start of"/"At the end of" ->
 *     Triggered.
 *   - Starts with "If" and contains both "would" and "instead" -> Replacement
 *     (rule pattern repl_instead_event_effect, e.g. Altar of Blood: "If a unit
 *     here would die during combat... instead."). Checked for BEFORE the
 *     generic colon check below, and only 2.5% of non-trigger, non-colon
 *     content groups match it in the corpus - deliberately narrow (requires
 *     BOTH words) to avoid swallowing ordinary "If X, Y" conditionals that
 *     are not replacement effects.
 *   - Contains a ":" token anywhere -> Activated (cost(s) : effect). Safe to
 *     check anywhere rather than only near the start, because Triggered and
 *     Replacement are already ruled out by the time this check runs, and no
 *     other construct in the corpus's non-trigger, non-replacement text uses a
 *     bare colon.
 *   - Otherwise -> Static (the fallback for continuous, non-discrete effects).
 *
 * Validated against all 950 non-spell-merged ContentAbility groups derived from
 * the 952-card corpus: 401 Triggered, 238 Static, 115 Activated, 4 Replacement,
 * plus 192 SpellEffect from Spell cards. As with the earlier stages, the
 * algorithm was proven in Python against the full corpus and transcribed
 * carefully - PHP itself was not available to run in the authoring environment.
 *
 * KNOWN LIMITATION: this stage does not yet distinguish an inline "You may pay
 * [cost] as an additional cost to play me" clause (an optional additional cost
 * on the card itself, e.g. Akshan, Mischievous) from a genuine continuous
 * Static ability - both fall into Static today. That distinction belongs to the
 * next, finer-grained parsing pass once this dispatch is in production use.
 */
final class AbilityShapeClassifier
{
    /**
     * Each match* helper below owns one shape signal and its corpus evidence.
     * ORDER IS SIGNIFICANT and the short-circuiting `??` chain preserves it:
     * several signals overlap (a "when" trigger that also contains would+instead,
     * an "enter ready" clause sitting behind a leading condition), and the
     * earlier, narrower entry is the one meant to win. Static is the documented
     * fallback for continuous, non-discrete effects.
     *
     * @param list<LexicalToken> $tokens tokens of the group's joined content
     *     text (Content segments' text plus any folded-in non-keyword
     *     StandaloneReference terms, in original order - see AbilityGrouper)
     */
    public function classify(array $tokens, bool $isSpell): AbilityShape
    {
        if ($isSpell) {
            return AbilityShape::SpellEffect;
        }

        $nonPunctuation = array_values(array_filter(
            $tokens,
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));

        if ($nonPunctuation === []) {
            return AbilityShape::Static;
        }

        return $this->matchOnceEachTurnPrefix($nonPunctuation)
            ?? $this->matchSkipReplacement($nonPunctuation)
            ?? $this->matchWouldInsteadReplacement($tokens, $nonPunctuation)
            ?? $this->matchWouldRevealFromDeckReplacement($nonPunctuation)
            ?? $this->matchWhenTrigger($nonPunctuation)
            ?? $this->matchWhileThenWhenTrigger($tokens, $nonPunctuation)
            ?? $this->matchAsRevealedTrigger($nonPunctuation)
            ?? $this->matchAsPlayedTrigger($nonPunctuation)
            ?? $this->matchPhaseTrigger($nonPunctuation)
            ?? $this->matchOrdinalTimeTrigger($nonPunctuation)
            ?? $this->matchEntersStateReplacement($tokens)
            ?? $this->matchConditionedEntersStateReplacement($tokens, $nonPunctuation)
            ?? $this->matchActivatedOrGrantedAbility($tokens)
            ?? AbilityShape::Static;
    }

    // "Once each turn, if you would play a token unit while I'm at a
    // battlefield, you may play that token and an additional copy of it
    // instead." (Zilean, Time Mage - unl-086-219, the only corpus card
    // with this shape) - a frequency-limiting "Once each turn," clause
    // leads the sentence INSTEAD OF "If"/"When", so $first is a bare
    // Word token here, not the Condition-typed token the would+instead
    // check just below keys off. Strips exactly that leading clause
    // (three literal words, comma-terminated - not a general "leading
    // adverbial clause" skip) before re-checking the SAME would+instead
    // signal on what remains, rather than widening the check below to
    // accept any leading token type (which would risk misclassifying
    // an ordinary Static ability that merely happens to contain
    // "would"/"instead" elsewhere in its body).
    /**
     * @param list<LexicalToken> $nonPunctuation the group's tokens with punctuation stripped
     */
    private function matchOnceEachTurnPrefix(array $nonPunctuation): ?AbilityShape
    {
        $afterOnceEachTurn = null;
        if (count($nonPunctuation) > 3
            && mb_strtolower($nonPunctuation[0]->canonical ?? $nonPunctuation[0]->raw) === 'once'
            && mb_strtolower($nonPunctuation[1]->canonical ?? $nonPunctuation[1]->raw) === 'each'
            && mb_strtolower($nonPunctuation[2]->canonical ?? $nonPunctuation[2]->raw) === 'turn'
        ) {
            $afterOnceEachTurn = array_slice($nonPunctuation, 3);
        }
        if ($afterOnceEachTurn !== null && $afterOnceEachTurn !== []
            && $afterOnceEachTurn[0]->type === LexicalTokenType::Condition
            && in_array($afterOnceEachTurn[0]->canonical, ['if', 'when'], true)
            && $this->containsWord($afterOnceEachTurn, 'would')
            && $this->containsWord($afterOnceEachTurn, 'instead')
        ) {
            return AbilityShape::Replacement;
        }

        // "Once each turn, when an enemy unit dies while I'm at a
        // battlefield, play a Gold gear token exhausted." (Pyke, Returned
        // unl-145-219/unl-145a-219, the only corpus card with this shape) -
        // a frequency-limited TRIGGERED ability (rule 383.1), NOT a
        // Replacement: the "Once each turn," prefix leads a plain "when"
        // trigger with no would/instead modal. Keyed on 'when' specifically
        // (a bare "Once each turn, if..." with no would/instead is an
        // intervening-condition shape not evidenced in the corpus, left to
        // Static). buildTriggeredAbility strips the "Once each turn," clause
        // and turns it into a UseRestrictionNode (frequency once_per_turn).
        if ($afterOnceEachTurn !== null && $afterOnceEachTurn !== []
            && $afterOnceEachTurn[0]->type === LexicalTokenType::Condition
            && $afterOnceEachTurn[0]->canonical === 'when'
        ) {
            return AbilityShape::Triggered;
        }

        return null;
    }

    // "Skip your Draw Phase." (Endless Riches, ven-022-166, the only
    // corpus card with this shape) - rule 444.4 states outright that
    // Skip IS a Replacement Effect, and rule 444.1.a uses THIS EXACT
    // sentence as its own worked example ("This is a replacement effect
    // that replaces a player's Draw Phase with nothing"). Without this
    // entry the sentence falls through to the Static fallback, where the
    // subject grammar has nothing to bind "Skip" to. Keyed on the ACTION
    // token 'skip' in leading position only - "skip" never appears
    // mid-sentence anywhere in the corpus, and a leading imperative is
    // the format rule 444.1.b prescribes ("Skip [event or procedure of
    // the turn]").
    /**
     * @param list<LexicalToken> $nonPunctuation the group's tokens with punctuation stripped
     */
    private function matchSkipReplacement(array $nonPunctuation): ?AbilityShape
    {
        $first = $nonPunctuation[0];

        if ($first->type === LexicalTokenType::Action && $first->canonical === 'skip') {
            return AbilityShape::Replacement;
        }

        return null;
    }

    // Checked BEFORE the plain 'when'->Triggered routing below: 'when'
    // accepted alongside 'if' for The Boss (ogn-269-298/ogn-310-298/
    // ogn-310-star-298: "When a buffed unit you control would die, ...
    // instead.") - the modal "would ... instead" is the replacement
    // signal (rule 370), the opening conjunction varies. Verified
    // against the whole corpus: no Triggered ability starts with "When"
    // AND contains would+instead in the same paragraph (an embedded
    // "the next time X would ... instead" inside a "When you play me,"
    // trigger would break this - revisit if one appears).
    /**
     * @param list<LexicalToken> $tokens the group's tokens, punctuation INCLUDED
     * @param list<LexicalToken> $nonPunctuation the group's tokens with punctuation stripped
     */
    private function matchWouldInsteadReplacement(array $tokens, array $nonPunctuation): ?AbilityShape
    {
        $first = $nonPunctuation[0];

        if ($first->type === LexicalTokenType::Condition && in_array($first->canonical, ['if', 'when'], true)
            && $this->containsWord($tokens, 'would')
            && $this->containsWord($tokens, 'instead')
        ) {
            return AbilityShape::Replacement;
        }

        return null;
    }

    // "If you would reveal cards from a deck, look at the top card
    // first. You may recycle it. Then reveal those cards." (Void
    // Hatchling, sfd-018-221, the only corpus card with this shape) - a
    // THIRD "would" replacement sub-pattern with no "instead" at all:
    // the watched action (revealing from a deck) still happens at the
    // end, just preceded by an inserted Predict-like step, rather than
    // being swapped out for something else entirely. Checked as an exact
    // literal match (not generalized to "if...would..." without
    // "instead", which would be far too easy to confuse with an
    // ordinary conditional "If X, Y" sentence) - see
    // ReplacementAbilityParser::tryParseWouldRevealFromDeck().
    /**
     * @param list<LexicalToken> $nonPunctuation the group's tokens with punctuation stripped
     */
    private function matchWouldRevealFromDeckReplacement(array $nonPunctuation): ?AbilityShape
    {
        if ($nonPunctuation[0]->type === LexicalTokenType::Condition && $nonPunctuation[0]->canonical === 'if'
            && array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), array_slice($nonPunctuation, 1, 7))
                === ['you', 'would', 'reveal', 'card', 'from', 'a', 'main deck']
        ) {
            return AbilityShape::Replacement;
        }

        return null;
    }

    /**
     * @param list<LexicalToken> $nonPunctuation the group's tokens with punctuation stripped
     */
    private function matchWhenTrigger(array $nonPunctuation): ?AbilityShape
    {
        $first = $nonPunctuation[0];

        if ($first->type === LexicalTokenType::Condition && $first->canonical === 'when') {
            return AbilityShape::Triggered;
        }

        return null;
    }

    // "WHILE YOU CONTROL THIS BATTLEFIELD, when you play a spell, if you
    // spent [E]4 or more, [Predict]." (Forgotten Library, unl-211-219,
    // the only corpus card with this shape) - the SAME "leading marker
    // clause in front of a 'when' trigger" idea as "Once each turn,"
    // above, just with a genuine conditional clause instead of a fixed
    // 3-word frequency marker - checked generically (any leading "While"
    // clause immediately followed by a "when" trigger after its own
    // comma) rather than a literal word match, since the condition's own
    // content varies. AstAssembler::buildTriggeredAbility strips this
    // same clause and carries it forward as TriggeredAbilityNode
    // .condition.
    /**
     * @param list<LexicalToken> $tokens the group's tokens, punctuation INCLUDED
     * @param list<LexicalToken> $nonPunctuation the group's tokens with punctuation stripped
     */
    private function matchWhileThenWhenTrigger(array $tokens, array $nonPunctuation): ?AbilityShape
    {
        $first = $nonPunctuation[0];

        if (mb_strtolower($first->canonical ?? $first->raw) === 'while') {
            $firstCommaIdx = null;
            foreach ($tokens as $ti => $t) {
                if ($t->type === LexicalTokenType::Punctuation && $t->raw === ',') {
                    $firstCommaIdx = $ti;
                    break;
                }
            }
            if ($firstCommaIdx !== null) {
                $afterComma = array_values(array_filter(
                    array_slice($tokens, $firstCommaIdx + 1),
                    static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
                ));
                if ($afterComma !== [] && $afterComma[0]->type === LexicalTokenType::Condition && $afterComma[0]->canonical === 'when') {
                    return AbilityShape::Triggered;
                }
            }
        }

        return null;
    }

    // "As I'm revealed from your deck, [Add] Energy2." (Undertitan,
    // sfd-175-221, the only corpus card with this exact shape) - rule
    // 425.1.a.1: "Other cards, including the card being revealed, can
    // reference the act of being Revealed" - a genuine discrete
    // TRIGGERED event (this card being Revealed by some OTHER effect,
    // e.g. Predict, while sitting in the Main Deck), not a continuous
    // Conditional Passive Ability despite the "As X," phrasing every
    // other "As"/"While" leading clause in the corpus signals for
    // Static (rule 364.3.a). Checked as an exact literal match, not
    // generalized to "As X is Y" more broadly - too easy to confuse
    // with an ordinary Static conditional otherwise.
    /**
     * @param list<LexicalToken> $nonPunctuation the group's tokens with punctuation stripped
     */
    private function matchAsRevealedTrigger(array $nonPunctuation): ?AbilityShape
    {
        $first = $nonPunctuation[0];

        if ($first->type === LexicalTokenType::Condition && $first->canonical === 'as'
            && array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), array_slice($nonPunctuation, 1, 5))
                === ["i'm", 'reveal', 'from', 'your', 'main deck']
        ) {
            return AbilityShape::Triggered;
        }

        return null;
    }

    // "As you play this, name a tag." (The List, unl-138-219, the only
    // corpus card with this shape) - a one-time discrete action taken
    // AT PLAY ("name a tag"), not a continuous Conditional Passive
    // Ability, despite the "As X," phrasing every other "As"/"While"
    // leading clause in the corpus signals for Static - same
    // discriminant as Undertitan just above (a genuine one-shot event
    // hiding behind "As" instead of "When").
    /**
     * @param list<LexicalToken> $nonPunctuation the group's tokens with punctuation stripped
     */
    private function matchAsPlayedTrigger(array $nonPunctuation): ?AbilityShape
    {
        $first = $nonPunctuation[0];

        if ($first->type === LexicalTokenType::Condition && $first->canonical === 'as'
            && array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), array_slice($nonPunctuation, 1, 3))
                === ['you', 'play', 'this']
        ) {
            return AbilityShape::Triggered;
        }

        return null;
    }

    /**
     * @param list<LexicalToken> $nonPunctuation the group's tokens with punctuation stripped
     */
    private function matchPhaseTrigger(array $nonPunctuation): ?AbilityShape
    {
        $first = $nonPunctuation[0];

        if ($first->type === LexicalTokenType::Duration
            && in_array($first->canonical, ['at the start of', 'at the end of'], true)
        ) {
            return AbilityShape::Triggered;
        }

        return null;
    }

    // "The first/second/third time <subject> <verb> each turn, <effect>" -
    // a THIRD trigger-clause grammar (see FirstTimeTriggerParser's
    // docblock). Checks the literal words rather than a token TYPE since
    // "first"/"second"/"third"/"time" are all plain unmatched WORD tokens
    // (no dedicated ordinal token type exists), and this shape must not
    // be confused with an ordinary "The X..." Static sentence.
    /**
     * @param list<LexicalToken> $nonPunctuation the group's tokens with punctuation stripped
     */
    private function matchOrdinalTimeTrigger(array $nonPunctuation): ?AbilityShape
    {
        if ($nonPunctuation[0]->type === LexicalTokenType::Determiner
            && mb_strtolower($nonPunctuation[0]->raw) === 'the'
            && isset($nonPunctuation[1], $nonPunctuation[2])
            && in_array(mb_strtolower($nonPunctuation[1]->raw), ['first', 'second', 'third', 'fourth', 'fifth'], true)
            && mb_strtolower($nonPunctuation[2]->raw) === 'time'
        ) {
            return AbilityShape::Triggered;
        }

        return null;
    }

    // "<subject> enter(s) ready/exhausted[, if...]" - rule pattern
    // repl_as_it_enters (26+ corpus cards for the self case, plus Magma
    // Wurm/Bushwhack/Confront: "Other friendly units enter ready.",
    // "Units you play this turn enter ready." - a continuously-active
    // replacement for ANY qualifying object's entry, not just this
    // card's own). Distinguished from the "if...would...instead" case
    // above by a completely different opening shape (subject + enter(s)),
    // checked separately rather than folded into one regex-like
    // condition. Scans for the EVENT:entered_board token immediately
    // followed by ready/exhaust ANYWHERE in the subject-leading portion,
    // rather than requiring it at a fixed position right after the first
    // word - the subject before it can be arbitrarily long ("Other
    // friendly units", "Units you play this turn"), unlike the bare "I"/
    // "This" case this check started with.
    /**
     * @param list<LexicalToken> $tokens the group's tokens, punctuation INCLUDED
     */
    private function matchEntersStateReplacement(array $tokens): ?AbilityShape
    {
        foreach ($tokens as $i => $token) {
            if ($token->type === LexicalTokenType::Punctuation) {
                break;
            }
            // "I have +1 Might AND ENTER READY." (Scorchclaw, unl-016-219's
            // Level 3 trailer) / "I cost [E]2 less AND ENTER READY." (Monch,
            // unl-035-219) - a COMPOUND predicate where "enter ready" is the
            // SECOND half of an unrelated "X and Y" list, not this
            // sentence's own subject-verb structure at all (the real verb
            // is "have"/"cost", a Static grant). Without this break, the
            // scan found "enter"+"ready" ANYWHERE downstream and
            // misclassified both as Replacement, sending them into
            // ReplacementAbilityParser where the "I" subject's next word
            // ("have"/"cost", not "entered_board") always fails to match -
            // an honest bail-out, but for the wrong reason (wrong shape
            // entirely, not an unhandled Replacement sub-pattern). "and" as
            // a boundary is safe: checked against the whole corpus, no
            // card uses "and" to join a MULTI-WORD SUBJECT before "enter
            // ready" (e.g. "Units and gear enter ready" is not evidenced) -
            // both corpus occurrences of "and" anywhere before "enter
            // ready" are this exact compound-predicate shape.
            if ($token->type === LexicalTokenType::Connector && mb_strtolower($token->raw) === 'and') {
                break;
            }
            if ($token->type === LexicalTokenType::Event
                && $token->canonical === 'entered_board'
                && isset($tokens[$i + 1])
                && $tokens[$i + 1]->type === LexicalTokenType::Action
                && in_array($tokens[$i + 1]->canonical, ['ready', 'exhaust'], true)
            ) {
                return AbilityShape::Replacement;
            }
        }

        return null;
    }

    // "If an opponent controls a battlefield, I enter ready." (Vayne,
    // Hunter, Leona Zealot, 6 corpus cards) - the SAME "SUBJECT enter(s)
    // ready/exhausted" shape, just preceded by a leading While/As/If
    // condition clause (its own comma ends the scan above before ever
    // reaching "I enter ready"). Retried starting right after that
    // clause's comma, only when the first scan (from token 0) found
    // nothing - a leading-condition-free "Other units enter ready, if
    // <trailing condition>" is already handled by the first scan and
    // must not be re-scanned here (that would just find the SAME match
    // twice, harmlessly, but is wasted work).
    /**
     * @param list<LexicalToken> $tokens the group's tokens, punctuation INCLUDED
     * @param list<LexicalToken> $nonPunctuation the group's tokens with punctuation stripped
     */
    private function matchConditionedEntersStateReplacement(array $tokens, array $nonPunctuation): ?AbilityShape
    {
        $first = $nonPunctuation[0];

        if (in_array($first->canonical ?? mb_strtolower($first->raw), ['while', 'as', 'if'], true)) {
            $afterCommaIndex = null;
            foreach ($tokens as $i => $token) {
                if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                    $afterCommaIndex = $i + 1;
                    break;
                }
            }
            if ($afterCommaIndex !== null) {
                for ($i = $afterCommaIndex; $i < count($tokens); $i++) {
                    if ($tokens[$i]->type === LexicalTokenType::Punctuation) {
                        break;
                    }
                    // "If an opponent controls a stunned unit, I cost [E]2
                    // less AND ENTER READY." (Monch, unl-035-219) - same
                    // compound-predicate boundary as the first scan above
                    // ("and" as a Connector always precedes an unrelated
                    // second grant in every corpus occurrence, never a
                    // multi-word SUBJECT before "enter ready").
                    if ($tokens[$i]->type === LexicalTokenType::Connector && mb_strtolower($tokens[$i]->raw) === 'and') {
                        break;
                    }
                    if ($tokens[$i]->type === LexicalTokenType::Event
                        && $tokens[$i]->canonical === 'entered_board'
                        && isset($tokens[$i + 1])
                        && $tokens[$i + 1]->type === LexicalTokenType::Action
                        && in_array($tokens[$i + 1]->canonical, ['ready', 'exhaust'], true)
                    ) {
                        return AbilityShape::Replacement;
                    }
                }
            }
        }

        return null;
    }

    /**
     * @param list<LexicalToken> $tokens the group's tokens, punctuation INCLUDED
     */
    private function matchActivatedOrGrantedAbility(array $tokens): ?AbilityShape
    {
        foreach ($tokens as $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ':') {
                return AbilityShape::Activated;
            }
            // "Units here have "[Exhaust]: Gain 1 XP."" - a whole quoted
            // Activated ability being GRANTED, not the group's own cost:effect
            // structure. A real Activated ability never has "have"/"has"
            // BEFORE its cost's colon - only StaticAbilityParser's "SUBJECT
            // have X" shape does, where X sometimes turns out to be a colon-
            // containing granted ability rather than a stat/keyword. The loop
            // returns on the FIRST colon encountered (above), so reaching this
            // check at all already means no colon has been seen yet - "have"
            // appearing in a real Activated ability's EFFECT (after its own
            // colon) is never reached here.
            if ($token->type === LexicalTokenType::Modifier && $token->canonical === 'have') {
                return AbilityShape::Static;
            }
        }

        return null;
    }

    /**
     * @param list<LexicalToken> $tokens
     */
    private function containsWord(array $tokens, string $word): bool
    {
        foreach ($tokens as $token) {
            if ($token->type === LexicalTokenType::Word && mb_strtolower($token->raw) === $word) {
                return true;
            }
        }

        return false;
    }
}
