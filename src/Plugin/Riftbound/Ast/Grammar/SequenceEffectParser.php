<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;

/**
 * Stage 3f of the CardAst generation pipeline: splits a full effect clause
 * (already isolated by TriggerClauseParser/CostClauseParser/AbilityShapeClassifier
 * - a Triggered ability's post-comma remainder, an Activated ability's
 * post-colon remainder, or a Spell's whole text) into sentences and combines
 * them into a SequenceEffectNode (or returns the single step directly when
 * there is only one).
 *
 * Handles, per sentence, in order:
 *
 *   1. A leading "Then" is a sequence connector, not part of the sentence's own
 *      content - stripped before classifying what follows (GrammarDefinition's
 *      res_then pattern, spread across a period instead of a comma).
 *   2. "Choose <target>." -> ChooseEffectNode, and the target gets a fresh
 *      bindingId that later sentences' pronouns resolve against.
 *   3. "[You may] <cost-shaped clause>." immediately followed by a sentence
 *      starting "If you do, <effect>" -> merged into ONE CostGatedEffectNode
 *      spanning both sentences (rule pattern res_if_you_do; e.g. Adaptatron:
 *      "you may kill a gear. If you do, buff me."). Consumes both sentences.
 *   4. Anything else -> delegated to EffectWrapperParser (which itself may
 *      produce a plain action, an OptionalEffectNode, or a single-sentence
 *      CostGatedEffectNode).
 *
 * Validated against all 188 multi-sentence effect clauses in the 952-card
 * corpus: of 411 individual sentences, 291 (71%) classify into one of the
 * handled shapes above (action 133, optional/cost-gate-start 82, choose 52,
 * if_you_do 24). A 5th case, pronoun-led sentences ("It deals damage...",
 * "They reveal their hand...", "Its controller may...") is now ALSO handled,
 * via EffectSubjectParser resolving the pronoun to a ReferenceNode before
 * delegating the rest of the sentence to EffectWrapperParser/
 * PermissionModifierParser as appropriate - see parseWithPossiblePronounSubject.
 * Correcting an earlier overestimate: a direct count found only ~36-50 corpus
 * sentences are genuinely pronoun-LED (canon[0] is the pronoun) - most of the
 * 309 "unrecognized leaf effect" cases seen in full-corpus validation come
 * from OTHER causes below, not this one.
 *
 * Still NOT attempted (each its own separate, well-scoped gap):
 *
 *   - Embedded "if <condition>, <effect>" / "otherwise, <effect>" within an
 *     effect sentence (not the ability-level trigger condition, which IS
 *     handled) - needs an in-effect ConditionNode parser.
 *   - "for each <target>, <effect>" - ForEachEffectNode, not attempted.
 *   - "give ..." (16 sentences) - ModifierEffectNode, flagged since
 *     ActionEffectParser was first built, still not attempted at the leaf
 *     level within a Sequence (only handled directly inside EffectWrapperParser
 *     when "give" is the sentence's own first word, which it usually is).
 *   - A "to X then Y" continuation after a cost-gate within ONE sentence
 *     (e.g. Altar of Memories: "exhaust me to draw 1, then put a card...") -
 *     the "then" here is mid-sentence, not a new sentence, so stripLeadingThen
 *     does not catch it.
 *
 * As with every prior stage, PHP was not available to execute in the authoring
 * environment; the algorithm was validated in Python against the full corpus
 * and transcribed carefully.
 */
final class SequenceEffectParser
{
    private int $nextBindingId = 1;

    public function __construct(
        private readonly EffectWrapperParser $wrapperParser,
        private readonly CostClauseParser $costParser,
        private readonly EffectSubjectParser $subjectParser,
        private readonly PermissionModifierParser $permissionParser,
        private readonly InEffectConditionParser $conditionParser,
        private readonly TargetPhraseParser $targetParser,
    ) {
    }

    /**
     * @param list<LexicalToken> $tokens the full effect clause's tokens
     * @return array a single EffectNode-shaped array, or a SequenceEffectNode
     *     wrapping several
     */
    public function parse(array $tokens): array
    {
        $sentences = $this->splitIntoSentences($tokens);

        $special = $this->tryParseChoiceAndForEach($sentences);
        if ($special !== null) {
            return $special;
        }

        $steps = [];
        $i = 0;
        $count = count($sentences);

        while ($i < $count) {
            $sentence = $this->stripLeadingThen($sentences[$i]);
            $sentence = $this->stripStartingWithNextPlayer($sentence);
            $sentence = $this->stripNextTimeIt($sentence);
            $sentence = $this->stripAsAdditionalCostToPlay($sentence);

            if ($this->isChoose($sentence)) {
                $bindingId = 'binding_' . $this->nextBindingId++;
                $targetWords = $this->canonicalWords(array_slice($sentence, 1));
                $targetParser = new TargetPhraseParser();
                $match = $targetParser->parse($targetWords);
                $target = $match['target'] ?? ['bindingId' => null, 'determiner' => 'a', 'quantity' => null, 'filter' => (object) [], 'zone' => null];
                $target['bindingId'] = $bindingId;
                $steps[] = ['kind' => 'choose', 'target' => $target];
                $i++;
                continue;
            }

            if ($i + 1 < $count && $this->looksLikeCostGateStart($sentence)) {
                $next = $this->stripLeadingThen($sentences[$i + 1]);
                if ($this->isIfYouDo($next)) {
                    $costWords = $this->stripLeadingYouMay($sentence);
                    $costResult = $this->costParser->parseSegment($costWords);
                    if ($costResult !== [] && $costResult[0]['kind'] !== 'unresolved') {
                        $thenTokens = $this->afterIfYouDo($next);
                        $thenEffect = $this->wrapperParser->parse($thenTokens);
                        $step = ['kind' => 'cost_gated', 'cost' => $costResult[0], 'then' => $thenEffect];
                        $consumed = 2;
                        // "you may exhaust a friendly unit. If you do, draw
                        // 2. OTHERWISE, draw 1." (Meditation, the only
                        // corpus card combining an "otherwise" with this
                        // cost_gated shape) - the SAME "otherwise" the plain
                        // conditional case elsewhere already handles, just
                        // as a 3rd sentence here.
                        if ($i + 2 < $count && $this->isOtherwise($this->stripLeadingThen($sentences[$i + 2]))) {
                            $step['else'] = $this->parseWithPossiblePronounSubject($this->afterOtherwise($this->stripLeadingThen($sentences[$i + 2])));
                            $consumed = 3;
                        }
                        $steps[] = $step;
                        $i += $consumed;
                        continue;
                    }
                }
            }

            if ($this->isEmbeddedIf($sentence)) {
                [$conditionTokens, $thenTokens] = $this->splitAtFirstComma($sentence);
                $condition = $this->conditionParser->parse(array_slice($conditionTokens, 1));
                $thenEffect = $this->parseWithPossiblePronounSubject($thenTokens);
                $elseEffect = null;

                if ($i + 1 < $count && $this->isOtherwise($this->stripLeadingThen($sentences[$i + 1]))) {
                    $otherwiseSentence = $this->stripLeadingThen($sentences[$i + 1]);
                    $elseEffect = $this->parseWithPossiblePronounSubject($this->afterOtherwise($otherwiseSentence));
                    $i++;
                }

                $steps[] = ['kind' => 'conditional', 'condition' => $condition, 'then' => $thenEffect, 'else' => $elseEffect];
                $i++;
                continue;
            }

            if ($this->isLeadingForEach($sentence)) {
                [$eachClauseTokens, $thenTokens] = $this->splitAtFirstComma($sentence);
                $eachWords = array_values(array_filter(
                    array_slice($eachClauseTokens, 2), // skip "for", "each"
                    static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
                ));
                $eachCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $eachWords);
                $eachMatch = $this->targetParser->parse($eachCanon);

                if ($eachMatch !== null) {
                    $eachTarget = $eachMatch['target'];
                    $eachTarget['bindingId'] ??= 'each_item';
                    $thenEffect = $this->parseWithPossiblePronounSubject($thenTokens);
                    $steps[] = ['kind' => 'for_each', 'each' => $eachTarget, 'effect' => $thenEffect];
                    $i++;
                    continue;
                }
                // Fall through to the generic handler (surfaces as
                // "unrecognized leaf effect") if "for each <X>" itself did not
                // resolve - e.g. "for each unit THIS KILLS" (a relative-clause
                // qualifier) or "for each TIME this spell has dealt damage"
                // (an event count, not an object count) - not guessed at.
            }

            $steps[] = $this->parseWithPossiblePronounSubject($sentence);
            $i++;
        }

        if (count($steps) === 1) {
            return $steps[0];
        }

        return ['kind' => 'sequence', 'steps' => $steps];
    }

    /**
     * @param list<LexicalToken> $sentence
     */
    private function parseWithPossiblePronounSubject(array $sentence): array
    {
        $subjectMatch = $this->subjectParser->parse($sentence);
        if ($subjectMatch === null) {
            return $this->wrapperParser->parse($sentence);
        }

        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $rest = array_slice($words, $subjectMatch['consumed']);

        // "They can't move it this turn" - the permission family with a
        // pronoun subject instead of an object-filter subject. Reuses
        // PermissionModifierParser with the subject wrapped as a
        // TargetNode carrying the resolved reference (same trick
        // TargetPhraseParser's own pronoun handling already uses).
        $wrappedSubjectTarget = [
            'bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null,
            'reference' => $subjectMatch['reference'],
        ];

        // "opponents can't play cards THIS TURN." (Brynhir Thundersong) - a
        // TEMPORARY permission restriction, unlike a Static ability's
        // permanent one (PermissionModifierParser's usual caller). Stripped
        // before the phrase-table match (which has no notion of a trailing
        // duration word) and reapplied to the result afterward.
        $turnDuration = $rest !== [] && end($rest)->type === LexicalTokenType::Duration && end($rest)->canonical === 'this turn';
        $permissionInput = $turnDuration ? array_slice($rest, 0, -1) : $rest;
        $permission = $this->permissionParser->parse($permissionInput, $wrappedSubjectTarget);
        if ($permission !== null) {
            if ($turnDuration) {
                $permission['duration'] = ['kind' => 'this_turn', 'condition' => null];
            }

            return $permission;
        }

        $effect = $this->wrapperParser->parse($rest);
        if (($effect['kind'] ?? null) === 'action') {
            $effect['source'] = $subjectMatch['reference'];
        } elseif (($effect['kind'] ?? null) === 'modifier') {
            // "It becomes a copy of X" - the stripped pronoun subject ("It")
            // IS the thing being modified. Reaching this branch already means
            // a pronoun subject WAS stripped to get here, so overwriting
            // target.reference unconditionally (rather than checking for a
            // marker) is always correct in this call context.
            $effect['target']['reference'] = $subjectMatch['reference'];
        }
        // Wrapped shapes (optional/cost_gated) are returned as-is, without a
        // source attached to their inner effect - a known, narrower gap than
        // dropping the sentence entirely (see class docblock).

        return $effect;
    }

    /**
     * @param list<LexicalToken> $tokens
     * @return list<list<LexicalToken>>
     */
    private function splitIntoSentences(array $tokens): array
    {
        $sentences = [];
        $current = [];
        foreach ($tokens as $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === '.') {
                if ($current !== []) {
                    $sentences[] = $current;
                }
                $current = [];
                continue;
            }
            $current[] = $token;
        }
        if ($current !== []) {
            $sentences[] = $current;
        }

        return $sentences;
    }

    /**
     * @param list<LexicalToken> $sentence
     * @return list<LexicalToken>
     */
    private function stripLeadingThen(array $sentence): array
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($words !== [] && mb_strtolower($words[0]->canonical ?? $words[0]->raw) === 'then') {
            return array_slice($sentence, array_search($words[0], $sentence, true) + 1);
        }

        return $sentence;
    }

    /**
     * "Starting with the next player, each [other] player <verb>..." (King's
     * Edict, Promising Future, Whirlwind) - a genuine turn-order-iteration
     * concept this schema has no representation for (which player resolves
     * first, in what sequence). Rather than block the WHOLE sentence, strips
     * this leading marker so the "each player" subject and its effect -
     * already-built machinery - still resolve; the ordering nuance is
     * silently lost here (a real, documented simplification, not a silent
     * wrong answer about WHO acts, just about the ORDER they act in).
     *
     * @param list<LexicalToken> $sentence
     * @return list<LexicalToken>
     */
    private function stripStartingWithNextPlayer(array $sentence): array
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (array_slice($canon, 0, 5) === ['starting', 'with', 'the', 'next', 'player']) {
            foreach ($sentence as $i => $token) {
                if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                    return array_slice($sentence, $i + 1);
                }
            }
        }

        return $sentence;
    }

    /**
     * "The next time it dies this turn, you may pay X to recall it exhausted
     * instead." (Unlicensed Armory, Noxian Guillotine - the LATTER is the
     * CoreRules' own canonical example of a Delayed Triggered Ability, rule
     * 391) - "it" refers to an ALREADY-CHOSEN object (via a preceding
     * "Choose a unit." sentence), unlike DelayedEffectNode (built for "the
     * next OBJECT MATCHING A FILTER", not a next EVENT on an already-bound
     * object). Stripped as a leading marker so the remainder - already fully
     * resolvable via the existing cost-gated/replacement machinery - gets a
     * chance; the "next time"/"this turn" window nuance is silently lost
     * here, the same documented simplification already applied to "Starting
     * with the next player,".
     *
     * @param list<LexicalToken> $sentence
     * @return list<LexicalToken>
     */
    /**
     * "As an additional cost to play this, you may exhaust a friendly unit."
     * (Meditation) - the SAME leading marker PlayCostAbilityParser already
     * strips at the TOP-LEVEL Static-shape dispatch, but this sentence is
     * reached as one step in a SPELL's effect SEQUENCE instead (spells
     * don't go through that dispatch the same way) - never stripped there
     * before. The cost itself ("you may exhaust...") is left for the
     * normal optional-action/cost-gate machinery to resolve, same as the
     * other leading-marker strips in this class.
     *
     * @param list<LexicalToken> $sentence
     * @return list<LexicalToken>
     */
    /**
     * "Each other player chooses Cards or Runes. For each player that
     * chooses Cards, you and that player each draw 1. For each player that
     * chooses Runes, you and that player each channel 1 rune exhausted."
     * (Party Favors, the only corpus card with this shape) - deliberately
     * narrow/bespoke rather than a general N-option choice-and-branch
     * parser, since nothing else in the corpus needs one.
     *
     * @param list<list<LexicalToken>> $sentences
     */
    private function tryParseChoiceAndForEach(array $sentences): ?array
    {
        if ($sentences === []) {
            return null;
        }
        $words0 = array_values(array_filter($sentences[0], static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon0 = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words0);
        if (array_slice($canon0, 0, 4) !== ['each', 'other', 'player', 'choose']) {
            return null;
        }
        $options = [];
        $i = 4;
        while ($i < count($canon0)) {
            if (in_array($canon0[$i], ['card', 'rune', 'xp'], true)) {
                $options[] = $canon0[$i];
                $i++;
                if (($canon0[$i] ?? null) === 'or') {
                    $i++;
                    continue;
                }
            }
            break;
        }
        if (count($options) < 2) {
            return null;
        }
        $bindingId = 'party_favors_choice';
        $steps = [['kind' => 'choose_option', 'chooser' => ['role' => 'all_opponents'], 'options' => $options, 'bindingId' => $bindingId]];

        $sentenceCount = count($sentences);
        for ($si = 1; $si < $sentenceCount; $si++) {
            $wordsI = array_values(array_filter($sentences[$si], static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
            $canonI = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $wordsI);
            if (array_slice($canonI, 0, 4) !== ['for', 'each', 'player', 'that'] || ($canonI[4] ?? null) !== 'choose') {
                return null;
            }
            $option = $canonI[5] ?? null;
            if ($option === null || !in_array($option, $options, true)) {
                return null;
            }
            $commaIndex = null;
            foreach ($sentences[$si] as $ti => $token) {
                if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                    $commaIndex = $ti;
                    break;
                }
            }
            if ($commaIndex === null) {
                return null;
            }
            $restSentence = array_slice($sentences[$si], $commaIndex + 1);
            $effect = $this->parseChosenPlayerCompoundAction($restSentence, $bindingId);
            if ($effect === null) {
                return null;
            }
            $steps[] = ['kind' => 'for_each_choice', 'choiceBindingId' => $bindingId, 'matchingOption' => $option, 'effect' => $effect];
        }

        return ['kind' => 'sequence', 'steps' => $steps];
    }

    /**
     * "you and that player each draw 1." / "...each channel 1 rune
     * exhausted." (Party Favors) - a compound subject (controller PLUS the
     * iterated chosen_player), represented as two separate action steps
     * rather than inventing a compound-reference concept for a single
     * corpus occurrence.
     *
     * @param list<LexicalToken> $sentence
     */
    private function parseChosenPlayerCompoundAction(array $sentence, string $choiceBindingId): ?array
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (array_slice($canon, 0, 5) !== ['you', 'and', 'that', 'player', 'each']) {
            return null;
        }
        $action = $this->wrapperParser->parse(array_slice($sentence, 5));
        if (($action['kind'] ?? null) !== 'action') {
            return null;
        }
        $controllerAction = $action;
        $controllerAction['source'] = ['role' => 'controller'];
        $chosenAction = $action;
        $chosenAction['source'] = ['role' => 'chosen_player', 'targetBindingId' => $choiceBindingId];

        return ['kind' => 'sequence', 'steps' => [$controllerAction, $chosenAction]];
    }

    private function stripAsAdditionalCostToPlay(array $sentence): array
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        $prefix = ['as', 'a', 'additional', 'cost', 'to', 'play'];
        if ((array_slice($canon, 0, 6) === $prefix) && in_array($canon[6] ?? null, ['me', 'this'], true)) {
            foreach ($sentence as $i => $token) {
                if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                    return array_slice($sentence, $i + 1);
                }
            }
        }

        return $sentence;
    }

    private function stripNextTimeIt(array $sentence): array
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (array_slice($canon, 0, 3) === ['the', 'next', 'time'] && in_array($canon[3] ?? null, ['it', 'this'], true)) {
            foreach ($sentence as $i => $token) {
                if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                    return array_slice($sentence, $i + 1);
                }
            }
        }

        return $sentence;
    }

    /**
     * @param list<LexicalToken> $sentence
     */
    private function isChoose(array $sentence): bool
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));

        // Lexicon canonicalizes both "choose" and "chosen" to "chosen".
        return $words !== [] && mb_strtolower($words[0]->canonical ?? $words[0]->raw) === 'chosen';
    }

    /**
     * @param list<LexicalToken> $sentence
     */
    private function looksLikeCostGateStart(array $sentence): bool
    {
        $words = $this->canonicalWords($sentence);
        if (($words[0] ?? null) === 'you' && ($words[1] ?? null) === 'may') {
            return true;
        }

        return in_array($words[0] ?? null, ['recycle', 'discard', 'kill', 'banish', 'channel', 'lose', 'exhaust', 'pay'], true);
    }

    /**
     * @param list<LexicalToken> $sentence
     */
    private function isIfYouDo(array $sentence): bool
    {
        $words = $this->canonicalWords($sentence);

        return array_slice($words, 0, 3) === ['if', 'you', 'do'];
    }

    /**
     * @param list<LexicalToken> $sentence
     */
    private function isEmbeddedIf(array $sentence): bool
    {
        $words = $this->canonicalWords($sentence);

        return ($words[0] ?? null) === 'if';
    }

    /**
     * @param list<LexicalToken> $sentence
     */
    private function isLeadingForEach(array $sentence): bool
    {
        $words = $this->canonicalWords($sentence);

        return array_slice($words, 0, 2) === ['for', 'each'];
    }

    /**
     * @param list<LexicalToken> $sentence
     */
    private function isOtherwise(array $sentence): bool
    {
        $words = $this->canonicalWords($sentence);

        return ($words[0] ?? null) === 'otherwise';
    }

    /**
     * @param list<LexicalToken> $sentence
     * @return list<LexicalToken>
     */
    private function afterOtherwise(array $sentence): array
    {
        $nonPunctSeen = 0;
        foreach ($sentence as $i => $token) {
            if ($token->type !== LexicalTokenType::Punctuation) {
                $nonPunctSeen++;
                if ($nonPunctSeen === 1) {
                    return array_values(array_filter(
                        array_slice($sentence, $i + 1),
                        static fn (LexicalToken $t): bool => !($t->type === LexicalTokenType::Punctuation && $t->raw === ','),
                    ));
                }
            }
        }

        return [];
    }

    /**
     * @param list<LexicalToken> $sentence
     * @return array{0: list<LexicalToken>, 1: list<LexicalToken>}
     */
    private function splitAtFirstComma(array $sentence): array
    {
        foreach ($sentence as $i => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                return [array_slice($sentence, 0, $i), array_slice($sentence, $i + 1)];
            }
        }

        return [$sentence, []];
    }

    /**
     * @param list<LexicalToken> $sentence
     * @return list<LexicalToken>
     */
    private function afterIfYouDo(array $sentence): array
    {
        // Skip "if", "you", "do", and a following comma.
        $nonPunctSeen = 0;
        foreach ($sentence as $i => $token) {
            if ($token->type !== LexicalTokenType::Punctuation) {
                $nonPunctSeen++;
                if ($nonPunctSeen === 3) {
                    return array_values(array_filter(
                        array_slice($sentence, $i + 1),
                        static fn (LexicalToken $t): bool => !($t->type === LexicalTokenType::Punctuation && $t->raw === ','),
                    ));
                }
            }
        }

        return [];
    }

    /**
     * @param list<LexicalToken> $sentence
     * @return list<LexicalToken>
     */
    private function stripLeadingYouMay(array $sentence): array
    {
        $words = $this->canonicalWords($sentence);
        if (($words[0] ?? null) === 'you' && ($words[1] ?? null) === 'may') {
            $nonPunct = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));

            return array_slice($nonPunct, 2);
        }

        return array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
    }

    /**
     * @param list<LexicalToken> $tokens
     * @return list<string>
     */
    private function canonicalWords(array $tokens): array
    {
        return array_values(array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
            array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation),
        ));
    }
}
