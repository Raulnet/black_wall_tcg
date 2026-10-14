<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Diagnostics\AstDiscardJournal;
use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;
use App\Plugin\Riftbound\Ast\Segmentation\KeywordIdLookupInterface;
use App\Plugin\Riftbound\Ast\Segmentation\TermNormalizer;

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
        private readonly ?KeywordIdLookupInterface $keywordLookup = null,
        /** Null outside the generator; see AstDiscardJournal. */
        private readonly ?AstDiscardJournal $discardJournal = null,
    ) {
    }

    /**
     * @param list<LexicalToken> $tokens the full effect clause's tokens
     * @return array a single EffectNode-shaped array, or a SequenceEffectNode
     *     wrapping several
     */
    public function parse(array $tokens): array
    {
        $sentences = SentenceSplitter::split($tokens);

        if (count($sentences) === 1) {
            $chooseKeyword = $this->tryParseChooseOneKeywordToGrant($sentences[0]);
            if ($chooseKeyword !== null) {
                return $chooseKeyword;
            }
        }

        $special = $this->tryParseChoiceAndForEach($sentences);
        if ($special !== null) {
            return $special;
        }

        $special = $this->tryParseSequentialPlayerChooseThenBulkAction($sentences);
        if ($special !== null) {
            return $special;
        }

        $sentences = $this->expandCommaSeparatedVerbClauses($sentences);

        $steps = [];
        /** @var list<string> bindings minted by a Choose that picks a PLAYER, not an object */
        $playerChooseBindingIds = [];
        /** @var list<int> steps whose pool selection a "Choose one and …" made mandatory (task-161) */
        $choseExactlyOneAt = [];
        $i = 0;
        $count = count($sentences);

        while ($i < $count) {
            $sentence = $this->stripLeadingThen($sentences[$i]);
            $sentence = $this->stripStartingWithNextPlayer($sentence);
            // The "the next time it ..., " window, kept rather than stripped. $delayedWrapper
            // is applied to whatever step this iteration produces, at the bottom of the loop.
            [$sentence, $delayedWrapper] = $this->splitNextTimeIt($sentence);
            $sentence = $this->stripAsAdditionalCostToPlay($sentence);
            $hasLeadingThisTurn = $this->hasLeadingThisTurn($sentence);
            $sentence = $this->stripLeadingThisTurn($sentence);

            // "If you do, <effect>[. Otherwise, <effect>]." as the FIRST thing
            // in an effect (no preceding step) can only refer back to a
            // play-time additional cost that PlayCostAbilityParser already
            // extracted onto the spell's additionalCost (Meditation: "As an
            // additional cost to play this, you may exhaust a friendly unit. If
            // you do, draw 2. Otherwise, draw 1.") - "if you do" is this
            // project's cost-paid vocabulary, so here it becomes a conditional
            // on the paid_additional_cost predicate (rule 356): the
            // resolution-time READ of the play-time choice, correctly
            // separating the two phases. Distinct from the cost_gated merge
            // below, where "if you do" is the SECOND sentence following a cost
            // sentence still present in this same sequence. Only fires with no
            // preceding step, so it never competes with that merge - and no
            // corpus effect starts with "if you do" UNLESS its cost was
            // extracted upstream, making this purely additive.
            if ($steps === [] && $this->isIfYouDo($sentence)) {
                $step = [
                    'kind' => 'conditional',
                    'condition' => [
                        'kind' => 'named',
                        'conditionId' => 'paid_additional_cost',
                        'of' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null],
                    ],
                    'then' => $this->wrapperParser->parse($this->afterIfYouDo($sentence)),
                    'else' => null,
                ];
                if ($i + 1 < $count && $this->isOtherwise($this->stripLeadingThen($sentences[$i + 1]))) {
                    $step['else'] = $this->parseWithPossiblePronounSubject($this->afterOtherwise($this->stripLeadingThen($sentences[$i + 1])));
                    $i++;
                }
                $steps[] = $step;
                $i++;
                continue;
            }

            $swapConsumed = $this->tryParseChooseThenSwapMove($sentences, $i, $steps);
            if ($swapConsumed > 0) {
                $i += $swapConsumed;
                continue;
            }

            $areaGrantConsumed = $this->tryParseChooseBattlefieldAreaGrant($sentences, $i, $steps);
            if ($areaGrantConsumed > 0) {
                $i += $areaGrantConsumed;
                continue;
            }

            $recycleThenPlayConsumed = $this->tryParseRecycleThenPlayCostReducedByRecycledMight($sentences, $i, $steps);
            if ($recycleThenPlayConsumed > 0) {
                $i += $recycleThenPlayConsumed;
                continue;
            }

            $eachPlayerOptionalConsumed = $this->tryParseEachPlayerOptionalThenForEachWhoDid($sentences, $i, $steps);
            if ($eachPlayerOptionalConsumed > 0) {
                $i += $eachPlayerOptionalConsumed;
                continue;
            }

            $domainBranchConsumed = $this->tryParseDomainBranch($sentences, $i, $steps);
            if ($domainBranchConsumed > 0) {
                $i += $domainBranchConsumed;
                continue;
            }

            $typeBranchConsumed = $this->tryParseCardTypeBranch($sentences, $i, $steps);
            if ($typeBranchConsumed > 0) {
                $i += $typeBranchConsumed;
                continue;
            }

            $banishedPlayedBackConsumed = $this->tryParseBanishThatManyThenEachPlaysBack($sentences, $i, $steps);
            if ($banishedPlayedBackConsumed > 0) {
                $i += $banishedPlayedBackConsumed;
                continue;
            }

            $tokensBecomeCopiesConsumed = $this->tryParseTokensBecomeCopiesOf($sentences, $i, $steps);
            if ($tokensBecomeCopiesConsumed > 0) {
                $i += $tokensBecomeCopiesConsumed;
                continue;
            }

            $chooseOneConsumed = $this->tryParseChooseOneOption($sentences, $i, $steps);
            if ($chooseOneConsumed > 0) {
                $i += $chooseOneConsumed;
                continue;
            }

            $whenYouPlayIt = $this->tryParseWhenYouPlayIt($sentence, $steps);
            if ($whenYouPlayIt !== null) {
                $steps[] = $whenYouPlayIt;
                $i++;
                continue;
            }

            $multiChoose = $this->tryParseEachPlayerCategoryChoose($sentence);
            if ($multiChoose !== null) {
                $steps[] = $multiChoose;
                $i++;
                continue;
            }

            $duelConsumed = $this->tryParseEachPlayerKeepsOneUnitKillRest($sentences, $i, $steps);
            if ($duelConsumed > 0) {
                $i += $duelConsumed;
                continue;
            }

            $performedBySeats = $this->tryParsePlayersMustActOnOneOfTheirs($sentence);
            if ($performedBySeats !== null) {
                $steps[] = $performedBySeats;
                $i++;
                continue;
            }

            // "When you play me, choose an opponent. YOU AND THAT PLAYER EACH DRAW 1." (Suave
            // Negotiator rad-099-167) - Party Favors' compound subject outside its for-each: "that
            // player" is the player an earlier Choose of THIS sequence picked (355.9.a), so the second
            // step's actor is that binding, the reference "They reveal their hand" already gets.
            if ($playerChooseBindingIds !== []) {
                $compound = $this->parseChosenPlayerCompoundAction(
                    $sentence,
                    $playerChooseBindingIds[count($playerChooseBindingIds) - 1],
                    'target_binding',
                );
                if ($compound !== null) {
                    $steps = [...$steps, ...$compound['steps']];
                    $i++;
                    continue;
                }
            }

            $scoreIfTags = $this->tryParseScorePointIfCollectiveTagsPresent($sentence);
            if ($scoreIfTags !== null) {
                $steps[] = $scoreIfTags;
                $i++;
                continue;
            }

            // "Each opponent reveals the top card of their Main Deck. CHOOSE ONE AND BANISH IT, then
            // play it, ignoring its cost." (Blind Fury ogn-025-298, task-161) - the partitive "one" of
            // the pool, with the verb deferred behind "and ... it". Normalised into the sentence it
            // means ("Banish one, then play it, ...") and re-dispatched, so the pool machinery below
            // reads it exactly as it reads Void Burrower's "banish one" - one path, not two. "Choose"
            // is not a "may" (355.5): the partitive's up-to-one is tightened to exactly one after the
            // loop. The generic Choose branch below used to swallow the whole clause and keep only an
            // empty `choose`, with no diagnostic.
            $partitive = $this->chooseOneAndActOnIt($sentence, $steps);
            if ($partitive !== null) {
                $sentences[$i] = $partitive;
                $choseExactlyOneAt[] = count($steps);
                continue;
            }

            $chooseFromRevealed = $this->tryParseChooseFromRevealedZone($sentence, $steps);
            if ($chooseFromRevealed !== null) {
                $steps = [...$steps, ...$chooseFromRevealed];
                $i++;
                continue;
            }

            if ($this->isChoose($sentence)) {
                $bindingId = 'binding_' . $this->nextBindingId++;
                $targetWords = $this->canonicalWords(array_slice($sentence, 1));
                // The INJECTED parser, not a fresh one. A `new TargetPhraseParser()` here got
                // none of the three optional collaborators the factory wires - the keyword
                // lookup first among them - so every `with [Keyword]` / `without [Keyword]`
                // qualifier on a Choose's object was silently unreadable AT THIS SITE ALONE,
                // while the very same phrase read fine anywhere else in the grammar. Found by
                // `Shadow's Call` (unl-165-219, "a friendly unit WITHOUT [Temporary]"), whose
                // repair in `TargetPhraseParser` changed nothing until this line changed too.
                $targetParser = $this->targetParser;
                $match = $targetParser->parse($targetWords);
                $target = $match['target'] ?? ['bindingId' => null, 'determiner' => 'a', 'quantity' => null, 'filter' => (object) [], 'zone' => null];
                $target['bindingId'] = $bindingId;
                $playerRole = $this->playerRoleChosen($targetWords);
                if ($playerRole !== null) {
                    $playerChooseBindingIds[] = $bindingId;
                    // 355.9.a — schema 2.160. The role is WRITTEN on the node rather than left to
                    // be guessed from the empty filter: "a player" and "an opponent" produced the
                    // same TargetNode byte for byte, and reading the first for the second lets the
                    // controller choose himself.
                    $target['playerRole'] = $playerRole;
                }
                $steps[] = ['kind' => 'choose', 'target' => $target];

                // "Choose a friendly unit AND an enemy unit." (Challenge,
                // Marching Orders) - TWO DISTINCT filters, unlike "enemy
                // units and gear" (a single filter's cardTypeIds list,
                // already merged by TargetPhraseParser's own "or"/"and"
                // continuation inside its object-type-word loop - that loop
                // only continues the SAME filter when the word right after
                // "and" is itself another type word, which "an"/"enemy"
                // is not, so it correctly stops consuming here instead).
                // Previously the leftover "and an enemy unit" was silently
                // dropped - $match['consumed'] was never even checked - the
                // second half vanished with no diagnostic, on cards whose
                // whole point (Challenge, Clash of Giants's sibling shape)
                // is that TWO different objects get chosen. Detected by
                // trying a SECOND independent target-parse starting right
                // after "and", not by guessing a fixed word count.
                if ($match !== null) {
                    $afterFirst = array_slice($targetWords, $match['consumed']);
                    // "Choose a friendly unit ANYWHERE and an enemy unit at
                    // a battlefield." (Marching Orders) - a bare location
                    // qualifier on the FIRST target only, sitting between it
                    // and "and" - skipped the same way "here"/"at a
                    // battlefield" are already skipped elsewhere (not
                    // represented, a known LocationQualifier gap), just so
                    // it doesn't block finding "and" right after it.
                    if (($afterFirst[0] ?? null) === 'anywhere') {
                        $afterFirst = array_slice($afterFirst, 1);
                    }
                    if (($afterFirst[0] ?? null) === 'and') {
                        $secondMatch = $targetParser->parse(array_slice($afterFirst, 1));
                        if ($secondMatch !== null) {
                            $secondBindingId = 'binding_' . $this->nextBindingId++;
                            $secondTarget = $secondMatch['target'];
                            $secondTarget['bindingId'] = $secondBindingId;
                            $steps[] = ['kind' => 'choose', 'target' => $secondTarget];
                            $afterSecond = array_slice($afterFirst, 1 + $secondMatch['consumed']);
                        }
                    }
                }

                $this->priceChooseObjectResidue(
                    $steps,
                    $targetWords,
                    $match,
                    $afterSecond ?? null,
                    array_values(array_filter(
                        array_slice($sentence, 1),
                        static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
                    )),
                );
                unset($afterSecond);
                $i++;
                continue;
            }

            $mutualDamage = $this->tryParseMutualDamage($sentence, $steps);
            if ($mutualDamage !== null) {
                $steps[] = $mutualDamage;
                $i++;
                continue;
            }

            $swapPlaces = $this->tryParseReciprocalMove($sentence);
            if ($swapPlaces !== null) {
                $steps = [...$steps, ...$swapPlaces];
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
                        // "If you do, GAIN CONTROL OF IT AND YOU MAY MAKE NEW CHOICES FOR
                        // IT." (Rebuttal ven-152-166) - the body of an "if you do" is a
                        // full clause and can itself be two clauses joined by "and", but
                        // this call went straight to the single-clause wrapper parser, so
                        // the second half landed in the first half's _unparsedContext.
                        // Tried here before the wrapper because the wrapper cannot fail on
                        // a leftover trailer - it succeeds and swallows it.
                        $andPair = $this->tryParseTwoClausesJoinedByAnd($thenTokens);
                        $thenEffect = $andPair !== null
                            ? (count($andPair) === 1 ? $andPair[0] : ['kind' => 'sequence', 'steps' => $andPair])
                            : $this->wrapperParser->parse($thenTokens);
                        $step = ['kind' => 'cost_gated', 'cost' => count($costResult) === 1 ? $costResult[0] : $costResult, 'then' => $thenEffect, 'optional' => $this->leadsWithYouMay($sentence)];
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

            // "Channel 2 runes exhausted. If you couldn't channel 2 runes
            // this way, draw 1." (Catalyst of Aeons, Mobilize) - rule
            // 431.4's OWN worked example. Unlike "you may X. If you do, Y."
            // (cost_gated above), the action here is MANDATORY (not gated
            // behind a choice) and the follow-up fires on the NEGATIVE,
            // SHORTFALL case instead - "couldn't channel 2" means fewer
            // than 2 runes were available, not that the player declined.
            // Checked only when sentence $i itself resolves to a plain
            // ActionEffectNode (not "you may..." - that shape belongs to
            // the cost_gated branch above, checked first).
            if ($i + 1 < $count) {
                $next = $this->stripLeadingThen($sentences[$i + 1]);
                if ($this->isIfYouCant($next)) {
                    $actionEffect = $this->wrapperParser->parse($sentence);
                    if (($actionEffect['kind'] ?? null) === 'action') {
                        $ifShortTokens = $this->afterIfYouCant($next);
                        $ifShortEffect = $this->wrapperParser->parse($ifShortTokens);
                        $steps[] = ['kind' => 'shortfall', 'action' => $actionEffect, 'ifShort' => $ifShortEffect];
                        $i += 2;
                        continue;
                    }
                }
            }

            $mutualMove = $this->tryParseAtLeastOneHasKeywordMutualMove($sentence, $steps);
            if ($mutualMove !== null) {
                $steps[] = $mutualMove;
                $i++;
                continue;
            }

            $aloneAtOriginConsumed = $this->tryParseMoveThenAloneAtOrigin($sentences, $i, $steps);
            if ($aloneAtOriginConsumed > 0) {
                $i += $aloneAtOriginConsumed;
                continue;
            }

            $opponentHandConsumed = $this->tryParseOpponentRevealsHandThenPlayStun($sentences, $i, $steps);
            if ($opponentHandConsumed > 0) {
                $i += $opponentHandConsumed;
                continue;
            }

            $widerChoiceConsumed = $this->tryParseConditionalWiderChoiceInstead($sentences, $i, $steps);
            if ($widerChoiceConsumed > 0) {
                $i += $widerChoiceConsumed;
                continue;
            }

            $ignoreWhilePaying = $this->tryParseIgnoreKeywordWhilePayingOwnCost($sentence);
            if ($ignoreWhilePaying !== null) {
                $steps[] = $ignoreWhilePaying;
                $i++;
                continue;
            }

            $banishOwnZones = $this->tryParseBanishOwnZonesThenBurn($sentence);
            if ($banishOwnZones !== null) {
                $steps = [...$steps, ...$banishOwnZones];
                $i++;
                continue;
            }

            $banishedWithMeThenClear = $this->tryParseIfBanishedWithMeThenClear($sentence);
            if ($banishedWithMeThenClear !== null) {
                $steps[] = $banishedWithMeThenClear;
                $i++;
                continue;
            }

            $combatants = $this->tryParseAttackerAndDefenderEach($sentence);
            if ($combatants !== null) {
                $steps[] = $combatants;
                $i++;
                continue;
            }

            $spendRestriction = $this->tryParseAddedResourceSpendRestriction($sentence);
            if ($spendRestriction !== null) {
                $steps[] = $spendRestriction;
                $i++;
                continue;
            }

            $optionalDoThis = $this->tryParseOptionalDoThis($sentence);
            if ($optionalDoThis !== null) {
                $steps[] = $optionalDoThis;
                $i++;
                continue;
            }

            $chooseThenAction = $this->tryParseTwoClausesJoinedByAnd($sentence);
            if ($chooseThenAction !== null) {
                // "THIS TURN, double a unit's Might and give it '[Rainbow][Rainbow]: Ready
                // me.'" (Dominus ven-142-166) - a leading window scopes the WHOLE sentence,
                // so it belongs to every clause the split produced. The generic path applies
                // it near the bottom of this loop; this branch `continue`s well before that,
                // so both halves came out with no window at all and the granted ability read
                // as permanent - a spell that hands out an ability forever.
                //
                // `permanent` counts as unstated, not as a competing claim: no clause in the
                // corpus says "permanently", so that value is what a parser emits for the
                // ABSENCE of a window - and a sentence opening with "This turn," is the
                // presence of one. A clause carrying a window it read for itself
                // (`this_turn`, `this_combat`) keeps it.
                if ($hasLeadingThisTurn) {
                    $chooseThenAction = array_map(
                        static function (array $step): array {
                            if (in_array($step['kind'] ?? null, ['action', 'modifier'], true)
                                && in_array($step['duration']['kind'] ?? null, [null, 'permanent'], true)
                            ) {
                                $step['duration'] = ['kind' => 'this_turn', 'condition' => null];
                            }

                            return $step;
                        },
                        $chooseThenAction,
                    );
                }

                // "The next time it would die this turn, HEAL IT, EXHAUST IT, AND RECALL IT
                // instead." (Tactical Retreat unl-175-219) - this branch splits the sentence
                // into several steps and continues, so the generic path's wrapper never sees
                // it. All of them go inside the one delayed ability, not beside it: the
                // window applies to the whole replacement, not to its first clause.
                if ($delayedWrapper !== null) {
                    $delayedWrapper['appliedEffect'] = count($chooseThenAction) === 1
                        ? $chooseThenAction[0]
                        : ['kind' => 'sequence', 'steps' => $chooseThenAction];
                    $chooseThenAction = [$delayedWrapper];
                }
                $steps = [...$steps, ...$chooseThenAction];
                $i++;
                continue;
            }

            $statGrantAmplifier = $this->tryParseStatGrantAmplifier($sentence);
            if ($statGrantAmplifier !== null) {
                $steps[] = $statGrantAmplifier;
                $i++;
                continue;
            }

            $playedListCondition = $this->tryParseIfPlayedCardListThisTurn($sentence);
            if ($playedListCondition !== null) {
                $steps[] = $playedListCondition;
                $i++;
                continue;
            }

            if ($this->isEmbeddedIf($sentence)) {
                [$conditionTokens, $thenTokens] = $this->splitAtDoThisOrFirstComma($sentence);
                $condition = $this->conditionParser->parse(array_slice($conditionTokens, 1));

                // "Deal 3 to a unit. If you paid the additional cost, deal 5 to it INSTEAD."
                // (Ruthless Strike + 5 siblings) - the branch REPLACES the step before it,
                // it does not run on top of it. Rule 158.2 says so in as many words, and its
                // own worked example is this very sentence shape: the earlier instruction
                // "is ignored".
                //
                // Without it the sequence reads "deal 3" AND "deal 5" - 8 damage where the
                // card deals 5. The word was landing in the inner action's
                // _unparsedContext, so the loss was visible but unrepresented; it is
                // stripped here so the branch parses clean and the meaning moves onto the
                // conditional itself, which is the node that owns the substitution.
                //
                // Emitted only when true, like TriggeredAbilityNode.useRestriction: an
                // absent key means the ordinary additive conditional, which is nearly all of
                // them, and adding a required field would have meant touching nine
                // construction sites to write `false` at each.
                // Two guards, both found by checking the 16 nodes the first version flagged
                // rather than by trusting the word:
                //
                //  - **there must BE a previous step.** "If a combat ... ends in a tie,
                //    recall ALL units instead" (Symbol of the Solari) is the first and only
                //    step of its ability: its "instead" replaces a RULE of the game, not an
                //    earlier instruction, and claiming otherwise would point the flag at
                //    nothing.
                //  - **the condition must not be a "would" event.** "Deal 3 to a unit. If it
                //    WOULD DIE this turn, banish it instead" (Smite) replaces the unit's
                //    death, not the 3 damage - which still happens, and is what causes the
                //    death in the first place. Flagging it would have deleted a step the
                //    card actually performs. This is the replacement-effect family of rule
                //    367, a different construct from 158.2's substitution of an earlier
                //    instruction.
                //
                // The word is still stripped in both cases: it has no home on those nodes
                // either, and leaving it would only move the loss back to _unparsedContext.
                $replacesPrevious = false;
                $lastThenToken = $thenTokens === [] ? null : $thenTokens[array_key_last($thenTokens)];
                if ($lastThenToken !== null
                    && mb_strtolower($lastThenToken->canonical ?? $lastThenToken->raw) === 'instead'
                ) {
                    $replacesFutureEvent = false;
                    foreach ($conditionTokens as $conditionToken) {
                        if (mb_strtolower($conditionToken->canonical ?? $conditionToken->raw) === 'would') {
                            $replacesFutureEvent = true;
                            break;
                        }
                    }

                    $replacesPrevious = $steps !== [] && !$replacesFutureEvent;
                    array_pop($thenTokens);
                }

                $thenEffect = $this->tryParseCostOverrideOfPreviousModifier($thenTokens, $steps)
                    ?? $this->tryParseCountOverrideOfPreviousToken($thenTokens, $steps)
                    ?? $this->tryParseGrantOverrideOfPreviousModifier($thenTokens, $steps)
                    ?? $this->parseWithPossiblePronounSubject($thenTokens);
                $elseEffect = null;

                if ($i + 1 < $count && $this->isOtherwise($this->stripLeadingThen($sentences[$i + 1]))) {
                    $otherwiseSentence = $this->stripLeadingThen($sentences[$i + 1]);
                    $elseEffect = $this->parseWithPossiblePronounSubject($this->afterOtherwise($otherwiseSentence));
                    $i++;
                }

                $conditionalStep = ['kind' => 'conditional', 'condition' => $condition, 'then' => $thenEffect, 'else' => $elseEffect];
                if ($replacesPrevious) {
                    $conditionalStep['replacesPrevious'] = true;
                }

                // Schema 2.169 (task-191) - "Then if you revealed a Bird, Cat, Dog, or Poro, DO THIS:
                // [Buff] a friendly unit." (Ivern, Nurturer unl-051-219). Rule 388.1: "do this:" makes
                // the body a Reflexive Trigger, a new Chain Item (389.1) and not a step of this
                // resolution; emitted only when true, like `replacesPrevious`. And "if you revealed X"
                // right after this sequence's own "you may reveal a unit from among them" asks about
                // the card THIS resolution revealed (425.1), not about any reveal this turn: the
                // condition is rebound to that step's binding.
                if ($this->splitsAtDoThis($sentence)) {
                    $conditionalStep['doThis'] = true;
                    $conditionalStep['condition'] = $this->revealedThisWay($conditionalStep['condition'], $steps);
                }

                $steps[] = $conditionalStep;
                $i++;
                continue;
            }

            $trailingIf = $this->tryParseTrailingIf($sentence);
            if ($trailingIf !== null) {
                $steps[] = $trailingIf;
                $i++;
                continue;
            }

            if ($this->isLeadingForEach($sentence)) {
                [$eachClauseTokens, $thenTokens] = $this->splitAtDoThisOrFirstComma($sentence);
                $eachWords = array_values(array_filter(
                    array_slice($eachClauseTokens, 2), // skip "for", "each"
                    static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
                ));
                $eachCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $eachWords);
                $eachMatch = $this->targetParser->parse($eachCanon);

                if ($eachMatch !== null) {
                    $eachTarget = $eachMatch['target'];
                    $eachTarget['bindingId'] ??= 'each_item';
                    // "Spend any number of buffs. For each buff SPENT, channel 1 rune exhausted."
                    // (Albus Ferros, task-158) - the participle names the objects the PREVIOUS
                    // instruction acted upon (359.3.e.14, linked instructions), so the population
                    // is a reference to that step's binding rather than every object: without it
                    // the node read "for each [anything]" and lost what was counted.
                    $eachTarget = $this->linkedToThePreviousStep($eachWords, $eachTarget, $steps);
                    $thenEffect = $this->parseWithPossiblePronounSubject($thenTokens);
                    // "Then for each unit THIS KILLS, do this: Gain 1 XP." (Alpha Strike unl-192-219,
                    // task-186) - the relative clause names the objects the previous Deal designated
                    // and the ones it killed among them: the population is that step's binding, and
                    // "kills" is the very "If this kills it" existence (359.3.e.14) asked of each.
                    $killed = $this->killedByThePreviousStep($eachCanon, $eachTarget, $steps);
                    if ($killed !== null) {
                        $eachTarget = $killed;
                        $thenEffect = [
                            'kind' => 'conditional',
                            'condition' => [
                                'kind' => 'existence',
                                'negated' => true,
                                'target' => TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => 'each_item']),
                            ],
                            'then' => $thenEffect,
                            'else' => null,
                        ];
                    }
                    $forEach = ['kind' => 'for_each', 'each' => $eachTarget, 'effect' => $thenEffect];
                    // Schema 2.169 (task-191) - "for each unit this kills, DO THIS: Gain 1 XP" (Alpha
                    // Strike unl-192-219): rule 388.1.a, one Reflexive Trigger per object.
                    if ($this->splitsAtDoThis($sentence)) {
                        $forEach['doThis'] = true;
                    }
                    $steps[] = $forEach;
                    $i++;
                    continue;
                }
                // Fall through to the generic handler (surfaces as
                // "unrecognized leaf effect") if "for each <X>" itself did not
                // resolve - e.g. "for each unit THIS KILLS" (a relative-clause
                // qualifier) or "for each TIME this spell has dealt damage"
                // (an event count, not an object count) - not guessed at.
            }

            $step = $this->parseWithPossiblePronounSubject($sentence);

            // "The next time it dies this turn, RECALL IT EXHAUSTED INSTEAD." - the effect
            // just parsed goes inside the delayed ability its window clause described.
            //
            // Applied here, on the generic path, rather than at the top of the loop: every
            // corpus card with this clause reaches this branch, and wrapping earlier would
            // mean threading the wrapper through the dozens of specialised handlers above,
            // each of which pushes its own steps and continues.
            //
            // "instead" is dropped once the wrapper exists. It marks the replacement, which
            // is now what the node itself says - the same reasoning that strips it from a
            // conditional's `then` once `replacesPrevious` records it.
            if ($delayedWrapper !== null) {
                $delayedWrapper['appliedEffect'] = $step;
                $step = $delayedWrapper;
            }

            // "Its controller may play this spell again for [Rainbow]. If
            // THEY do, this deals 1 additional Bonus Damage..." (Dancing
            // Grenade, unl-020-219, the only corpus card with this shape) -
            // unlike the "you may <cost>. If you do, <effect>." merge above
            // (which builds ONE cost_gated node FROM TWO sentences, cost
            // first then effect), "Its controller may play this spell again
            // for X" is ALREADY a complete, self-contained cost_gated node
            // on its own (built by parseWithPossiblePronounSubject via
            // EffectWrapperParser::tryParsePlayForCost - the cost sits
            // INSIDE that one sentence, word-order-reversed: effect-then-
            // cost, not cost-then-effect). "If they do, <effect>" is a
            // THIRD sentence whose effect only fires once the REPLAY already
            // happened - i.e. it belongs INSIDE that cost_gated's own
            // 'then', as a second step, not as a sibling top-level
            // 'conditional' (which is what the generic embedded-"if" path
            // would otherwise produce, with condition="they do" - not a
            // real state check InEffectConditionParser has any notion of,
            // since "if you/they do" is this project's OWN cost_gated-merge
            // vocabulary, not game rules text). isIfPronounDo generalizes
            // isIfYouDo's exact "if you do" check to any subject pronoun
            // (afterIfYouDo already skips exactly 3 words + a comma,
            // regardless of which pronoun the middle one is).
            if (($step['kind'] ?? null) === 'cost_gated' && $i + 1 < $count) {
                $next = $this->stripLeadingThen($sentences[$i + 1]);
                if ($this->isIfPronounDo($next)) {
                    $thenTokens = $this->afterIfYouDo($next);
                    $followUpEffect = $this->parseWithPossiblePronounSubject($thenTokens);
                    // "You may pay 2 XP to choose a card from their hand.
                    // If you do, they discard THAT CARD and draw 1."
                    // (Insightful Investigator, unl-135-219) - "that card"
                    // must resolve to the CHOICE made inside THIS cost_gated
                    // specifically (EffectWrapperParser's own 'choose' leaf
                    // branch, bindingId 'cost_gated_choice_1'), not the
                    // ability's own top-level antecedent (here, an EARLIER
                    // "Choose an opponent." step, still correctly left
                    // dangling for the GENERIC top-level fill pass further
                    // below to resolve "they" - the discarding player - to
                    // that opponent). Deliberately fills only the
                    // followUpEffect's own ACTION TARGET(s), never 'source',
                    // via a narrow dedicated walker rather than the general
                    // fillDanglingTargetBindings pass, which has no way to
                    // tell "who does this" from "what is affected" and would
                    // wrongly overwrite BOTH dangling references with the
                    // SAME binding.
                    $innerBindingId = $this->findAlreadyBoundBindingId($step['then']);
                    if ($innerBindingId !== null) {
                        $followUpEffect = $this->fillDanglingActionTarget($followUpEffect, $innerBindingId);
                    }
                    $step['then'] = ['kind' => 'sequence', 'steps' => [$step['then'], $followUpEffect]];
                    $i++;
                }
            }

            // "This turn, increase its Might to the Might of another
            // friendly unit." (Convergent Mutation) - rule 472.1.a.1: Might
            // ASSIGNMENT (not an arithmetic delta, despite the "increase"
            // verb) resolves to a ModifierEffectNode, which carries its OWN
            // 'duration' field (required) rather than being wrapped in a
            // separate DurationEffectNode. Only applied to a 'modifier'
            // result - a leading "This turn," in front of anything else
            // (not evidenced in the corpus) is left alone rather than
            // guessed at.
            if ($hasLeadingThisTurn && ($step['kind'] ?? null) === 'modifier') {
                $step['duration'] = ['kind' => 'this_turn', 'condition' => null];
            }
            $steps[] = $step;
            $i++;
        }

        // "Choose an enemy unit at a battlefield. Take control of it and
        // recall it." (Possession) - "it" in a LATER sentence pointing back
        // to an earlier Choose. The binding MECHANISM already exists
        // (TargetNode.bindingId assigned when a Choose step is built above;
        // ReferenceNode.role='target_binding' + targetBindingId, per the
        // schema's own comment: "refers back to a TargetNode.bindingId
        // chosen earlier in the same ability") but every leaf pronoun
        // resolver in this pipeline (EffectSubjectParser, TargetPhraseParser,
        // InEffectConditionParser, EffectWrapperParser) independently emits
        // 'targetBindingId' => null rather than actually looking up WHICH
        // binding - a real, previously undocumented "resolves with zero
        // diagnostics but leaves a dangling reference" gap, the same class of
        // silent-but-wrong bug found repeatedly in this project. Patched
        // here, once, as a POST-PROCESSING pass over the whole built
        // sequence, rather than threading the binding id through every one
        // of those call sites individually. Deliberately conservative: only
        // fires when the sequence has EXACTLY ONE Choose step - with two or
        // more (the mutual-damage shape already has its own dedicated
        // resolution above), which "it" means is genuinely ambiguous without
        // more grammar than corpus evidence currently justifies building.
        // "Choose an opponent. THEY reveal their hand. Choose a card from it, and THEY discard
        // that card." (Mindsplitter, Sabotage, and six more) - two Choose steps, so the
        // "exactly one" rule above gave up and left all four pronouns dangling. But the two
        // choices are not of the same KIND: one picks a player and one picks a card, and a
        // pronoun in an actor slot can only mean the first while one in a target slot can only
        // mean the second. Counted separately, each side has exactly one candidate and the
        // ambiguity the guard was protecting against never existed here.
        //
        // The player-ness has to be recorded while parsing, because the built step does not
        // carry it: the schema models players as ReferenceNode ROLES (`chosen_opponent`,
        // `each_player`), not as filtered targets, so "an opponent" leaves TargetPhraseParser
        // with an empty filter and the resulting Choose step is indistinguishable from one
        // whose filter simply failed to parse. Two of these very cards have such a step
        // ("a non-unit card" in Sabotage), so guessing from the empty filter would be wrong
        // in exactly the population that matters.
        $chooseBindingIds = $this->collectChooseBindingIds($steps);
        $playerChooseBindingIds = array_values(array_intersect($playerChooseBindingIds, $chooseBindingIds));
        $objectChooseBindingIds = array_values(array_diff($chooseBindingIds, $playerChooseBindingIds));

        $actorAntecedentBindingId = count($playerChooseBindingIds) === 1 ? $playerChooseBindingIds[0] : null;

        // "Choose A BATTLEFIELD AND AN ENEMY UNIT THERE. Deal 4 to THAT UNIT and 1 to each
        // other enemy unit THERE." (Crescent Strike unl-072-219) - two Choose steps, which the
        // count test below reads as ambiguous and refuses. They are not ambiguous: one picks a
        // battlefield and the other a unit, and every pronoun in the sentence is grammatically
        // one or the other.
        //
        // The same slot reasoning that separates WHO from WHAT and WHERE, applied one level
        // up - to which ANTECEDENT answers rather than to which parameter. The place choose is
        // pulled out first, so the object count that follows sees one candidate again and the
        // refusal it exists for still fires whenever two objects really do compete.
        $placeChooseBindingIds = array_values(array_filter(
            $objectChooseBindingIds,
            fn (string $id): bool => $this->bindingNamesBattlefield($steps, $id),
        ));
        $placeAntecedentBindingId = count($placeChooseBindingIds) === 1 ? $placeChooseBindingIds[0] : null;
        if ($placeAntecedentBindingId !== null) {
            $objectChooseBindingIds = array_values(array_diff($objectChooseBindingIds, $placeChooseBindingIds));
        }

        // "Choose A FRIENDLY UNIT and A SPELL. Counter THAT SPELL and give THAT UNIT +[M]
        // equal to THAT SPELL's Energy cost this turn." (Riposte sfd-206-221) - two object
        // Chooses, which the count test below refuses as ambiguous. They are not ambiguous
        // here either: each pronoun names its own CARD TYPE, and each type matches exactly
        // one of the Chooses. The card says which it means in as many words.
        //
        // Same shape as the place/object split just above - a pronoun that carries its own
        // discriminator is not competing - but keyed on the type the reference already
        // filters for rather than on the slot it sits in. Runs before the count test, and
        // takes nothing it cannot decide: a reference with no type filter, or one whose type
        // matches two Chooses, is left for the passes below to refuse as before.
        if (count($objectChooseBindingIds) > 1) {
            $steps = $this->fillDanglingBindingsByCardType($steps, $objectChooseBindingIds);
        }

        // "It becomes a copy of that unit. Give IT [Temporary]." (Mirror Image unl-200-219,
        // Deceiver unl-199-219 - task-186): the sentence before made the created token its
        // subject, so a bare "it" right after continues THAT topic - never the chosen unit
        // being copied. Filled before the Choose pass below, which would otherwise take it.
        $this->fillPronounsAfterACopy($steps);

        $antecedentBindingId = count($objectChooseBindingIds) === 1 ? $objectChooseBindingIds[0] : null;

        // "Take control of an enemy unit at a battlefield. Ready it. ...
        // recall it..." (Hostile Takeover) - NO separate "Choose" sentence
        // at all here: the FIRST action's own target ("an enemy unit at a
        // battlefield") directly describes the object, and every pronoun
        // after it means THAT object - the exact same antecedent role a
        // Choose step's bindingId plays above, just never assigned one
        // because nothing about building a plain action target does that.
        // Assigns one now, narrowly: only when there was no Choose at all
        // (avoids ever competing with the branch above) and the first step
        // is a real, filter-shaped target (not itself already a pronoun -
        // 'reference' === null - and not empty, e.g. a bare 'self' target
        // would have filter === (object) [] and gain nothing from a
        // binding).
        //
        // A 'modifier' first step ("Give a friendly unit +3 Might this turn.
        // When it wins a combat this turn, gain 2 XP." - Grim Resolve
        // unl-095-219) has the identical TargetNode shape and plays the same
        // antecedent role, BUT is admitted ONLY when a later step actually
        // carries a dangling target_binding to fill. The 'action' case is
        // left unconditional (its established committed behavior); widening
        // the modifier case unconditionally would spray a bindingId onto 254
        // corpus cards whose "Give X +Y" first step no pronoun ever refers
        // back to - a silent, useless semantic change. Gating on a real
        // downstream dangling reference keeps the blast radius to exactly the
        // cards that need it.
        if ($antecedentBindingId === null && $chooseBindingIds === [] && $steps !== []) {
            $firstTarget = $steps[0]['target'] ?? null;
            $firstKind = $steps[0]['kind'] ?? null;
            $shapeOk = is_array($firstTarget)
                && ($firstTarget['reference'] ?? null) === null
                && ($firstTarget['filter'] ?? []) !== []
                && ($firstTarget['bindingId'] ?? null) === null;
            $admit = $shapeOk && (
                $firstKind === 'action'
                || ($firstKind === 'modifier' && $this->hasDanglingTargetBinding(array_slice($steps, 1)))
            );
            if ($admit) {
                $antecedentBindingId = 'binding_' . $this->nextBindingId++;
                $steps[0]['target']['bindingId'] = $antecedentBindingId;
            }
        }

        // The same first-action antecedent as the branch just above, one or more levels
        // deeper - `$steps[0]` is a WRAPPER rather than the action itself, so `['target']`
        // does not exist on it, `$shapeOk` is false, and findAlreadyBoundBindingId finds only
        // nulls because nothing down there was ever bound. Three wrappers, three cards:
        //
        //   - `sequence` - "BUFF A FRIENDLY UNIT in your base, then move IT to a
        //     battlefield." (Showstopper ogn-270-298): both halves are joined by "then"
        //     inside one clause, so ActionEffectParser's own second-action path returns them
        //     already wrapped;
        //   - `optional` - "you may READY A FRIENDLY GEAR. If IT's an Equipment, you may
        //     detach IT." (Veiled Temple sfd-221-221): "you may" wraps the action that names
        //     the gear;
        //   - the created token - "PLAY A 2 [M] SAND SOLDIER UNIT TOKEN. You may pay [Order]
        //     to ready IT." (Guards! sfd-154-221): the antecedent is not a selected object at
        //     all but a created one, and CreateTokenEffectNode.bindingId exists for exactly
        //     this ("set when a LATER step needs to reference the created token(s) again").
        //
        // Gated on a dangling reference actually existing somewhere in the sequence, exactly
        // as the 'modifier' case is and for the same measured reason: nearly every corpus
        // card whose text is "VERB a unit, then VERB something else" has one of these nested
        // shapes and no pronoun at all, so an unconditional mint would put a bindingId on
        // hundreds of them and change nothing but the file.
        if ($antecedentBindingId === null && $chooseBindingIds === [] && $steps !== []
            && $this->hasDanglingTargetBinding($steps)
        ) {
            $antecedentBindingId = $this->mintAntecedentInsideWrapper($steps[0]);
        }

        // "you may discard 1 and exhaust me to PLAY A READY REFLECTION UNIT TOKEN there. IT
        // becomes a copy of another unit there. Give IT [Temporary]." (Deceiver unl-199-219
        // and two reprints) - the object both pronouns mean is one this ability MADE, and it
        // is not in steps[0]: that slot holds the optional discard.
        //
        // Scanned across every step, unlike the antecedent search above, and safe to scan
        // that widely for the reason the pool search already is - a created token is
        // unmistakable. Nothing else in an effect brings a new object into existence, so
        // there is no second candidate for the scan to pick wrongly between.
        //
        // Still gated on a dangling reference existing, so the ~30 corpus cards that create a
        // token and never mention it again keep their bindingId null.
        if ($antecedentBindingId === null && $chooseBindingIds === []
            && $this->hasDanglingTargetBinding($steps)
        ) {
            $antecedentBindingId = $this->mintCreatedTokenBinding($steps);
        }

        // "reveal the top card of your Main Deck. If it's a spell, draw
        // it." (sfd-041-221; the SAME shape recurs wrapped in an "If you
        // do,"-merged cost_gated for Diana, Lunari unl-079-219/
        // unl-079a-219) - ActionEffectParser::tryParseRevealTop() already
        // assigns its OWN fixed 'reveal_target_1' bindingId to every
        // revealed-top-of-deck target (see that method's own docblock), so
        // the "assign a fresh binding" branch just above never fires here
        // (its bindingId===null guard is deliberately false the moment
        // tryParseRevealTop built the target) - the binding exists, it was
        // simply never adopted as this sequence's antecedent. Recurses
        // through 'cost_gated'/'sequence' wrappers around steps[0] (never
        // past it - same one-sentence-of-antecedent scope as the branch
        // above) to find whichever already-bound target sits inside,
        // skipping any target-less leaf leg (e.g. Diana's own bare
        // "[Predict]" action, no target at all) along the way.
        if ($antecedentBindingId === null && $chooseBindingIds === [] && $steps !== []) {
            $antecedentBindingId = $this->findAlreadyBoundBindingId($steps[0]);
        }

        // "Choose an opponent. They guess a card type. REVEAL THE TOP CARD of your Main Deck. If IT has that type,
        // recycle IT. Otherwise, draw IT." (Scrutinizing Scope rad-064-167, task-228) - the reveal of the step above,
        // whose fixed 'reveal_target_1' the search just above never adopts here: steps[0] is the Choose of a PLAYER,
        // which no card pronoun can mean (rule 355.9.a: a player is not a card). Only when every Choose of the
        // sentence designates a player, and only on the step right after a one-card reveal of a deck's top.
        if ($antecedentBindingId === null && $chooseBindingIds !== [] && $this->choosesOnlyPlayers($steps)) {
            foreach ($steps as $at => $step) {
                if ($at > 0 && $this->revealsOneTopCard($steps[$at - 1]) && $this->hasDanglingTargetBinding($step)) {
                    $steps[$at] = $this->fillDanglingTargetBindings($step, 'reveal_target_1', false);
                }
            }
        }

        // "BANISH A FRIENDLY UNIT, then play IT, ignoring its cost." (Portal Rescue
        // ogn-102-298; and with an owner too - "then ITS OWNER plays IT" - on Arcane Shift
        // sfd-200-221, Thrill of the Hunt unl-184-219, Temporal Breach ven-066-166).
        //
        // The object every pronoun means is the one the COST named, and a cost's target is
        // the one target-bearing position the two antecedent searches above cannot see:
        // the first assigns onto `steps[0]['target']`, which a cost_gated step does not
        // have (its object lives at `cost.target`), and findAlreadyBoundBindingId descends
        // into `then`, i.e. past the cost rather than into it. So all four cards paid the
        // cost, played "it", and left "it" pointing at nothing.
        //
        // That the cost's object IS the antecedent is not an inference from word order:
        // rule 356's payment names a specific game object, and the effect that follows can
        // only be talking about that one - there is no other unit in the sentence.
        //
        // Same narrowness as the 'modifier' branch above, for the same reason: minted only
        // when a later step really carries a dangling reference. Without that test every
        // "banish a unit to do X" card in the corpus would grow a bindingId no pronoun ever
        // reads.
        if ($antecedentBindingId === null && $chooseBindingIds === [] && $steps !== []
            && ($steps[0]['kind'] ?? null) === 'cost_gated'
        ) {
            $costTarget = $steps[0]['cost']['target'] ?? null;
            $shapeOk = is_array($costTarget)
                && ($costTarget['reference'] ?? null) === null
                && ($costTarget['filter'] ?? []) !== []
                && ($costTarget['bindingId'] ?? null) === null;
            if ($shapeOk && $this->hasDanglingTargetBinding($steps)) {
                $antecedentBindingId = 'binding_' . $this->nextBindingId++;
                $steps[0]['cost']['target']['bindingId'] = $antecedentBindingId;
            }
        }

        // "Look at the top 3 cards of your Main Deck. You may choose a card from among THEM
        // and draw IT. Put THE REST into your trash." (Lightning Rush, and the same shape on
        // ~20 more printings) - one sequence, two object antecedents. "Them" and "the rest"
        // are the three-card POOL that step 0 established; "it" is the ONE card picked out of
        // it. A single antecedent per sequence cannot say both, and saying only the pool is
        // what the corpus did until now: every one of those cards read "draw the top 3 cards".
        //
        // Which one a pronoun means is decided by its SLOT, the same way actor and object are
        // told apart above: `fromAmong` is by definition the pool a selection is made FROM, so
        // it can only be the pool, and everything else refers to the selection. Claimed first
        // for the same reason the actor pass runs first - whichever pass runs last would
        // otherwise win every contested slot.
        // Scanned across ALL steps, unlike the antecedent search above which deliberately
        // stops at steps[0]. A pool need not open the sentence: Baited Hook is "Kill a
        // friendly unit. LOOK AT THE TOP 5 CARDS... you may banish a unit from among them...
        // then play IT" - restricting the search to steps[0] found no pool, skipped the mint,
        // and let "it" fall back to naming all five cards. The shape test is what makes the
        // wider scan safe; nothing else in the schema looks like a bound, quantified target
        // drawn from the top of a main deck.
        // "Kill a friendly unit. ... a unit that has Might up to 1 more than THE KILLED UNIT"
        // (Baited Hook, task-158) - resolved before any pool or antecedent pass can claim it.
        $steps = $this->resolveKilledUnitReferences($steps);

        foreach ($choseExactlyOneAt as $at) {
            if (isset($steps[$at])) {
                $steps[$at] = $this->exactlyOneFromThePool($steps[$at]);
            }
        }

        $poolAntecedentBindingId = null;
        foreach ($steps as $step) {
            $poolAntecedentBindingId = $this->findPoolBindingId($step);
            if ($poolAntecedentBindingId !== null) {
                break;
            }
        }

        // "You may REVEAL A UNIT from among them and draw IT. Recycle the rest." (Ivern,
        // Rift Herald, Ornn, Fate Weaver, Wild Claw, Double Trouble, and more) - the same two
        // antecedents as Lightning Rush above, except the selection is an ACTION's target
        // rather than a Choose step, so it never got a bindingId and there was nothing for
        // "it" to point at. The pool won by default and every one of these cards read "draw
        // the top N cards" - structurally valid, silently wrong, exactly the failure mode this
        // pipeline keeps producing.
        //
        // Minting one now, under the same narrowness as the 'modifier' branch above: only when
        // a pool exists, only when no Choose already answers, and only when a later step
        // actually carries a dangling reference OUTSIDE a fromAmong slot to fill. Without that
        // last condition this would spray a bindingId onto every "look at the top N, recycle
        // the rest" card whose text never says "it" at all.
        //
        // The id is a FIXED name, not one drawn from $nextBindingId, for the same reason
        // `reveal_target_1` and `cost_gated_choice_1` already are: that counter is shared
        // across the whole corpus run, so consuming one extra id here renumbered the bindings
        // of every card parsed afterwards - 245 artifacts rewritten for two real changes,
        // with the dangling counter flat. A diff that large around an unmoved number is an
        // error signal in itself, and this one was pure churn hiding the actual result.
        // "Look at the top 2 cards of your Main Deck. DRAW ONE and recycle the other."
        // (Called Shot; also "you may PLAY ONE" on Rek'Sai x2 and Void Burrower.) Here the
        // selection is not a step of its own at all - it is the bare word "one" hanging off
        // an otherwise target-less action, which no target parser claims, so it sat in
        // _unparsedContext and the action read as "draw" with nothing said about what.
        //
        // Rewritten into the selection it means, which then flows through the same pool
        // machinery as every other shape below rather than being a second path: one card,
        // no filter, drawn `fromAmong` the pool. The word is removed from _unparsedContext
        // because it is now represented - leaving it would keep reporting a loss that no
        // longer happens.
        if ($poolAntecedentBindingId !== null) {
            $steps = array_map(
                fn (array $step): array => $this->expandBareOneSelection($step, $poolAntecedentBindingId),
                $steps,
            );
            // "Look at the top 2 cards of your Main Deck, DRAW 1 and recycle THE OTHER." (Encore rad-152-167,
            // task-214) - Called Shot's "draw one" with a digit: the count is lexed as an AMOUNT, so the draw read
            // as "draw the top card" while the recycle took the pool. Only when a later step recycles the rest
            // of that same pool is the draw a selection from it - "[Predict 5]. Draw 2." (Clairvoyance) stays.
            if ($this->recyclesFromPool($steps, $poolAntecedentBindingId)) {
                $steps = array_map(
                    fn (array $step): array => $this->drawnFromPool($step, $poolAntecedentBindingId),
                    $steps,
                );
            }
        }

        // The condition used to also require the object antecedent to BE the pool, on the
        // assumption that a sequence with a pool has nothing else to point at. Baited Hook
        // disproves it: "Kill a friendly unit. Look at the top 5 cards... you may banish a
        // unit from among them... and play IT." The killed unit is bound first and became the
        // antecedent, the pool is a separate binding, and "it" is neither - it is the banished
        // card. Requiring the two to coincide skipped the mint and left "play it" naming the
        // unit the ability had just killed.
        //
        // What actually licenses the mint is the shape found below: an unbound selection drawn
        // from the pool. When one exists, it is what a later pronoun means, whatever else the
        // sequence happened to bind earlier.
        if ($poolAntecedentBindingId !== null
            && $this->hasDanglingSelectionReference(array_slice($steps, 1))
            && $this->bindPoolSelection($steps, self::POOL_SELECTION_BINDING_ID)
        ) {
            $antecedentBindingId = self::POOL_SELECTION_BINDING_ID;
        }

        if ($poolAntecedentBindingId !== null && $poolAntecedentBindingId !== $antecedentBindingId) {
            $steps = array_map(
                fn (array $step): array => $this->fillDanglingPoolBindings($step, $poolAntecedentBindingId),
                $steps,
            );
        }

        // "FOR EACH FRIENDLY UNIT, you may spend ITS buff to ready IT." (Overt Operation
        // ogn-153-298) - a pronoun inside a for_each body means the item being iterated, and
        // nothing else can: the loop rebinds it on every pass. `each.bindingId` already names
        // it ('each_item'), but no pass looked there, so the ready targeted nothing.
        //
        // Runs before every sequence-wide pass below for the same reason the actor pass runs
        // before the object one: the innermost binder must win its own body, or a Choose from
        // an earlier step answers a pronoun that the loop had already claimed.
        $steps = array_map(
            fn (array $step): array => $this->fillForEachIteratorBindings($step),
            $steps,
        );

        // Order matters: the actor pass claims the "who" slots first, so the object pass that
        // follows finds nothing left there and keeps its existing behaviour everywhere else.
        // Running it second would let the object win every race, which is precisely the bug
        // ("the played unit pays the energy") the slot split exists to prevent.
        if ($actorAntecedentBindingId !== null) {
            $steps = array_map(
                fn (array $step): array => $this->fillDanglingActorBindings($step, $actorAntecedentBindingId),
                $steps,
            );
        }

        // A place pronoun may only bind to a place. "When I move to a battlefield, you may
        // move an enemy unit to THAT BATTLEFIELD" (Irresistible Faefolk unl-112-219): the
        // object antecedent here is the enemy unit, and letting it answer made the
        // destination be the unit being moved. The pass is otherwise slot-blind, so it needs
        // telling - the same WHERE/WHAT split fillEventParams already makes for the trigger's
        // own parameters, applied to the sequence's antecedent.
        //
        // A refusal, not a redirection: what "that battlefield" means here is the destination
        // the trigger's own move ended at, which `move_completed` declares as one of TWO
        // location parameters (`from_location`, `to_location`) and the index therefore
        // answers null for, on purpose. Left dangling, it stays visible in report-gaps; filled
        // from the nearest object, it would read as settled and be wrong.
        //
        // The permission is real and not merely theoretical: "Choose a battlefield and an
        // enemy unit THERE" (Crescent Strike unl-072-219) binds its place pronoun to a chosen
        // battlefield, which this allows because that antecedent IS one.
        // "Move a unit you control TO A BATTLEFIELD YOU CONTROL. … to THE SAME BATTLEFIELD."
        // (Call to Battle unl-101-219), "…to all enemy units AT A BATTLEFIELD, then move your
        // unit THERE." (Stormbringer ogn-250-298), "Give a friendly unit AT A BATTLEFIELD +2
        // [M] for each enemy unit THERE." (Against the Odds sfd-001-221), "Move an enemy unit
        // TO A BATTLEFIELD where you have units. If you have exactly two units THERE…" (Shadow
        // Dash ven-148-166).
        //
        // The same place antecedent as the Choose case above, named by an earlier step's ZONE
        // instead of by a Choose. Nothing minted a binding for it, so five cards' place
        // pronouns had nowhere to point even though the battlefield they mean is right there
        // in the sentence.
        //
        // Gated on a dangling reference actually sitting in a location slot - not merely on
        // one existing somewhere - so a card that names a battlefield and then says nothing
        // about it keeps its target unbound.
        if ($placeAntecedentBindingId === null && $this->hasDanglingPlaceBinding($steps)) {
            $placeAntecedentBindingId = $this->mintZoneLocationBinding($steps);
        }

        // The place antecedent runs FIRST, for the same reason the actor and pool passes do:
        // whichever pass runs last takes every slot the earlier ones left, so the one with the
        // narrower claim has to go first. `antecedentIsPlace: true` is what confines it to
        // location slots - it cannot answer an object pronoun.
        if ($placeAntecedentBindingId !== null) {
            $steps = array_map(
                fn (array $step): array => $this->fillDanglingPlaceBindings($step, $placeAntecedentBindingId),
                $steps,
            );
        }

        // "Then, IF I AM AT A BATTLEFIELD, buff all other friendly units THERE." (Peak
        // Guardian ogn-223-298) - the battlefield this "there" means is named by the
        // CONDITION, not by any selection, so both passes above find nothing to point at.
        //
        // Resolved to the existing `is_at_my_battlefield` predicate rather than to a minted
        // binding, because that is what the sentence says: the condition establishes only
        // that the source is somewhere, and "there" is wherever that turns out to be - the
        // same referent the bare word "here" has, which TargetPhraseParser already maps to
        // this exact condition. Minting an indefinite battlefield here (the shape used for
        // "at a battlefield" above) would have been wrong: it would let the buff land on a
        // battlefield the source is not at.
        if ($this->hasDanglingPlaceBinding($steps)) {
            $steps = array_map(
                fn (array $step): array => $this->resolvePlaceToSourceBattlefield($step),
                $steps,
            );
        }

        // A "the place is an OBJECT's location" fallback belongs here by shape - "Banish a
        // unit, then its owner plays it TO THE SAME LOCATION" (Temporal Breach ven-066-166)
        // means where the banished unit was - but NOT by timing, and it was written here and
        // moved for that reason.
        //
        // This parser runs before AstAssembler's event-parameter pass, so a fallback at this
        // point pre-empts it: "When I move to a battlefield, you may move an enemy unit to
        // THAT BATTLEFIELD" (Irresistible Faefolk unl-112-219) became the enemy unit's
        // location instead of `move_completed.to_location`, which is the exact reading the
        // refusal documented above exists to prevent. SemanticCompletenessTest failed on it,
        // which is what it is for - the same lesson, and the same landing place, as the
        // `self` fallback recorded below.

        $steps = self::bindForwardChoice($steps);

        if ($antecedentBindingId !== null) {
            $antecedentIsPlace = $this->bindingNamesBattlefield($steps, $antecedentBindingId);
            $steps = array_map(
                fn (array $step): array => $this->fillDanglingTargetBindings($step, $antecedentBindingId, $antecedentIsPlace),
                $steps,
            );
        }

        $steps = $this->expandRemainderOverSeveralChoices($steps);

        // A "fill anything still dangling with `self` when an earlier step targets the source"
        // fallback belongs HERE by shape - "Choose a player. They gain control of THIS and
        // recall IT" (Glowstone ven-133-166) means the source both times - but NOT by timing,
        // and it was tried here and reverted for that reason.
        //
        // This parser runs before AstAssembler's event-parameter pass, so a fallback at this
        // point pre-empts it: "When you buff a friendly unit, … ready IT" (Mistfall
        // ogn-152-298) became the source instead of `unit_buffed.unit`, and "replace THAT
        // BATTLEFIELD" (Green Father) became the source instead of `conquered.battlefield`.
        // The dangling counter fell by eight and two verified meanings broke with it -
        // PronounAntecedentTest and SemanticCompletenessTest both failed, which is exactly
        // what they exist for.
        //
        // Whoever fills last must be whoever knows the trigger, so this belongs in
        // AstAssembler after the event params, not in the sequence parser. Left undone rather
        // than done in the wrong place.

        if (count($steps) === 1) {
            return $steps[0];
        }

        return ['kind' => 'sequence', 'steps' => $steps];
    }

    /**
     * Collects every Choose step's bindingId in a built sequence, descending
     * through 'conditional' (then/else) and nested 'sequence' wrappers.
     *
     * Descending was added for Tomb-Raider Barbara (ven-037-166): "When you
     * play me, IF YOU CONTROL 7 OR MORE RUNES, choose an enemy gear. If it's
     * [Empowered], disempower it. Otherwise, kill it." - the intervening
     * condition puts the Choose inside a conditional's 'then', so the flat
     * top-level scan this used to be found no antecedent at all and both
     * "it"s stayed dangling, silently, with zero diagnostics. Nothing about
     * being conditional makes a Choose a worse antecedent: if the branch did
     * not run there is no "it" to resolve either.
     *
     * The caller's "exactly one Choose in the whole sequence" guard is
     * unchanged and now covers the nested ones too, so an ambiguous
     * two-Choose effect still resolves to no antecedent rather than a guess.
     *
     * @param list<array<string, mixed>> $steps
     * @return list<string>
     */
    private function collectChooseBindingIds(array $steps): array
    {
        $found = [];
        foreach ($steps as $step) {
            $kind = $step['kind'] ?? null;
            if ($kind === 'choose' && ($step['target']['bindingId'] ?? null) !== null) {
                $found[] = $step['target']['bindingId'];
                continue;
            }
            if ($kind === 'conditional') {
                foreach (['then', 'else'] as $branch) {
                    if (is_array($step[$branch] ?? null)) {
                        $found = [...$found, ...$this->collectChooseBindingIds([$step[$branch]])];
                    }
                }
                continue;
            }
            if ($kind === 'sequence' && is_array($step['steps'] ?? null)) {
                $found = [...$found, ...$this->collectChooseBindingIds($step['steps'])];
                continue;
            }
            // "You may CHOOSE a card from among them and draw it" (Lightning Rush) - the same
            // argument as the 'conditional' descent above, for the wrapper that makes the
            // choice optional: if the optional was declined there is no "it" to resolve
            // either. Descending here was tried once WITHOUT the pool pass below and reverted,
            // because a Choose found here pre-empts the findAlreadyBoundBindingId() fallback
            // that "them" and "the rest" depend on - it fixed "it" and broke both of those.
            // Safe now: the pool slots are claimed before this antecedent is ever applied.
            foreach (['effect', 'then'] as $branch) {
                if (is_array($step[$branch] ?? null)) {
                    $found = [...$found, ...$this->collectChooseBindingIds([$step[$branch]])];
                }
            }
        }

        return array_values(array_unique($found));
    }

    /**
     * Finds the first already-assigned (non-null) TargetNode.bindingId
     * inside a single built step, recursing through 'cost_gated' (via
     * 'then'), 'optional' (via 'effect') and 'sequence' (via 'steps', first
     * match wins) wrappers only - never into a 'conditional'/'modifier'/etc.,
     * since those aren't the shapes tryParseRevealTop()'s fixed
     * 'reveal_target_1' binding (or any other leaf-assigned binding) can
     * appear under for steps[0] in the corpus today. Companion to the "assign
     * a fresh binding" branch just above it in parse() - that one is for a
     * target with NO bindingId yet; this one is for a target that ALREADY has
     * one from a leaf parser, which the other branch's bindingId===null guard
     * deliberately skips.
     *
     * Deliberately NOT widened to 'optional'. Tried, measured, reverted: Rek'Sai needs it
     * (its whole pool step is optional, so "the rest" had nothing to point at), but this
     * helper answers "any binding at all", and inside an optional that is as likely to be a
     * COST as a selection - it handed Deceiver's "it" the card discarded to pay for the token
     * ("discard 1 and exhaust me to play a Reflection token. IT becomes a copy...") and Star
     * Spring's "they" a move target. Five cards broken for one fixed. What Rek'Sai actually
     * needs is a POOL, and findPoolBindingId() below looks for that shape by name.
     *
     * @param mixed $step
     */
    /**
     * Mints an antecedent binding on the object named INSIDE a wrapper step, and returns it.
     *
     * Companion to the plain `$steps[0]['target']` assignment in parse(), for the cases where
     * the object-naming node is one or more wrappers down. Descends only through the FIRST
     * branch of each wrapper — the same one-sentence antecedent scope the flat case keeps —
     * and stops at the first node that can carry a binding:
     *
     *  - an `action` whose target is a real filtered selection (not itself a pronoun, not the
     *    empty filter of a bare self-target, and not already bound);
     *  - a `create_token`, whose bindingId names the object it just made.
     *
     * Returns null rather than descending past either, so a wrapper whose first branch names
     * nothing leaves the reference dangling and visible instead of reaching further down the
     * tree for a plausible-looking object the sentence never mentioned.
     *
     * @param array<string, mixed>|mixed $step
     */
    /**
     * Whether some reference sitting in a LOCATION slot is still dangling.
     *
     * Distinct from hasDanglingTargetBinding, which asks whether any reference is: a place
     * pronoun with nowhere to point is the only thing a place antecedent can help, and
     * minting one for an object pronoun would put a battlefield where a unit belongs.
     *
     * @param array<string, mixed>|mixed $node
     */
    private function hasDanglingPlaceBinding($node, bool $inLocationSlot = false): bool
    {
        if (!is_array($node)) {
            return false;
        }

        if ($inLocationSlot && ($node['role'] ?? null) === 'target_binding'
            && array_key_exists('targetBindingId', $node) && $node['targetBindingId'] === null
        ) {
            return true;
        }

        $here = $inLocationSlot || $this->filtersOnlyBattlefields($node);
        foreach ($node as $key => $value) {
            if ($this->hasDanglingPlaceBinding($value, $here || $key === 'location')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Mints a binding on the first battlefield an earlier step's zone names.
     *
     * The candidate is a TargetNode that filters for battlefields, has no binding yet and is
     * not itself a pronoun (`reference === null`) - the same shape test the object antecedent
     * search uses, applied to places. Sitting inside a `zone`/`toZone`/`fromZone` is what
     * makes it a location rather than a selection, and the search reaches it there.
     *
     * @param list<array<string, mixed>> $steps mutated in place
     */
    private function mintZoneLocationBinding(array &$steps): ?string
    {
        $minted = null;
        $visit = function (&$node) use (&$visit, &$minted): void {
            if (!is_array($node) || $minted !== null) {
                return;
            }
            if ($this->filtersOnlyBattlefields($node)
                && ($node['bindingId'] ?? null) === null
                && ($node['reference'] ?? null) === null
            ) {
                $node['bindingId'] = 'binding_' . $this->nextBindingId++;
                $minted = $node['bindingId'];

                return;
            }
            foreach ($node as $key => $value) {
                if (is_array($value)) {
                    $visit($node[$key]);
                }
            }
        };
        foreach ($steps as $index => $step) {
            $visit($steps[$index]);
        }

        return $minted ?? $this->mintImplicitBattlefieldLocation($steps);
    }

    /**
     * Names the battlefield that "…at a battlefield" only ever mentioned as somebody's zone.
     *
     * "Deal damage … to all enemy units AT A BATTLEFIELD, then move your unit THERE."
     * (Stormbringer ogn-250-298), "Give a friendly unit AT A BATTLEFIELD +2 [M] this turn for
     * each enemy unit THERE." (Against the Odds sfd-001-221).
     *
     * Both were already named in mintZoneLocationBinding's own comment as cards it covered,
     * and neither was: an unqualified "at a battlefield" produces
     * `zone = {zoneId: 'battlefield', location: null}` - a zone KIND, with no TargetNode
     * anywhere for the pronoun to point at. The pass above searches for a node and found
     * none, so both cards' "there" stayed dangling while the comment claimed otherwise. The
     * distinction that hid it: "a battlefield YOU CONTROL" (Call to Battle) and "a
     * battlefield WHERE YOU HAVE UNITS" (Shadow Dash) DO build a node, because the qualifier
     * forces one - so the two shapes look identical in the text and differ in the tree.
     *
     * The location node is materialised rather than the reference redirected, because
     * `location: null` is the absence of a filter, not a claim that no battlefield was
     * named - the sentence named one, indefinitely. Writing it down as
     * `determiner: 'a'` over the battlefield card type states exactly what the words say.
     *
     * Only reached when no real battlefield selection exists, and only under the caller's
     * gate (a place pronoun is actually dangling somewhere), so a card that says "at a
     * battlefield" and never refers back to it is left exactly as it was. `location === null`
     * also keeps the search off the zone the dangling reference itself sits in.
     *
     * @param list<array<string, mixed>> $steps mutated in place
     */
    private function mintImplicitBattlefieldLocation(array &$steps): ?string
    {
        $minted = null;
        $visit = function (&$node) use (&$visit, &$minted): void {
            if (!is_array($node) || $minted !== null) {
                return;
            }
            if (($node['zoneId'] ?? null) === 'battlefield'
                && array_key_exists('location', $node) && $node['location'] === null
            ) {
                $minted = 'binding_' . $this->nextBindingId++;
                $node['location'] = [
                    'bindingId' => $minted,
                    'determiner' => 'a',
                    'quantity' => null,
                    'filter' => [
                        'cardTypeIds' => ['battlefield'],
                        'tags' => [],
                        'lacksTags' => [],
                        'controller' => null,
                        'namedConditions' => [],
                        'lacksNamedConditions' => [],
                        'hasKeywordIds' => [],
                        'excludes' => null,
                        'statComparisons' => [],
                        'hasNamedTag' => null,
                    ],
                    'zone' => null,
                    'reference' => null,
                ];

                return;
            }
            foreach ($node as $key => $value) {
                if (is_array($value)) {
                    $visit($node[$key]);
                }
            }
        };
        foreach ($steps as $index => $step) {
            $visit($steps[$index]);
        }

        return $minted;
    }

    /**
     * Parses one half of an "and"-joined pair, allowing that half to carry its own subject.
     *
     * "THEY REVEAL their hand and YOU CHOOSE a Mind card from it." (Decree of Strength
     * ven-085-166) - both clauses open with a pronoun subject, and the wrapper parser has no
     * notion of one, so BOTH halves came back unresolved and the split refused a sentence it
     * was otherwise right about. The subject is stripped and re-attached exactly as
     * parseWithPossiblePronounSubject does it for a whole sentence; that method runs the
     * split BEFORE it reaches its own subject handling, so the two could never cooperate
     * without this.
     *
     * The plain wrapper is still tried first, so every clause that already parsed keeps
     * parsing the same way - this only adds a second attempt where there used to be a
     * refusal.
     *
     * @param list<LexicalToken>        $clause  punctuation already filtered out
     * @param array<string, mixed>|null $subject set to the clause's own subject, if it had one
     *
     * @return array<string, mixed>
     */
    private function parseCoordinatedClause(array $clause, ?array &$subject = null): array
    {
        $effect = $this->wrapperParser->parse($clause);
        if (($effect['kind'] ?? null) !== 'unresolved') {
            return $effect;
        }

        $subjectMatch = $this->subjectParser->parse($clause);
        if ($subjectMatch === null) {
            return $effect;
        }

        $withSubject = $this->wrapperParser->parse(array_slice($clause, $subjectMatch['consumed']));
        if (($withSubject['kind'] ?? null) === 'unresolved') {
            return $withSubject;
        }

        $subject = $subjectMatch['reference'];
        if (($withSubject['kind'] ?? null) === 'action') {
            $withSubject['source'] = $subject;
            $withSubject = $this->pointOwnZoneAtSubject($withSubject, $subject);
        }

        return $withSubject;
    }

    /**
     * "Each player chooses 2 units, 2 gear, 2 runes, and 2 cards in their hands. RECYCLE THE
     * REST." (Divine Judgment ogn-244-298)
     *
     * "The rest" normally names the remainder of ONE pool, and `fromAmong` points at it. Here
     * there are FOUR selections and four implicit pools, so no single node can be the pool -
     * the reference stayed dangling, and the card's whole second sentence said nothing.
     *
     * Rewritten as the four instructions it is: for each selection, everything matching THAT
     * selection's own filter except what was chosen from it. `excludes` with
     * role='target_binding' is the schema's existing way to say that, so nothing new is
     * needed - what was missing was the observation that "the rest" distributes over the
     * choices rather than naming a fifth thing.
     *
     * Deliberately narrow: it runs only on a remainder step that no pool pass could fill,
     * beside two or more Chooses that each carry a real filter. A single-pool card never
     * reaches it, and neither does a card whose "the rest" already resolved.
     *
     * @param list<array<string, mixed>> $steps
     *
     * @return list<array<string, mixed>>
     */
    private function expandRemainderOverSeveralChoices(array $steps): array
    {
        $selections = [];
        $collect = static function ($node) use (&$collect, &$selections): void {
            if (!is_array($node)) {
                return;
            }
            // A zone counts as a discriminator as much as a card type does: the fourth
            // selection on Divine Judgment is "2 CARDS IN THEIR HANDS", whose filter names no
            // type at all - requiring one dropped it, and the hand cards silently stopped
            // being recycled while the other three categories were.
            if (($node['kind'] ?? null) === 'choose'
                && is_string($node['target']['bindingId'] ?? null)
                && is_array($node['target']['filter'] ?? null)
                && (($node['target']['filter']['cardTypeIds'] ?? []) !== []
                    || is_array($node['target']['zone'] ?? null))
            ) {
                $selections[] = $node['target'];
            }
            foreach ($node as $value) {
                $collect($value);
            }
        };
        $collect($steps);
        if (count($selections) < 2) {
            return $steps;
        }

        $expanded = [];
        foreach ($steps as $step) {
            $remainder = $step['target'] ?? null;
            $isRemainder = ($step['kind'] ?? null) === 'action'
                && is_array($remainder)
                && ($remainder['determiner'] ?? null) === 'each'
                && ($remainder['fromAmong']['role'] ?? null) === 'target_binding'
                && array_key_exists('targetBindingId', $remainder['fromAmong'])
                && $remainder['fromAmong']['targetBindingId'] === null;
            if (!$isRemainder) {
                $expanded[] = $step;

                continue;
            }

            foreach ($selections as $selection) {
                $perType = $step;
                unset($perType['target']['fromAmong']);
                $perType['target']['filter'] = [
                    ...$selection['filter'],
                    'excludes' => ['role' => 'target_binding', 'targetBindingId' => $selection['bindingId']],
                ];
                $perType['target']['zone'] = $selection['zone'] ?? null;
                $expanded[] = $perType;
            }
        }

        return $expanded;
    }

    /**
     * Splits "SUBJECT verbs A, verbs B, then verbs C." into three sentences sharing SUBJECT.
     *
     * "Each player LOOKS AT the top 5 cards of their Main Deck, CHOOSES ONE, then RECYCLES
     * THE REST." (Promising Future ogn-115-298) - one sentence, three instructions. Only the
     * first was ever read: the loop below hands whole sentences to one parser each, and the
     * subject-stripping path works on a punctuation-FILTERED token list, so the commas that
     * separate the clauses are gone before anything can act on them.
     *
     * Done as a SENTENCE-LEVEL normalisation rather than a new parse path, and that is the
     * point: "chooses one" and "recycles the rest" are pool anaphora that only the loop's own
     * machinery resolves (isChoose, the `fromAmong` pool passes, the bare-"one" expansion).
     * Splitting the sentence hands each clause to that machinery as if the card had printed
     * three sentences; parsing them here instead would need a second copy of all of it.
     *
     * The subject is COPIED onto each new sentence, because the clauses share it and each
     * parser expects to find one. A clause must open with a verb (behind an optional "then")
     * to count - a comma inside a single clause ("a unit, a gear, and a rune") never does.
     *
     * @param list<list<LexicalToken>> $sentences
     *
     * @return list<list<LexicalToken>>
     */
    private function expandCommaSeparatedVerbClauses(array $sentences): array
    {
        $expanded = [];
        foreach ($sentences as $sentence) {
            $grantThen = $this->splitGrantThenInstruction($sentence) ?? $this->splitTrailingChoose($sentence)
                ?? $this->splitChooseThenModes($sentence);
            if ($grantThen !== null) {
                array_push($expanded, ...$grantThen);

                continue;
            }

            $subjectMatch = $this->subjectParser->parse($sentence);
            $clauses = $subjectMatch === null
                ? null
                : $this->splitVerbClausesAfterSubject($sentence, $subjectMatch['consumed']);
            if ($clauses === null) {
                $expanded[] = $sentence;

                continue;
            }

            [$subjectTokens, $bodies] = $clauses;
            foreach ($bodies as $position => $body) {
                $expanded[] = $position === 0 ? [...$subjectTokens, ...$body] : [...$subjectTokens, ...$body];
            }
        }

        return $expanded;
    }

    /**
     * <a id="un-grant-puis-une-instruction"></a>
     * « *give another friendly unit +3 [M] this turn, THEN recycle me if I was played from face down* »
     * (`Elnuk Herd` rad-081-167, task-213) — an imperative grant followed by a SECOND instruction after
     * « *, then* » (the sequence of 359.2.b). `splitVerbClausesAfterSubject()` needs a subject the
     * imperative « *Give* » does not have, and `ModifierGrantParser` has no concept of a following
     * instruction: the whole tail was consumed and tarifed at `ModifierGrantParser::trailingClause`.
     *
     * The same SENTENCE-LEVEL normalisation as the subject split above — two sentences, as if the card had
     * printed a full stop — and only on the tell that makes it unambiguous: the sentence opens on the
     * Modifier « *give* », and a comma is followed by « *then* » and an ACTION. `En Garde`'s « *, then an
     * additional +1* » carries no verb after « *then* » and stays with its own branch.
     *
     * @param list<LexicalToken> $sentence
     *
     * @return list<list<LexicalToken>>|null
     */
    private function splitGrantThenInstruction(array $sentence): ?array
    {
        $words = array_values(array_filter(
            $sentence,
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));
        $first = $words[0] ?? null;
        if ($first === null || $first->type !== LexicalTokenType::Modifier
            || mb_strtolower($first->canonical ?? $first->raw) !== 'give'
        ) {
            return null;
        }

        foreach ($sentence as $index => $token) {
            $then = $sentence[$index + 1] ?? null;
            $verb = $sentence[$index + 2] ?? null;
            if ($index > 0 && $token->type === LexicalTokenType::Punctuation && $token->raw === ','
                && $then !== null && mb_strtolower($then->canonical ?? $then->raw) === 'then'
                && $verb !== null && $verb->type === LexicalTokenType::Action
            ) {
                return [array_slice($sentence, 0, $index), array_slice($sentence, $index + 2)];
            }
        }

        return null;
    }

    /**
     * <a id="une-designation-puis-des-modes"></a>
     * « *Choose a friendly unit, THEN CHOOSE ONE — / Move it to an open battlefield. / Give it [Ganking] …* » (`Demon
     * Shade` rad-102-167, task-227) — a Choose (355.5) whose object the bulleted modes that follow read (355.3). The
     * whole tail was the Choose's residue, consumed and avowed (`unrecordedRestriction`), and the modes were lost with
     * it. The same SENTENCE-LEVEL normalisation as above: the Choose becomes the sentence the card could have printed,
     * and « *choose one —* » opens its own, read by `tryParseChooseOneOption()` like any other — only on the tell
     * « *, then choose one|two —* » after an object Choose.
     *
     * @param list<LexicalToken> $sentence
     *
     * @return list<list<LexicalToken>>|null
     */
    private function splitChooseThenModes(array $sentence): ?array
    {
        $canon = static fn (?LexicalToken $t): ?string => $t === null ? null : mb_strtolower($t->canonical ?? $t->raw);
        if ($canon($sentence[0] ?? null) !== 'chosen') {
            return null;
        }

        foreach ($sentence as $index => $token) {
            if ($index > 1 && $token->type === LexicalTokenType::Punctuation && $token->raw === ','
                && $canon($sentence[$index + 1] ?? null) === 'then'
                && $canon($sentence[$index + 2] ?? null) === 'chosen'
                && in_array($canon($sentence[$index + 3] ?? null), ['one', 'two'], true)
                && ($sentence[$index + 4] ?? null)?->raw === '—'
            ) {
                return [array_slice($sentence, 0, $index), array_slice($sentence, $index + 2)];
            }
        }

        return null;
    }

    /**
     * <a id="un-choose-en-fin-de-liste"></a>
     * « *discard your hand, kill this, AND CHOOSE AN OPPONENT. They score 1 point.* » (`Zero Point Inflection`
     * rad-069-167, task-218) — the last item of an imperative list is a CHOOSE (355.5), which the Lexer reads as a
     * Target and not as an Action: the list machinery left it trailing in the previous action's
     * `_unparsedContext`, and « *They* » of the next sentence lost its antecedent. The same SENTENCE-LEVEL
     * normalisation as above — the choose becomes the sentence the card could have printed (« *Choose an
     * opponent.* »), read by the loop's `isChoose()` branch like any other — and only on the unambiguous tell: a
     * comma, an optional « *and* », then the choose token.
     *
     * @param list<LexicalToken> $sentence
     *
     * @return list<list<LexicalToken>>|null
     */
    private function splitTrailingChoose(array $sentence): ?array
    {
        foreach ($sentence as $index => $token) {
            if ($index === 0 || $token->type !== LexicalTokenType::Punctuation || $token->raw !== ',') {
                continue;
            }

            $next = $sentence[$index + 1] ?? null;
            $at = $next !== null && mb_strtolower($next->canonical ?? $next->raw) === 'and' ? $index + 2 : $index + 1;
            $choose = $sentence[$at] ?? null;

            $determiner = $sentence[$at + 1] ?? null;
            $player = $sentence[$at + 2] ?? null;
            $listed = array_filter(
                array_slice($sentence, 0, $index),
                static fn (LexicalToken $t): bool => $t->type === LexicalTokenType::Action,
            );

            // Only a PLAYER chosen at the end of a list of ACTIONS (355.9.a): an object chosen there is the target of
            // the list's own verbs, and a « *Then, choose …* » opens its sentence rather than closing a list.
            if ($choose !== null && $choose->type === LexicalTokenType::Target && $choose->canonical === 'chosen'
                && $determiner?->type === LexicalTokenType::Determiner && $player?->type === LexicalTokenType::Player
                && in_array(mb_strtolower($player->raw), ['opponent', 'player'], true)
                && (($sentence[$at + 3] ?? null) === null || $sentence[$at + 3]->type === LexicalTokenType::Punctuation)
                && $listed !== []
            ) {
                return [array_slice($sentence, 0, $index), array_slice($sentence, $at)];
            }
        }

        return null;
    }

    /**
     * @param list<LexicalToken> $sentence
     *
     * @return array{0: list<LexicalToken>, 1: list<list<LexicalToken>>}|null
     */
    private function splitVerbClausesAfterSubject(array $sentence, int $subjectConsumed): ?array
    {
        $start = null;
        $seen = 0;
        foreach ($sentence as $index => $token) {
            if ($token->type === LexicalTokenType::Punctuation) {
                continue;
            }
            if ($seen === $subjectConsumed) {
                $start = $index;
                break;
            }
            $seen++;
        }
        if ($start === null) {
            return null;
        }

        $bodies = [[]];
        foreach (array_slice($sentence, $start) as $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                $bodies[] = [];

                continue;
            }
            $bodies[count($bodies) - 1][] = $token;
        }
        $bodies = array_values(array_filter($bodies, static fn (array $b): bool => $b !== []));
        if (count($bodies) < 2) {
            return null;
        }

        foreach ($bodies as $position => $body) {
            $body = $this->stripLeadingThen($body);
            if ($body === []) {
                return null;
            }
            if ($position > 0 && !in_array($body[0]->type, [LexicalTokenType::Action, LexicalTokenType::Modifier], true)) {
                return null;
            }
            $bodies[$position] = $body;
        }

        return [array_slice($sentence, 0, $start), $bodies];
    }

    /**
     * "Move me and a Shadow Clone you control TO EACH OTHER'S LOCATIONS."
     *
     * (Zed, Without a Sound ven-112-166 and its variant.) A reciprocal move: two objects
     * exchange places. Read as an ordinary move it lost everything after "me" - the card
     * moved Zed to nowhere and never mentioned the clone.
     *
     * Written out as the TWO moves it is, using the vocabulary rule 811.1.d.2 already has for
     * exactly this exchange: Tideturner's "Move me to its location AND IT TO MY ORIGINAL
     * LOCATION" is the same effect spelled long, and `self_before_move` (a snapshot of where
     * the source was before an earlier step in the same effect displaced it) exists for its
     * second half. So this is not a new concept, only a compact spelling of one - which is
     * why it is expanded here rather than given a node of its own.
     *
     * Order matters and is not arbitrary: the source moves FIRST, to the other object's live
     * location, and the other object then moves to where the source WAS. Reversed, both
     * would end up in the same place.
     *
     * @param list<LexicalToken> $sentence
     *
     * @return list<array<string, mixed>>|null
     */
    private function tryParseReciprocalMove(array $sentence): ?array
    {
        $words = array_values(array_filter(
            $sentence,
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        if (array_slice($canon, 0, 3) !== ['move', 'me', 'and']
            || array_slice($canon, -3) !== ['each', "other's", 'locations']
        ) {
            return null;
        }

        $phrase = array_slice($canon, 3, count($canon) - 6);
        if (($phrase[count($phrase) - 1] ?? null) === 'to') {
            array_pop($phrase);
        }
        $match = $this->targetParser->parse($phrase);
        if ($match === null || $match['consumed'] !== count($phrase)) {
            return null;
        }

        $partner = $match['target'];
        $partner['bindingId'] ??= 'binding_' . $this->nextBindingId++;

        return [
            $this->moveTo(
                TargetNodeFactory::forReference(['role' => 'self']),
                ['role' => 'location_of_binding', 'targetBindingId' => $partner['bindingId']],
            ),
            $this->moveTo($partner, ['role' => 'self_before_move']),
        ];
    }

    /**
     * @param array<string, mixed> $target
     * @param array<string, mixed> $locationReference
     *
     * @return array<string, mixed>
     */
    private function moveTo(array $target, array $locationReference): array
    {
        return [
            'kind' => 'action',
            'effectId' => 'move',
            'amount' => null,
            'target' => $target,
            'source' => null,
            'fromZone' => null,
            'toZone' => [
                'zoneId' => 'battlefield',
                'owner' => null,
                'location' => TargetNodeFactory::forReference($locationReference),
            ],
            'resource' => null,
            'domain' => null,
            'attribute' => null,
            'attributeB' => null,
            'enterExhausted' => null,
            'ignoresCost' => null,
            'costReduction' => null,
            '_unparsedContext' => [],
        ];
    }

    /**
     * Binds each dangling reference to the Choose whose CARD TYPE it names.
     *
     * Only acts where the answer is forced: the reference must carry exactly one card type,
     * and exactly one of the candidate Chooses must select that type. Everything else is left
     * dangling for the ordinary passes, which refuse ambiguity on purpose.
     *
     * @param list<array<string, mixed>> $steps
     * @param list<string>               $candidateBindingIds
     *
     * @return list<array<string, mixed>>
     */
    private function fillDanglingBindingsByCardType(array $steps, array $candidateBindingIds): array
    {
        $typeOf = [];
        foreach ($candidateBindingIds as $bindingId) {
            $types = $this->cardTypesOfBinding($steps, $bindingId);
            if (count($types) !== 1) {
                continue;
            }
            $typeOf[$types[0]] = isset($typeOf[$types[0]]) ? null : $bindingId;
        }
        $typeOf = array_filter($typeOf, static fn (?string $id): bool => $id !== null);
        if ($typeOf === []) {
            return $steps;
        }

        $visit = function ($node) use (&$visit, $typeOf) {
            if (!is_array($node)) {
                return $node;
            }

            $filter = $node['filter'] ?? null;
            $reference = $node['reference'] ?? null;
            if (is_array($filter) && is_array($reference)
                && ($reference['role'] ?? null) === 'target_binding'
                && array_key_exists('targetBindingId', $reference) && $reference['targetBindingId'] === null
                && count($filter['cardTypeIds'] ?? []) === 1
                && isset($typeOf[$filter['cardTypeIds'][0]])
            ) {
                $node['reference']['targetBindingId'] = $typeOf[$filter['cardTypeIds'][0]];

                return $node;
            }

            foreach ($node as $key => $value) {
                $node[$key] = $visit($value);
            }

            return $node;
        };

        return array_map(static fn (array $step): array => $visit($step), $steps);
    }

    /**
     * The card types the TargetNode carrying a given bindingId selects.
     *
     * @param array<string, mixed>|mixed $node
     *
     * @return list<string>
     */
    private function cardTypesOfBinding($node, string $bindingId): array
    {
        if (!is_array($node)) {
            return [];
        }

        if (($node['bindingId'] ?? null) === $bindingId && is_array($node['filter'] ?? null)) {
            return array_values($node['filter']['cardTypeIds'] ?? []);
        }

        foreach ($node as $value) {
            $found = $this->cardTypesOfBinding($value, $bindingId);
            if ($found !== []) {
                return $found;
            }
        }

        return [];
    }

    /**
     * Replaces every dangling reference with a given one, whatever its role.
     *
     * @param array<string, mixed>|mixed $node
     * @param array<string, mixed>       $reference
     *
     * @return array<string, mixed>|mixed
     */
    private function repointDanglingReferences($node, array $reference)
    {
        if (!is_array($node)) {
            return $node;
        }

        if (($node['role'] ?? null) === 'target_binding'
            && array_key_exists('targetBindingId', $node) && $node['targetBindingId'] === null
        ) {
            return $reference;
        }

        foreach ($node as $key => $value) {
            $node[$key] = $this->repointDanglingReferences($value, $reference);
        }

        return $node;
    }

    /**
     * Schema 2.170 (task-192) — two residues of a Choose that name a PLACE, recorded instead of avowed:
     *
     * - "Choose a battlefield WHERE YOU HAVE UNITS" (Moonfall unl-198-219): the battlefield narrowed by
     *   what occupies it (rule 197), the `containsFilter` the Move trailer already writes for the same
     *   words (Shadow Dash ven-148-166);
     * - "Choose X and another unit you control AT A DIFFERENT LOCATION" (Smoke and Mirrors unl-083-219,
     *   Resonating Strike ven-034-166): the SECOND object is bounded by the first (rules 355.5, 355.16) -
     *   `notAtLocationOf` names the first Choose. "another" there is that first object, not the spell
     *   (355.9.c makes a spell unable to choose itself anyway), so `excludes: self` is re-aimed at it.
     *
     * Any other residue returns false and keeps the aveu.
     *
     * @param list<array<string, mixed>> $steps
     * @param list<string>               $residue
     */
    private function recordChosenPlaceQualifier(array &$steps, int $lastChoose, array $residue): bool
    {
        $target = $steps[$lastChoose]['target'] ?? null;
        $types = is_array($target) ? (array) ($target['filter']['cardTypeIds'] ?? []) : [];

        if ($residue === ['at', 'a', 'different', 'location'] && $lastChoose > 0
            && ($steps[$lastChoose - 1]['kind'] ?? null) === 'choose'
            && is_string($steps[$lastChoose - 1]['target']['bindingId'] ?? null)
        ) {
            $first = ['role' => 'target_binding', 'targetBindingId' => $steps[$lastChoose - 1]['target']['bindingId']];
            $steps[$lastChoose]['target']['notAtLocationOf'] = $first;

            if (($target['filter']['excludes'] ?? null) === ['role' => 'self']) {
                $steps[$lastChoose]['target']['filter']['excludes'] = $first;
            }

            return true;
        }

        if (($residue[0] ?? null) !== 'where' || $types !== ['battlefield']) {
            return false;
        }

        $at = 1;
        $controller = null;

        if (array_slice($residue, 1, 2) === ['you', 'have']) {
            $controller = 'friendly';
            $at = 3;
        }

        $occupants = $at > 1 ? $this->targetParser->parse(array_slice($residue, $at)) : null;

        if ($occupants === null || $at + $occupants['consumed'] !== count($residue)
            || !is_array($occupants['target']['filter'] ?? null)
        ) {
            return false;
        }

        $contains = $occupants['target']['filter'];
        $contains['controller'] = $controller;
        $steps[$lastChoose]['target']['filter']['containsFilter'] = $contains;

        return true;
    }

    /**
     * Prices — and CONFESSES — the words qualifying a chosen object that landed in no field.
     *
     * The FIFTH `SILENT_DISCARD` site of the pipeline, and it is posted on the branch that
     * reads the 355.5 ("*If a card requires you to specifically choose one or more Game
     * Objects, that choice is made now*"). What it prices is the classic trap of
     * `docs/CARDAST.md` §2: `TargetPhraseParser` stops in front of a qualifier it cannot
     * read, the caller keeps the target it did build, and the artifact says "any friendly
     * unit" where the card says "a friendly unit *that's in combat with an enemy Fury
     * unit*" — WIDER than the card, with zero diagnostic and an empty `_unparsedContext`.
     *
     * Two channels, both needed and neither sufficient. The journal PRICES the site so a
     * reader can see it is worth eight cards rather than one; the aveu `unrecordedRestriction`
     * MARKS the artifact so a consumer stops reading a lost restriction as an absent one —
     * exactly what `TriggerNode.subject: unrecorded` does at the other end of the same
     * grammar, and what `link: indeterminate` says of a chain the corpus could not qualify.
     *
     * The aveu lands on the LAST Choose this sentence built, because the residue trails the
     * whole phrase: on "Choose a unit and another unit *at a different location*" it is the
     * second object the clause qualifies, on `Decree of Focus` there is only one.
     *
     * The guard is "nobody read it" and not "words are left", the lesson
     * `ModifierGrantParser::trailingClause` already paid: the two-object branch above consumes
     * its own tail, so counting the whole residue would confuse a partial representation with
     * a total loss.
     *
     * @param list<array<string, mixed>> $steps       appended-to by the caller
     * @param list<string>               $targetWords the canonicals after "Choose"
     * @param array<string, mixed>|null  $match       the first target's parse
     * @param list<string>|null          $afterSecond what is left after a second object was read
     * @param list<LexicalToken>         $targetTokens the tokens of `$targetWords`, punctuation dropped
     */
    private function priceChooseObjectResidue(
        array &$steps,
        array $targetWords,
        ?array $match,
        ?array $afterSecond,
        array $targetTokens = [],
    ): void {
        if ($match === null) {
            return;
        }

        $residue = $afterSecond ?? array_slice($targetWords, $match['consumed']);
        // "and <second object>" is read by the branch above, so its own leftovers arrive here
        // through $afterSecond instead; a residue that still opens on "and" is one that branch
        // declined, and it IS a loss.
        if ($residue === []) {
            return;
        }

        $lastChoose = null;
        for ($k = count($steps) - 1; $k >= 0; $k--) {
            if (($steps[$k]['kind'] ?? null) === 'choose') {
                $lastChoose = $k;
                break;
            }
        }
        if ($lastChoose === null) {
            return;
        }

        // Schema 2.163: "Move an enemy unit. Then choose ANOTHER enemy unit AT ITS DESTINATION"
        // (Dragon's Rage) - "its" is the object of the Move just before, and so is the antecedent of
        // "another": the choose is bounded by where that Move sends its object (448.1) and excludes
        // it. Recorded rather than avowed, on that exact residue and that exact neighbour only.
        $moved = $lastChoose > 0 ? $steps[$lastChoose - 1] : null;
        if ($residue === ['at', 'its', 'destination'] && is_array($moved)
            && ($moved['kind'] ?? null) === 'action' && ($moved['effectId'] ?? null) === 'move'
            && is_array($moved['target'] ?? null)
        ) {
            // The id the mutual-damage sentence that follows would have drawn for this same Move
            // (resolveMutualParticipants() case 2, which now reuses it): drawn EARLIER in the same
            // card, never once more, so no other artifact is renumbered (docs/CARDAST.md#discipline-schema).
            $movedBinding = $moved['target']['bindingId'] ?? null;
            if (!is_string($movedBinding)) {
                $movedBinding = 'binding_' . $this->nextBindingId++;
                $steps[$lastChoose - 1]['target']['bindingId'] = $movedBinding;
            }
            $reference = ['role' => 'target_binding', 'targetBindingId' => $movedBinding];
            $steps[$lastChoose]['target']['atDestinationOf'] = $reference;
            $steps[$lastChoose]['target']['filter']['excludes'] = $reference;

            return;
        }

        if ($this->recordChosenPlaceQualifier($steps, $lastChoose, $residue)) {
            return;
        }

        // Task-200: "Choose a spell WITH ENERGY COST NO MORE THAN [4]" (Rebuttal ven-152-166) - the printed
        // ceiling of the chosen object's Energy cost (rule 206), recorded as the same `statComparisons` entry
        // the "Counter a spell that costs no more than [4]" form writes. "no more than" is ONE Operator token
        // (`at most`) and the ceiling a Symbol token carrying its number - both verified at the tokenizer.
        $ceiling = $afterSecond === null ? ($targetTokens[count($targetTokens) - 1] ?? null) : null;
        if ($residue === ['with', 'energy', 'cost', 'at most', 'energy'] && $ceiling instanceof LexicalToken
            && $ceiling->type === LexicalTokenType::Symbol && $ceiling->numericValue !== null
        ) {
            $steps[$lastChoose]['target']['filter']['statComparisons'] = [
                ...($steps[$lastChoose]['target']['filter']['statComparisons'] ?? []),
                [
                    'kind' => 'comparison',
                    'operator' => 'less_than_or_equal',
                    'left' => [
                        'kind' => 'stat_ref',
                        'stat' => 'energy_cost',
                        'of' => TargetNodeFactory::forReference(['role' => 'filtered_object']),
                        'aggregation' => null,
                    ],
                    'right' => ['kind' => 'constant', 'amount' => $ceiling->numericValue],
                ],
            ];

            return;
        }

        // Schema 2.171 (task-193): "choose up to one enemy unit AT EACH LOCATION" (Elder Dragon
        // unl-118-219) - the quantity is counted PER Location (rule 141.1.a.1: a base or a
        // battlefield), so the Choose designates up to that many objects at every Location, never two
        // at the same one. Recorded rather than avowed, on that exact residue only.
        if ($residue === ['at', 'each', 'location']) {
            $steps[$lastChoose]['target']['perLocation'] = true;

            return;
        }

        // Schema 2.178 (task-208): "Choose a friendly unit THAT'S IN COMBAT WITH an enemy Fury unit OR THAT'S BEING
        // CHOSEN BY an enemy Fury spell" (Decree of Focus ven-040-166) - rule 355.9.b's targeting restriction is a
        // DISJUNCTION of relations between the candidate and ANOTHER object, each written as a nested filter that
        // carries one relation and describes the other object. Recorded rather than avowed, on that shape only.
        $relations = self::relationDisjunction($residue);
        if ($relations !== null) {
            $steps[$lastChoose]['target']['filter']['anyOfFilters'] = $relations;

            return;
        }

        $steps[$lastChoose]['target']['unrecordedRestriction'] = true;

        $this->discardJournal?->record(
            'SequenceEffectParser::chooseObjectQualifier',
            'a clause qualifying the object a Choose designates (355.5) is consumed without being represented, so the artifact admits more objects than the card does',
            implode(' ', $residue),
        );
    }

    /**
     * Schema 2.178 (task-208) - "that's in combat with <object> or that's being chosen by <object>" read as a list of
     * nested filters, one per relation, or null when any clause is not exactly a relation this method names.
     *
     * The two relations are rule 461 / 466.2.c.3 ("in combat with": the candidate is in the current Combat and a unit
     * on the OPPOSING side satisfies the nested filter) and rule 355.6 / 355.15 ("being chosen by": a spell on the
     * Chain whose frozen targets include the candidate satisfies it). Each clause opens on "that's", the relation's
     * own words follow, and the related object is read by relatedObjectFilter().
     *
     * @param list<string> $residue canonical words after the chosen object's phrase
     *
     * @return list<array<string, mixed>>|null
     */
    private static function relationDisjunction(array $residue): ?array
    {
        $clauses = [[]];
        foreach ($residue as $word) {
            if ($word === 'or') {
                $clauses[] = [];

                continue;
            }
            $clauses[count($clauses) - 1][] = $word;
        }

        if (count($clauses) < 2) {
            return null;
        }

        $filters = [];
        foreach ($clauses as $clause) {
            $field = match (array_slice($clause, 0, 4)) {
                ["that's", 'in', 'combat', 'with'] => 'inCombatWith',
                ["that's", 'being', 'chosen', 'by'] => 'chosenBy',
                default => null,
            };
            $other = $field === null ? null : self::relatedObjectFilter(array_slice($clause, 4));
            if ($other === null) {
                return null;
            }
            $filters[] = [$field => $other];
        }

        return $filters;
    }

    /**
     * The OTHER object of a relation: "a(n) <controller> <domain> [<its rune symbol>] <type>" - "an enemy Fury
     * (:rb_rune_fury:) unit", "an enemy Fury spell". The domain name sits in a fixed slot between the controller and the
     * type, so it is read even when its rune symbol is not printed (the card prints it once and repeats the bare name
     * in the second clause); a symbol that names ANOTHER domain than the word refuses the whole phrase.
     *
     * @param list<string> $words
     *
     * @return array<string, mixed>|null
     */
    private static function relatedObjectFilter(array $words): ?array
    {
        $controller = match ($words[1] ?? null) {
            'opponent' => 'enemy',
            'you' => 'friendly',
            default => null,
        };
        $domain = $words[2] ?? null;
        if (($words[0] ?? null) !== 'a' || $controller === null
            || !in_array($domain, ['fury', 'calm', 'mind', 'body', 'chaos', 'order'], true)
        ) {
            return null;
        }

        $at = ($words[3] ?? null) === 'rune_' . $domain ? 4 : 3;
        if (count($words) !== $at + 1 || !in_array($words[$at], ['unit', 'spell'], true)) {
            return null;
        }

        return ['cardTypeIds' => [$words[$at]], 'controller' => $controller, 'domainIds' => [$domain]];
    }

    /**
     * "Choose a card FROM IT, AND they discard that card." - the zone ellipsis of
     * {@see parseChooseFromSiblingZone()} carried across a SENTENCE boundary.
     *
     * `Decree of Strength` writes the reveal and the choice in one sentence, so the sibling
     * conjunct holds the zone "it" names; `Mindsplitter` (ogn-192-298) and `Sabotage`
     * (ogn-156-298) write them in two, and there is no sibling to read. The zone is therefore
     * taken from the last `reveal` this sequence already built - the only step in the corpus
     * that names a zone whose cards a later Choose picks from (425.3.a, "*When instructed to
     * reveal their hand, that player reveals the cards currently in their hand*").
     *
     * What this repairs is a SILENT loss on both cards, and the two halves failed differently:
     * `Sabotage`'s "a non-unit card from it and recycle that card" made the target parse return
     * null altogether, so the Choose fell back to an EMPTY filter - "non-unit" gone with no
     * trace at all - and `priceChooseObjectResidue` returned early on a null match, so the
     * journal did not even price it. `Mindsplitter`'s parsed "a card" and priced the rest as
     * `unrecordedRestriction`. In both, the instruction that says what happens to the chosen
     * card ("*and they discard that card*", "*and recycle that card*") was dropped whole.
     *
     * The trailing clause is read by {@see parseCoordinatedClause()}, the same method the
     * within-sentence split uses, so "*they* discard" keeps its subject and "recycle" keeps its
     * absence of one (412.1 - the controller acts when nobody else is named). The pronoun "that
     * card" stays dangling here and is answered by the sequence-wide antecedent pass, exactly as
     * it is on `Decree of Strength`.
     *
     * Deliberately narrow: it fires only on a Choose whose object phrase ENDS in "from it", only
     * when a reveal earlier in the same sequence named a zone, and only when the trailing clause
     * parses to an action. Any of the three missing leaves the sentence to the branch below.
     *
     * @param list<LexicalToken>         $sentence
     * @param list<array<string, mixed>> $steps    what the sequence has built so far
     *
     * @return list<array<string, mixed>>|null
     */
    private function tryParseChooseFromRevealedZone(array $sentence, array $steps): ?array
    {
        if (!$this->isChoose($sentence)) {
            return null;
        }

        $words = array_values(array_filter(
            $sentence,
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));
        $canon = $this->canonicalWords($sentence);

        $andIndex = array_search('and', $canon, true);
        if (!is_int($andIndex)) {
            return null;
        }

        $left = array_slice($canon, 1, $andIndex - 1);
        if (array_slice($left, -2) !== ['from', 'it']) {
            return null;
        }

        $zone = $this->lastRevealedZone($steps);
        if ($zone === null) {
            return null;
        }

        $subject = null;
        $action = $this->parseCoordinatedClause(array_slice($words, $andIndex + 1), $subject);
        if (($action['kind'] ?? null) !== 'action') {
            return null;
        }

        $phrase = array_slice($left, 0, count($left) - 2);
        $match = $this->targetParser->parse($phrase);
        $target = $match['target'] ?? [
            'bindingId' => null,
            'determiner' => 'a',
            'quantity' => null,
            'filter' => (object) [],
            'zone' => null,
        ];
        $target['bindingId'] = 'binding_' . $this->nextBindingId++;
        $target['zone'] = $zone;

        // "a NON-UNIT card" (`Sabotage`) - the phrase is not fully read, and no field of
        // `SelectorFilterNode` can say it: `lacksTags` and `lacksNamedConditions` negate a tag and
        // a predicate, `excludes` names an OBJECT (ReferenceNode), and `cardTypeIds` has no
        // negated twin. Building the Choose without the qualifier would admit a unit card where
        // the card refuses one - MORE than the card, the unsafe direction. So the residue is
        // avowed exactly as `priceChooseObjectResidue()` avows its own, and the engine refuses the
        // card by name (`choose:unrecorded_restriction`) instead of guessing. What would close it
        // is a `lacksCardTypeIds`, i.e. a schema version - not a branch here.
        $residue = $match === null ? $phrase : array_slice($phrase, $match['consumed']);
        if ($residue !== []) {
            $target['unrecordedRestriction'] = true;
            $this->discardJournal?->record(
                'SequenceEffectParser::chooseObjectQualifier',
                'a clause qualifying the object a Choose designates (355.5) is consumed without being represented, so the artifact admits more objects than the card does',
                implode(' ', $residue),
            );
        }

        return [['kind' => 'choose', 'target' => $target], $action];
    }

    /**
     * "Choose one and VERB it, …" after a pool, rewritten into "VERB one, …" (see the call site).
     * `null` for every other sentence - including any Choose that is not the bare partitive, or
     * one with no pool before it, so nothing but the pool's own selection is ever rewritten.
     *
     * @param list<LexicalToken>         $sentence
     * @param list<array<string, mixed>> $steps
     *
     * @return list<LexicalToken>|null
     */
    private function chooseOneAndActOnIt(array $sentence, array $steps): ?array
    {
        $words = [];
        foreach ($sentence as $position => $token) {
            if ($token->type !== LexicalTokenType::Punctuation) {
                $words[] = $position;
            }
        }

        $canon = $this->canonicalWords($sentence);
        if (array_slice($canon, 0, 3) !== ['chosen', 'one', 'and'] || ($canon[4] ?? null) !== 'it') {
            return null;
        }

        $pool = null;
        foreach ($steps as $step) {
            $pool ??= $this->findPoolBindingId($step);
        }
        if ($pool === null) {
            return null;
        }

        return [
            $sentence[$words[3]],
            $sentence[$words[1]],
            ...array_slice($sentence, $words[4] + 1),
        ];
    }

    /**
     * The pool selection a "Choose one and …" wrote, tightened from the partitive's up-to-one to
     * exactly one (355.5: a Choose is made, not offered). The first selection drawn FROM the pool
     * is the one - the same shape `bindFirstPoolSelection()` recognises.
     *
     * @param array<string, mixed> $node
     *
     * @return array<string, mixed>
     */
    private function exactlyOneFromThePool(array $node): array
    {
        $target = $node['target'] ?? null;
        if (is_array($target) && is_array($target['fromAmong'] ?? null)
            && ($target['determiner'] ?? null) === 'up_to'
            && ($target['quantity']['amount'] ?? null) === 1
        ) {
            $node['target']['determiner'] = 'a';
            $node['target']['quantity'] = null;

            return $node;
        }

        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $tightened = $this->exactlyOneFromThePool($value);
                if ($tightened !== $value) {
                    $node[$key] = $tightened;

                    return $node;
                }
            }
        }

        return $node;
    }

    /**
     * The zone the last `reveal` of this sequence read from, if it named one.
     *
     * @param list<array<string, mixed>> $steps
     *
     * @return array<string, mixed>|null
     */
    private function lastRevealedZone(array $steps): ?array
    {
        for ($k = count($steps) - 1; $k >= 0; $k--) {
            $step = $steps[$k];
            if (($step['kind'] ?? null) === 'action'
                && ($step['effectId'] ?? null) === 'reveal'
                && is_array($step['fromZone'] ?? null)
            ) {
                return $step['fromZone'];
            }
        }

        return null;
    }

    /**
     * "…and you choose a Mind card FROM IT" - a Choose whose zone the sibling conjunct named.
     *
     * @param list<LexicalToken>   $clause     punctuation already filtered out
     * @param array<string, mixed> $siblingZone the zone the first conjunct read from
     *
     * @return array<string, mixed>|null
     */
    private function parseChooseFromSiblingZone(array $clause, array $siblingZone): ?array
    {
        $subjectMatch = $this->subjectParser->parse($clause);
        $body = $subjectMatch !== null ? array_slice($clause, $subjectMatch['consumed']) : $clause;
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $body);

        if (($canon[0] ?? null) !== 'chosen' || array_slice($canon, -2) !== ['from', 'it']) {
            return null;
        }

        $phrase = array_slice($canon, 1, count($canon) - 3);
        $match = $this->targetParser->parse($phrase);
        if ($match === null || $match['consumed'] !== count($phrase)) {
            return null;
        }

        $target = $match['target'];
        $target['bindingId'] ??= 'binding_' . $this->nextBindingId++;
        $target['zone'] = $siblingZone;

        return ['kind' => 'choose', 'target' => $target];
    }

    /**
     * Points every dangling pronoun inside a `for_each` body at the item being iterated.
     *
     * Recursive, because a for_each can sit at any depth (inside a conditional's branch, a
     * nested sequence, another loop). The body is filled with the loop's OWN
     * `each.bindingId`, which is why this must run before the sequence-wide passes: they are
     * blind to scope and would let an outer Choose answer a pronoun the loop binds.
     *
     * @param array<string, mixed> $step
     *
     * @return array<string, mixed>
     */
    private function fillForEachIteratorBindings(array $step): array
    {
        if (($step['kind'] ?? null) === 'for_each'
            && is_string($step['each']['bindingId'] ?? null)
            && is_array($step['effect'] ?? null)
        ) {
            $step['effect'] = $this->fillDanglingTargetBindings($step['effect'], $step['each']['bindingId'], false);

            return $step;
        }

        foreach ($step as $key => $value) {
            if (is_array($value)) {
                $step[$key] = $this->fillForEachIteratorBindings($value);
            }
        }

        return $step;
    }

    /**
     * Turns a dangling place pronoun into `is_at_my_battlefield` under an "if I am at a
     * battlefield" condition.
     *
     * Confined to a `conditional` whose condition is exactly that predicate on the ability's
     * own source: outside it there is nothing entitling a place pronoun to mean the source's
     * location, and reading it that way anywhere else would silently relocate effects.
     *
     * @param array<string, mixed> $step
     *
     * @return array<string, mixed>
     */
    private function resolvePlaceToSourceBattlefield(array $step): array
    {
        if (($step['kind'] ?? null) !== 'conditional'
            || ($step['condition']['kind'] ?? null) !== 'named'
            || ($step['condition']['conditionId'] ?? null) !== 'is_at_battlefield'
            || ($step['condition']['of']['reference']['role'] ?? null) !== 'self'
        ) {
            return $step;
        }

        foreach (['then', 'else'] as $branch) {
            if (is_array($step[$branch] ?? null)) {
                $step[$branch] = $this->pointPlaceAtSourceBattlefield($step[$branch]);
            }
        }

        return $step;
    }

    /**
     * @param array<string, mixed>|mixed $node
     *
     * @return array<string, mixed>|mixed
     */
    private function pointPlaceAtSourceBattlefield($node)
    {
        if (!is_array($node)) {
            return $node;
        }

        // `array_key_exists`, not `?? null === null`: a dangling reference IS a null, so the
        // coalescing form cannot tell "the key holds null" (what we are looking for) from
        // "the key is absent" - it returns the fallback either way and the branch never fires.
        $reference = $node['zone']['location']['reference'] ?? null;
        if (($node['zone']['zoneId'] ?? null) === 'battlefield'
            && is_array($reference)
            && ($reference['role'] ?? null) === 'target_binding'
            && array_key_exists('targetBindingId', $reference) && $reference['targetBindingId'] === null
            && is_array($node['filter'] ?? null)
        ) {
            $node['zone']['location'] = null;
            $conditions = $node['filter']['namedConditions'] ?? [];
            if (!in_array('is_at_my_battlefield', $conditions, true)) {
                $conditions[] = 'is_at_my_battlefield';
            }
            $node['filter']['namedConditions'] = $conditions;

            return $node;
        }

        foreach ($node as $key => $value) {
            $node[$key] = $this->pointPlaceAtSourceBattlefield($value);
        }

        return $node;
    }

    /**
     * Fills ONLY the location slots with a battlefield antecedent.
     *
     * Companion to fillDanglingTargetBindings, restricted the other way round: that one
     * refuses location slots unless its antecedent is a place, this one fills nothing else.
     * Together they let "Choose a battlefield and an enemy unit there. Deal 4 to that unit and
     * 1 to each other enemy unit there" (Crescent Strike unl-072-219) send each pronoun to the
     * Choose that matches its grammar.
     *
     * @param array<string, mixed>|mixed $node
     *
     * @return array<string, mixed>|mixed
     */
    private function fillDanglingPlaceBindings($node, string $bindingId, bool $inLocationSlot = false)
    {
        if (!is_array($node)) {
            return $node;
        }

        if ($inLocationSlot
            && ($node['role'] ?? null) === 'target_binding'
            && array_key_exists('targetBindingId', $node) && $node['targetBindingId'] === null
        ) {
            $node['targetBindingId'] = $bindingId;

            return $node;
        }

        // The antecedent's own node is skipped: a battlefield Choose whose own zone reference
        // is dangling is not pointing at itself.
        if (($node['bindingId'] ?? null) === $bindingId) {
            return $node;
        }

        $here = $inLocationSlot || $this->filtersOnlyBattlefields($node);
        foreach ($node as $key => $value) {
            $node[$key] = $this->fillDanglingPlaceBindings($value, $bindingId, $here || $key === 'location');
        }

        return $node;
    }

    /**
     * Points an action's own zone at the subject that performs it.
     *
     * "Each player DISCARDS THEIR HAND, then draws 4." (Invert Timelines ogn-201-298) - the
     * whole-zone paths leave the owner a dangling `target_binding`, on the documented reading
     * that "their" means whoever the sentence's own subject already named. When that subject
     * IS known - it was just parsed and assigned to `source` a line earlier - there is nothing
     * left to defer: the two are the same player by construction, and leaving it dangling
     * makes the artifact report a gap the sentence does not have.
     *
     * Only a fixed-role subject is used. A subject that is itself a reference to something
     * bound elsewhere would need the antecedent pass to have run first, and that pass is
     * exactly what this is short-circuiting.
     *
     * @param array<string, mixed> $action
     * @param array<string, mixed> $subject
     *
     * @return array<string, mixed>
     */
    private function pointOwnZoneAtSubject(array $action, array $subject): array
    {
        if (!isset($subject['role']) || isset($subject['targetBindingId'])) {
            return $action;
        }

        foreach (['fromZone', 'toZone'] as $slot) {
            $owner = $action[$slot]['owner'] ?? null;
            if (($owner['role'] ?? null) === 'target_binding' && ($owner['targetBindingId'] ?? null) === null) {
                $action[$slot]['owner'] = $subject;
            }
        }

        return $action;
    }

    /**
     * Mints a binding on the token this effect creates, wherever in the sequence it sits.
     *
     * @param list<array<string, mixed>> $steps mutated in place
     */
    private function mintCreatedTokenBinding(array &$steps): ?string
    {
        $minted = null;
        $visit = function (&$node) use (&$visit, &$minted): void {
            if (!is_array($node) || $minted !== null) {
                return;
            }
            if (($node['kind'] ?? null) === 'create_token' && ($node['bindingId'] ?? null) === null) {
                $node['bindingId'] = 'binding_' . $this->nextBindingId++;
                $minted = $node['bindingId'];

                return;
            }
            foreach ($node as $key => $value) {
                if (is_array($value)) {
                    $visit($node[$key]);
                }
            }
        };
        foreach ($steps as $index => $step) {
            $visit($steps[$index]);
        }

        return $minted;
    }

    private function mintAntecedentInsideWrapper(&$step): ?string
    {
        if (!is_array($step)) {
            return null;
        }

        $kind = $step['kind'] ?? null;

        if ($kind === 'create_token' && ($step['bindingId'] ?? null) === null) {
            $step['bindingId'] = 'binding_' . $this->nextBindingId++;

            return $step['bindingId'];
        }

        // 'modifier' alongside 'action': "GIVE A FRIENDLY UNIT +1 [M] this turn and [Stun] an
        // enemy unit AT ITS LOCATION" (Heroic Charge unl-155-219) names its object with a
        // give, not an action, and the two clauses are wrapped in one sequence before this is
        // reached. Safe to admit here even though the flat branch in parse() gates the
        // modifier case, because every caller of this method has already checked that a
        // dangling reference exists to fill - which is the same gate, applied earlier.
        // 'choose' alongside them: "you may CHOOSE a unit in your trash … Play IT to your
        // base" (Tail-Cloaked Matriarch ven-104-166). Only the loop's own top-level `isChoose`
        // branch mints bindings, so a Choose built by EffectWrapperParser inside an `optional`
        // arrives with none - and collectChooseBindingIds, which does descend into optionals,
        // skips it for exactly that reason. Nothing could point at the chosen unit, so "it"
        // stayed null on a card whose whole second sentence is about it.
        // "The next time A FRIENDLY UNIT would die, kill this instead. Recall THAT UNIT
        // exhausted." (Zhonya's Hourglass ogn-077-298) - the object the second sentence is
        // about is the replacement's SUBJECT, which is a full selection sitting in `subject`
        // rather than in `target`, so the shape test below never saw it and the recall named
        // nothing. A would_instead subject is as good an antecedent as a Choose: the
        // replacement only ever fires for one object, and that object is what "that unit"
        // means.
        if ($kind === 'would_instead') {
            $subject = $step['subject'] ?? null;
            if (!is_array($subject) || ($subject['reference'] ?? null) !== null
                || ($subject['filter'] ?? []) === [] || ($subject['bindingId'] ?? null) !== null
            ) {
                return null;
            }
            $step['subject']['bindingId'] = 'binding_' . $this->nextBindingId++;

            return $step['subject']['bindingId'];
        }

        if ($kind === 'action' || $kind === 'modifier' || $kind === 'choose') {
            $target = $step['target'] ?? null;
            $shapeOk = is_array($target)
                && ($target['reference'] ?? null) === null
                && ($target['filter'] ?? []) !== []
                && ($target['bindingId'] ?? null) === null;
            if (!$shapeOk) {
                return null;
            }
            $step['target']['bindingId'] = 'binding_' . $this->nextBindingId++;

            return $step['target']['bindingId'];
        }

        if ($kind === 'sequence' && isset($step['steps'][0])) {
            return $this->mintAntecedentInsideWrapper($step['steps'][0]);
        }

        // All four wrap a single inner effect and name no object of their own, so the object a
        // later pronoun means is inside them:
        //  - 'optional' — "you may ready a friendly gear. If IT's an Equipment…";
        //  - 'unless' — the object is named by what happens by default, and the node's own
        //    `payer` ("its controller") is a reference TO that object, not a second selection;
        //  - 'repeat'/'for_each' — "Play a Sand Soldier token FOR EACH Equipment you control.
        //    Then ready TWO OF THEM" (Arise! sfd-198-221): the tokens are made inside the
        //    repetition, and they are what "them" means.
        if (in_array($kind, ['optional', 'unless', 'repeat', 'for_each'], true) && isset($step['effect'])) {
            return $this->mintAntecedentInsideWrapper($step['effect']);
        }

        // 'conditional' descends through its `then`, the branch that runs: "If it's your turn,
        // MOVE A FRIENDLY UNIT in a showdown to base and if I'm [Empowered], ready IT." (Rogue
        // Assassin ven-139-166/ven-189-166) puts the whole effect - object and pronoun both -
        // inside one, so nothing outside it can name the unit. collectChooseBindingIds already
        // descends conditionals for the same reason.
        //
        // `else` is deliberately not descended: an antecedent minted on a branch that did not
        // run would be pointed at by a pronoun in the branch that did.
        if ($kind === 'conditional' && isset($step['then'])) {
            return $this->mintAntecedentInsideWrapper($step['then']);
        }

        return null;
    }

    private function findAlreadyBoundBindingId($step): ?string
    {
        if (!is_array($step)) {
            return null;
        }
        $kind = $step['kind'] ?? null;
        if ($kind === 'action' || $kind === 'choose') {
            $bindingId = $step['target']['bindingId'] ?? null;

            return is_string($bindingId) ? $bindingId : null;
        }
        if ($kind === 'cost_gated') {
            return $this->findAlreadyBoundBindingId($step['then'] ?? null);
        }
        // "reveal cards … until you reveal a unit. PLAY IT, ignoring its cost…" (Dazzling
        // Aurora ogn-160-298) - the object the next sentence is about is bound inside the
        // repetition's body. A `repeat` is a wrapper around one effect exactly as `cost_gated`
        // is, so it is descended for the same reason: the binding is one step down, not one
        // sentence away.
        if ($kind === 'repeat') {
            return $this->findAlreadyBoundBindingId($step['effect'] ?? null);
        }
        if ($kind === 'sequence') {
            foreach ($step['steps'] ?? [] as $innerStep) {
                $found = $this->findAlreadyBoundBindingId($innerStep);
                if ($found !== null) {
                    return $found;
                }
            }
        }

        return null;
    }

    /**
     * Narrow companion to fillDanglingTargetBindings() - fills a dangling
     * target_binding reference ONLY on an 'action' node's own 'target'
     * field (never 'source', never anything nested deeper), recursing
     * through a 'sequence' wrapper's steps. Used where a SINGLE effect can
     * contain two INDEPENDENT dangling references that must resolve to
     * DIFFERENT antecedents (Insightful Investigator's "they discard that
     * card" - 'source'/"they" needs the ability's own top-level antecedent,
     * 'target'/"that card" needs this cost_gated's own inner choice) - the
     * generic pass has no way to tell the two apart since it walks
     * everything uniformly.
     *
     * @param mixed $effect
     */
    private function fillDanglingActionTarget($effect, string $bindingId)
    {
        if (!is_array($effect)) {
            return $effect;
        }
        if (($effect['kind'] ?? null) === 'sequence') {
            $effect['steps'] = array_map(fn ($s) => $this->fillDanglingActionTarget($s, $bindingId), $effect['steps'] ?? []);

            return $effect;
        }
        if (($effect['kind'] ?? null) === 'action') {
            $reference = $effect['target']['reference'] ?? null;
            if (is_array($reference) && ($reference['role'] ?? null) === 'target_binding'
                && array_key_exists('targetBindingId', $reference) && $reference['targetBindingId'] === null
            ) {
                $effect['target']['reference']['targetBindingId'] = $bindingId;
            }
        }

        return $effect;
    }

    /**
     * Recursively replaces any ReferenceNode shaped
     * `['role' => 'target_binding', 'targetBindingId' => null]` found
     * anywhere within $node with the given $bindingId - never touches a
     * reference that already names a (non-null) binding, and never touches
     * any other role.
     *
     * Public so AstAssembler::buildTriggeredAbility() can reuse it for a
     * SECOND, later fill pass: after this class's own Choose-based fill
     * above has already run (and found nothing, or found an ambiguous 2+
     * Choose situation it deliberately declined), any dangling nulls left
     * in a BARE (non-sequence) effect can only plausibly refer to the
     * trigger's own filtered subject ("When a friendly unit attacks, give
     * it +1 Might" - ogn-060-298) - see AstAssembler's own call site for
     * why this is scoped to non-sequence effects only.
     *
     * @param mixed $node
     * @return mixed
     */
    /**
     * Task-228 — every Choose of these steps designates a PLAYER (`playerRole`), never an object.
     *
     * @param array<mixed> $steps
     */
    private function choosesOnlyPlayers(array $steps): bool
    {
        $chooses = array_filter(
            $steps,
            static fn (mixed $step): bool => is_array($step) && ($step['kind'] ?? null) === 'choose',
        );

        return $chooses !== [] && array_filter(
            $chooses,
            static fn (array $step): bool => !is_string($step['target']['playerRole'] ?? null),
        ) === [];
    }

    /**
     * Task-228 — a reveal of exactly ONE card from the top of a Main Deck, bound to the fixed 'reveal_target_1'.
     *
     * @param array<string, mixed> $step
     */
    private function revealsOneTopCard(array $step): bool
    {
        $target = $step['target'] ?? null;

        return ($step['kind'] ?? null) === 'action' && ($step['effectId'] ?? null) === 'reveal' && is_array($target)
            && ($target['bindingId'] ?? null) === 'reveal_target_1'
            && ($target['quantity'] ?? null) === ['kind' => 'constant', 'amount' => 1]
            && ($target['zone']['position'] ?? null) === 'top';
    }

    /**
     * True when $node contains anywhere a ReferenceNode shaped
     * `['role' => 'target_binding', 'targetBindingId' => null]` (the same
     * dangling shape fillDanglingTargetBindings() fixes). Used to decide
     * whether a 'modifier' first step is worth adopting as the sequence's
     * antecedent: only if some later step really has such a reference to fill.
     *
     * @param mixed $node
     */
    private function hasDanglingTargetBinding($node): bool
    {
        if (!is_array($node)) {
            return false;
        }
        // `location_of_binding` counts, alongside the plain binding. It is filled by the same
        // pass and needs the same antecedent minted for it — "Stun a friendly unit and an
        // enemy unit AT THE SAME BATTLEFIELD" (Facebreaker ogn-220-298) has no other dangling
        // reference at all, so leaving it out of this test meant nothing was ever minted and
        // the reference stayed null however correctly it was shaped.
        // The four roles fillDanglingTargetBindings can fill, not just the plain one: this
        // test decides whether an antecedent gets MINTED at all, so a role missing from it is
        // a reference that stays null however correctly the fill pass would have handled it.
        // `controller_of_binding` was the one that proved it - "Counter a spell UNLESS ITS
        // CONTROLLER pays" (Hard Bargain sfd-136-221) has no other dangling reference.
        if (in_array($node['role'] ?? null, ['target_binding', 'location_of_binding', 'controller_of_binding', 'owner_of_binding'], true)
            && array_key_exists('targetBindingId', $node) && $node['targetBindingId'] === null
        ) {
            return true;
        }
        foreach ($node as $value) {
            if ($this->hasDanglingTargetBinding($value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * **355.9.a** — WHICH player this Choose sentence picks, in the closed vocabulary of schema
     * 2.160, or `null` when it picks a Game Object.
     *
     * The two nouns are not synonyms and the difference is a rule: "an opponent" excludes the
     * controller, "a player" does not (740.2.a). They leave `TargetPhraseParser` with the same
     * empty filter, so the distinction cannot be recovered downstream — it has to be recorded
     * here, where the words are still in hand.
     *
     * Deliberately a WHOLE-PHRASE test and not a substring one: "choose a unit THEY control" and
     * "choose a card from THEIR hand" both mention a player without choosing one, and reading them
     * as player choices would hand every later "it" to the wrong antecedent. "each player" /
     * "all opponents" are fixed roles that never mint a binding and never reach here.
     *
     * @param list<string> $targetWords canonical words after the leading "choose"
     */
    private function playerRoleChosen(array $targetWords): ?string
    {
        $words = array_values(array_filter(
            $targetWords,
            static fn (string $w): bool => !in_array($w, ['a', 'an', 'the'], true),
        ));

        if (count($words) !== 1) {
            return null;
        }

        return match ($words[0]) {
            'opponent' => 'opponent',
            'player' => 'any',
            default => null,
        };
    }

    /**
     * Points the dangling references in "who does this" slots at an earlier Choose.
     *
     * The mirror of fillDanglingTargetBindings, restricted to self::ACTOR_SLOTS: "Choose an
     * opponent. THEY reveal their hand" means the reveal's `source` and its `fromZone.owner`,
     * and nothing else in the sentence.
     *
     * @param array<string, mixed>|mixed $node
     */
    private function fillDanglingActorBindings($node, string $bindingId, bool $inActorSlot = false)
    {
        if (!is_array($node)) {
            return $node;
        }

        if ($inActorSlot
            && in_array($node['role'] ?? null, ['target_binding', 'controller_of_binding', 'owner_of_binding'], true)
            && array_key_exists('targetBindingId', $node) && $node['targetBindingId'] === null
        ) {
            $node['targetBindingId'] = $bindingId;

            return $node;
        }

        foreach ($node as $key => $value) {
            $node[$key] = $this->fillDanglingActorBindings(
                $value,
                $bindingId,
                $inActorSlot || in_array($key, self::ACTOR_SLOTS, true),
            );
        }

        return $node;
    }

    /**
     * Points the dangling references in `fromAmong` slots at the pool an earlier step
     * established.
     *
     * The third of the slot-aware fillers, alongside fillDanglingActorBindings and the
     * general one below. `fromAmong` is the one slot whose meaning is fixed by the schema
     * itself - "the candidate pool this selection is made FROM" - so it never wants the
     * selection, only ever the set it came out of.
     *
     * @param array<string, mixed>|mixed $node
     */
    private function fillDanglingPoolBindings($node, string $bindingId, bool $inPoolSlot = false)
    {
        if (!is_array($node)) {
            return $node;
        }

        if ($inPoolSlot
            && ($node['role'] ?? null) === 'target_binding'
            && array_key_exists('targetBindingId', $node) && $node['targetBindingId'] === null
        ) {
            $node['targetBindingId'] = $bindingId;

            return $node;
        }

        foreach ($node as $key => $value) {
            $node[$key] = $this->fillDanglingPoolBindings($value, $bindingId, $inPoolSlot || $key === 'fromAmong');
        }

        return $node;
    }

    /**
     * A sequence whose steps are themselves sequences, as one list of siblings (Encore, task-214).
     *
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    private function flattenedSequence(array $node): array
    {
        if (($node['kind'] ?? null) !== 'sequence' || !is_array($node['steps'] ?? null)) {
            return $node;
        }

        $flat = [];
        foreach ($node['steps'] as $step) {
            $step = is_array($step) ? $this->flattenedSequence($step) : $step;
            if (is_array($step) && ($step['kind'] ?? null) === 'sequence' && is_array($step['steps'] ?? null)) {
                array_push($flat, ...$step['steps']);
                continue;
            }
            $flat[] = $step;
        }
        $node['steps'] = $flat;

        return $node;
    }

    /**
     * Does a step - at any depth - recycle "each" card drawn from among the pool? (Encore, task-214)
     *
     * @param array<mixed> $steps
     */
    private function recyclesFromPool(array $steps, string $poolBindingId): bool
    {
        foreach ($steps as $step) {
            if (!is_array($step)) {
                continue;
            }
            if (($step['kind'] ?? null) === 'action' && ($step['effectId'] ?? null) === 'recycle'
                && ($step['target']['determiner'] ?? null) === 'each'
                && is_array($step['target']['fromAmong'] ?? null)
                // null: "the other" whose pool the antecedent pass has not filled yet (a choice mode).
                && in_array($step['target']['fromAmong']['targetBindingId'] ?? null, [null, $poolBindingId], true)
            ) {
                return true;
            }
            if ($this->recyclesFromPool($step, $poolBindingId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * "draw 1" with no target, in a sequence that recycles the rest of a pool, is "draw ONE from among them"
     * (rule 425 / 414: the drawn card is chosen among those looked at). Recurses like expandBareOneSelection().
     *
     * @param array<string, mixed> $step
     *
     * @return array<string, mixed>
     */
    private function drawnFromPool(array $step, string $poolBindingId): array
    {
        if (($step['kind'] ?? null) === 'action' && ($step['effectId'] ?? null) === 'draw'
            && ($step['target'] ?? null) === null && ($step['amount']['kind'] ?? null) === 'constant'
            && is_int($step['amount']['amount'] ?? null)
        ) {
            $step['target'] = [
                'bindingId' => null,
                'determiner' => 'up_to',
                'quantity' => ['kind' => 'constant', 'amount' => $step['amount']['amount']],
                'filter' => (object) [],
                'zone' => null,
                'reference' => null,
                'fromAmong' => ['role' => 'target_binding', 'targetBindingId' => $poolBindingId],
            ];
            $step['amount'] = null;

            return $step;
        }

        foreach ($step as $key => $value) {
            if (is_array($value)) {
                $step[$key] = $this->drawnFromPool($value, $poolBindingId);
            }
        }

        return $step;
    }

    /**
     * Turns a target-less action whose only leftover word is "one" into a selection of one
     * card from the pool.
     *
     * Narrow on purpose: the action must have NO target (so nothing is overwritten) and
     * _unparsedContext must be exactly `['one']` (so "one" is unambiguously the object, not a
     * fragment of a longer phrase the grammar failed on). Both hold for all four corpus cards
     * with this wording, and nothing else in the corpus matches.
     *
     * @param array<string, mixed> $step
     * @return array<string, mixed>
     */
    private function expandBareOneSelection(array $step, string $poolBindingId): array
    {
        if (($step['kind'] ?? null) === 'action'
            && ($step['target'] ?? null) === null
            && ($step['_unparsedContext'] ?? null) === ['one']
        ) {
            $step['target'] = [
                'bindingId' => null,
                'determiner' => 'a',
                'quantity' => null,
                'filter' => (object) [],
                'zone' => null,
                'reference' => null,
                'fromAmong' => ['role' => 'target_binding', 'targetBindingId' => $poolBindingId],
            ];
            $step['_unparsedContext'] = [];

            return $step;
        }

        // "You may reveal a spell WITH ENERGY COST 4 OR MORE FROM AMONG THEM and draw it."
        // (Fate Weaver, the only corpus card in this state.) Here the selection IS a proper
        // target - it just lost its `from among them`, because the stat qualifier in front of
        // it failed to parse and took the rest of the phrase down with it. Every sibling card
        // says "reveal a unit from among them" with nothing in between and parses fine.
        //
        // Only the trailing three words are claimed. The qualifier stays in _unparsedContext
        // and stays reported: representing where the card comes from says nothing about which
        // cards qualify, and pretending otherwise would turn a visible gap into a silent
        // wrong answer.
        $context = $step['_unparsedContext'] ?? null;
        if (($step['kind'] ?? null) === 'action'
            && is_array($context) && count($context) > 3
            && is_array($step['target'] ?? null)
            && ($step['target']['fromAmong'] ?? null) === null
            && array_map('mb_strtolower', array_slice($context, -3)) === ['from', 'among', 'them']
        ) {
            $step['target']['fromAmong'] = ['role' => 'target_binding', 'targetBindingId' => $poolBindingId];
            $step['_unparsedContext'] = array_values(array_slice($context, 0, -3));

            return $step;
        }

        foreach ($step as $key => $value) {
            if (is_array($value)) {
                $step[$key] = $this->expandBareOneSelection($value, $poolBindingId);
            }
        }

        return $step;
    }

    /**
     * The binding of the card POOL a "look at / reveal the top N" step exposed, if the given
     * step is one.
     *
     * Recognised by the shape rather than by position or by wrapper, which is what lets it
     * descend safely where findAlreadyBoundBindingId() cannot: a bound target drawn from the
     * TOP of a MAIN DECK with a quantity is a pool and can be nothing else. Rek'Sai wraps its
     * pool in an 'optional' ("you may reveal the top 2 cards"), Void Burrower in a
     * 'cost_gated' ("you may exhaust me to reveal the top 2"), and the difference between
     * those two cards is only how the optionality happens to be worded - so both are walked,
     * along with any nesting, and nothing that is not this shape can be mistaken for it.
     *
     * @param array<string, mixed>|mixed $step
     */
    private function findPoolBindingId($step): ?string
    {
        if (!is_array($step)) {
            return null;
        }

        $target = $step['target'] ?? null;
        if (is_array($target)
            && is_string($target['bindingId'] ?? null)
            && is_array($target['quantity'] ?? null)
            && ($target['zone']['position'] ?? null) === 'top'
            && ($target['zone']['zoneId'] ?? null) === 'main_deck'
        ) {
            return $target['bindingId'];
        }

        foreach ($step as $value) {
            $found = $this->findPoolBindingId($value);
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * The binding minted for "the one card taken out of the pool", when the grammar produced
     * a selection with no binding of its own. Fixed rather than counter-drawn - see the call
     * site. One per ability is enough: only ever one selection is bound.
     */
    private const POOL_SELECTION_BINDING_ID = 'pool_selection_1';

    /**
     * Is there a dangling reference that a pool SELECTION - not the pool itself - would
     * answer? Anything inside a `fromAmong` is by definition about the pool and does not
     * count.
     *
     * @param list<array<string, mixed>> $steps
     */
    private function hasDanglingSelectionReference(array $steps, bool $inPoolSlot = false): bool
    {
        foreach ($steps as $key => $node) {
            if (!is_array($node)) {
                continue;
            }

            if (!$inPoolSlot && $key !== 'fromAmong'
                && ($node['role'] ?? null) === 'target_binding'
                && array_key_exists('targetBindingId', $node) && $node['targetBindingId'] === null
            ) {
                return true;
            }

            if ($this->hasDanglingSelectionReference($node, $inPoolSlot || $key === 'fromAmong')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Gives the first selection drawn FROM the pool a bindingId, so later pronouns can name
     * it. Recognised by the shape the schema already defines it with: a target that has a
     * `fromAmong` and no binding of its own.
     *
     * Skips steps[0] - that is the pool itself, whose own binding is the one being
     * distinguished from.
     *
     * @param list<array<string, mixed>> $steps mutated in place
     */
    private function bindPoolSelection(array &$steps, string $bindingId): bool
    {
        for ($index = 1, $total = count($steps); $index < $total; $index++) {
            if ($this->bindFirstPoolSelection($steps[$index], $bindingId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed>|mixed $node mutated in place
     */
    private function bindFirstPoolSelection(&$node, string $bindingId): bool
    {
        if (!is_array($node)) {
            return false;
        }

        $target = $node['target'] ?? null;
        if (is_array($target)
            && is_array($target['fromAmong'] ?? null)
            && ($target['bindingId'] ?? null) === null
            // "Recycle the rest" is drawn from the pool too, but it is the LEFTOVER, not a
            // selection anything later calls "it" - and it always says so with 'each'.
            && ($target['determiner'] ?? null) !== 'each'
        ) {
            $node['target']['bindingId'] = $bindingId;

            return true;
        }

        foreach ($node as $key => $value) {
            if (is_array($value) && $this->bindFirstPoolSelection($node[$key], $bindingId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param bool $antecedentIsPlace whether the bound object is a battlefield, which decides
     *     whether it may answer a pronoun sitting in a location slot. Defaults to true so the
     *     other call sites of this pass keep their exact behaviour; only parse() computes it.
     */
    public function fillDanglingTargetBindings($node, string $bindingId, bool $antecedentIsPlace = true, bool $inLocationSlot = false, bool $insideAntecedent = false)
    {
        if (!is_array($node)) {
            return $node;
        }
        // "Its controller may play this spell again..." (Dancing Grenade,
        // unl-020-219) - 'controller_of_binding'/'owner_of_binding' share
        // the EXACT SAME role+targetBindingId shape as 'target_binding'
        // (per ReferenceNode's own $comment: "a PLAYER derived from an
        // already-bound OBJECT"), so they have the identical dangling-null
        // problem this pass already fixes for 'target_binding' - filled the
        // same way rather than adding a second near-duplicate pass.
        if (in_array($node['role'] ?? null, ['target_binding', 'controller_of_binding', 'owner_of_binding', 'location_of_binding'], true)
            && array_key_exists('targetBindingId', $node) && $node['targetBindingId'] === null
        ) {
            // `location_of_binding` is exempt from the place guard, and is the reason the
            // guard can stay strict elsewhere: it derives the PLACE of the bound object
            // rather than naming the object as a place, so an ordinary object antecedent is
            // exactly what it wants. "Stun a friendly unit and an enemy unit AT THE SAME
            // BATTLEFIELD" resolves to the first unit's location, which is what the card says.
            if ($inLocationSlot && !$antecedentIsPlace && ($node['role'] ?? null) !== 'location_of_binding') {
                return $node;
            }
            $node['targetBindingId'] = $bindingId;

            return $node;
        }
        // "When a player plays a spell, THEY may give a unit THEY CONTROL here +1 [M]"
        // (Abandoned Hall unl-205-219) - the binding is minted on that unit's own target and
        // its `controllerRef` sits in the SAME node, so filling it from that binding reads "a
        // unit controlled by the controller of itself", and the later fixed-role pass that
        // would have given it the trigger's player finds nothing left to replace.
        //
        // Only the node's OWN controllerRef is refused, not its whole subtree: a first
        // attempt skipped everything under the antecedent and broke five other cards whose
        // nested references legitimately point back at it. What is nonsense is specifically a
        // player derived from the object that player is being used to describe.
        // True from the antecedent's own TargetNode downwards. It has to propagate rather than
        // be tested at each node, because the reference it guards against sits two levels
        // below the binding it would point at: the binding is on the target, the
        // `controllerRef` inside that target's `filter`.
        $insideAntecedent = $insideAntecedent || ($node['bindingId'] ?? null) === $bindingId;

        // Same two signals fillEventParams uses to recognise a place: the `location` key, and
        // a target whose filter admits battlefields and nothing else.
        $here = $inLocationSlot || $this->filtersOnlyBattlefields($node);
        foreach ($node as $key => $value) {
            // Two keys LEAVE the location slot rather than inheriting it. Once inside a
            // place, `containsFilter` describes what OCCUPIES it and `controllerRef` names a
            // PLAYER - neither is a place, so the "only a place may answer" guard does not
            // apply to them and would only refuse a correct fill. "Move an enemy unit to a
            // location where there's a unit WITH THE SAME CONTROLLER" (Temptation
            // sfd-129-221) is the case: the controller meant is the moved unit's, which is an
            // object antecedent sitting several levels above a `location` key.
            $inPlace = ($here || $key === 'location')
                && !in_array($key, ['containsFilter', 'controllerRef'], true);

            // "…give a unit THEY CONTROL here +1 [M]" (Abandoned Hall unl-205-219) - the
            // antecedent is minted on that unit's own target, and this `controllerRef` hangs
            // off the same node, so filling it from that binding says "a unit controlled by
            // the controller of itself" AND consumes the null the later fixed-role pass needs
            // in order to supply the trigger's player. Only this one subtree is skipped, and
            // only on the antecedent's own node: a first attempt skipped the whole antecedent
            // and broke five cards whose nested references legitimately point back at it.
            if ($insideAntecedent && $key === 'controllerRef') {
                continue;
            }

            // "When a friendly gear at a battlefield dies, you may pay [1] to return IT to its owner's hand" (Battlefield
            // Armorer rad-130-167, task-213) - the antecedent IS this TargetNode: its own binding was minted for "its
            // owner's hand", and "it" is the pronoun the node describes. An object never refers to itself, so the
            // reference stays dangling for the passes that know the real antecedent (the trigger's event object).
            if (($node['bindingId'] ?? null) === $bindingId && $key === 'reference') {
                continue;
            }

            $node[$key] = $this->fillDanglingTargetBindings(
                $value,
                $bindingId,
                $antecedentIsPlace,
                $inPlace,
                // A nested selection is its own object, not part of the antecedent: the
                // containsFilter of a destination describes what occupies it, and its
                // references legitimately point back at the antecedent.
                $insideAntecedent && $key !== 'containsFilter',
            );
        }

        return $node;
    }

    /**
     * Whether the object bound to this id is a battlefield — i.e. whether it may answer a
     * pronoun that is grammatically a place.
     *
     * @param list<array<string, mixed>> $steps
     */
    private function bindingNamesBattlefield(array $steps, string $bindingId): bool
    {
        $found = false;
        $visit = function ($node) use (&$visit, $bindingId, &$found): void {
            if (!is_array($node) || $found) {
                return;
            }
            if (($node['bindingId'] ?? null) === $bindingId && $this->filtersOnlyBattlefields($node)) {
                $found = true;

                return;
            }
            foreach ($node as $value) {
                $visit($value);
            }
        };
        foreach ($steps as $step) {
            $visit($step);
        }

        return $found;
    }

    /**
     * "When you play a spell, ... banish it." - sibling to
     * fillDanglingTargetBindings() for a dangling "it"/"them" whose real
     * antecedent is the TRIGGER's own event object (the played/discarded/
     * etc. card), not an earlier Choose step - see
     * AstAssembler::buildTriggeredAbility's own comment on
     * MatchesFilterConditionNode/event_param for the full reasoning. Unlike
     * a fresh target_binding (which points BACK to an already-built
     * TargetNode elsewhere in the tree), the replacement here is the WHOLE
     * reference (role changes from 'target_binding' to 'event_param'), not
     * just a bindingId being filled in - so this rebuilds the node instead
     * of mutating one field.
     */
    /**
     * Slots answering "who does this" — an event's object can never fill one, and its
     * player parameter can fill nothing else.
     *
     * Not a guess: across the corpus these hold a player role 95-100% of the time (`owner`
     * 139x `controller`, `by`/`chooser`/`payer` exclusively so), while `reference`,
     * `excludes`, `of` and `fromAmong` hold objects. `source` is the mixed one — 54% player,
     * a damage source being legitimately a unit sometimes — and is listed anyway: the two
     * readings are indistinguishable here, and the corpus has no card where an event object
     * is the antecedent of a `source` pronoun.
     *
     * @var list<string>
     */
    private const ACTOR_SLOTS = ['source', 'owner', 'by', 'chooser', 'payer', 'controllerRef'];

    /**
     * @param array<string, mixed>|mixed $node
     */
    public function fillDanglingReferencesWithEventParam(
        $node,
        ?string $objectParam,
        ?string $actorParam = null,
        ?string $locationParam = null,
    ) {
        // A pronoun binds to the NEAREST antecedent, and a Choose step in the same effect is
        // nearer than the trigger. "When you play me, choose an opponent. THEY reveal their
        // hand" (Mindsplitter): `card_played` declares a `controller`, but that is *you*,
        // while "they" is the opponent just chosen. The binding is right there in the tree
        // (`binding_150`) and simply never gets pointed at — a gap in the sequence antecedent
        // pass, not something the event can answer. Refusing here keeps the reference
        // dangling and visible instead of confidently naming the wrong player.
        //
        // Objects need no such guard: the sequence pass already binds an object pronoun to a
        // preceding Choose, so whatever is still dangling by now is not that.
        if ($actorParam !== null && $this->introducesBinding($node)) {
            $actorParam = null;
        }

        return $this->fillEventParams($node, $objectParam, $actorParam, $locationParam, null);
    }

    /**
     * @param array<string, mixed>|mixed $node
     */
    private function introducesBinding($node): bool
    {
        if (!is_array($node)) {
            return false;
        }

        if (($node['kind'] ?? null) === 'choose' && is_string($node['target']['bindingId'] ?? null)) {
            return true;
        }

        foreach ($node as $value) {
            if ($this->introducesBinding($value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Fills what is still dangling with the event parameter matching the SLOT it sits in.
     *
     * Three slot kinds, and the whole substance of this pass is that they are not
     * interchangeable — each was found by reading the changed artifacts, never by the
     * dangling counter, which moved the right way throughout:
     *
     *  - WHAT (`$objectParam`) — the default. "When you ready a friendly unit, give IT +1
     *    Might" (Pirate's Haven).
     *  - WHO (`self::ACTOR_SLOTS`, `$actorParam`) — "When a player plays a unit here, THEY may
     *    pay [E]1 to [Buff] IT" (Valley of Idols) has both in one sentence: `card_played`
     *    answers the first with its `controller` and the second with its `card`. Filling both
     *    from the object made the played *unit* pay the energy.
     *  - WHERE (`location`, `$locationParam`) — "When you conquer or hold, … replace THAT
     *    BATTLEFIELD with a Brush battlefield token" (Green Father): `conquered` and `held`
     *    each declare a `battlefield` of type `location`, so the place has an answer and the
     *    slot takes it.
     *
     *    It answers `null` far more often than the other two, and that is the point rather
     *    than a shortfall. "[Stun] an enemy unit at a battlefield, move me to THAT
     *    BATTLEFIELD" (Vex, Mocking) still fills nothing: `unit_stunned` declares a unit and
     *    a source and no place at all, and the battlefield the sentence means is the one its
     *    own first clause named, not anything the event carries. Filling that slot from the
     *    object is what used to make the destination *be* the stunned unit — the slot exists
     *    precisely to refuse, and it keeps refusing wherever the dictionary is silent.
     *
     * Unlike a fresh target_binding (which points BACK to a TargetNode already built
     * elsewhere in the tree), the replacement is the WHOLE reference — the role itself
     * changes — so this rebuilds the node rather than mutating one field.
     *
     * @param array<string, mixed>|mixed $node
     * @param 'actor'|'location'|null    $slot
     */
    private function fillEventParams(
        $node,
        ?string $objectParam,
        ?string $actorParam,
        ?string $locationParam,
        ?string $slot,
    ) {
        if (!is_array($node)) {
            return $node;
        }

        if (($node['role'] ?? null) === 'target_binding'
            && array_key_exists('targetBindingId', $node) && $node['targetBindingId'] === null
        ) {
            $parameter = match ($slot) {
                'actor' => $actorParam,
                'location' => $locationParam,
                default => $objectParam,
            };

            if ($parameter !== null) {
                return ['role' => 'event_param', 'eventParam' => $parameter];
            }
        }

        // A TargetNode that filters for battlefields IS a place, wherever it sits. "…replace
        // THAT BATTLEFIELD with a Brush battlefield token" (Green Father unl-195-219 and its
        // two reprints) puts its pronoun in a plain `target`, which the key-based slot test
        // reads as WHAT, so the location parameter never reached it and the reference stayed
        // dangling on all three cards.
        //
        // The filter is a stronger signal than the key here, not a weaker fallback: a
        // reference whose own selector admits nothing but battlefields cannot denote a card
        // or a player whatever slot holds it, so this narrows the reading rather than
        // guessing at one. It is scoped to a filter naming battlefields AND NOTHING ELSE -
        // a mixed "unit or battlefield" filter would be a genuine ambiguity, and none exists
        // in the corpus.
        $slotHere = $this->filtersOnlyBattlefields($node) ? 'location' : $slot;

        foreach ($node as $key => $value) {
            $node[$key] = $this->fillEventParams(
                $value,
                $objectParam,
                $actorParam,
                $locationParam,
                $this->slotOf($key) ?? $slotHere,
            );
        }

        return $node;
    }

    /**
     * Wraps an effect in the Delayed Ability that runs it when the turn ends (rule 317.1's
     * Ending Step, the same event PhaseTriggerParser maps the spelt-out "at the end of …
     * turn" clause to).
     *
     * The event is 'ending_step_started' and NOT rule 318's 'cleanup_started', for the
     * reason PhaseTriggerParser's docblock gives: 317.1.a happens ONCE per turn, a Cleanup
     * becomes Outstanding after every Move, resolution and transition (319). A delayed
     * "recall it at end of turn" hung on a Cleanup would fire on the next step of the same
     * turn. See task-60.
     *
     * @param array<string, mixed> $effect
     *
     * @return array<string, mixed>
     */
    private function delayedUntilEndingStep(array $effect): array
    {
        return [
            'kind' => 'delayed_ability',
            'ability' => [
                'kind' => 'triggered',
                'permissiveKeywordIds' => [],
                'trigger' => [
                    'events' => ['ending_step_started'],
                    'logic' => null,
                    // The turn meant is the one this effect resolves during, and the
                    // controller's is the only turn reference the schema offers - the same
                    // role PhaseTriggerParser assigns for the spelt-out "at the end of YOUR
                    // turn".
                    'reference' => ['role' => 'controller'],
                    'subject' => TriggerSubject::any(),
                    'filters' => [],
                ],
                'condition' => null,
                'effect' => $effect,
            ],
        ];
    }

    /**
     * "The next unit you play this turn ... can be played to any battlefield. WHEN YOU PLAY IT,
     * [BUFF] IT." (Last Caress rad-154-167, task-218) - "it" is the object the PREVIOUS step's
     * "the next unit you play this turn" names, which does not exist yet when the spell resolves.
     * Rule 391.2: a Delayed Triggered Ability on that same object - the previous delayed node's
     * filter, window and "first" quantifier, watching the same card_played event - whose effect acts
     * on the played card (event_param), the shape Nami, Headstrong's "the next time you play a unit
     * this turn, ready it and [Buff] it" already produces.
     *
     * @param list<LexicalToken>         $sentence
     * @param list<array<string, mixed>> $steps
     *
     * @return array<string, mixed>|null
     */
    private function tryParseWhenYouPlayIt(array $sentence, array $steps): ?array
    {
        $previous = $steps === [] ? null : $steps[count($steps) - 1];
        if (($previous['kind'] ?? null) !== 'delayed' || ($previous['quantifier'] ?? null) !== 'first'
            || ($previous['eventId'] ?? null) !== 'card_played' || ($previous['boundTo'] ?? null) !== null
        ) {
            return null;
        }

        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (array_slice($canon, 0, 4) !== ['when', 'you', 'play', 'it'] || count($words) < 6) {
            return null;
        }

        $action = $this->wrapperParser->parse(array_slice($words, 4));
        if (($action['kind'] ?? null) !== 'action' || ($canon[count($canon) - 1] ?? null) !== 'it') {
            return null;
        }
        $action['target'] = TargetNodeFactory::forReference(['role' => 'event_param']);

        return [...$previous, 'appliedEffect' => $action];
    }

    /**
     * Whether the sentence GIVES an object a quoted ability ("... and give it "Kill me at end of
     * turn."", Boy Who Shattered Time rad-139-167, task-218). The Lexer drops quote marks, so a
     * trailing "at end of turn" inside the quotation looks like the postponing trailer above - but
     * it is the granted ability's own trigger, not a delay on the sentence. "give" followed by an
     * object pronoun is the only corpus spelling of such a grant.
     *
     * @param list<LexicalToken> $sentence
     */
    private function grantsAQuotedAbility(array $sentence): bool
    {
        $canon = array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
            array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation)),
        );

        foreach ($canon as $i => $word) {
            if ($word === 'give' && in_array($canon[$i + 1] ?? null, ['it', 'them'], true)
                && ($canon[$i + 2] ?? null) !== null && ($canon[$i + 3] ?? null) === 'me'
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * The sentence without its trailing "at (the) end of (this) turn", or null if it has none.
     *
     * Two surface forms, both verified at the tokenizer: "at end of" and "at the end of" fold
     * into ONE Duration token (canonical `at the end of`), after which the turn word arrives
     * either as a bare Word `turn` or, when the card writes "this turn", as a second Duration
     * token. Requiring the phrase to be sentence-FINAL is what keeps this off the leading
     * form, which PhaseTriggerParser already owns and which starts with the same token.
     *
     * Returns null for a sentence that is nothing but the trailer: there would be no effect
     * left to postpone.
     *
     * @param list<LexicalToken> $sentence
     *
     * @return list<LexicalToken>|null
     */
    private function stripEndOfTurnTrailer(array $sentence): ?array
    {
        $words = array_values(array_filter(
            $sentence,
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));
        $count = count($words);
        if ($count < 3) {
            return null;
        }

        $last = $words[$count - 1];
        $beforeLast = $words[$count - 2];
        $turnWord = ($last->type === LexicalTokenType::Duration && $last->canonical === 'this turn')
            || ($last->type === LexicalTokenType::Word && mb_strtolower($last->raw) === 'turn');

        if (!$turnWord
            || $beforeLast->type !== LexicalTokenType::Duration
            || $beforeLast->canonical !== 'at the end of'
        ) {
            return null;
        }

        return array_slice($words, 0, $count - 2);
    }

    /**
     * The LEADING form of the end-of-turn delay inside a sequence step (task-228) - see the comment in the body.
     *
     * @param list<LexicalToken> $sentence
     *
     * @return list<LexicalToken>|null
     */
    private function stripLeadingEndOfTurn(array $sentence): ?array
    {
        // "AT END OF TURN, play that many Bomb tokens to a single battlefield." (Hexplosive Minefield rad-142-167,
        // task-228) - the leading twin of the trailer below: rule 391.2's "specific time of the turn" opening the
        // sentence instead of closing it. Same Duration token, the bare word "turn", the comma that ends the clause.
        $words = array_values(array_filter(
            $sentence,
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));

        if (count($words) < 3 || $words[0]->type !== LexicalTokenType::Duration || $words[0]->canonical !== 'at the end of'
            || $words[1]->type !== LexicalTokenType::Word || mb_strtolower($words[1]->raw) !== 'turn'
        ) {
            return null;
        }

        return array_slice($words, 2);
    }

    /**
     * Whether a sentence continues the bulleted option before it instead of opening a new one.
     *
     * True for exactly `VERB it` / `VERB them` — an effect verb followed immediately by a bare
     * object pronoun. A bulleted option is self-contained by construction, so a sentence whose
     * object is a pronoun it never introduced cannot be one; it can only be the tail of the
     * option above. Requiring the pronoun in position 1 keeps "THEIR OWNERS recycle them"
     * (Disposal Order unl-103-219, a genuine second sentence of a Choose-led option already
     * handled by its own branch) out, since its pronoun trails a full noun phrase.
     *
     * @param list<LexicalToken> $sentence
     */
    /**
     * How many sentences from `$from` on read the look-pool of the option before them (`readsThePool()`).
     *
     * @param list<list<LexicalToken>> $sentences
     */
    private function poolContinuations(array $sentences, int $from): int
    {
        $count = 0;

        while (isset($sentences[$from + $count]) && $this->readsThePool($sentences[$from + $count])) {
            ++$count;
        }

        return $count;
    }

    /**
     * Whether this sentence reads a look-pool named by the sentence before it: "... FROM AMONG THEM ..." or
     * "Recycle THE REST." (task-222, see the option loop that calls it).
     *
     * @param list<LexicalToken> $sentence
     */
    private function readsThePool(array $sentence): bool
    {
        $raw = array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->raw),
            array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation)),
        );

        for ($k = 0; $k + 1 < count($raw); $k++) {
            if (($raw[$k] === 'among' && $raw[$k + 1] === 'them') || ($raw[$k] === 'the' && $raw[$k + 1] === 'rest')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<LexicalToken> $sentence
     */
    private function continuesPreviousOption(array $sentence): bool
    {
        $words = array_values(array_filter(
            $sentence,
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));

        // Constructed here rather than injected: EffectVerbMap is a stateless constant table,
        // and this class already builds TargetPhraseParser the same way for the same reason -
        // adding a constructor argument would touch the factory and every test that wires
        // this parser by hand, for a lookup with no state to share.
        $verbs = new EffectVerbMap();

        return count($words) >= 2
            && $verbs->match(mb_strtolower($words[0]->canonical ?? $words[0]->raw)) !== null
            && in_array(mb_strtolower($words[1]->raw), ['it', 'them'], true);
    }

    /**
     * Whether this node is a TargetNode whose filter admits battlefields and nothing else.
     *
     * @param array<string, mixed> $node
     */
    private function filtersOnlyBattlefields(array $node): bool
    {
        // An empty filter is emitted as `(object) []`, not `[]`, so it is a stdClass here
        // and must be excluded before any array access - a bare `['filter']['cardTypeIds']`
        // fatals on it ("Cannot use object of type stdClass as array"), on every self-target
        // in the corpus.
        $filter = $node['filter'] ?? null;

        return is_array($filter) && ($filter['cardTypeIds'] ?? null) === ['battlefield'];
    }

    /** @return 'actor'|'location'|null */
    private function slotOf(string|int $key): ?string
    {
        if ($key === 'location') {
            return 'location';
        }

        return in_array($key, self::ACTOR_SLOTS, true) ? 'actor' : null;
    }

    /**
     * Sibling to fillDanglingReferencesWithEventParam() - for a trigger
     * subject that is a FIXED role (any_player, opponent, each_player...
     * see TriggerSubjectParser::ROLE_PATTERNS) rather than a filtered
     * TargetNode with a bindingId. A fixed role has no targetBindingId
     * concept of its own (e.g. {role: 'any_player'} alone, the same shape
     * as {role: 'self'} elsewhere in this schema), so the replacement is
     * the bare role rather than a role+eventParam pair. Unscoped walk (like
     * fillDanglingReferencesWithEventParam/fillDanglingTargetBindings) - only
     * safe to call when NO other dangling-fill pass will also run over the
     * same effect afterward (see fillDanglingControllerRefsWithFixedRole's
     * own docblock for the scoped sibling used where that assumption does
     * NOT hold, e.g. a card_played trigger's own competing card-eventParam
     * fill).
     */
    public function fillDanglingReferencesWithFixedRole($node, string $role)
    {
        if (!is_array($node)) {
            return $node;
        }
        if (($node['role'] ?? null) === 'target_binding'
            && array_key_exists('targetBindingId', $node) && $node['targetBindingId'] === null
        ) {
            return ['role' => $role];
        }
        foreach ($node as $key => $value) {
            $node[$key] = $this->fillDanglingReferencesWithFixedRole($value, $role);
        }

        return $node;
    }

    /**
     * Narrow sibling to fillDanglingReferencesWithFixedRole() - scoped to
     * ONLY the 'controllerRef' key, for use where a SECOND, unrelated
     * dangling-fill pass (the card-eventParam fill, for the SAME
     * card_played-triggered ability) will also run over the same effect: a
     * dangling target_binding can ALSO legitimately mean "the played card"
     * there, and there is no structural way to tell "this dangling node
     * means the triggering PLAYER" from "this dangling node means the
     * triggered CARD" except by position - controllerRef (SelectorFilterNode's
     * own field, schema 2.115) is ALWAYS player-typed, everywhere else
     * (source/target/etc.) stays untouched for the other pass to resolve.
     * See AstAssembler::buildTriggeredAbility's own call site for the full
     * reasoning (Abandoned Hall, unl-205-219: "a unit THEY CONTROL here" -
     * without this scoping, the card-eventParam pass would wrongly steal
     * this controllerRef and resolve it to the played spell instead of the
     * player who played it).
     */
    public function fillDanglingControllerRefsWithFixedRole($node, string $role)
    {
        if (!is_array($node)) {
            return $node;
        }
        if (array_key_exists('controllerRef', $node) && is_array($node['controllerRef'])
            && ($node['controllerRef']['role'] ?? null) === 'target_binding'
            && array_key_exists('targetBindingId', $node['controllerRef']) && $node['controllerRef']['targetBindingId'] === null
        ) {
            $node['controllerRef'] = ['role' => $role];
        }
        foreach ($node as $key => $value) {
            $node[$key] = $this->fillDanglingControllerRefsWithFixedRole($value, $role);
        }

        return $node;
    }

    /**
     * "[You may] choose <target>. Move me to its location and it to my
     * original location." (Tideturner - rule 811.1.d.2's own canonical
     * worked example, both as an optional Play-effect choose in
     * `ogn-199-298` and a mandatory Activated-ability choose in
     * `sfd-050-221`/`sfd-050a-221`) - a compound swap that no general
     * mechanism in this pipeline covers, for three independent reasons:
     *
     *   1. "its"/"it" here refer to the CHOSEN target from the PRECEDING
     *      sentence - the pronoun-to-Choose-binding resolution this
     *      pipeline's other pronoun handling (EffectSubjectParser,
     *      TargetPhraseParser) always defers with a dangling
     *      `targetBindingId: null` rather than actually resolving.
     *   2. "and it to my original location" has NO verb of its own (elided,
     *      borrowing "Move" from the first half) - ActionEffectParser's
     *      "and"-continuation (see its own docblock) only handles a SECOND
     *      COMPLETE verb clause, not this.
     *   3. "my original location" needs `ReferenceNode(role:
     *      'self_before_move')` (schema 2.49) - a snapshot of where self
     *      WAS before the first half's own Move already happened, distinct
     *      from a live 'self' read (which would already reflect the NEW
     *      position by the time a naive re-read happened).
     *
     * Rather than generalizing any of the three (no second corpus example to
     * confirm a wider rule against), this recognizes the EXACT skeleton
     * (structural words checked, not the filler content of the Choose) and
     * builds the swap directly. Matches BOTH the optional ("you may choose")
     * and mandatory ("Choose...") Choose forms - "you may" makes CHOOSING
     * optional, and since "its"/"it" in the Move sentence have no other
     * possible referent, declining the choice must skip the whole swap too,
     * so the optional form wraps [choose, move, move] together in ONE
     * OptionalEffectNode rather than only the Choose step.
     *
     * @param list<list<LexicalToken>> $sentences
     * @param list<array> $steps appended to directly (same convention as
     *     tryParseMutualDamage), not returned
     * @return int number of sentences consumed (0 = no match, nothing appended)
     */
    private function tryParseChooseThenSwapMove(array $sentences, int $i, array &$steps): int
    {
        if ($i + 1 >= count($sentences)) {
            return 0;
        }

        $chooseSentence = $this->stripLeadingThen($sentences[$i]);
        $chooseWords = array_values(array_filter($chooseSentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $chooseCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $chooseWords);

        $isOptionalChoose = false;
        $afterModal = $chooseCanon;
        if (($chooseCanon[0] ?? null) === 'you' && ($chooseCanon[1] ?? null) === 'may') {
            $isOptionalChoose = true;
            $afterModal = array_slice($chooseCanon, 2);
        }
        if (($afterModal[0] ?? null) !== 'chosen') {
            return 0;
        }

        $moveSentence = $this->stripLeadingThen($sentences[$i + 1]);
        $moveWords = array_values(array_filter($moveSentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $moveCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $moveWords);
        if ($moveCanon !== ['move', 'me', 'to', 'its', 'location', 'and', 'it', 'to', 'my', 'original', 'location']) {
            return 0;
        }

        $match = $this->targetParser->parse(array_slice($afterModal, 1));
        if ($match === null) {
            return 0;
        }

        $bindingId = 'binding_' . $this->nextBindingId++;
        $target = $match['target'];
        $target['bindingId'] = $bindingId;
        $chooseStep = ['kind' => 'choose', 'target' => $target];

        $selfTarget = TargetNodeFactory::forReference(['role' => 'self']);
        $chosenTarget = TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => $bindingId]);
        $chosenLocation = TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => $bindingId]);
        $originalLocation = TargetNodeFactory::forReference(['role' => 'self_before_move']);

        $moveSelfToChosen = [
            'kind' => 'action', 'effectId' => 'move', 'amount' => null, 'target' => $selfTarget, 'source' => null, 'fromZone' => null,
            'toZone' => ['zoneId' => 'battlefield', 'owner' => null, 'location' => $chosenLocation],
            'resource' => null, 'domain' => null, 'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
            '_unparsedContext' => [],
        ];
        $moveChosenToOriginal = [
            'kind' => 'action', 'effectId' => 'move', 'amount' => null, 'target' => $chosenTarget, 'source' => null, 'fromZone' => null,
            'toZone' => ['zoneId' => 'battlefield', 'owner' => null, 'location' => $originalLocation],
            'resource' => null, 'domain' => null, 'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
            '_unparsedContext' => [],
        ];

        if ($isOptionalChoose) {
            $steps[] = ['kind' => 'optional', 'effect' => ['kind' => 'sequence', 'steps' => [$chooseStep, $moveSelfToChosen, $moveChosenToOriginal]]];
        } else {
            $steps[] = $chooseStep;
            $steps[] = $moveSelfToChosen;
            $steps[] = $moveChosenToOriginal;
        }

        return 2;
    }

    /**
     * "Do one of the following based on its domain: [Fury] — Deal 2 to an
     * enemy unit here and 1 to all other enemy units here.[Mind] — Draw
     * 1.[Order] — Stun an enemy unit." (Twisted Fate, Gambler, the only
     * corpus card with this shape, schema 2.55's DomainBranchEffectNode) -
     * the intro sentence and each subsequent domain-led sentence are
     * separate entries in $sentences (SequenceEffectParser's own
     * period-splitting draws a boundary after each branch), so this
     * greedily consumes the intro PLUS every following sentence that
     * starts with a domain rune Symbol, stopping at the first one that
     * doesn't (or at the end of the ability). "its domain" always refers
     * to reveal_target_1 (ActionEffectParser::tryParseRevealTop's fixed
     * binding name) - the only corpus source of an object whose domain
     * gets branched on is a just-revealed rune, so no more general
     * "whatever was most recently bound" resolution is attempted here.
     *
     * @param list<list<LexicalToken>> $sentences
     * @param list<array> $steps appended to directly (same convention as
     *     tryParseMutualDamage/tryParseChooseThenSwapMove)
     * @return int number of sentences consumed (0 = no match)
     */
    private function tryParseDomainBranch(array $sentences, int $i, array &$steps): int
    {
        $sentence = $this->stripLeadingThen($sentences[$i]);
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (array_slice($canon, 0, 9) !== ['do', 'one', 'of', 'the', 'following', 'based', 'on', 'its', 'domain']) {
            return 0;
        }

        $colonIndex = null;
        foreach ($sentence as $idx => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ':') {
                $colonIndex = $idx;
                break;
            }
        }
        if ($colonIndex === null) {
            return 0;
        }

        $firstBranch = $this->parseDomainBranchEntry(array_slice($sentence, $colonIndex + 1));
        if ($firstBranch === null) {
            return 0;
        }
        $branches = [$firstBranch];

        $consumed = 1;
        for ($j = $i + 1, $count = count($sentences); $j < $count; $j++) {
            $branch = $this->parseDomainBranchEntry($sentences[$j]);
            if ($branch === null) {
                break;
            }
            $branches[] = $branch;
            $consumed++;
        }

        $steps[] = [
            'kind' => 'domain_branch',
            'of' => [
                'bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null,
                'reference' => ['role' => 'target_binding', 'targetBindingId' => 'reveal_target_1'],
            ],
            'branches' => $branches,
        ];

        return $consumed;
    }

    /**
     * @param list<LexicalToken> $tokens a single branch's tokens, starting
     *     with its leading domain rune Symbol
     * @return array{domain: string, effect: array}|null
     */
    private function parseDomainBranchEntry(array $tokens): ?array
    {
        $nonPunct = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($nonPunct === [] || $nonPunct[0]->type !== LexicalTokenType::Symbol) {
            return null;
        }
        $symbol = $nonPunct[0];
        if ($symbol->canonical === null || $symbol->canonical === 'rune_any' || !str_starts_with($symbol->canonical, 'rune_')) {
            return null;
        }
        $domain = substr($symbol->canonical, 5);

        $symbolIndex = array_search($symbol, $tokens, true);
        $rest = array_slice($tokens, $symbolIndex + 1);
        while ($rest !== [] && $rest[0]->type === LexicalTokenType::Punctuation) {
            // Skips the em-dash separator ("Fury — Deal 2...") without
            // stripping punctuation from the REST of the branch's own
            // content, which sub-parsers handle themselves as usual.
            $rest = array_slice($rest, 1);
        }
        if ($rest === []) {
            return null;
        }

        return ['domain' => $domain, 'effect' => $this->wrapperParser->parse($rest)];
    }

    /**
     * "Then, do the following based on the discarded card's type: Spell —
     * Draw 1. Gear — Ready up to 2 runes. Unit — Give me +3 Might this
     * turn." (Hwei, Brooding Painter unl-080-219, the only corpus card
     * with this shape) - the CardTypeId-keyed sibling of
     * tryParseDomainBranch()/DomainBranchEffectNode just above, same
     * "deterministic branch on an already-known object's property, exactly
     * ONE branch resolves" reasoning (see TypeBranchEffectNode's own
     * $comment), just keyed by card type instead of domain. 'of' is a
     * fixed target_binding to 'discarded_card_1' -
     * ActionEffectParser::parse()'s own always-preassigned binding for a
     * bare "discard 1" (see that method's own comment, the same
     * always-assign-a-binding precedent as tryParseRevealTop()'s
     * 'reveal_target_1'), not something this method resolves itself.
     *
     * @param list<list<LexicalToken>> $sentences
     * @param list<array> $steps appended to directly
     * @return int number of sentences consumed (0 = no match)
     */
    private function tryParseCardTypeBranch(array $sentences, int $i, array &$steps): int
    {
        $sentence = $this->stripLeadingThen($sentences[$i]);
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (array_slice($canon, 0, 9) !== ['do', 'the', 'following', 'based', 'on', 'the', 'discard', "card's", 'type']) {
            return 0;
        }

        $colonIndex = null;
        foreach ($sentence as $idx => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ':') {
                $colonIndex = $idx;
                break;
            }
        }
        if ($colonIndex === null) {
            return 0;
        }

        $firstBranch = $this->parseCardTypeBranchEntry(array_slice($sentence, $colonIndex + 1));
        if ($firstBranch === null) {
            return 0;
        }
        $branches = [$firstBranch];

        $consumed = 1;
        for ($j = $i + 1, $count = count($sentences); $j < $count; $j++) {
            $branch = $this->parseCardTypeBranchEntry($sentences[$j]);
            if ($branch === null) {
                break;
            }
            $branches[] = $branch;
            $consumed++;
        }

        $steps[] = [
            'kind' => 'type_branch',
            'of' => [
                'bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null,
                'reference' => ['role' => 'target_binding', 'targetBindingId' => 'discarded_card_1'],
            ],
            'branches' => $branches,
        ];

        return $consumed;
    }

    /**
     * @param list<LexicalToken> $tokens a single branch's tokens, starting
     *     with its leading card-type word
     * @return array{cardTypeId: string, effect: array}|null
     */
    private function parseCardTypeBranchEntry(array $tokens): ?array
    {
        $nonPunct = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($nonPunct === [] || $nonPunct[0]->type !== LexicalTokenType::Object) {
            return null;
        }
        $typeWord = $nonPunct[0];
        $cardTypeId = mb_strtolower($typeWord->canonical ?? $typeWord->raw);
        if (!in_array($cardTypeId, ['unit', 'gear', 'spell', 'rune', 'battlefield', 'legend'], true)) {
            return null;
        }

        $typeWordIndex = array_search($typeWord, $tokens, true);
        $rest = array_slice($tokens, $typeWordIndex + 1);
        while ($rest !== [] && $rest[0]->type === LexicalTokenType::Punctuation) {
            // Skips the em-dash separator ("Spell — Draw 1...") without
            // stripping punctuation from the REST of the branch's own
            // content, which sub-parsers handle themselves as usual.
            $rest = array_slice($rest, 1);
        }
        if ($rest === []) {
            return null;
        }

        return ['cardTypeId' => $cardTypeId, 'effect' => $this->wrapperParser->parse($rest)];
    }

    /**
     * "Banish THAT MANY units you control, then FOR EACH, ITS OWNER PLAYS THAT UNIT BACK TO THE SAME LOCATION OR TO
     * THEIR BASE, ignoring its cost." (Chronobreak rad-140-167, task-220, schema 2.186) - three forms in one sentence:
     *
     * - "that many" is the X of the spell's additional cost ("pay any amount of Power", rule 204.2): the banished
     *   units are a group of exactly X targets (355.5, 355.10 - "units you control" is chosen), written as the
     *   TargetNode `quantity` the cost already names, `chosen_amount`;
     * - "then for each, its owner plays that unit back" is a `for_each` over that group (`each_item`), whose body is
     *   Temporal Breach's play by the OWNER (412.1, `owner_of_binding`) ignoring its cost (`ignoresCost: all`);
     * - "to the same location or to their base" is TWO destinations: `toZone` the Location the unit left (448.1,
     *   `location_of_binding`), `alternativeToZone` its owner's Base (141.1) - the player who plays chooses (355.2).
     *
     * The trailing "(You choose the order.)" is reminder text the segmenter strips (AbilitySegmenter): the order is
     * the one the controller designated the group in. The binding ids are fixed literals, never the shared counter
     * (docs/CARDAST.md#discipline-schema). Returns 0 unless the sentence is exactly this shape.
     *
     * @param list<list<LexicalToken>> $sentences
     * @param list<array<string, mixed>> $steps
     *
     * @return int number of sentences consumed (0 = no match)
     */
    private function tryParseBanishThatManyThenEachPlaysBack(array $sentences, int $i, array &$steps): int
    {
        $words = array_values(array_filter(
            $this->stripLeadingThen($sentences[$i]),
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        $shape = ['banish', 'that', 'many', 'unit', 'you', 'control', 'then', 'for', 'each', 'its', 'owner', 'play', 'that',
            'unit', 'back', 'to', 'the', 'same', 'location', 'or', 'to', 'their', 'base', 'ignoring', 'its', 'cost'];

        if ($canon !== $shape) {
            return 0;
        }

        $group = $this->targetParser->parse(['unit', 'you', 'control']);
        if ($group === null) {
            return 0;
        }

        $banished = 'banished_that_many_1';
        $item = 'each_item';
        $target = $group['target'];
        $target['bindingId'] = $banished;
        $target['determiner'] = 'a';
        $target['quantity'] = ['kind' => 'chosen_amount'];
        $steps[] = self::plainAction('banish', ['target' => $target]);
        $steps[] = [
            'kind' => 'for_each',
            'each' => [
                'bindingId' => $item, 'determiner' => 'each', 'quantity' => null, 'filter' => (object) [], 'zone' => null,
                'reference' => ['role' => 'target_binding', 'targetBindingId' => $banished],
            ],
            'effect' => self::plainAction('play', [
                'target' => self::memberReference('target_binding', $item),
                'source' => ['role' => 'owner_of_binding', 'targetBindingId' => $item],
                'toZone' => ['zoneId' => 'battlefield', 'owner' => null, 'location' => self::memberReference('location_of_binding', $item)],
                'alternativeToZone' => ['zoneId' => 'base', 'owner' => ['role' => 'owner_of_binding', 'targetBindingId' => $item]],
                'ignoresCost' => 'all',
            ]),
        ];

        return 1;
    }

    /**
     * An ActionEffectNode with every field null but the ones given (`tryParseBanishThatManyThenEachPlaysBack()`).
     *
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>
     */
    private static function plainAction(string $effectId, array $fields): array
    {
        return [
            'kind' => 'action', 'effectId' => $effectId, 'amount' => null, 'target' => null, 'source' => null,
            'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null, 'attribute' => null,
            'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
            ...$fields, '_unparsedContext' => [],
        ];
    }

    /**
     * A self TargetNode naming a for_each member through `$role` (`tryParseBanishThatManyThenEachPlaysBack()`).
     *
     * @return array<string, mixed>
     */
    private static function memberReference(string $role, string $member): array
    {
        return [
            'bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null,
            'reference' => ['role' => $role, 'targetBindingId' => $member],
        ];
    }

    /**
     * "play two Reflection unit tokens here. They become copies of me."
     * (Keeper of Masks, unl-081-219, the only corpus card with this
     * shape) - the PLURAL sibling of EffectWrapperParser's own singular
     * "becomes a copy of" branch (built for a pronoun-subject "It"), here
     * "They" refers to the token(s) a PRECEDING step just created rather
     * than the ability's own source, so this builds the become_copy_of
     * modifier directly instead of going through that pronoun-substitution
     * path. Requires the immediately preceding step (steps[count-1], plain
     * or 'repeat'-wrapped) to be a 'create_token' - assigns it a fresh
     * CreateTokenEffectNode.bindingId (schema 2.103) on demand, the same
     * "a leaf node must be given a binding nothing else provides" need
     * ActionEffectParser::tryParseRevealTop()'s 'reveal_target_1' already
     * fills for a different node kind.
     *
     * @param list<list<LexicalToken>> $sentences
     * @param list<array> $steps appended to directly
     * @return int number of sentences consumed (0 = no match)
     */
    private function tryParseTokensBecomeCopiesOf(array $sentences, int $i, array &$steps): int
    {
        if ($steps === []) {
            return 0;
        }
        $sentence = $this->stripLeadingThen($sentences[$i]);
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        // task-186 - the SINGULAR sibling, "It becomes a copy of that unit." (Mirror Image,
        // unl-200-219) / "It becomes a copy of another unit there." (Deceiver, unl-199-219): "It" is
        // the token the preceding step just created (187.6 / 479.1), never the chosen unit -
        // EffectWrapperParser's pronoun-subject branch bound it to the nearest choose and put the
        // copy on the unit being copied.
        $prefix = match (true) {
            array_slice($canon, 0, 4) === ['they', 'become', 'copies', 'of'] => 4,
            in_array(array_slice($canon, 0, 5), [['it', 'becomes', 'a', 'copy', 'of'], ['it', 'become', 'a', 'copy', 'of']], true) => 5,
            default => 0,
        };
        if ($prefix === 0) {
            return 0;
        }

        $bindingId = $this->assignCreateTokenBindingId($steps[count($steps) - 1]);
        if ($bindingId === null) {
            return 0;
        }

        $copySourceMatch = $this->targetParser->parse(array_slice($canon, $prefix));
        if ($copySourceMatch === null) {
            return 0;
        }

        // "It becomes a copy of ANOTHER unit there." (Deceiver unl-199-219, task-208, schema 2.178) - "another" is
        // relative to the sentence's subject, the token "It" names, and never to the card printing the ability: the
        // target parser's `excludes: self` excluded the Legend, which is no unit at a battlefield anyway.
        if (is_array($copySourceMatch['target']['filter'] ?? null)
            && ($copySourceMatch['target']['filter']['excludes'] ?? null) === ['role' => 'self']
        ) {
            $copySourceMatch['target']['filter']['excludes'] = ['role' => 'target_binding', 'targetBindingId' => $bindingId];
        }

        $steps[] = [
            'kind' => 'modifier', 'layer' => 'trait', 'operation' => 'become_copy_of',
            'target' => TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => $bindingId]),
            'attribute' => null, 'amount' => null, 'grantedKeywordId' => null,
            'copySource' => $copySourceMatch['target'],
            'duration' => ['kind' => 'permanent', 'condition' => null],
        ];

        return 1;
    }

    /**
     * The dangling "it" of every step AFTER a become_copy_of whose subject is a created token
     * points at that token (task-186 - see the call site). Only a `target` whose reference is a
     * still-empty target_binding is filled; nothing else moves.
     *
     * @param array<int|string, mixed> $steps mutated in place
     *
     * @param-out array<mixed> $steps
     */
    private function fillPronounsAfterACopy(array &$steps): void
    {
        $token = null;

        foreach ($steps as $index => $step) {
            if (!is_array($step) || !is_array($steps[$index])) {
                continue;
            }

            if ($token !== null) {
                $reference = $step['target']['reference'] ?? null;
                if (is_array($reference) && ($reference['role'] ?? null) === 'target_binding'
                    && array_key_exists('targetBindingId', $reference) && $reference['targetBindingId'] === null
                ) {
                    $steps[$index]['target']['reference']['targetBindingId'] = $token;
                }

                continue;
            }

            if (($step['kind'] ?? null) === 'modifier' && ($step['operation'] ?? null) === 'become_copy_of'
                && ($step['target']['reference']['targetBindingId'] ?? null) === 'created_token_1'
            ) {
                $token = 'created_token_1';
            }
        }
    }

    /**
     * Finds (and assigns, if not already set) the CreateTokenEffectNode's
     * own bindingId within a single built step, recursing through the
     * 'repeat' wrapper (via 'effect') a token-creation step is commonly
     * found under - see tryParseTokensBecomeCopiesOf()'s own docblock.
     *
     * @param array $step mutated in place when a create_token node is found
     */
    private function assignCreateTokenBindingId(array &$step): ?string
    {
        if (($step['kind'] ?? null) === 'create_token') {
            $step['bindingId'] ??= 'created_token_1';

            return $step['bindingId'];
        }
        if (($step['kind'] ?? null) === 'repeat' && is_array($step['effect'] ?? null)) {
            return $this->assignCreateTokenBindingId($step['effect']);
        }
        // task-186 - "you may discard 1 and exhaust me to play a ready Reflection unit token there"
        // (Deceiver): the token is the 'then' of the cost gate.
        if (($step['kind'] ?? null) === 'cost_gated' && is_array($step['then'] ?? null)) {
            return $this->assignCreateTokenBindingId($step['then']);
        }

        return null;
    }

    /**
     * "Spend my buff: Choose one you've not chosen this turn — [4 bulleted
     * options]." (ogn-157-298/ogn-164-298/ogn-164a-298, the only corpus
     * cards with this shape) - a genuine player CHOICE among equally
     * selectable modes (ChoiceEffectNode, already in the schema, never
     * built until now), NOT the same "chosen" target-binding sentence
     * isRealChoose()/isChoose() below matches ("Choose a friendly unit.")
     * - checked FIRST specifically because "Choose one..." also starts
     * with the 'chosen' canonical, which isChoose() would otherwise try to
     * feed to TargetPhraseParser as an object filter ("one you've not
     * chosen this turn") and silently misparse (the ROOT CAUSE of these 3
     * cards previously "resolving" to an unrelated arithmetic Might
     * increase with zero diagnostics - the classic silent-but-wrong trap
     * yet again). "you've not chosen this turn" (a real per-turn
     * once-per-option restriction) has no clean home in ChoiceEffectNode
     * and is dropped, same treatment as other qualifiers this pipeline
     * already discards when there's nowhere structural to put them (e.g.
     * "at the same location" for "alone", rule 741.1). Every option after
     * the intro's own em-dash is consumed to the end of $sentences - no
     * corpus example has anything AFTER the option list to stop early for.
     *
     * @param list<list<LexicalToken>> $sentences
     * @param list<array> $steps appended to directly
     * @return int number of sentences consumed (0 = no match)
     */
    private function tryParseChooseOneOption(array $sentences, int $i, array &$steps): int
    {
        $sentence = $this->stripLeadingThen($sentences[$i]);
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        // 355.3 (task-214) - "Choose TWO —" (Encore rad-152-167): the number of modes is printed in the same
        // slot as "one", and the choice takes that many DIFFERENT modes. Only the corpus's two numbers are read.
        $modeCount = ['one' => 1, 'two' => 2][$canon[1] ?? ''] ?? null;
        if (($canon[0] ?? null) !== 'chosen' || $modeCount === null) {
            return 0;
        }
        /** @var array<int, array<mixed>> $modeConditions 355.3 - a mode's own availability (schema 2.189) */
        $modeConditions = [];

        $dashIndex = null;
        foreach ($sentence as $idx => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === '—') {
                $dashIndex = $idx;
                break;
            }
        }
        if ($dashIndex === null) {
            return 0;
        }

        $firstOptionTokens = array_slice($sentence, $dashIndex + 1);
        if ($firstOptionTokens === []) {
            return 0;
        }

        // Everything between "Choose one" and the em-dash restricts WHICH mode may be taken,
        // and nothing in the node can say it. Measured across the corpus, it is FIVE cards
        // under TWO idioms whose scope is not the same — "you've not chosen this turn" (Udyr,
        // ogn-157-298) and "that hasn't been chosen this turn" (`Aphelios, Exalted` ×3) bound
        // the choice to a TURN, while "you haven't already chosen" (`Curtain Call`,
        // unl-182-219) bounds it to the repeats of one spell ([Repeat], 820). Naming the key
        // after either idiom would state the other one falsely, so it is an AVEU and not a
        // named restriction: `modeRestriction: unrecorded`, the form
        // `TriggerNode.subject: unrecorded` established, which lets the compiler refuse the
        // card BY ITS NAME instead of offering a choice wider than the card's.
        $restrictionWords = array_values(array_filter(
            array_slice($sentence, 0, $dashIndex),
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));
        // 2 for "Choose one" itself, which every card in this shape prints.
        $restrictionWords = array_slice($restrictionWords, 2);

        // "Choose one — Choose up to 3 cards from opponents' trashes.
        // Their owners recycle them.\nDraw 1." (Disposal Order,
        // unl-103-219, the only corpus card where a single bulleted option
        // spans TWO sentences) - newlines (the only structural marker
        // separating bulleted options in the SOURCE text) never survive the
        // Lexer's very first tokenization pass (see Lexer's own docblock:
        // its raw lexeme regex has no newline alternative at all), so there
        // is no signal left here to tell "this sentence starts a new
        // option" from "this sentence continues the previous one" beyond
        // the period both cases share - and here there is no period at all
        // between the dash and "Choose up to 3 cards...", so that text is
        // actually STILL part of $sentence (hence $firstOptionTokens),
        // while its own continuation ("Their owners recycle them.") is the
        // NEXT sentence entirely. Narrowly: a Choose-led option always
        // needs its OWN following sentence to reference what it chose -
        // re-enter parse() itself (not wrapperParser, which has no
        // Choose-handling or antecedent-binding fill of its own) on the
        // option's tokens REJOINED with the next sentence via a synthetic
        // period, the exact same "Choose X. Y referencing X." shape this
        // class's own top-level loop already merges correctly elsewhere.
        $count = count($sentences);
        if (!$this->isChoose($firstOptionTokens) && $i + 1 < $count
            && $this->continuesPreviousOption($sentences[$i + 1])
        ) {
            // "Choose one — / EMPOWER A UNIT. DISEMPOWER IT at end of turn. / Disempower a
            // unit that's [Empowered]. Empower it at end of turn." (Sanction ven-035-166) -
            // the same lost-newline problem the comment above describes, in the one shape its
            // Choose-led test cannot see: here the option's second sentence is not a Choose,
            // it is a back-reference.
            //
            // Left alone, each of the four sentences became its own mode: a four-way choice
            // where the card offers two, with "Disempower it" reading as a mode whose "it"
            // has no antecedent because the unit it means was empowered in a DIFFERENT mode.
            // The dangling reference was the visible symptom; the wrong arity was the defect.
            //
            // A bare object pronoun right after the verb is the signal, and it is a sound one
            // precisely because a bullet is self-contained: an option that opens "VERB it"
            // cannot be an option at all, since nothing inside it says what "it" is. So the
            // sentence belongs to the option before it.
            $period = new LexicalToken('.', LexicalTokenType::Punctuation);
            $merged = array_merge($firstOptionTokens, [$period], $sentences[$i + 1], [$period]);
            $modes = [$this->parse($merged)];
            $consumed = 2;
        } elseif ($this->isChoose($firstOptionTokens) && $i + 1 < $count) {
            $period = new LexicalToken('.', LexicalTokenType::Punctuation);
            $merged = array_merge($firstOptionTokens, [$period], $this->stripLeadingThen($sentences[$i + 1]), [$period]);
            $modes = [$this->parse($merged)];
            $consumed = 2;
        } else {
            $modes = [$this->parseConditionedMode($firstOptionTokens, 0, $modeConditions)];
            $consumed = 1;
        }

        for ($j = $i + $consumed; $j < $count; $j++) {
            $modeSentence = $this->stripLeadingThen($sentences[$j]);
            if (!$this->isChoose($modeSentence) && $j + 1 < $count
                && $this->continuesPreviousOption($sentences[$j + 1])
            ) {
                // The same continuation rule for every option after the first - Sanction's
                // two modes are built one by each branch.
                $period = new LexicalToken('.', LexicalTokenType::Punctuation);
                $merged = array_merge($modeSentence, [$period], $sentences[$j + 1], [$period]);
                $modes[] = $this->parse($merged);
                $consumed += 2;
                $j++;
                continue;
            }
            if ($this->isChoose($modeSentence) && $j + 1 < $count) {
                $period = new LexicalToken('.', LexicalTokenType::Punctuation);
                $merged = array_merge($sentences[$j], [$period], $this->stripLeadingThen($sentences[$j + 1]), [$period]);
                $modes[] = $this->parse($merged);
                $consumed += 2;
                $j++;
                continue;
            }
            // "Choose one - ... / LOOK AT THE TOP 5 CARDS of your Main Deck. You may reveal a gear FROM AMONG THEM
            // and draw it. Recycle THE REST." (Command: Attack, rad-033-167, task-222) - a bulleted option whose
            // look-pool (425) is read by the sentences after it: "from among them" and "the rest" name the pool, so
            // they cannot open an option of their own (the same self-contained-bullet signal as the pronoun rule
            // above). Left alone, the three sentences were three modes - a four-way choice where the card offers
            // two. The merged option re-enters parse(), which reads the look/reveal/draw/recycle gesture exactly as
            // it does at top level (Double Trouble, unl-032-219).
            $pooled = $this->poolContinuations($sentences, $j + 1);
            if (!$this->isChoose($modeSentence) && $pooled > 0) {
                $period = new LexicalToken('.', LexicalTokenType::Punctuation);
                $merged = $modeSentence;
                for ($k = 1; $k <= $pooled; $k++) {
                    $merged = array_merge($merged, [$period], $sentences[$j + $k]);
                }
                $modes[] = $this->parse(array_merge($merged, [$period]));
                $consumed += 1 + $pooled;
                $j += $pooled;
                continue;
            }
            $modes[] = $this->parseConditionedMode($modeSentence, count($modes), $modeConditions);
            $consumed++;
        }

        if (count($modes) < 2) {
            return 0;
        }

        // A mode built by the comma path never crosses parse()'s pool passes (Encore's fourth mode, task-214):
        // the same "draw N, recycle the rest of the pool" reading is applied to it here.
        foreach ($modes as $m => $mode) {
            $pool = $this->findPoolBindingId($mode);
            if ($pool !== null && $this->recyclesFromPool([$mode], $pool)) {
                // The look, the draw and the recycle are ONE gesture (425, 414, 417) and read as three
                // siblings, as Called Shot's: the comma path nests the first two in a sequence of their own.
                $modes[$m] = $this->flattenedSequence($this->drawnFromPool($mode, $pool));
            }
        }

        $choice = ['kind' => 'choice', 'modes' => $modes];
        if ($modeConditions !== []) {
            // Schema 2.189 (task-227): one entry per mode, `null` for a mode the card does not condition.
            $choice['modeConditions'] = array_map(
                static fn (int $m): ?array => $modeConditions[$m] ?? null,
                array_keys($modes),
            );
        }
        if ($modeCount > 1) {
            // Schema 2.183: emitted only when the card takes more than one mode - every earlier choice node
            // reads as one, which is what they print.
            $choice['count'] = $modeCount;
        }
        if ($restrictionWords !== [] && $this->restrictsToModesNotChosenThisTurn($restrictionWords)) {
            // Schema 2.163: the TURN idiom is recorded, and it is the one both of its wordings
            // share - "one you've NOT chosen THIS TURN" (Udyr, ogn-157-298) and "one that HASN'T
            // been chosen THIS TURN" (Aphelios, Exalted). Rule 355.3 makes the choice; the card
            // bounds it by what this same ability already chose in the current turn, a fact the
            // engine keeps in its turn ledger. The [Repeat] idiom ("you haven't already chosen",
            // Curtain Call) has no "this turn" and keeps its avowal below.
            $choice['modeRestriction'] = 'not_chosen_this_turn';
        } elseif ($restrictionWords !== [] && $this->restrictsToModesNotAlreadyChosen($restrictionWords)) {
            // Schema 2.177 (task-206): the [Repeat] idiom is recorded too - "Choose one you haven't
            // ALREADY chosen" (Curtain Call, unl-182-219) has no "this turn": it bounds the choice to
            // the executions of ONE chain item (rule 820.2: each additional execution makes its own
            // choices; 820.1.c.2 / 820.3: one per Repeat instance paid). The two idioms now have their
            // own names, so neither states the other falsely.
            $choice['modeRestriction'] = 'not_already_chosen';
        } elseif ($restrictionWords !== []) {
            $choice['modeRestriction'] = 'unrecorded';
            $this->discardJournal?->record(
                'SequenceEffectParser::choiceModeRestriction',
                'a restriction on WHICH mode may be chosen (355.3) is consumed without being represented, so the artifact offers every mode where the card offers a subset',
                implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $restrictionWords)),
            );
        }
        $steps[] = $choice;

        return $consumed;
    }

    /**
     * <a id="une-option-gardee"></a>
     * « *Give it [Ganking] this turn IF THERE ARE NO OPEN BATTLEFIELDS.* » (`Demon Shade` rad-102-167, task-227) — a
     * bulleted mode whose trailing condition says WHEN the mode may be chosen (355.3: the modes are chosen "now", at
     * step 2), not what its resolution checks. Split off and recorded in `$modeConditions[$index]` (schema 2.189,
     * `ChoiceEffectNode.modeConditions`) only when the condition parser resolves it; anything else is parsed as the
     * whole sentence, exactly as before.
     *
     * @param list<LexicalToken> $sentence
     * @param array<int, array<mixed>> $modeConditions
     *
     * @return array<mixed>
     */
    private function parseConditionedMode(array $sentence, int $index, array &$modeConditions): array
    {
        $at = null;
        foreach ($sentence as $k => $token) {
            if ($k > 0 && $token->type !== LexicalTokenType::Punctuation
                && mb_strtolower($token->canonical ?? $token->raw) === 'if'
            ) {
                $at = $k;
            }
        }

        if ($at !== null) {
            $condition = $this->conditionParser->parse(array_slice($sentence, $at + 1));
            if (($condition['kind'] ?? null) !== 'unresolved') {
                $modeConditions[$index] = $condition;

                return $this->parseWithPossiblePronounSubject(array_slice($sentence, 0, $at));
            }
        }

        return $this->parseWithPossiblePronounSubject($sentence);
    }

    /**
     * @param list<LexicalToken> $sentence
     */
    private function parseWithPossiblePronounSubject(array $sentence): array
    {
        // "Disempower it AT END OF TURN." (Tornado Warrior ven-099-166, Sanction ven-035-166
        // twice), "…and recall it AT END OF TURN." (Hostile Takeover sfd-202-221), "ready 2
        // runes AT THE END OF THIS TURN." (Targon's Peak ogn-289-298).
        //
        // A trailing end-of-turn phrase does not scope the effect, it POSTPONES it: rule
        // 359.3.e.16 names Targon's Peak's own wording as a Delayed Ability in as many words,
        // and works the example of the delay never firing. Read as a duration it would say
        // the disempower applies until the turn ends, which is the opposite of the card.
        //
        // Modelled as the delayed_ability wrapper AstAssembler already builds for the leading
        // form ("At the start of your next Main Phase, …", Iascylla unl-050-219) over the
        // SAME ending_step_started trigger PhaseTriggerParser maps "at the end of … turn" to
        // (rule 317.1). Only the position in the sentence differs, so only the stripping is new.
        $delayed = $this->grantsAQuotedAbility($sentence)
            ? null
            : $this->stripEndOfTurnTrailer($sentence) ?? $this->stripLeadingEndOfTurn($sentence);
        if ($delayed !== null) {
            return $this->delayedUntilEndingStep($this->parseWithPossiblePronounSubject($delayed));
        }

        // "ready me AND GIVE ME +2 [M] this turn" (Pyke, Dockside Butcher unl-028-219 and its
        // variant) - two clauses joined by "and", the shape the main loop's own branch already
        // splits. That branch runs over top-level SENTENCES only, so a clause reached as the
        // `then` of a conditional or the body of an optional never met it, and the second half
        // stayed in the first action's _unparsedContext.
        //
        // Attempted here rather than moved: the loop's branch pushes its halves as sibling
        // steps and continues, which is right at that level; here there is one slot to fill,
        // so the halves are wrapped in a sequence. Both call the same matcher, so the two
        // positions cannot drift apart.
        $joined = $this->tryParseTwoClausesJoinedByAnd($sentence);
        if ($joined !== null) {
            return count($joined) === 1 ? $joined[0] : ['kind' => 'sequence', 'steps' => $joined];
        }

        // "you may DRAW 1 OR BUFF ME" (Buhru Captain sfd-091-221), "READY OR EXHAUST a legend"
        // (Royal Entourage sfd-039-221) - the same two-clause split, joined by "or".
        // The connector is the whole difference in meaning: "and" does both, "or" does one,
        // so this produces a ChoiceEffectNode where the branch above produces a sequence.
        // Doing them in one matcher with a flag would hide exactly the distinction that
        // matters; sharing the SPLIT and differing on the node is the honest arrangement.
        $alternatives = $this->tryParseTwoClausesJoinedByOr($sentence);
        if ($alternatives !== null) {
            return ['kind' => 'choice', 'modes' => $alternatives];
        }

        $ransom = $this->tryParseUnlessClause($sentence);
        if ($ransom !== null) {
            return $ransom;
        }

        // "move a friendly unit in a showdown to base AND IF I'M [EMPOWERED], READY IT."
        // (Rogue Assassin ven-139-166/ven-189-166) - an unconditional effect followed by a
        // conditional one, joined by "and". Neither existing branch sees it: the two-clause
        // split needs a VERB after the connector and finds "if", and the trailing-if split
        // would put the whole first clause under the condition, which is not what the card
        // says - the move happens either way.
        $andIfAt = null;
        foreach ($canon = array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
            $words = array_values(array_filter(
                $sentence,
                static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
            )),
        ) as $index => $word) {
            if ($index > 0 && $word === 'and' && ($canon[$index + 1] ?? null) === 'if') {
                $andIfAt = $index;
                break;
            }
        }
        if ($andIfAt !== null) {
            // The conditional is built here rather than by re-entering this method on the
            // tail: a LEADING "if" is handled by the top-level loop's own branch, which a
            // nested clause like this one never reaches. The comma is what separates condition
            // from effect, exactly as it does there.
            $commaAt = null;
            foreach (array_slice($sentence, 0) as $index => $token) {
                if ($token->type === LexicalTokenType::Punctuation && $token->raw === ','
                    && $index > $andIfAt
                ) {
                    $commaAt = $index;
                    break;
                }
            }
            $tail = array_slice($sentence, $commaAt === null ? 0 : $commaAt + 1);
            $conditionTokens = $commaAt === null ? [] : array_slice($sentence, 0, $commaAt);
            $conditionWords = array_values(array_filter(
                $conditionTokens,
                static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
            ));
            $conditionWords = array_slice($conditionWords, $andIfAt + 2);

            $first = $this->wrapperParser->parse(array_slice($words, 0, $andIfAt));
            $condition = $conditionWords === [] ? null : $this->conditionParser->parse($conditionWords);
            $thenEffect = $tail === [] ? null : $this->parseWithPossiblePronounSubject($tail);

            if (($first['kind'] ?? null) !== 'unresolved' && ($first['_unparsedContext'] ?? []) === []
                && $condition !== null && ($condition['kind'] ?? null) !== 'unresolved'
                && $thenEffect !== null && ($thenEffect['kind'] ?? null) !== 'unresolved'
            ) {
                return ['kind' => 'sequence', 'steps' => [
                    $first,
                    ['kind' => 'conditional', 'condition' => $condition, 'then' => $thenEffect, 'else' => null],
                ]];
            }
        }

        // "Recycle that spell AFTER YOU PLAY IT." (Fizz, Trickster sfd-140-221) - the effect
        // does not happen now, it happens once a specific later event occurs, which is a
        // Delayed Ability exactly like the "the next time it dies this turn" clause above and
        // is modelled with the same node. The trailing position is the only difference.
        //
        // `boundTo` (schema 2.101) rather than a filter, for the reason that field exists: the
        // watched object is the SAME spell an earlier step named, not a category of future
        // ones, and a filter would also fire on an unrelated spell being played. Scope is null
        // rather than 'this_turn' - the card sets no window, and inventing one would be a
        // claim it does not make.
        $words = array_values(array_filter(
            $sentence,
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        $afterIndex = array_search('after', $canon, true);
        if ($afterIndex !== false && $afterIndex > 0
            && array_slice($canon, $afterIndex + 1) === ['you', 'play', 'it']
        ) {
            $applied = $this->wrapperParser->parse(array_slice($words, 0, $afterIndex));
            if (($applied['kind'] ?? null) !== 'unresolved' && ($applied['_unparsedContext'] ?? []) === []) {
                return [
                    'kind' => 'delayed',
                    'filter' => null,
                    'boundTo' => ['role' => 'target_binding', 'targetBindingId' => null],
                    'scope' => null,
                    'quantifier' => 'first',
                    'eventId' => 'card_played',
                    // 391.2 — « *Recycle that spell after you play it* » n'écrit ni « instead » ni
                    // « would » : le recyclage s'ajoute au fait, il ne le remplace pas.
                    'replacesEvent' => false,
                    'appliedEffect' => $applied,
                ];
            }
        }

        $objectRestriction = $this->tryParseObjectCantMove($sentence) ?? $this->tryParseWindowedPlayPermission($sentence);
        if ($objectRestriction !== null) {
            return $objectRestriction;
        }

        $subjectMatch = $this->subjectParser->parse($sentence);
        if ($subjectMatch === null) {
            return $this->wrapperParser->parse($sentence);
        }

        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $rest = array_slice($words, $subjectMatch['consumed']);

        // "They can't move it this turn." (Ashe, Frost Archer unl-150-219/
        // unl-150a-219) - a restriction on MOVING a specific OBJECT ("it",
        // the just-played unit the trigger bound), not on the SUBJECT
        // ("They") doing something of its own. Unlike the phrase-table
        // permissions below (all keyed on the subject's own capability), the
        // restricted action's OBJECT is what the permission attaches to - the
        // same convention as "Units can't move to base" (target = the thing
        // that can't move), permissionId 'move' (schema 2.113). "They" (the
        // mover) is redundant: only a unit's controller can move it. "it"
        // stays a dangling target_binding, exactly like the "[Stun] it" step
        // just before it in this same sequence (the trigger-subject->binding
        // fill for a sequence effect is the separate, still-open gap
        // documented in the handoff, not introduced here).
        $restCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $rest);

        // "you don't kill a unit this way." (Safety Inspector, unl-164-219) -
        // an EXEMPTION of the stripped subject ("you" = controller) from the
        // sibling distributed action "each player must kill one of their
        // units." ("this way" refers back to it). Gated on paid_additional_cost
        // by the enclosing ConditionalEffectNode the caller already built.
        // "don't <action> ... this way" = the subject skips that distributed
        // action; the action id is read from the verb token right after
        // "don't" (rule 204/385 - a targeted exemption, not a permission
        // restriction, so it is not routed through PermissionModifierParser).
        if (($restCanon[0] ?? null) === "don't"
            && ($rest[1] ?? null)?->type === LexicalTokenType::Action
            && ($restCanon[count($restCanon) - 2] ?? null) === 'this'
            && ($restCanon[count($restCanon) - 1] ?? null) === 'way'
        ) {
            return [
                'kind' => 'action_exemption',
                'player' => $subjectMatch['reference'],
                'actionEffectId' => $restCanon[1],
            ];
        }

        if (in_array($restCanon[0] ?? null, ["can't", 'cannot'], true) && ($restCanon[1] ?? null) === 'move'
            && in_array($restCanon[2] ?? null, ['it', 'them', 'that'], true)
        ) {
            $duration = (($rest[3] ?? null)?->type === LexicalTokenType::Duration && ($rest[3]->canonical ?? null) === 'this turn')
                ? ['kind' => 'this_turn', 'condition' => null]
                : ['kind' => 'permanent', 'condition' => null];

            return [
                'kind' => 'modifier', 'layer' => 'ability', 'operation' => 'restrict_permission',
                'target' => TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => null]),
                'attribute' => null, 'amount' => null, 'grantedKeywordId' => null, 'permissionId' => 'move',
                'duration' => $duration,
            ];
        }

        // "They can't move it this turn" - the permission family with a
        // pronoun subject instead of an object-filter subject. Reuses
        // PermissionModifierParser with the subject wrapped as a
        // TargetNode carrying the resolved reference (same trick
        // TargetPhraseParser's own pronoun handling already uses).
        // <a id="ils-doivent"></a>
        // "Choose an opponent. They MUST move a unit they control to my battlefield." (Angler Wyrm rad-113-167,
        // task-231, schema 2.193) - the modal in front of a chosen player's instruction adds nothing the instruction
        // does not already say: an instruction is followed (359.3), "must" or not, which is why Call to Battle's
        // "They move a unit they control to the same battlefield" and this card write the same node. Stripped only
        // after the bare pronoun subject and before an Action verb; "each player must <verb> one of their …" keeps
        // its own branch (`tryParsePlayersMustActOnOneOfTheirs`), whose subject is not a pronoun.
        if (($subjectMatch['reference']['role'] ?? null) === 'target_binding' && ($restCanon[0] ?? null) === 'must'
            && ($rest[1] ?? null)?->type === LexicalTokenType::Action
        ) {
            $rest = array_slice($rest, 1);
            $restCanon = array_slice($restCanon, 1);
        }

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
            $effect = $this->pointOwnZoneAtSubject($effect, $subjectMatch['reference']);
        } elseif (($effect['kind'] ?? null) === 'sequence') {
            // "they discard that card and draw 1." (Insightful Investigator,
            // unl-135-219) - "and" joins TWO actions sharing the SAME
            // stripped pronoun subject (ActionEffectParser's own "and"/"then"
            // continuation, e.g. "Draw 1 and channel 1 rune exhausted."),
            // unlike the bare single-'action' case above. Every corpus
            // pronoun-led sentence resolving to a 'sequence' this way is
            // exactly this shape (a SHARED subject across the whole
            // sentence, not per-clause) - propagates to each 'action' step
            // rather than only the first, the same source every prior
            // corpus card's ellipsis already implies.
            $effect['steps'] = array_map(
                function (array $step) use ($subjectMatch): array {
                    if (($step['kind'] ?? null) === 'action') {
                        $step['source'] = $subjectMatch['reference'];
                        $step = $this->pointOwnZoneAtSubject($step, $subjectMatch['reference']);
                    }

                    return $step;
                },
                $effect['steps'],
            );
        } elseif (($effect['kind'] ?? null) === 'modifier') {
            // "It becomes a copy of X" - the stripped pronoun subject ("It")
            // IS the thing being modified. Reaching this branch already means
            // a pronoun subject WAS stripped to get here, so overwriting
            // target.reference unconditionally (rather than checking for a
            // marker) is always correct in this call context.
            $effect['target']['reference'] = $subjectMatch['reference'];
        } elseif (($effect['kind'] ?? null) === 'optional' && (($effect['effect']['kind'] ?? null) === 'action')) {
            // "Its controller MAY PLAY this spell again for [Rainbow]."
            // (Dancing Grenade, unl-020-219) - the SAME pronoun-subject-as-
            // actor idea as the bare 'action' case above, just reached
            // through the 'optional' wrapper "may X" already produces
            // (tryParsePlayForCost's cost_gated result gets unwrapped one
            // level further by the 'you may'/'may' stripping inside
            // EffectWrapperParser::parse() itself before reaching here -
            // this branch only fires for a PLAIN optional action, not a
            // cost-gated one, see the sibling branch just below for that).
            $effect['effect']['source'] = $subjectMatch['reference'];
        } elseif (($effect['kind'] ?? null) === 'cost_gated' && (($effect['then']['kind'] ?? null) === 'action')) {
            $effect['then']['source'] = $subjectMatch['reference'];
        } elseif (($effect['kind'] ?? null) === 'name_tag') {
            // "Choose an opponent. THEY guess a card type." (Scrutinizing Scope rad-064-167, task-228) - rule 760: the
            // player who names or guesses is the stripped subject, the same actor reference an action carries.
            $effect['source'] = $subjectMatch['reference'];
        }

        return $effect;
    }

    /**
     * @param list<LexicalToken> $sentence
     * @return list<LexicalToken>
     */
    private function stripLeadingThen(array $sentence): array
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($words !== [] && mb_strtolower($words[0]->canonical ?? $words[0]->raw) === 'then') {
            $rest = array_slice($sentence, array_search($words[0], $sentence, true) + 1);
            // "Then, if I am at a battlefield, buff..." (Peak Guardian) - the
            // comma right after "Then" is pure punctuation, never a
            // meaningful clause boundary, but was left in place before this
            // fix - callers relying on the FIRST comma to separate an
            // embedded "if condition, effect" (splitAtFirstComma) would
            // wrongly split on THIS one instead, producing an empty
            // condition and leaving "if..." stuck at the front of the
            // "then" effect. Every corpus "Then <verb>..." (no comma at all)
            // stays unaffected, since this only fires when one is present.
            if ($rest !== [] && $rest[0]->type === LexicalTokenType::Punctuation && $rest[0]->raw === ',') {
                $rest = array_slice($rest, 1);
            }

            return $rest;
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
     * "This turn, increase its Might to..." (Convergent Mutation) - unlike
     * a TRAILING "...this turn" (already handled where it matters, e.g.
     * PermissionModifierParser's $turnDuration check), a LEADING "This
     * turn," marks the duration of the sentence's own effect, not a mere
     * timing footnote - dropped by the caller only for kinds where that
     * loss would be wrong (see stripLeadingThisTurn's caller).
     *
     * @param list<LexicalToken> $sentence
     */
    private function hasLeadingThisTurn(array $sentence): bool
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));

        return $words !== [] && $words[0]->type === LexicalTokenType::Duration && $words[0]->canonical === 'this turn';
    }

    /**
     * @param list<LexicalToken> $sentence
     * @return list<LexicalToken>
     */
    private function stripLeadingThisTurn(array $sentence): array
    {
        if (!$this->hasLeadingThisTurn($sentence)) {
            return $sentence;
        }
        foreach ($sentence as $i => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                return array_slice($sentence, $i + 1);
            }
        }

        return $sentence;
    }

    /**
     * "They/We deal damage equal to {their,our} Mights to each other." - the
     * SAME exact tail phrase across all 6 corpus cards with this shape
     * (Challenge, Clash of Giants, Carnivorous Snapvine, Dragon's Rage,
     * Gentlemen's Duel, Marching Orders). "Each other" inherently needs TWO
     * distinguishable participants trading damage simultaneously, each
     * using its OWN Might as the amount - a genuinely different shape from
     * an ordinary single-target ActionEffectNode, so matched narrowly on
     * this literal wording rather than generalized. Reuses EXISTING schema
     * shapes only (no new node kind): a 'sequence' of two ActionEffectNodes
     * (deal_damage), each sourced from one participant and targeting the
     * other, amount = ValueNode(stat_ref, stat=might, of=that same source).
     *
     * @param list<LexicalToken> $sentence
     * @param list<array> $steps steps already built for this ability,
     *     searched (and possibly amended with a fresh bindingId - see
     *     resolveMutualParticipants) to find the two participants
     */
    private function tryParseMutualDamage(array $sentence, array &$steps): ?array
    {
        $canon = $this->canonicalWords($sentence);
        if (!in_array($canon[0] ?? null, ['they', 'we'], true)) {
            return null;
        }
        $possessive = $canon[0] === 'we' ? 'our' : 'their';
        $tail = ['deal', 'damage', 'equal', 'to', $possessive, 'might', 'to', 'each', 'other'];
        if (array_slice($canon, 1, count($tail)) !== $tail) {
            return null;
        }

        $participants = $this->resolveMutualParticipants($canon[0], $steps);
        if ($participants === null) {
            // Matched the "each other" tail but couldn't tell the two
            // participants apart ("Choose two units." - Clash of Giants -
            // a single quantity=2 binding, not two named ones). Returning
            // an explicit UnresolvedEffectNode here, rather than null,
            // matters: null would fall through to
            // parseWithPossiblePronounSubject's generic pronoun handling,
            // which WOULD "succeed" - EffectSubjectParser resolves "They"
            // fine on its own, and ActionEffectParser's possessive-stat
            // check ('their' -> role=self) would silently produce "equal to
            // MY OWN Might" on a SPELL with no Might stat of its own - a
            // schema-valid but semantically nonsensical result, worse than
            // an honest gap.
            return [
                'kind' => 'unresolved',
                'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $sentence)),
                'reason' => 'mutual "each other" damage exchange needs two individually-addressable participants; this binding has no way to distinguish them (e.g. "Choose two units" - a single quantity=2 binding, not two named ones)',
            ];
        }
        [$a, $b] = $participants;

        $makeDeal = static fn (array $source, array $targetReference): array => [
            'kind' => 'action',
            'effectId' => 'deal_damage',
            'amount' => [
                'kind' => 'stat_ref',
                'stat' => 'might',
                'of' => TargetNodeFactory::forReference($source),
                'aggregation' => null,
            ],
            'target' => TargetNodeFactory::forReference($targetReference),
            'source' => $source,
            'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
            'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
            '_unparsedContext' => [],
        ];

        return ['kind' => 'sequence', 'steps' => [$makeDeal($a, $b), $makeDeal($b, $a)]];
    }

    /**
     * Finds the two participants a mutual-damage sentence needs, from
     * whatever bindings the sentences BEFORE it already established.
     * Deliberately conservative: returns null (leaving the sentence
     * unresolved rather than guessing) for the one corpus shape this can't
     * safely tell apart - "Choose two units." (Clash of Giants) creates a
     * SINGLE binding with quantity=2, not two individually addressable
     * ones; this schema has no "first/second member of a pair" reference
     * role to split it with, and inventing one for a single card is not
     * attempted here.
     *
     * @param list<array> $steps
     * @return array{0: array, 1: array}|null two ReferenceNode-shaped arrays
     */
    private function resolveMutualParticipants(string $subjectWord, array &$steps): ?array
    {
        if ($subjectWord === 'we') {
            // "When you play me, choose an enemy unit... We deal damage..."
            // (Carnivorous Snapvine) - "We" = me (the permanent whose
            // ability this is) and the one just-chosen unit.
            for ($j = count($steps) - 1; $j >= 0; $j--) {
                if (($steps[$j]['kind'] ?? null) === 'choose') {
                    $chosenId = $steps[$j]['target']['bindingId'];

                    return [['role' => 'self'], ['role' => 'target_binding', 'targetBindingId' => $chosenId]];
                }
            }

            return null;
        }

        // "Choose a friendly unit and an enemy unit. If you paid the
        // additional cost, give the friendly unit +2 [Might] this turn. They
        // deal damage equal to their Mights to each other." (Rampage,
        // ven-083-166) - the two Choose steps are no longer the LAST thing
        // before the mutual sentence; a conditional sits between them. When
        // the sequence contains exactly two Choose steps in total there is
        // still no ambiguity about who "each other" means, so intervening
        // steps are skipped rather than treated as a dead end.
        $chooseIndexes = [];
        foreach ($steps as $index => $step) {
            if (($step['kind'] ?? null) === 'choose' && ($step['target']['bindingId'] ?? null) !== null) {
                $chooseIndexes[] = $index;
            }
        }
        if (count($chooseIndexes) === 2 && $chooseIndexes[1] !== count($steps) - 1) {
            return [
                ['role' => 'target_binding', 'targetBindingId' => $steps[$chooseIndexes[0]]['target']['bindingId']],
                ['role' => 'target_binding', 'targetBindingId' => $steps[$chooseIndexes[1]]['target']['bindingId']],
            ];
        }

        $lastIndex = count($steps) - 1;

        // Case -1: "Give an enemy unit -2 [M] this turn AND a friendly unit +2 [M] this turn. They deal damage
        // equal to their Mights to each other." (Realm of Death rad-144-167, task-213) - the two participants are
        // the two objects the previous sentence's two instructions designate (355.5, two choices), written as one
        // sequence of two steps whose described targets nothing had to name before. Each is given a FIXED literal
        // id (docs/CARDAST.md#discipline-schema), never a counter draw.
        $pair = $lastIndex >= 0 && ($steps[$lastIndex]['kind'] ?? null) === 'sequence'
            ? array_values($steps[$lastIndex]['steps'] ?? [])
            : [];
        if (count($pair) === 2 && $this->designatesADescribedObject($pair[0]) && $this->designatesADescribedObject($pair[1])) {
            $steps[$lastIndex]['steps'] = $pair;
            $steps[$lastIndex]['steps'][0]['target']['bindingId'] = self::MUTUAL_PARTICIPANTS[0];
            $steps[$lastIndex]['steps'][1]['target']['bindingId'] = self::MUTUAL_PARTICIPANTS[1];

            return [
                ['role' => 'target_binding', 'targetBindingId' => self::MUTUAL_PARTICIPANTS[0]],
                ['role' => 'target_binding', 'targetBindingId' => self::MUTUAL_PARTICIPANTS[1]],
            ];
        }

        if ($lastIndex < 0 || ($steps[$lastIndex]['kind'] ?? null) !== 'choose') {
            return null;
        }
        $lastId = $steps[$lastIndex]['target']['bindingId'];

        // Case 0: "Choose two units. They deal damage equal to their
        // Mights to each other." (Clash of Giants, unl-110-219, the only
        // corpus card with this shape - previously the one documented
        // exception this method's own docblock carved out) - "Choose N
        // <plural type>" (N=2 evidenced) produces ONE 'choose' step with
        // quantity=2, not two individually-addressable bindings the way
        // "Choose A and B" already does below. Retroactively SPLITS that
        // single step into two consecutive 'choose' steps (same filter,
        // second EXCLUDING the first via the same 'another'-style
        // exclusion TargetPhraseParser already builds for "Choose A and
        // ANOTHER B"), replacing $steps entirely - simultaneous distinct
        // selection of 2 objects is not rules-distinguishable from
        // choosing them one after another (rule 355's Targeting process
        // names no ordering requirement either way), so this is a
        // representation change only, not a different game meaning.
        // Scoped to exactly quantity=2 and $lastIndex===0 (nothing else
        // queued before it) - the only evidenced shape.
        if ($lastIndex === 0) {
            $onlyTarget = $steps[0]['target'] ?? null;
            if (is_array($onlyTarget) && ($onlyTarget['determiner'] ?? null) === 'exactly'
                && ($onlyTarget['quantity']['kind'] ?? null) === 'constant'
                && ($onlyTarget['quantity']['amount'] ?? null) === 2
            ) {
                $firstId = 'binding_' . $this->nextBindingId++;
                $secondId = 'binding_' . $this->nextBindingId++;
                $firstTarget = $onlyTarget;
                $firstTarget['bindingId'] = $firstId;
                $firstTarget['determiner'] = 'a';
                $firstTarget['quantity'] = null;
                $secondTarget = $onlyTarget;
                $secondTarget['bindingId'] = $secondId;
                $secondTarget['determiner'] = 'a';
                $secondTarget['quantity'] = null;
                $secondTarget['filter']['excludes'] = ['role' => 'target_binding', 'targetBindingId' => $firstId];

                $steps = [
                    ['kind' => 'choose', 'target' => $firstTarget],
                    ['kind' => 'choose', 'target' => $secondTarget],
                ];

                return [
                    ['role' => 'target_binding', 'targetBindingId' => $firstId],
                    ['role' => 'target_binding', 'targetBindingId' => $secondId],
                ];
            }
        }

        // Case 1: "Choose A and B. They deal damage..." (Challenge, Marching
        // Orders) - the "and" split above already produced TWO consecutive
        // 'choose' steps with their own distinct bindingIds.
        if ($lastIndex - 1 >= 0 && ($steps[$lastIndex - 1]['kind'] ?? null) === 'choose') {
            $firstId = $steps[$lastIndex - 1]['target']['bindingId'];

            return [
                ['role' => 'target_binding', 'targetBindingId' => $firstId],
                ['role' => 'target_binding', 'targetBindingId' => $lastId],
            ];
        }

        // Case 2: "<action targeting one unit>. Then choose another...
        // They deal damage..." (Dragon's Rage: "Move an enemy unit."/
        // Gentlemen's Duel: "Give a friendly unit +3 Might this turn.") -
        // the PRECEDING step's own target is the first participant, never
        // given an explicit bindingId (nothing needed to name it before
        // now) - assigned one here, retroactively, so both participants
        // are addressable the same way. $steps is held by reference
        // specifically so this correction is visible to the final
        // assembled ability, not just to this method's return value.
        if ($lastIndex - 1 >= 0) {
            $prior = &$steps[$lastIndex - 1];
            $priorTarget = $prior['target'] ?? $prior['effect']['target'] ?? null;
            // Schema 2.163 — Dragon's Rage's Move already has its id: the "at its destination"
            // Choose drew it (priceChooseObjectResidue()), so it is reused, never drawn twice.
            if (is_array($priorTarget) && is_string($priorTarget['bindingId'] ?? null)
                && ($lastTarget = $steps[$lastIndex]['target'] ?? null) !== null
                && ($lastTarget['atDestinationOf']['targetBindingId'] ?? null) === $priorTarget['bindingId']
            ) {
                return [
                    ['role' => 'target_binding', 'targetBindingId' => $priorTarget['bindingId']],
                    ['role' => 'target_binding', 'targetBindingId' => $lastId],
                ];
            }
            if (is_array($priorTarget) && ($priorTarget['bindingId'] ?? null) === null) {
                $freshId = 'binding_' . $this->nextBindingId++;
                if (isset($prior['target'])) {
                    $prior['target']['bindingId'] = $freshId;
                } else {
                    $prior['effect']['target']['bindingId'] = $freshId;
                }

                return [
                    ['role' => 'target_binding', 'targetBindingId' => $freshId],
                    ['role' => 'target_binding', 'targetBindingId' => $lastId],
                ];
            }
        }

        return null;
    }

    /**
     * "Choose a unit you control and another unit you control at a
     * different location. If at least one of them has [Temporary], move
     * each to the other's location. Draw 1." (Smoke and Mirrors,
     * unl-083-219, the only corpus card with this shape) - an EXISTENCE
     * check across the SMALL, FIXED pair of objects a preceding "Choose A
     * and B" already bound (resolveMutualParticipants(), the same helper
     * tryParseMutualDamage() uses), not a population-wide
     * ExistenceConditionNode scan - represented as LogicalConditionNode(or)
     * over two MatchesFilterConditionNode checks, one per participant,
     * since only ever 2 bindings are in play at once in this corpus (no
     * new ConditionNode kind needed for "exists among N specific bound
     * references"). The "then" effect ("move each to the other's
     * location") is the SAME reciprocal-exchange shape tryParseMutualDamage()
     * already builds for deal_damage, just for 'move' instead - two Move
     * actions, each one participant's destination naming the OTHER
     * participant's current location.
     *
     * @param list<LexicalToken> $sentence
     * @param list<array> $steps NOT mutated here (unlike
     *     resolveMutualParticipants's own $prior-target retrofit case) -
     *     this corpus example's two participants are always already
     *     individually bound by the preceding "Choose A and B" split, so
     *     the retrofit branch never triggers; passed by reference only
     *     because resolveMutualParticipants's own signature requires it.
     */
    private function tryParseAtLeastOneHasKeywordMutualMove(array $sentence, array &$steps): ?array
    {
        $canon = $this->canonicalWords($sentence);
        if (array_slice($canon, 0, 6) !== ['if', 'at least', 'one', 'of', 'them', 'have']) {
            return null;
        }

        [$conditionTokens, $thenTokens] = $this->splitAtFirstComma($sentence);
        $conditionWords = array_values(array_filter($conditionTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        // Index 6 (after "if"/"at least"/"one"/"of"/"them"/"have") is the
        // single remaining word: the keyword name, unbracketed by the
        // segmenter same as everywhere else ("Temporary", not
        // "[Temporary]"). Requires nothing else follows it, so a
        // differently-shaped "at least one of them has..." sentence not
        // evidenced in the corpus falls through to the generic embedded-if
        // path instead of a silently-partial match.
        if (!isset($conditionWords[6]) || isset($conditionWords[7]) || $this->keywordLookup === null) {
            return null;
        }
        $keywordId = mb_strtolower($conditionWords[6]->canonical ?? $conditionWords[6]->raw);
        if (!$this->keywordLookup->isKnownKeywordId($keywordId)) {
            return null;
        }

        $thenCanon = $this->canonicalWords($thenTokens);
        if ($thenCanon !== ['move', 'each', 'to', 'the', "other's", 'location']) {
            return null;
        }

        $participants = $this->resolveMutualParticipants('them', $steps);
        if ($participants === null) {
            return null;
        }
        [$a, $b] = $participants;

        $keywordFilter = ['cardTypeIds' => [], 'tags' => [], 'lacksTags' => [], 'controller' => null, 'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [$keywordId], 'excludes' => null, 'statComparisons' => []];
        $condition = ['kind' => 'logical', 'op' => 'or', 'conditions' => [
            ['kind' => 'matches_filter', 'of' => $a, 'filter' => $keywordFilter],
            ['kind' => 'matches_filter', 'of' => $b, 'filter' => $keywordFilter],
        ]];

        $makeMove = static fn (array $moverReference, array $destinationReference): array => [
            'kind' => 'action', 'effectId' => 'move', 'amount' => null,
            'target' => TargetNodeFactory::forReference($moverReference),
            'source' => null, 'fromZone' => null,
            'toZone' => [
                'zoneId' => 'battlefield', 'owner' => null,
                'location' => TargetNodeFactory::forReference($destinationReference),
            ],
            'resource' => null, 'domain' => null, 'attribute' => null, 'attributeB' => null,
            'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
            '_unparsedContext' => [],
        ];

        return [
            'kind' => 'conditional',
            'condition' => $condition,
            'then' => ['kind' => 'sequence', 'steps' => [$makeMove($a, $b), $makeMove($b, $a)]],
            'else' => null,
        ];
    }

    /**
     * "Move an enemy unit from a battlefield to its base. Then, if there's
     * an enemy unit alone at that battlefield, draw 1." (Isolate,
     * unl-124-219, the only corpus card with this shape) - "that
     * battlefield" refers to the ORIGIN of the preceding Move step (before
     * the move), not any of the existing fixed reference roles
     * (self/target_binding all name OBJECTS, never "the zone a bound
     * object used to occupy"). Rather than a new ReferenceNode role,
     * retroactively gives the move step's own ActionEffectNode.fromZone a
     * 'location' TargetNode with a fresh bindingId (that field already
     * exists on ZoneRefNode, just never populated for a bare "from a
     * battlefield" trailer before - matchZoneTrailer() only names the
     * ZONE, never a specific location within it) and has the condition
     * reference THAT binding - two ordinary bindings talking to each
     * other, no schema change. "an enemy unit is alone" reduces to
     * "EXACTLY ONE enemy unit [at that location]" (rule 741.1: alone means
     * no OTHER unit sharing that controller is at the same location - for
     * an EXISTENTIALLY quantified unit rather than a specific known one,
     * this is equivalent to a straight count of 1), reusing
     * ExistenceConditionNode's own 'exactly' determiner rather than a
     * dedicated "alone" predicate.
     *
     * @param list<list<LexicalToken>> $sentences
     * @param list<array> $steps mutated in place (the move step's fromZone)
     * @return int number of sentences consumed (0 = no match)
     */
    private function tryParseMoveThenAloneAtOrigin(array $sentences, int $i, array &$steps): int
    {
        if (count($steps) !== 1
            || ($steps[0]['kind'] ?? null) !== 'action' || ($steps[0]['effectId'] ?? null) !== 'move'
            || ($steps[0]['fromZone']['zoneId'] ?? null) !== 'battlefield'
            || ($steps[0]['fromZone']['location'] ?? null) !== null
        ) {
            return 0;
        }

        $sentence = $this->stripLeadingThen($sentences[$i]);
        [$conditionTokens, $thenTokens] = $this->splitAtFirstComma($sentence);
        $conditionWords = array_values(array_filter($conditionTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $conditionCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $conditionWords);
        if ($conditionCanon !== ['if', "there's", 'a', 'opponent', 'unit', 'alone', 'at', 'that', 'battlefield zone']) {
            return 0;
        }

        $locationBindingId = 'binding_' . $this->nextBindingId++;
        $steps[0]['fromZone']['location'] = [
            'bindingId' => $locationBindingId, 'determiner' => 'a', 'quantity' => null,
            'filter' => ['cardTypeIds' => ['battlefield'], 'tags' => [], 'lacksTags' => [], 'controller' => null, 'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => []],
            'zone' => null, 'reference' => null,
        ];

        $condition = [
            'kind' => 'existence', 'negated' => false,
            'target' => [
                'bindingId' => null, 'determiner' => 'exactly', 'quantity' => ['kind' => 'constant', 'amount' => 1],
                'filter' => ['cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [], 'controller' => 'enemy', 'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => []],
                'zone' => [
                    'zoneId' => 'battlefield', 'owner' => null,
                    'location' => TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => $locationBindingId]),
                ],
                'reference' => null,
            ],
        ];

        $steps[] = ['kind' => 'conditional', 'condition' => $condition, 'then' => $this->parseWithPossiblePronounSubject($thenTokens), 'else' => null];

        return 1;
    }

    /**
     * "Choose a battlefield. An opponent reveals their hand. You may choose
     * a unit from it. They play that unit to that battlefield, ignoring any
     * and all costs. When they do, [Stun] it." (Bone Skewer, unl-139-219,
     * the only corpus card with this shape) - a fully custom skeleton
     * matcher (same discipline as tryParseChooseThenSwapMove for
     * Tideturner), covering the FOUR sentences after the already-handled
     * "Choose a battlefield." No new schema at all:
     *
     *   - "An opponent" uses ReferenceNode.role='chosen_opponent' - already
     *     in the schema's closed role enum but never actually constructed
     *     anywhere in this pipeline before now (found the same way
     *     CreateTokenEffectNode/TokenSpecNode were: designed, never wired).
     *     A FIXED role like 'self'/'controller', not a per-ability binding,
     *     so every later "they"/"their" in this same ability reuses it
     *     directly rather than needing any dangling-reference machinery.
     *   - "it" (their hand) is therefore never a cross-reference at all -
     *     each mention is built directly as zone={zoneId:'hand',
     *     owner:{role:'chosen_opponent'}}, the exact same shape Scuttle
     *     Crab's "They reveal their hand" already uses just with a fixed
     *     role instead of a dangling target_binding.
     *   - "When they do, [Stun] it." is a Triggered Ability GENERATED by
     *     this one (rule 391.5, a Delayed Linked Ability): its condition is
     *     the play this effect causes, and it references the object that
     *     play affects (391.5.a) - so it is written as a DelayedAbilityEffectNode
     *     whose inner TriggeredAbilityNode watches `card_played` by "they"
     *     and is `linkedTo` the chosen unit's binding, the shape Forgotten
     *     Relic's "When you burn a unit this way" already takes (task-208,
     *     no schema change: `linkedTo` is schema 2.116's 391.5 field). It
     *     used to be a plain third step, which made the Stun part of the
     *     spell's own resolution instead of a Chain Item of its own. The
     *     whole tail (choose/play/trigger) stays wrapped in ONE
     *     OptionalEffectNode: "You may choose" gates all three.
     *
     * @param list<list<LexicalToken>> $sentences
     * @param list<array> $steps appended to directly
     * @return int number of sentences consumed (0 = no match)
     */
    private function tryParseOpponentRevealsHandThenPlayStun(array $sentences, int $i, array &$steps): int
    {
        if ($i + 3 >= count($sentences) || count($steps) !== 1 || ($steps[0]['kind'] ?? null) !== 'choose') {
            return 0;
        }
        $battlefieldBindingId = $steps[0]['target']['bindingId'] ?? null;
        if ($battlefieldBindingId === null) {
            return 0;
        }

        $s2 = $this->canonicalWords($this->stripLeadingThen($sentences[$i]));
        $s3 = $this->canonicalWords($this->stripLeadingThen($sentences[$i + 1]));
        $s4 = $this->canonicalWords($this->stripLeadingThen($sentences[$i + 2]));
        $s5 = $this->canonicalWords($this->stripLeadingThen($sentences[$i + 3]));
        if ($s2 !== ['a', 'opponent', 'reveal', 'their', 'hand']
            || $s3 !== ['you', 'may', 'chosen', 'a', 'unit', 'from', 'it']
            || $s4 !== ['they', 'play', 'that', 'unit', 'to', 'that', 'battlefield zone', 'ignoring', 'any', 'and', 'all', 'costs']
            || $s5 !== ['when', 'they', 'do', 'stun', 'it']
        ) {
            return 0;
        }

        $opponentRef = ['role' => 'chosen_opponent'];
        $chosenUnitBindingId = 'binding_' . $this->nextBindingId++;
        $emptyFilter = ['cardTypeIds' => [], 'tags' => [], 'lacksTags' => [], 'controller' => null, 'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => [], 'hasNamedTag' => null];
        $bareAction = static fn (string $effectId, ?array $target, ?array $source): array => [
            'kind' => 'action', 'effectId' => $effectId, 'amount' => null, 'target' => $target, 'source' => $source,
            'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
            'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
            '_unparsedContext' => [],
        ];
        $boundTarget = static fn (string $bindingId): array => TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => $bindingId]);

        $revealAction = $bareAction('reveal', null, $opponentRef);
        $revealAction['fromZone'] = ['zoneId' => 'hand', 'owner' => $opponentRef];

        $chooseUnit = ['kind' => 'choose', 'target' => [
            'bindingId' => $chosenUnitBindingId, 'determiner' => 'a', 'quantity' => null,
            'filter' => [...$emptyFilter, 'cardTypeIds' => ['unit']],
            'zone' => ['zoneId' => 'hand', 'owner' => $opponentRef],
            'reference' => null,
        ]];

        $playAction = $bareAction('play', $boundTarget($chosenUnitBindingId), $opponentRef);
        $playAction['toZone'] = [
            'zoneId' => 'battlefield', 'owner' => null,
            'location' => $boundTarget($battlefieldBindingId),
        ];
        $playAction['ignoresCost'] = 'all';

        $stunAction = $bareAction('stun', $boundTarget($chosenUnitBindingId), null);
        // Rule 391.5 (task-208) - "When they do": the play by "they" of THAT unit, linked to its binding.
        $whenTheyDo = ['kind' => 'delayed_ability', 'ability' => [
            'kind' => 'triggered',
            'permissiveKeywordIds' => [],
            'trigger' => ['events' => ['card_played'], 'logic' => null, 'reference' => $opponentRef,
                'subject' => TriggerSubject::any(), 'filters' => []],
            'condition' => null,
            'effect' => $stunAction,
            'linkedTo' => ['role' => 'target_binding', 'targetBindingId' => $chosenUnitBindingId],
        ]];

        $steps[] = $revealAction;
        $steps[] = ['kind' => 'optional', 'effect' => ['kind' => 'sequence', 'steps' => [$chooseUnit, $playAction, $whenTheyDo]]];

        return 4;
    }

    /**
     * "Choose an enemy unit at a battlefield with 3 Might or less. If you
     * paid the additional cost, choose any enemy unit at a battlefield
     * instead. Take control of it, exhaust it, and recall it."
     * (Conscription, unl-140-219, the only corpus card with this shape) -
     * rules-wise this is ONE choice whose constraint conditionally relaxes,
     * not two independent choices, so the re-choice REUSES the original
     * "choose" step's own bindingId (steps[0]) rather than minting a new
     * one - "it" in the final sentence must resolve to whichever choice
     * actually took effect, regardless of which branch fired. Widened
     * filter = the SAME filter minus statComparisons (the only thing "any"
     * drops relative to "with 3 Might or less"). The condition itself
     * delegates to InEffectConditionParser exactly like the generic
     * embedded-if path would - only the "then" clause needs special
     * handling here, since a bare "choose ... instead" leaf has no
     * existing antecedent-aware construction path (EffectWrapperParser's
     * own 'chosen' leaf branch mints an unrelated FIXED bindingId, built
     * for a different card with no prior choice to reuse).
     *
     * @param list<list<LexicalToken>> $sentences
     * @param list<array> $steps mutated in place (none currently, appended to)
     * @return int number of sentences consumed (0 = no match)
     */
    private function tryParseConditionalWiderChoiceInstead(array $sentences, int $i, array &$steps): int
    {
        if (count($steps) !== 1 || ($steps[0]['kind'] ?? null) !== 'choose') {
            return 0;
        }
        $bindingId = $steps[0]['target']['bindingId'] ?? null;
        $originalFilter = $steps[0]['target']['filter'] ?? null;
        if ($bindingId === null || !is_array($originalFilter) || ($originalFilter['statComparisons'] ?? []) === []) {
            return 0;
        }

        $sentence = $this->stripLeadingThen($sentences[$i]);
        if (!$this->isEmbeddedIf($sentence)) {
            return 0;
        }
        [$conditionTokens, $thenTokens] = $this->splitAtFirstComma($sentence);
        $thenCanon = $this->canonicalWords($thenTokens);
        if ($thenCanon !== ['chosen', 'any', 'opponent', 'unit', 'at', 'a', 'battlefield zone', 'instead']) {
            return 0;
        }

        $condition = $this->conditionParser->parse(array_slice($conditionTokens, 1));
        if (($condition['kind'] ?? null) === 'unresolved') {
            return 0;
        }

        $widerFilter = $originalFilter;
        $widerFilter['statComparisons'] = [];
        $rechoose = ['kind' => 'choose', 'target' => [
            'bindingId' => $bindingId, 'determiner' => 'a', 'quantity' => null,
            'filter' => $widerFilter, 'zone' => null, 'reference' => null,
        ]];

        $steps[] = ['kind' => 'conditional', 'condition' => $condition, 'then' => $rechoose, 'else' => null];

        return 1;
    }

    /**
     * "The next time it dies this turn, you may pay X to recall it exhausted
     * instead." (Unlicensed Armory, Noxian Guillotine - the LATTER is the
     * CoreRules' own canonical example of a Delayed Triggered Ability, rule
     * 392) - "it" refers to an ALREADY-CHOSEN object (via a preceding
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
     * "Starting with the next player, each other player chooses a unit you
     * don't control that hasn't been chosen for this spell. Kill those
     * units." (King's Edict, the only corpus card with this shape) - the
     * leading turn-order marker is stripped first (same documented
     * simplification stripStartingWithNextPlayer already applies for
     * Promising Future/Whirlwind's sibling shape - WHO acts is preserved,
     * only the ORDER they act in is lost). What remains is a per-player
     * Choose (ForEachEffectNode over all_opponents, mirroring how "each
     * other player" is already represented for ChooseOptionEffectNode in
     * tryParseChoiceAndForEach) whose OWN filter excludes its OWN
     * bindingId - "hasn't been chosen for this spell" means each
     * successive player's choice must differ from every prior one, and
     * since the same Choose step re-runs once per ForEach iteration, a
     * self-referencing excludes is enough to describe it (accumulating the
     * exclusion across iterations is EffectExecutor's job at runtime, same
     * offline/online split as every other condition in this schema) -
     * without inventing a distinct "excludes the whole binding history"
     * concept for one card. The bulk "Kill those units" then targets the
     * whole binding via a plural target_binding reference, same as any
     * other later-sentence pronoun in this class.
     *
     * @param list<list<LexicalToken>> $sentences
     */
    private function tryParseSequentialPlayerChooseThenBulkAction(array $sentences): ?array
    {
        if (count($sentences) !== 2) {
            return null;
        }
        $sentence0 = $this->stripStartingWithNextPlayer($sentences[0]);
        $words0 = array_values(array_filter($sentence0, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon0 = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words0);
        if (array_slice($canon0, 0, 4) !== ['each', 'other', 'player', 'choose']) {
            return null;
        }

        $typeWords = ['unit', 'gear', 'legend'];
        $rest = array_slice($canon0, 4);
        if (($rest[0] ?? null) !== 'a' || !in_array($rest[1] ?? null, $typeWords, true)) {
            return null;
        }
        $typeWord = $rest[1];
        if (array_slice($rest, 2, 3) !== ['you', "don't", 'control']
            || array_slice($rest, 5) !== ['that', "hasn't", 'been', 'chosen', 'for', 'this', 'spell']
        ) {
            return null;
        }

        $words1 = array_values(array_filter($sentences[1], static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon1 = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words1);
        if ($canon1 !== ['kill', 'those', $typeWord]) {
            return null;
        }

        $bindingId = 'kings_edict_choice';
        $chooseTarget = [
            'bindingId' => $bindingId, 'determiner' => 'a', 'quantity' => null,
            'filter' => [
                'cardTypeIds' => [$typeWord], 'tags' => [], 'lacksTags' => [],
                'controller' => 'enemy', 'namedConditions' => [], 'lacksNamedConditions' => [],
                'hasKeywordIds' => [], 'excludes' => ['role' => 'target_binding', 'targetBindingId' => $bindingId],
            ],
            'zone' => null, 'reference' => null,
        ];
        $forEach = [
            'kind' => 'for_each',
            'each' => ['bindingId' => null, 'determiner' => 'each', 'quantity' => null, 'filter' => (object) [], 'zone' => null, 'reference' => ['role' => 'all_opponents']],
            'effect' => ['kind' => 'choose', 'target' => $chooseTarget],
        ];
        $killAction = [
            'kind' => 'action', 'effectId' => 'kill', 'amount' => null,
            'target' => TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => $bindingId]),
            'source' => null, 'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
            'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
            '_unparsedContext' => [],
        ];

        return ['kind' => 'sequence', 'steps' => [$forEach, $killAction]];
    }

    /**
     * "Choose a battlefield. Give friendly units there +1 [M] this turn and
     * enemy units there -1 [M] this turn, to a minimum of 1 [M]." (Siphon
     * Power ogn-266-298, the only corpus card with this shape) - same
     * exact-skeleton discipline as tryParseChooseThenSwapMove: only the
     * three numbers vary, everything else is verified word-by-word in
     * canonical form. "there" on both grant targets resolves to the
     * battlefield chosen in the FIRST sentence - expressed as each target's
     * zone being the battlefield whose location references the Choose
     * step's binding (the same ZoneRefNode.location=TargetNode(reference=
     * target_binding) shape ogn-177-298 already uses for its move
     * destination) - unlike a bare "here"/"there" (ability source's own
     * location), which would be wrong for a spell. The generic
     * pronoun->binding resolution stays a documented open gap; this
     * consumes both sentences itself precisely so the generic isChoose path
     * doesn't leave the give-sentence dangling with an unresolvable
     * "there".
     *
     * @param list<list<LexicalToken>> $sentences
     * @param list<array> $steps appended to in place
     */
    private function tryParseChooseBattlefieldAreaGrant(array $sentences, int $i, array &$steps): int
    {
        if ($i + 1 >= count($sentences)) {
            return 0;
        }
        if ($this->canonicalWords($sentences[$i]) !== ['chosen', 'a', 'battlefield zone']) {
            return 0;
        }
        $tokens1 = ModifierGrantParser::stripPunctuationKeepSigns($this->stripLeadingThen($sentences[$i + 1]));
        $canon1 = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $tokens1);
        if (count($canon1) !== 21
            || array_slice($canon1, 0, 4) !== ['give', 'you', 'unit', 'there']
            || !ctype_digit($canon1[4])
            || array_slice($canon1, 5, 2) !== ['might', 'this turn']
            || array_slice($canon1, 7, 4) !== ['and', 'opponent', 'unit', 'there']
            || $canon1[11] !== '-'
            || !ctype_digit($canon1[12])
            || array_slice($canon1, 13, 2) !== ['might', 'this turn']
            || array_slice($canon1, 15, 4) !== ['to', 'a', 'minimum', 'of']
            || !ctype_digit($canon1[19])
            || $canon1[20] !== 'might'
        ) {
            return 0;
        }

        $bindingId = 'binding_' . $this->nextBindingId++;
        $emptyFilter = static fn (array $overrides): array => array_merge([
            'cardTypeIds' => [], 'tags' => [], 'lacksTags' => [], 'controller' => null,
            'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null,
        ], $overrides);
        $chosenBattlefieldZone = [
            'zoneId' => 'battlefield',
            'owner' => null,
            'location' => [
                'bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null,
                'reference' => ['role' => 'target_binding', 'targetBindingId' => $bindingId],
            ],
        ];
        $grant = static fn (string $controller, string $operation, array $amount): array => [
            'kind' => 'modifier',
            'layer' => 'arithmetic',
            'operation' => $operation,
            'target' => [
                'bindingId' => null, 'determiner' => 'each', 'quantity' => null,
                'filter' => $emptyFilter(['cardTypeIds' => ['unit'], 'controller' => $controller]),
                'zone' => $chosenBattlefieldZone, 'reference' => null,
            ],
            'attribute' => 'might',
            'amount' => $amount,
            'grantedKeywordId' => null,
            'duration' => ['kind' => 'this_turn', 'condition' => null],
        ];

        $steps[] = ['kind' => 'choose', 'target' => [
            'bindingId' => $bindingId, 'determiner' => 'a', 'quantity' => null,
            'filter' => $emptyFilter(['cardTypeIds' => ['battlefield']]),
            'zone' => null, 'reference' => null,
        ]];
        $steps[] = $grant('friendly', 'increase', ['kind' => 'constant', 'amount' => (int) $canon1[4]]);
        $steps[] = $grant('enemy', 'decrease', [
            'kind' => 'range',
            'amount' => ['kind' => 'constant', 'amount' => (int) $canon1[12]],
            'minimum' => ['kind' => 'constant', 'amount' => (int) $canon1[19]],
            'maximum' => null,
        ]);

        return 2;
    }

    /**
     * "you may recycle another friendly unit to play a Mech from your
     * trash. Reduce its Energy cost by the Might of the unit you
     * recycled." (Rumble, Hotheaded - sfd-026-221/sfd-026a-221, the only
     * corpus cards with this shape) - rule 356.4.b's cost discount applied
     * to a SPECIFIC just-played object, sized by an already-bound OTHER
     * object's Might (the unit paid as this same ability's own cost),
     * unlike CostModifierNode.reductionPerMatch (a fixed or matching-count
     * ResourceCostNode, not a StatRefValueNode reading an arbitrary bound
     * target). The first sentence already resolves correctly on its own via
     * wrapperParser (a cost_gated 'recycle' -> 'play' shape) - this method
     * only supplies the missing link BETWEEN the two separate sentences:
     * binds the recycled unit's target so "the unit you recycled" has
     * something to point at, then folds the reduction directly onto that
     * SAME 'play' ActionEffectNode via the new costReduction field (schema
     * 2.68) instead of leaving "Reduce its Energy cost by..." as a second,
     * orphaned step - by the time a later step would run the Mech is
     * already on the battlefield and its cost has already been paid, so the
     * reduction can only be modeled as part of the SAME play action.
     *
     * @param list<list<LexicalToken>> $sentences
     * @param list<array> $steps appended to in place
     */
    private function tryParseRecycleThenPlayCostReducedByRecycledMight(array $sentences, int $i, array &$steps): int
    {
        if (!isset($sentences[$i + 1])) {
            return 0;
        }
        $next = $this->canonicalWords($this->stripLeadingThen($sentences[$i + 1]));
        if (count($next) < 12
            || array_slice($next, 0, 2) !== ['reduce', 'its']
            || $next[2] !== 'energy'
            || array_slice($next, 3, 2) !== ['cost', 'by']
            || array_slice($next, 5, 2) !== ['the', 'might']
            || array_slice($next, 7, 5) !== ['of', 'the', 'unit', 'you', 'recycle']
        ) {
            return 0;
        }

        $first = $this->wrapperParser->parse($sentences[$i]);
        if (($first['kind'] ?? null) !== 'cost_gated'
            || ($first['cost']['kind'] ?? null) !== 'recycle'
            || ($first['then']['kind'] ?? null) !== 'action'
            || ($first['then']['effectId'] ?? null) !== 'play'
        ) {
            return 0;
        }

        $recycledBindingId = 'binding_' . $this->nextBindingId++;
        $first['cost']['target']['bindingId'] = $recycledBindingId;
        $first['then']['costReduction'] = [
            'kind' => 'stat_ref', 'stat' => 'might', 'aggregation' => null,
            'of' => [
                'bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null,
                'reference' => ['role' => 'target_binding', 'targetBindingId' => $recycledBindingId],
            ],
        ];

        $steps[] = $first;

        return 2;
    }

    /**
     * "you and each opponent may play a Gold gear token exhausted. For each
     * opponent who did, you play a Gold gear token exhausted." (Card Sharp,
     * sfd-081-221, the only corpus card with this shape) - EachPlayerOptionalActionNode
     * (schema 2.75) for the first sentence: every player independently may
     * take the same action ("you and each opponent" = role='each_player'),
     * unlike ChooseOptionEffectNode (a choice between 2+ NAMED options,
     * which this isn't - just accept/decline on one action). The second
     * sentence becomes a ForEachChoiceEffectNode(matchingOption='did')
     * counting only the OPPONENTS who accepted (self is excluded by "each
     * opponent" in the sentence's own wording) and letting the controller
     * play one more token per opponent who did - "you" in the second
     * sentence is a CONSTANT effect (always the controller), not something
     * that varies per iterated opponent, unlike Party Favors's own
     * ForEachChoiceEffectNode.effect which references BOTH "you" and the
     * iterated player.
     *
     * @param list<list<LexicalToken>> $sentences
     * @param list<array> $steps appended to in place
     */
    private function tryParseEachPlayerOptionalThenForEachWhoDid(array $sentences, int $i, array &$steps): int
    {
        if (!isset($sentences[$i + 1])) {
            return 0;
        }
        if ($this->canonicalWords($sentences[$i]) !== ['you', 'and', 'each', 'opponent', 'may', 'play', 'a', 'gold', 'gear', 'token', 'exhaust']) {
            return 0;
        }
        if ($this->canonicalWords($sentences[$i + 1]) !== ['for', 'each', 'opponent', 'who', 'did', 'you', 'play', 'a', 'gold', 'gear', 'token', 'exhaust']) {
            return 0;
        }

        $firstWords = array_values(array_filter($sentences[$i], static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $playTokens = array_slice($firstWords, 5);
        $tokenAction = $this->wrapperParser->parse($playTokens);

        $bindingId = 'binding_' . $this->nextBindingId++;
        $steps[] = [
            'kind' => 'each_player_optional',
            'chooser' => ['role' => 'each_player'],
            'action' => $tokenAction,
            'bindingId' => $bindingId,
        ];
        $steps[] = [
            'kind' => 'for_each_choice',
            'choiceBindingId' => $bindingId,
            'matchingOption' => 'did',
            'effect' => $tokenAction,
        ];

        return 2;
    }

    /**
     * "Each player chooses 2 units, 2 gear, 2 runes, and 2 cards in their
     * hands." (Divine Judgment, the only corpus card with this shape) - a
     * per-player multi-category Choose, represented as a ForEachEffectNode
     * over each_player (mirroring tryParseSequentialPlayerChooseThenBulkAction's
     * all_opponents precedent) whose body is one ChooseEffectNode per
     * "N TYPE" group, determiner='exactly' + constant quantity (the same
     * fixed-count reading the schema documents for bare numeric
     * determiners). The trailing "in their hands" is only accepted when the
     * last group's type is 'card' and becomes that group's hand ZoneRefNode
     * owned by the iterated player. The follow-up sentence ("Recycle the
     * rest.") is NOT consumed here - it goes through the generic recycle
     * path like every other "recycle the rest" card, sharing the same
     * documented remainder-of-set gap.
     *
     * @param list<LexicalToken> $sentence
     */
    private function tryParseEachPlayerCategoryChoose(array $sentence): ?array
    {
        $canon = $this->canonicalWords($sentence);
        if (array_slice($canon, 0, 3) !== ['each', 'player', 'choose']) {
            return null;
        }

        $typeWords = ['unit', 'gear', 'rune', 'card'];
        $rest = array_slice($canon, 3);
        $groups = [];
        while ($rest !== []) {
            if ($rest[0] === 'and') {
                $rest = array_slice($rest, 1);
                continue;
            }
            if (!ctype_digit($rest[0]) || !in_array($rest[1] ?? null, $typeWords, true)) {
                break;
            }
            $groups[] = ['count' => (int) $rest[0], 'type' => $rest[1]];
            $rest = array_slice($rest, 2);
        }
        if (count($groups) < 2) {
            return null;
        }
        $lastZone = null;
        if ($rest === ['in', 'their', 'hands']) {
            if ($groups[array_key_last($groups)]['type'] !== 'card') {
                return null;
            }
            $lastZone = ['zoneId' => 'hand', 'owner' => ['role' => 'each_player']];
            $rest = [];
        }
        if ($rest !== []) {
            return null;
        }

        $chooseSteps = [];
        $lastIndex = array_key_last($groups);
        foreach ($groups as $index => $group) {
            // 'card' is not a CardTypeId (it means "any card") - the group is
            // only meaningful with the hand-zone tail, which carries the
            // actual constraint; a bare "N card" group has no honest filter.
            $isAnyCard = $group['type'] === 'card';
            if ($isAnyCard && ($index !== $lastIndex || $lastZone === null)) {
                return null;
            }
            $chooseSteps[] = ['kind' => 'choose', 'target' => [
                'bindingId' => 'binding_' . $this->nextBindingId++,
                'determiner' => 'exactly',
                'quantity' => ['kind' => 'constant', 'amount' => $group['count']],
                'filter' => [
                    'cardTypeIds' => $isAnyCard ? [] : [$group['type']], 'tags' => [], 'lacksTags' => [],
                    'controller' => null, 'namedConditions' => [], 'lacksNamedConditions' => [],
                    'hasKeywordIds' => [], 'excludes' => null,
                ],
                'zone' => $index === $lastIndex ? $lastZone : null,
                'reference' => null,
            ]];
        }

        return [
            'kind' => 'for_each',
            'each' => ['bindingId' => null, 'determiner' => 'each', 'quantity' => null, 'filter' => (object) [], 'zone' => null, 'reference' => ['role' => 'each_player']],
            'effect' => ['kind' => 'sequence', 'steps' => $chooseSteps],
        ];
    }

    /**
     * "Each player chooses a unit they control. Kill the rest." (Cataclysmic
     * Duel, ven-090-166, the only corpus card with this shape).
     *
     * Handled as ONE two-sentence skeleton because the sentences are coupled
     * through a binding that neither can express alone: "the rest" means
     * "every unit EXCEPT the ones just chosen", and only a rule that has
     * seen the Choose can say which binding to exclude.
     *
     * The Choose is distributive (each player picks their own, "they
     * control"), so it is a for_each over each_player with
     * SelectorFilterNode.controllerRef scoping ownership to the player being
     * iterated (schema 2.115). The kill then targets every unit
     * with excludes pointing at the Choose's bindingId, which is precisely
     * what that field's own $comment describes ("role='target_binding'
     * excludes a target already chosen earlier in the same ability").
     *
     * @param list<list<LexicalToken>> $sentences
     * @param list<array<string, mixed>> $steps
     */
    private function tryParseEachPlayerKeepsOneUnitKillRest(array $sentences, int $i, array &$steps): int
    {
        if (!isset($sentences[$i + 1])
            || $this->canonicalWords($sentences[$i]) !== ['each', 'player', 'choose', 'a', 'unit', 'they', 'control']
            || $this->canonicalWords($sentences[$i + 1]) !== ['kill', 'the', 'rest']
        ) {
            return 0;
        }

        $bindingId = 'spared_unit';
        $ownUnitFilter = [
            'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [],
            'controller' => null, 'controllerRef' => ['role' => 'each_player'],
            'namedConditions' => [], 'lacksNamedConditions' => [],
            'hasKeywordIds' => [], 'excludes' => null,
            'statComparisons' => [], 'hasNamedTag' => null,
        ];

        $steps[] = [
            'kind' => 'for_each',
            'each' => ['bindingId' => null, 'determiner' => 'each', 'quantity' => null, 'filter' => (object) [], 'zone' => null, 'reference' => ['role' => 'each_player']],
            'effect' => ['kind' => 'choose', 'target' => [
                'bindingId' => $bindingId, 'determiner' => 'a', 'quantity' => null,
                'filter' => $ownUnitFilter, 'zone' => null,
            ]],
        ];
        $steps[] = [
            'kind' => 'action', 'effectId' => 'kill', 'amount' => null,
            'target' => [
                'bindingId' => null, 'determiner' => 'all', 'quantity' => null,
                'filter' => [
                    'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [],
                    'controller' => null, 'namedConditions' => [], 'lacksNamedConditions' => [],
                    'hasKeywordIds' => [], 'excludes' => ['role' => 'target_binding', 'targetBindingId' => $bindingId],
                    'statComparisons' => [], 'hasNamedTag' => null,
                ],
                'zone' => null, 'reference' => null,
            ],
            'source' => null, 'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
            'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null,
            'costReduction' => null,
        ];

        return 2;
    }

    /**
     * Rule 412.1 / 355.10.e / 303.2.a (task-185) - "<players> must <verb> one of their <type>
     * [here]." (Safety Inspector unl-164-219: "each player must kill one of their units"; Shard of
     * Undoing unl-174-219: "each opponent must kill one of their units"; Atakhan unl-170-219: "the
     * defender must kill one of their units here"). The PERFORMER is the subject, never the
     * controller: each named player chooses one object THEY control as the instruction resolves
     * (355.10.e - not a target), in Turn Order (303.2.a). Written exactly like Cull the Weak's
     * "Each player kills one of their units" (ogn-209-298) - `source` names who performs, the
     * target's population is read relative to the player who designates ("their") - because the
     * two sentences say the same thing: "must" marks the instruction mandatory, which every
     * instruction without "may" already is.
     *
     * Three subjects, one reading each, in this project's 2-player Duel: "each player" ->
     * each_player; "each opponent" -> all_opponents; "the defender" -> opponent (rule 464: a Combat
     * occurs between exactly two players; 466.2.c.2: the Defender is the one who did not contest -
     * so when the source attacks, the defender is its controller's opponent). "here" is the
     * source's own battlefield (is_at_my_battlefield, the predicate every postnominal "here" gets).
     * Anything else returns null and keeps its earlier reading.
     *
     * @param list<LexicalToken> $sentence
     *
     * @return array<string, mixed>|null
     */
    private function tryParsePlayersMustActOnOneOfTheirs(array $sentence): ?array
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = $this->canonicalWords($sentence);
        $role = match (array_slice($canon, 0, 2)) {
            ['each', 'player'] => 'each_player',
            ['each', 'opponent'] => 'all_opponents',
            ['the', 'defender'] => 'opponent',
            default => null,
        };
        $here = ($canon[8] ?? null) === 'here';

        if ($role === null || ($canon[2] ?? null) !== 'must' || ($words[3] ?? null)?->type !== LexicalTokenType::Action
            || array_slice($canon, 4, 3) !== ['one', 'of', 'their'] || !in_array($canon[7] ?? null, ['unit', 'gear'], true)
            || count($canon) !== ($here ? 9 : 8)
        ) {
            return null;
        }

        return [
            'kind' => 'action', 'effectId' => $canon[3], 'amount' => null,
            'target' => [
                'bindingId' => null,
                'determiner' => 'a',
                'quantity' => null,
                'filter' => [
                    'cardTypeIds' => [$canon[7]], 'tags' => [], 'lacksTags' => [],
                    'controller' => null,
                    'namedConditions' => $here ? ['is_at_my_battlefield'] : [], 'lacksNamedConditions' => [],
                    'hasKeywordIds' => [], 'excludes' => null,
                    'statComparisons' => [], 'hasNamedTag' => null,
                ],
                'zone' => null,
                'reference' => null,
            ],
            'source' => ['role' => $role], 'fromZone' => null, 'toZone' => null,
            'resource' => null, 'domain' => null, 'attribute' => null, 'attributeB' => null,
            'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
            '_unparsedContext' => [],
        ];
    }

    /**
     * "When I conquer or hold, score 1 point if your units have all of the
     * following tags among them — Bird, Cat, Dog, and Poro." (Ivern, Friend
     * to All unl-177-219/unl-177a-219, the only corpus card with this
     * shape) - a fully custom skeleton matcher for a COLLECTIVE tag-coverage
     * condition: "among them" means each named tag must appear on SOME
     * friendly unit, not necessarily all on the SAME one. Decomposed into a
     * LogicalConditionNode(op='and') of one ExistenceConditionNode per named
     * tag - EXISTING nodes only, no new schema needed - since "you control a
     * unit with tag X" repeated once per named tag is logically equivalent
     * (each check is free to match a DIFFERENT unit, which is exactly what
     * "among them" allows rather than requiring one single unit with every
     * tag at once).
     *
     * @param list<LexicalToken> $sentence
     */
    private function tryParseScorePointIfCollectiveTagsPresent(array $sentence): ?array
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        if (count($words) < 15 || $canon[0] !== 'score' || $words[1]->type !== LexicalTokenType::Number
            || !in_array($canon[2], ['point', 'points'], true) || $canon[3] !== 'if'
        ) {
            return null;
        }
        if (array_slice($canon, 4, 10) !== ['your', 'unit', 'have', 'all', 'of', 'the', 'following', 'tags', 'among', 'them']) {
            return null;
        }

        $tags = [];
        foreach (array_slice($words, 14) as $idx => $word) {
            if ($canon[14 + $idx] === 'and') {
                continue;
            }
            $tags[] = $word->raw;
        }
        if (count($tags) < 2) {
            return null;
        }

        $conditions = array_map(static fn (string $tag): array => [
            'kind' => 'existence', 'negated' => false,
            'target' => [
                'bindingId' => null, 'determiner' => 'a', 'quantity' => null,
                'filter' => [
                    'cardTypeIds' => ['unit'], 'tags' => [$tag], 'lacksTags' => [],
                    'controller' => 'friendly', 'namedConditions' => [], 'lacksNamedConditions' => [],
                    'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => [], 'hasNamedTag' => null,
                ],
                'zone' => null,
            ],
        ], $tags);

        return [
            'kind' => 'conditional',
            'condition' => ['kind' => 'logical', 'op' => 'and', 'conditions' => $conditions],
            'then' => [
                'kind' => 'action', 'effectId' => 'gain_point', 'amount' => ['kind' => 'constant', 'amount' => $words[1]->numericValue ?? 1],
                'target' => null, 'source' => null, 'fromZone' => null, 'toZone' => null,
                'resource' => null, 'domain' => null, 'attribute' => null, 'attributeB' => null,
                'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
                '_unparsedContext' => [],
            ],
            'else' => null,
        ];
    }

    /** Same duplicated-constant pattern as TargetPhraseParser/ActionEffectParser/InEffectConditionParser's own NUMBER_WORDS. */
    private const NUMBER_WORDS = ['two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6];

    /**
     * "Then, if there are four spells banished with me, put each in its
     * trash, channel 4 runes, and draw 1." (Virtuoso unl-181-219/unl-226-219/
     * unl-226-star-219, the only corpus cards with this shape) - a fully
     * custom skeleton matcher, checked BEFORE the generic isEmbeddedIf()
     * path (which would otherwise split this into a conditional whose
     * condition AND then-effect both fail to resolve: "there are four
     * spells banished with me" needs a brand-new rule 396/398 concept - see
     * is_banished_with_me's own schema $comment - and "each" in the
     * then-branch has no binding to resolve against, it's a fresh
     * restatement of the SAME filtered set the condition just described, not
     * a Choose/target_binding pronoun). Built as ONE unit (condition + then)
     * rather than splitting condition-building from effect-building through
     * the generic InEffectConditionParser/EffectWrapperParser pipeline,
     * since "each" has no existing cross-referencing mechanism back to an
     * ExistenceConditionNode's own filter (unlike a Choose step's
     * bindingId).
     *
     * @param list<LexicalToken> $sentence
     */
    /**
     * "banish your hand and trash, then [Burn 7]" (Endless Riches,
     * ven-022-166, the only corpus card with this shape).
     *
     * Two things ActionEffectParser cannot do, which is why this is its own
     * skeleton rather than a widening there:
     *
     *   - The banish OBJECT is a pair of ZONES, not a target phrase. Rule
     *     428.5 only ever formats Banish over cards ("Banish 2 cards from
     *     your trash"), so "banish your hand" is shorthand for "banish every
     *     card in it" - expanded here into one determiner='all' banish per
     *     named zone, since ActionEffectNode.fromZone holds a single
     *     ZoneRefNode and the two zones are otherwise independent.
     *   - The ", then <second action>" continuation is not a sentence
     *     boundary (SentenceSplitter only breaks on '.'), so the whole tail
     *     was landing in the first action's _unparsedContext - silently,
     *     with zero diagnostics, which is exactly the class of bug §8 of the
     *     handoff keeps warning about.
     *
     * @param list<LexicalToken> $sentence
     * @return list<array<string, mixed>>|null the expanded steps, or null
     */
    /**
     * "Opponents' spells cost [E]1 more. If this is [Empowered], THEY COST
     * [E]1[Rainbow] MORE INSTEAD." (Helm of Suppression, ven-045-166, the
     * only corpus card with this shape).
     *
     * The second sentence's subject is the bare pronoun "they", pointing at
     * the class of objects the PRECEDING step's CostModifierNode already
     * describes. No leaf parser can see that far - a cost modifier needs an
     * appliesToFilter, and "they" carries none - so the filter is taken from
     * the immediately preceding step, the same "nearest antecedent" idea the
     * Choose/binding pass at the end of parse() applies to object pronouns.
     *
     * Only the reduction amount and direction are re-read; everything else is
     * copied, so the two nodes can only ever differ in what the printed text
     * actually restates. "instead" itself is consumed without a node of its
     * own, matching the convention already established for the "X. If C, Y
     * instead." family (LeBlanc, Fragmented unl-172-219, where the word lands
     * in _unparsedContext): the conditional branch structure already carries
     * the override.
     *
     * @param list<LexicalToken> $thenTokens
     * @param list<array<string, mixed>> $steps steps built so far in this sequence
     * @return array<string, mixed>|null
     */
    private function tryParseCostOverrideOfPreviousModifier(array $thenTokens, array $steps): ?array
    {
        $previous = $steps === [] ? null : $steps[array_key_last($steps)];
        if (($previous['kind'] ?? null) !== 'cost_modifier') {
            return null;
        }

        $words = array_values(array_filter($thenTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (($canon[0] ?? null) !== 'they' || !in_array($canon[1] ?? null, ['cost', 'costs'], true)) {
            return null;
        }

        $i = 2;
        $symbolTokens = [];
        while (isset($words[$i]) && $words[$i]->type === LexicalTokenType::Symbol) {
            $symbolTokens[] = $words[$i];
            $i++;
        }
        // CostClauseParser owns the symbol -> ResourceCostNode reading
        // (energy vs power, domain) for the whole pipeline; reused here
        // rather than adding a second copy or a new constructor dependency.
        $symbols = $symbolTokens === [] ? [] : $this->costParser->parse($symbolTokens);
        if ($symbols === [] || !in_array($canon[$i] ?? null, ['more', 'less'], true)) {
            return null;
        }
        $direction = $canon[$i] === 'more' ? 'increase' : 'decrease';
        $i++;
        if (($canon[$i] ?? null) === 'instead') {
            $i++;
        }
        if (isset($canon[$i])) {
            return null;
        }

        $override = $previous;
        $override['reductionPerMatch'] = count($symbols) === 1 ? $symbols[0] : $symbols;
        $override['direction'] = $direction;

        return $override;
    }

    /**
     * "IGNORE [DEFLECT] WHILE PAYING THIS SPELL'S COST." (Decree of Insight,
     * ven-061-166, the only corpus card with this shape).
     *
     * The same ignore_keyword modifier StaticAbilityParser builds for Dune
     * Surfer (ven-004-166) and Heisho (ven-158-166), reached from a SPELL's
     * effect sequence instead of a Static ability's body - a spell's whole
     * rules text executes as one resolution (rule 351.2), so this passive
     * clause arrives as a step rather than as its own ability. It also has
     * no subject at all, where both of those name one ("You"/"Players"), so
     * neither StaticAbilityParser's shape nor EffectSubjectParser's pronoun
     * handling ever saw it.
     *
     * Unlike those two, the trailing "while ..." clause is NOT dropped here.
     * On them it merely restates the domain rule 809/815 already gives the
     * keyword (Deflect only ever applies when paying to choose something),
     * so encoding it would duplicate the rulebook. On this card it NARROWS
     * that domain to a single payment - this spell's own - which is real
     * information, and is what DurationNode.kind='while_paying' (schema
     * 2.130) records.
     *
     * @param list<LexicalToken> $sentence
     * @return array<string, mixed>|null
     */
    /**
     * "if you've played A NON-TOKEN UNIT, A NON-TOKEN GEAR, AND A SPELL this
     * turn, you score 1 point." (Swain, Visionary ven-065-166, the only
     * corpus card with this shape).
     *
     * The condition is a LIST, and its internal commas defeat the generic
     * embedded-if path: splitAtDoThisOrFirstComma() cuts at the first comma,
     * so the condition ended up as just "you've played a non-token unit" and
     * the rest of the list was swallowed into the effect. Checked before
     * that path rather than making the comma split smarter, since only this
     * sentence shape has a comma-separated list inside its if-clause.
     *
     * Each item becomes its own EventOccurredConditionNode (eventId
     * 'card_played', scope 'this_turn'), joined by a 'and' LogicalCondition
     * Node - the same node InEffectConditionParser's single-item
     * "you've played a spell this turn" branch already builds, once per
     * item. controller is forced to 'friendly' for the same reason that
     * branch does: "YOU'VE played" names who did it, which the item's own
     * words ("a non-token unit") never state.
     *
     * @param list<LexicalToken> $sentence
     * @return array<string, mixed>|null
     */
    /**
     * "If a spell or ability you control would give -[Might] to a unit it
     * chooses, it gives an additional -1 [Might]." (Mel, Newly Awakened
     * ven-069-166/ven-069a-166, the only corpus card with this shape).
     *
     * Not a conditional effect despite the "If ..." opening: nothing is
     * executed when the condition holds, the SIZE of somebody else's effect
     * changes. That is what StatGrantAmplifierNode (schema 2.130) records -
     * the structural sibling of BonusDamageModifierNode, which does the same
     * for Deal actions. Routed here, before the generic embedded-if path,
     * because that path would otherwise build a conditional whose branches
     * are both unresolvable (there is no "effect" to put in 'then').
     *
     * Matched on the punctuated token run, not the usual stripped one: the
     * '-' before each [Might] symbol is a Punctuation token and carries the
     * whole direction of the ability.
     *
     * @param list<LexicalToken> $sentence
     * @return array<string, mixed>|null
     */
    /**
     * "choose one to give me this turn — [Assault 2] [Deflect 2] [Ganking]"
     * (Jayce, Hammer in Hand ven-088-166/ven-088a-166, the only corpus card
     * with this shape).
     *
     * A "Choose one —" bulleted list whose options are bare KEYWORDS rather
     * than sentences. tryParseChooseOneOption above splits its options on
     * sentence boundaries, and there are none here - the three options are
     * consecutive word/number tokens on one line - so it cannot be reused.
     *
     * Each option becomes the same grant_keyword ModifierEffectNode any
     * "give me [Keyword] this turn" already produces, with the keyword's
     * value (Assault 2) in 'amount', following the convention already
     * established corpus-wide. AbilityGrouper had to be taught to keep these
     * keyword lines inside the choice list first - left alone they became
     * three top-level KeywordAbilityNodes, i.e. "this card permanently has
     * all three", the opposite of what it says.
     *
     * @param list<LexicalToken> $sentence
     * @return array<string, mixed>|null
     */
    private function tryParseChooseOneKeywordToGrant(array $sentence): ?array
    {
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $sentence);
        if (array_slice($canon, 0, 7) !== ['chosen', 'one', 'to', 'give', 'me', 'this turn', '—']) {
            return null;
        }

        $modes = [];
        $pos = 7;
        while (isset($sentence[$pos])) {
            $keywordId = TermNormalizer::normalize($canon[$pos]);
            if ($this->keywordLookup?->isKnownKeywordId($keywordId) !== true) {
                return null;
            }
            $pos++;
            $amount = null;
            if (isset($sentence[$pos]) && $sentence[$pos]->type === LexicalTokenType::Number) {
                $amount = ['kind' => 'constant', 'amount' => (int) $sentence[$pos]->raw];
                $pos++;
            }
            $modes[] = [
                'kind' => 'modifier',
                'layer' => 'ability',
                'operation' => 'grant_keyword',
                'target' => TargetNodeFactory::forReference(['role' => 'self']),
                'attribute' => null,
                'amount' => $amount,
                'grantedKeywordId' => $keywordId,
                'grantedCost' => null,
                'duration' => ['kind' => 'this_turn', 'condition' => null],
            ];
        }

        return count($modes) >= 2 ? ['kind' => 'choice', 'modes' => $modes] : null;
    }

    /**
     * "Then YOU MAY DO THIS: Empower it." (Wild Claw ven-089-166) / "Then
     * you may do this: Choose a unit in their trash and play it, ignoring
     * its cost." (Kharox ven-114-166).
     *
     * "do this:" already appears in the corpus as the explicit body marker
     * after a condition ("if you revealed X, do this: ...") or a for-each
     * ("for each unit this kills, do this: ..."), and splitAtDoThisOrFirstComma
     * handles both. This third form has neither - just an optional wrapper -
     * so nothing split it and the whole sentence fell through as one
     * unrecognised leaf. Produces the OptionalEffectNode any other "you may
     * <effect>" produces, marked `reflexive` since schema 2.174 (task-199):
     * rule 388.1 makes "do this:" the mark of a Reflexive Trigger, whose body
     * is a new Pending Chain Item (389.1) and not an instruction of the
     * ability that creates it.
     *
     * @param list<LexicalToken> $sentence
     * @return array<string, mixed>|null
     */
    /**
     * Two independent clauses joined by "and" inside ONE sentence:
     *
     *   "Choose a unit in their trash AND PLAY IT, ignoring its cost."
     *     (Kharox ven-114-166)
     *   "Ready me AND GIVE ME +1 [Might] this turn."
     *     (Hungry Wolf ven-125-166)
     *   "kill this AND DEAL 5 to all units you control."
     *     (Glowstone ven-133-166)
     *
     * SentenceSplitter only breaks on '.', and the "and" handling that does
     * exist at this position means something else entirely - a SECOND TARGET
     * ("Choose a friendly unit and an enemy unit" - Rampage) or a second
     * KEYWORD on the same grant ("give me [Shield 3] and [Tank]"). A verb
     * after "and" had no route at all, so the tail was either swallowed into
     * the first action's _unparsedContext (silently, no diagnostic) or took
     * the whole sentence down with it.
     *
     * Kept narrow by three guards, all of which must hold: the word after
     * "and" is a VERB (an ACTION token, or the MODIFIER "give" that starts
     * every grant sentence), and BOTH halves parse to something other than
     * unresolved. The second-target and second-keyword readings above are
     * excluded by the first guard alone - those are followed by a determiner
     * or a keyword name, never a verb.
     *
     * Split into two ordinary steps rather than a new node kind, so a
     * pronoun in the second half ("it") is left dangling for the antecedent
     * pass at the end of parse(), exactly like a cross-sentence one.
     *
     * @param list<LexicalToken> $sentence
     * @return list<array<string, mixed>>|null
     */
    /**
     * "<effect> OR <effect>" — two alternatives for one instruction, of which the player takes
     * one: "you may DRAW 1 OR BUFF ME" (Buhru Captain sfd-091-221), "READY a unit OR EXHAUST a
     * legend" (Royal Entourage sfd-039-221).
     *
     * Deliberately narrower than its "and" sibling, because "or" is a far commoner word and
     * most of its uses are not clause joins at all — "a unit OR gear" is one filter's type
     * list, "no more than [E]4 OR [Rainbow]" is a cost limit, "one OR both of them" is a
     * quantity. Both halves must therefore parse to a NON-unresolved effect of their own, and
     * the word after "or" must be a verb; anything else falls through untouched.
     *
     * @param list<LexicalToken> $sentence
     *
     * @return list<array<string, mixed>>|null
     */
    /**
     * "<effect> UNLESS ITS CONTROLLER <price>." — an effect the affected object's own
     * controller can buy off: "Counter a spell UNLESS ITS CONTROLLER PAYS [E]2" (Hard Bargain
     * sfd-136-221), "Deal 6 to it UNLESS ITS CONTROLLER HAS YOU DRAW 2" (Shakedown
     * ogn-033-298).
     *
     * The inverse of a cost_gated, which is why it could not reuse one: there, this ability's
     * controller pays to MAKE something happen; here the opponent pays to STOP it, and the
     * effect is what happens by default. Both cards previously resolved as an unconditional
     * counter/deal with the escape clause in `_unparsedContext` — i.e. claiming something
     * strictly stronger than the card does.
     *
     * The price is parsed as an ordinary effect clause, which is what lets one branch read
     * both a resource payment and a game action. "its controller" is the only payer the
     * corpus states, and it means the controller of what the effect just targeted — a
     * `controller_of_binding` left dangling for the antecedent pass, like every other "its".
     *
     * @param list<LexicalToken> $sentence
     *
     * @return array<string, mixed>|null
     */
    private function tryParseUnlessClause(array $sentence): ?array
    {
        $words = array_values(array_filter(
            $sentence,
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        $unlessIndex = null;
        foreach ($canon as $index => $word) {
            if ($index > 0 && $word === 'unless') {
                $unlessIndex = $index;
                break;
            }
        }
        if ($unlessIndex === null || array_slice($canon, $unlessIndex + 1, 2) !== ['its', 'controller']) {
            return null;
        }

        $effect = $this->wrapperParser->parse(array_slice($words, 0, $unlessIndex));
        if (($effect['kind'] ?? null) === 'unresolved' || ($effect['_unparsedContext'] ?? []) !== []) {
            return null;
        }

        // The price is read as an effect FIRST and as a cost second, because the two cards
        // price their escape differently and only one of them is an effect at all: Shakedown's
        // "has you draw 2" is a game action, Hard Bargain's "pays [E]2" is a resource payment
        // whose verb ("pay") is deliberately absent from EffectVerbMap - paying is a cost, and
        // CostClauseParser owns it. Trying only the effect path left Hard Bargain unmatched
        // and the whole branch looking broken.
        $priceTokens = array_slice($words, $unlessIndex + 3);

        // "unless its controller HAS YOU DRAW 2" (Shakedown ogn-033-298) - the price is an
        // effect the payer causes SOMEONE ELSE to perform, so the clause names that player
        // between the causative verb and the effect's own. Both words are stripped: "you" is
        // the ability's own controller, which is already every effect's default subject here,
        // and the payer is named by the node's `payer` rather than by this clause.
        if (($priceTokens[0] ?? null) !== null
            && mb_strtolower($priceTokens[0]->canonical ?? $priceTokens[0]->raw) === 'have'
            && ($priceTokens[1] ?? null)?->type === LexicalTokenType::Player
            && mb_strtolower($priceTokens[1]->canonical ?? $priceTokens[1]->raw) === 'you'
        ) {
            $priceTokens = array_slice($priceTokens, 2);
        }

        $price = $this->wrapperParser->parse($priceTokens);
        if (($price['kind'] ?? null) === 'unresolved') {
            $costResult = $this->costParser->parseSegment($this->stripLeadingPay($priceTokens));
            if ($costResult === [] || ($costResult[0]['kind'] ?? null) === 'unresolved') {
                return null;
            }
            // Wrapped in a cost_gated with no `then`: an "unless" price is a cost the payer
            // may meet, and cost_gated is this schema's only shape for "a cost, paid by
            // choice". The gate's own effect is the absence of the outer one, which the
            // enclosing UnlessEffectNode is the statement of - so the wrapper carries the
            // cost and nothing else.
            $price = [
                'kind' => 'cost_gated',
                'cost' => count($costResult) === 1 ? $costResult[0] : $costResult,
                'then' => ['kind' => 'no_effect'],
            ];
        }

        return [
            'kind' => 'unless',
            'payer' => ['role' => 'controller_of_binding', 'targetBindingId' => null],
            'price' => $price,
            'effect' => $effect,
        ];
    }

    /**
     * Drops a leading "pay" so CostClauseParser sees the bare cost it expects.
     *
     * @param list<LexicalToken> $tokens
     *
     * @return list<LexicalToken>
     */
    private function stripLeadingPay(array $tokens): array
    {
        $first = $tokens[0] ?? null;
        if ($first !== null && mb_strtolower($first->canonical ?? $first->raw) === 'pay') {
            return array_slice($tokens, 1);
        }

        return $tokens;
    }

    private function tryParseTwoClausesJoinedByOr(array $sentence): ?array
    {
        $words = array_values(array_filter(
            $sentence,
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));

        $orIndex = null;
        foreach ($words as $index => $token) {
            if ($index > 0 && $token->type === LexicalTokenType::Connector
                && mb_strtolower($token->raw) === 'or'
            ) {
                $orIndex = $index;
                break;
            }
        }
        if ($orIndex === null) {
            return null;
        }

        $next = $words[$orIndex + 1] ?? null;
        if ($next === null || $next->type !== LexicalTokenType::Action) {
            return null;
        }

        $first = $this->wrapperParser->parse(array_slice($words, 0, $orIndex));
        $second = $this->wrapperParser->parse(array_slice($words, $orIndex + 1));
        if (($first['kind'] ?? null) === 'unresolved' || ($second['kind'] ?? null) === 'unresolved') {
            return null;
        }

        // A half that swallowed nothing but its verb is a sign the split was wrong, not a
        // clause: "draw 1 or channel 1 rune exhausted" splits cleanly, "recycle one or both of
        // them" does not, and the residue is what tells them apart.
        if (($first['_unparsedContext'] ?? []) !== [] || ($second['_unparsedContext'] ?? []) !== []) {
            return null;
        }

        // "READY OR EXHAUST a legend" (Royal Entourage sfd-039-221) - two verbs sharing ONE object:
        // the first half is the bare verb, and the object printed after the second verb is the
        // object of both (rule 355.9.a.4: the legend is what either mode acts on). Left alone,
        // the first mode is a `ready` with no target at all. Only a first half that is exactly
        // one verb borrows, and only an object the second half actually parsed.
        if ($orIndex === 1 && ($first['kind'] ?? null) === 'action' && ($first['target'] ?? null) === null
            && ($second['kind'] ?? null) === 'action' && is_array($second['target'] ?? null)
        ) {
            $first['target'] = $second['target'];
        }

        return [$first, $second];
    }

    private function tryParseTwoClausesJoinedByAnd(array $sentence): ?array
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));

        $canonicalWords = array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
            $words,
        );

        // "you may PAY [Body] AND EXHAUST THIS to ready it." (Mistfall
        // ogn-152-298, Spirit Wheel sfd-144-221) - here "and" joins two parts
        // of ONE COMPOUND COST, not two clauses, and CostClauseParser already
        // has its own branch for exactly that shape. Splitting it produced a
        // bare "pay [Body]" step and a cost-gate that had lost its cost.
        // Found as a real regression on those two cards while widening this
        // method; a leading cost verb is the reliable tell.
        $andIndex = null;
        foreach ($words as $index => $token) {
            // "… with Energy cost no more than [3] AND WITH Power cost no more than [C] and draw it" (Trifarian
            // Captain rad-129-167, task-213) - an "and" that joins two limits of ONE object never joins two clauses:
            // the clause boundary is the next one.
            if ($index > 0 && $token->type === LexicalTokenType::Connector && mb_strtolower($token->raw) === 'and'
                && mb_strtolower($words[$index + 1]->canonical ?? $words[$index + 1]->raw ?? '') !== 'with'
            ) {
                $andIndex = $index;
                break;
            }
        }
        if ($andIndex === null) {
            return null;
        }

        // "you may PAY [Body] AND EXHAUST THIS to ready it." (Mistfall
        // ogn-152-298, Spirit Wheel sfd-144-221) - here "and" joins two parts
        // of ONE COMPOUND COST, not two clauses, and CostClauseParser already
        // has its own branch for exactly that shape. Splitting it produced a
        // bare "pay [Body]" step and a cost-gate that had lost its cost.
        // Found as a real regression on those two cards while widening this
        // method; a cost verb anywhere before the "and" is the reliable tell
        // (the sentence still carries its "you may" prefix here, so checking
        // only the first word would miss it).
        //
        // "you may SPEND a buff to buff me AND READY ME." (Wildclaw Shaman ogn-147-298, task-151) -
        // the tell is read on the RAW word too: "spend" canonicalises to `lose` (docs/CARDAST.md
        // §2), so the canonical test never saw it and the sentence split into a cost gate whose
        // `then` had lost its second half - "ready me" came out UNGATED, more than the card.
        foreach (array_slice($words, 0, $andIndex) as $token) {
            if (in_array(mb_strtolower($token->canonical ?? $token->raw), ['pay', 'spend'], true)
                || mb_strtolower($token->raw) === 'spend'
            ) {
                return null;
            }
        }

        // "you may DISCARD 1 AND EXHAUST ME to play a ready Reflection unit token there." (Deceiver unl-199-219,
        // task-208, schema 2.178) - the same compound cost, opened by the cost verb 'discard': one "you may" for two
        // components (rule 383.3.b, "immediately following the 'you may'"), then the "to" that separates the cost
        // from what it pays for. Split, the discard became an optional step of its own and the exhaust a MANDATORY
        // gate - another ability. CostClauseParser reads the compound.
        if (in_array('discard', array_slice($canonicalWords, 0, $andIndex), true)
            && in_array('to', array_slice($canonicalWords, $andIndex + 1), true)
        ) {
            return null;
        }

        // "gain control of it AND YOU MAY MAKE NEW CHOICES for it" (Rebuttal ven-152-166) -
        // the second clause may open with its own "you may" before the verb. The check below
        // looks at the word right after the connector, so an optional marker there hid the
        // verb behind it and the whole clause was dropped - on a card whose second half is the
        // reason to play it. The marker is left IN the tokens handed to the wrapper parser,
        // which strips it itself and wraps the result in an `optional`; only this lookahead
        // steps over it.
        $verbAt = $andIndex + 1;
        if (($canonicalWords[$verbAt] ?? null) === 'you' && ($canonicalWords[$verbAt + 1] ?? null) === 'may') {
            $verbAt += 2;
        } elseif (($words[$verbAt] ?? null)?->type === LexicalTokenType::Player) {
            // "They reveal their hand AND YOU CHOOSE a Mind card from it." (Decree of
            // Strength ven-085-166) - the second conjunct has its OWN subject, and a change
            // of subject is the strongest evidence there is that these are two clauses and
            // not one. Stepped over only for the lookahead: the subject stays in the tokens
            // the wrapper parser receives, which is what makes the second effect belong to
            // that player rather than to the ability's default subject.
            $verbAt++;
        }

        $next = $words[$verbAt] ?? null;
        $nextIsVerb = $next !== null && ($next->type === LexicalTokenType::Action
            || ($next->type === LexicalTokenType::Modifier && mb_strtolower($next->canonical ?? $next->raw) === 'give')
            // "choose" is not an Action token at all - the Lexicon folds it into the Target
            // type with canonical 'chosen', the same token "the chosen unit" produces. Read
            // as a type test alone, a whole "and you choose ..." conjunct was invisible.
            || ($next->type === LexicalTokenType::Target && mb_strtolower($next->canonical ?? $next->raw) === 'chosen')
            // "make new choices" has no Lexicon entry at all and arrives as three plain
            // words, so a token-type test alone can never see it as a verb.
            || array_slice($canonicalWords, $verbAt, 3) === ['make', 'new', 'choices']);
        // "DEAL 4 TO that unit AND 1 TO each other enemy unit there." (Crescent Strike
        // unl-072-219) - verb elision under coordination: the second conjunct repeats the
        // argument frame (<amount> to <target>) and leaves the verb to be understood from
        // the first. There is no verb after "and", so the test below rejected the split and
        // the whole second conjunct - the card's area damage - sat in the first node's
        // _unparsedContext.
        //
        // Detected by FRAME MATCH, not by verb name: both conjuncts must read
        // <Number> "to" …, and the first must open with an Action. That is what makes the
        // elision recoverable, and it keeps the branch from being a rule about "deal" that
        // the next card with this shape would not benefit from. The first clause's verb
        // token is prepended to the second and both halves go through the ordinary wrapper
        // parser, so the two nodes are built by the same path and cannot drift.
        if (!$nextIsVerb
            && ($words[0] ?? null)?->type === LexicalTokenType::Action
            && ($words[1] ?? null)?->type === LexicalTokenType::Number
            && ($canonicalWords[2] ?? null) === 'to'
            && ($words[$andIndex + 1] ?? null)?->type === LexicalTokenType::Number
            && ($canonicalWords[$andIndex + 2] ?? null) === 'to'
        ) {
            $firstGapped = $this->wrapperParser->parse(array_slice($words, 0, $andIndex));
            $secondGapped = $this->wrapperParser->parse(
                [$words[0], ...array_slice($words, $andIndex + 1)],
            );
            if (($firstGapped['kind'] ?? null) !== 'unresolved'
                && ($secondGapped['kind'] ?? null) !== 'unresolved'
            ) {
                return [$firstGapped, $secondGapped];
            }
        }

        if (!$nextIsVerb) {
            return null;
        }

        // "LOSE CONTROL of that unit AND RECALL it AT END OF TURN." (Hostile Takeover
        // sfd-202-221) - the delay covers BOTH clauses, so it is stripped before the split
        // and re-applied to the pair. Handled here as well as in
        // parseWithPossiblePronounSubject because this branch runs first and never reaches
        // it; left alone, the trailer stayed in the recall node's _unparsedContext and the
        // card read as losing control immediately.
        $delayUntilEndOfTurn = false;
        $stripped = $this->stripEndOfTurnTrailer($words);
        if ($stripped !== null && $andIndex < count($stripped)) {
            $words = $stripped;
            $delayUntilEndOfTurn = true;
        }

        $firstSubject = null;
        $secondSubject = null;
        $first = $this->parseCoordinatedClause(array_slice($words, 0, $andIndex), $firstSubject);
        $second = $this->parseCoordinatedClause(array_slice($words, $andIndex + 1), $secondSubject);

        // "THEY discard that card AND DRAW 1." (Insightful Investigator unl-135-219), "THEY
        // gain control of this AND RECALL IT." (Glowstone ven-133-166) - subject ellipsis:
        // the second conjunct has no subject of its own because it shares the first's. Both
        // cards used to reach this method with an unresolvable first half, fall through, and
        // get their shared subject from parseWithPossiblePronounSubject instead; once that
        // half became parseable the split started winning the race and dropped the subject
        // from the second action - a silent change of who does the drawing.
        //
        // Only filled when the second clause named nobody: an explicit subject there ("They
        // reveal their hand AND YOU choose…") is a change of subject, not an ellipsis.
        if ($firstSubject !== null && $secondSubject === null
            && ($second['kind'] ?? null) === 'action' && ($second['source'] ?? null) === null
        ) {
            $second['source'] = $firstSubject;
            $second = $this->pointOwnZoneAtSubject($second, $firstSubject);
        }
        // "They reveal THEIR HAND and you choose a Mind card FROM IT." (Decree of Strength
        // ven-085-166) - zone ellipsis, the counterpart of the subject ellipsis just above:
        // "it" is the zone the FIRST conjunct named, and no parser that sees only the second
        // clause can know which zone that is. The wrapper's own "choose" branch requires the
        // target phrase to be fully consumed, so the trailing "from it" made it refuse, the
        // split refused with it, and the card lost both the choice and the "that card" the
        // next sentence refers to.
        //
        // Reads the zone off the sibling rather than guessing a default: if the first clause
        // named none, nothing happens here.
        if (($second['kind'] ?? null) === 'unresolved' && is_array($first['fromZone'] ?? null)) {
            $second = $this->parseChooseFromSiblingZone(
                array_slice($words, $andIndex + 1),
                $first['fromZone'],
            ) ?? $second;
        }

        // "double a unit's Might AND GIVE IT \"[Rainbow][Rainbow]: Ready me.\"" (Dominus
        // ven-142-166) - the halves above are cut from `$words`, which has had PUNCTUATION
        // FILTERED OUT, and the granted ability's cost/effect boundary is a COLON. So the
        // clause arrived at the wrapper already stripped of the one character that identifies
        // it, and no branch could ever have matched.
        //
        // Retried on the ORIGINAL sentence, and only after the filtered attempt failed, so
        // every clause that already parses keeps its exact path. The split point is found by
        // counting non-punctuation tokens up to the connector - the two views of the sentence
        // agree on everything except the punctuation itself.
        if (($second['kind'] ?? null) === 'unresolved') {
            $rawIndex = null;
            $seen = 0;
            foreach ($sentence as $index => $token) {
                if ($token->type === LexicalTokenType::Punctuation) {
                    continue;
                }
                if ($seen === $andIndex) {
                    $rawIndex = $index;
                    break;
                }
                $seen++;
            }
            if ($rawIndex !== null) {
                $retry = $this->wrapperParser->parse(array_slice($sentence, $rawIndex + 1));
                if (($retry['kind'] ?? null) !== 'unresolved') {
                    $second = $retry;
                }
            }
        }

        if (($first['kind'] ?? null) === 'unresolved' || ($second['kind'] ?? null) === 'unresolved') {
            return null;
        }

        if ($delayUntilEndOfTurn) {
            return [$this->delayedUntilEndingStep(['kind' => 'sequence', 'steps' => [$first, $second]])];
        }

        // "THE NEXT TIME YOU PLAY A UNIT THIS TURN, ready it AND [Buff] it." (Nami,
        // Headstrong unl-052-219) - the delay is stated once and covers both clauses, so the
        // second belongs INSIDE it. Split as siblings, the buff happened immediately and to
        // nothing in particular, while the ready waited for the unit.
        //
        // The same reading the caller at the top of parse() already applies when it holds the
        // delayed wrapper itself; here the wrapper is what the first half PARSED TO, which
        // that branch cannot see. The second clause's pronoun is repointed at the same
        // referent the first one uses - it means the same object, and inside the delay the
        // event parameter is the only thing it can be.
        if (($first['kind'] ?? null) === 'delayed' && is_array($first['appliedEffect'] ?? null)
            && ($second['kind'] ?? null) !== 'delayed'
        ) {
            $inner = $first['appliedEffect'];
            $reference = $inner['target']['reference'] ?? null;
            if (is_array($reference)) {
                $second = $this->repointDanglingReferences($second, $reference);
            }
            $first['appliedEffect'] = ['kind' => 'sequence', 'steps' => [$inner, $second]];

            return [$first];
        }

        // "When you conquer here, YOU MAY discard 1 AND channel 1 rune exhausted." (Ruined Monastery
        // rad-166-167, task-215) - one "you may" in front of two coordinated instructions decides BOTH (rule
        // 383.3.a.3: decided on resolution, once): split as siblings, the discard was the only optional step and
        // the channel came out UNGATED - more than the card. The "may" now wraps the pair; only an action half
        // that names no subject of its own joins it (a change of subject is two decisions), and only one that
        // does not act on what the first half selected: "you may reveal a gear from among them AND DRAW IT"
        // (Ornn, Blacksmith) is the pool selection the engine reads as its own shape, the second half a
        // consequence of the first (359.3.e.14) - left as it was.
        if (($first['kind'] ?? null) === 'optional' && is_array($first['effect'] ?? null)
            && ($first['effect']['kind'] ?? null) === 'action'
            && ($second['kind'] ?? null) === 'action' && ($second['source'] ?? null) === null
            && ($second['target']['reference'] ?? null) === null
            && array_slice($canonicalWords, 0, 2) === ['you', 'may']
        ) {
            return [['kind' => 'optional', 'effect' => ['kind' => 'sequence', 'steps' => [$first['effect'], $second]]]];
        }

        return [$first, $second];
    }

    /**
     * "When combat starts here, THE ATTACKER AND DEFENDER EACH [Add] [E]1."
     * (Threshold of the Gray, ven-166-166, the only corpus card with this
     * shape).
     *
     * A coordinated subject naming the two combat DESIGNATIONS (rule 466.2)
     * rather than objects or a fixed player role, so EffectSubjectParser has
     * nothing to bind. Resolved to 'each_player': at this project's declared
     * 1v1 Duel scope (CLAUDE.md), a combat has exactly one attacker and one
     * defender and they are the two players - the same simplification
     * already applied and documented for Atakhan's "the defender" and for
     * "each opponent".
     *
     * @param list<LexicalToken> $sentence
     * @return array<string, mixed>|null
     */
    private function tryParseAttackerAndDefenderEach(array $sentence): ?array
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (array_slice($canon, 0, 5) !== ['the', 'attacker', 'and', 'defender', 'each']) {
            return null;
        }

        $effect = $this->wrapperParser->parse(array_slice($words, 5));
        if (($effect['kind'] ?? null) !== 'action') {
            return null;
        }
        $effect['source'] = ['role' => 'each_player'];

        return $effect;
    }

    /**
     * "SPEND THIS ENERGY ONLY <restriction>." — what the resource an Add just produced may pay
     * for (Scorn of the Moon unl-197-219 ×3, Butcher of the Sands ven-141-166/ven-190-166,
     * Lux, Crownguard ven-sp6-006).
     *
     * Read as an ordinary effect clause this is a trap, and it sprang on all six cards: the
     * Lexicon folds "spend" and "lose" into ONE Action token, and EffectVerbMap maps that
     * canonical to `spend_buff` (rule 702.2.b — losing a buff), because the only bare "spend"
     * clause previously evidenced was "spend any number of buffs". So every one of these
     * became a buff-spending action with the entire restriction in `_unparsedContext`. The
     * disambiguator is the object: a RESOURCE token right after the verb, which no
     * buff-spending clause has.
     *
     * Rule 166 gives the Rune Pool no notion of earmarked resources, so there is no rules
     * term to reach for here — the restriction is card text, modelled as the
     * `restrict_permission` it plainly is, with `permissionFilter` carrying what varies.
     *
     * @param list<LexicalToken> $sentence
     *
     * @return array<string, mixed>|null
     */
    private function tryParseAddedResourceSpendRestriction(array $sentence): ?array
    {
        $words = array_values(array_filter(
            $sentence,
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        if (($canon[0] ?? null) !== 'lose'
            || ($canon[1] ?? null) !== 'this'
            || ($words[2] ?? null)?->type !== LexicalTokenType::Resource
        ) {
            return null;
        }

        // "Spend this Power TO PLAY units or gear" (Iron Revenant rad-170-167, task-213) - the printing without
        // "only" of the SAME restriction rad-143-167 writes with it (the stance of ADR 0062: two phrasings, one
        // node). Only the "to play" form loses the word; "during showdowns" keeps requiring it.
        if (($canon[3] ?? null) === 'only') {
            $rest = array_slice($canon, 4);
        } elseif (array_slice($canon, 3, 2) === ['to', 'play']) {
            $rest = array_slice($canon, 3);
        } else {
            return null;
        }
        $filter = $this->spendRestrictionFilter($rest);
        if ($filter === null) {
            return null;
        }

        return [
            'kind' => 'modifier',
            'layer' => 'ability',
            'operation' => 'restrict_permission',
            // The player holding the resource, not an object: a Rune Pool is per-player
            // (rule 166.1), so there is nothing else the restriction could attach to.
            'target' => TargetNodeFactory::forReference(['role' => 'controller']),
            'attribute' => null,
            'amount' => null,
            'grantedKeywordId' => null,
            'permissionId' => 'spend_added_resource',
            'permissionFilter' => $filter,
            'duration' => ['kind' => 'permanent', 'condition' => null],
        ];
    }

    /**
     * The three printed restrictions, as SelectorFilterNodes.
     *
     * "during showdowns" is a TIMING restriction with no object to filter, and it reuses the
     * `is_in_showdown` NamedConditionId rather than gaining a field of its own — the same
     * predicate the enum already defines, read here as "the payment happens in a showdown".
     *
     * @param list<string> $rest the canonical words after "only"
     *
     * @return array<string, mixed>|null
     */
    private function spendRestrictionFilter(array $rest): ?array
    {
        $empty = [
            'cardTypeIds' => [], 'tags' => [], 'lacksTags' => [], 'controller' => null,
            'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [],
            'excludes' => null, 'statComparisons' => [], 'hasNamedTag' => null,
        ];

        if ($rest === ['during', 'showdowns']) {
            return ['namedConditions' => ['is_in_showdown']] + $empty;
        }

        // Both remaining forms open "to play <type>"; what follows the type separates them.
        if (($rest[0] ?? null) !== 'to' || ($rest[1] ?? null) !== 'play') {
            return null;
        }

        if (array_slice($rest, 2) === ['spell']) {
            return ['cardTypeIds' => ['spell']] + $empty;
        }

        // "to play UNITS OR GEAR" (Iron Revenant rad-143-167, task-213) - written for X: two or more card types
        // joined by "or", each a play purpose of the same restriction.
        $types = [];
        foreach (array_slice($rest, 2) as $position => $word) {
            if ($position % 2 === 1) {
                if ($word !== 'or') {
                    return null;
                }

                continue;
            }
            if (!in_array($word, ['unit', 'gear', 'spell'], true)) {
                $types = [];
                break;
            }
            $types[] = $word;
        }
        if (count($types) >= 2 && count(array_slice($rest, 2)) === 2 * count($types) - 1) {
            return ['cardTypeIds' => $types] + $empty;
        }

        // "units OR ACTIVATED ABILITIES OF UNITS" - one restriction covering the unit and the
        // abilities it grants, which is what includesAbilities records (schema 2.130, added
        // for Mel's "a spell or ability you control").
        if (array_slice($rest, 2) === ['unit', 'or', 'activate', 'ability', 'of', 'unit']) {
            return ['cardTypeIds' => ['unit'], 'includesAbilities' => true] + $empty;
        }

        return null;
    }

    private function tryParseOptionalDoThis(array $sentence): ?array
    {
        $colonIndex = null;
        foreach ($sentence as $index => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ':') {
                $colonIndex = $index;
                break;
            }
        }
        if ($colonIndex === null || !isset($sentence[$colonIndex + 1])) {
            return null;
        }
        if ($this->canonicalWords(array_slice($sentence, 0, $colonIndex)) !== ['you', 'may', 'do', 'this']) {
            return null;
        }

        // The body may itself be a "Choose X and <verb> it" sentence (Kharox
        // ven-114-166), which only the split helper handles - the ordinary
        // leaf path would see one unrecognisable sentence.
        $body = array_slice($sentence, $colonIndex + 1);
        $chooseThenAction = $this->tryParseTwoClausesJoinedByAnd($body);
        $effect = $chooseThenAction !== null
            ? ['kind' => 'sequence', 'steps' => $chooseThenAction]
            : $this->parseWithPossiblePronounSubject($body);

        // 388.1 (task-199, CardAst 2.174) — « *Reflexive Triggers can be recognized by the phrase "Do
        // this:"* » : the body is a Reflexive Trigger the controller may decline to create, not an
        // instruction resolved inside the ability.
        return ['kind' => 'optional', 'effect' => $effect, 'reflexive' => true];
    }

    private function tryParseStatGrantAmplifier(array $sentence): ?array
    {
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $sentence);
        if (array_slice($canon, 0, 1) !== ['if']) {
            return null;
        }

        $wouldIndex = array_search('would', $canon, true);
        if ($wouldIndex === false || $wouldIndex < 2) {
            return null;
        }
        $sourceWords = array_slice($canon, 1, $wouldIndex - 1);
        $sourcesMatch = $this->targetParser->parse($sourceWords);
        $sourceFilter = $sourcesMatch['target']['filter'] ?? null;
        if ($sourcesMatch === null || !is_array($sourceFilter)
            || ($sourceFilter['includesAbilities'] ?? false) !== true
        ) {
            return null;
        }
        // TargetPhraseParser stops at the "or ability" continuation and never
        // reaches the "you control" suffix behind it (that suffix is read
        // earlier in its own flow, before the type-word connector), so the
        // controller is read here instead of being silently lost.
        $sourceTrailer = array_slice($sourceWords, $sourcesMatch['consumed']);
        if ($sourceTrailer === ['you', 'control']) {
            $sourceFilter['controller'] = 'friendly';
        } elseif ($sourceTrailer !== []) {
            return null;
        }

        $tail = array_slice($canon, $wouldIndex + 1);
        if (array_slice($tail, 0, 3) !== ['give', '-', 'might']) {
            return null;
        }
        $affectingEnd = array_search(',', $tail, true);
        if ($affectingEnd === false || array_slice($tail, 3, 1) !== ['to']) {
            return null;
        }
        // "a unit IT CHOOSES" - the relative clause only restates that the
        // grant has a target, which giving already implies; the object
        // description in front of it is the restriction worth keeping.
        $affectingWords = array_slice($tail, 4, $affectingEnd - 4);
        if (array_slice($affectingWords, -2) === ['it', 'choose']) {
            $affectingWords = array_slice($affectingWords, 0, -2);
        }
        $affectingMatch = $this->targetParser->parse($affectingWords);
        if ($affectingMatch === null || $affectingMatch['consumed'] !== count($affectingWords)) {
            return null;
        }

        $after = array_slice($tail, $affectingEnd + 1);
        if (array_slice($after, 0, 4) !== ['it', 'give', 'a', 'additional']
            || ($after[4] ?? null) !== '-' || !ctype_digit($after[5] ?? '')
            || ($after[6] ?? null) !== 'might' || isset($after[7])
        ) {
            return null;
        }

        return [
            'kind' => 'stat_grant_amplifier',
            'sources' => $sourceFilter,
            'attribute' => 'might',
            'direction' => 'decrease',
            'additionalAmount' => ['kind' => 'constant', 'amount' => (int) $after[5]],
            'affecting' => $affectingMatch['target'],
        ];
    }

    private function tryParseIfPlayedCardListThisTurn(array $sentence): ?array
    {
        // Worked on the PUNCTUATED tokens on purpose: the commas and the
        // final "and" are the item boundaries. Handing the whole run to
        // TargetPhraseParser instead lets it read "a non-token gear and a
        // spell" as ONE target with cardTypeIds=['gear','spell'] - an OR
        // over types, the exact opposite of the AND this sentence states.
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $sentence);
        $lead = array_values(array_filter($canon, static fn (string $w): bool => !in_array($w, [',', '.', '-'], true)));
        if (array_slice($lead, 0, 3) !== ['if', "you've", 'play']) {
            return null;
        }

        $playIndex = array_search('play', $canon, true);
        $thisTurnIndex = array_search('this turn', $canon, true);
        if ($playIndex === false || $thisTurnIndex === false || $thisTurnIndex <= $playIndex) {
            return null;
        }

        $segments = [[]];
        foreach (array_slice($sentence, $playIndex + 1, $thisTurnIndex - $playIndex - 1) as $token) {
            $word = mb_strtolower($token->canonical ?? $token->raw);
            if ($word === ',' || ($token->type === LexicalTokenType::Connector && $word === 'and')) {
                $segments[] = [];
                continue;
            }
            $segments[array_key_last($segments)][] = $word;
        }

        $conditions = [];
        foreach ($segments as $segment) {
            $segment = array_values(array_filter($segment, static fn (string $w): bool => $w !== '-'));
            if ($segment === []) {
                continue;
            }
            $itemMatch = $this->targetParser->parse($segment);
            $filter = $itemMatch['target']['filter'] ?? null;
            // A pronoun/self target carries filter as an empty stdClass, not
            // an array (TargetNodeFactory) - is_array() is the guard the rest
            // of this pipeline uses for that, and it also rejects the
            // filter-less shapes this method has no use for.
            if ($itemMatch === null || !is_array($filter)
                || $itemMatch['consumed'] !== count($segment)
                || ($filter['cardTypeIds'] ?? []) === []
            ) {
                return null;
            }
            $filter['controller'] = 'friendly';
            $conditions[] = [
                'kind' => 'event_occurred', 'eventId' => 'card_played', 'filter' => $filter,
                'scope' => 'this_turn', 'count' => null, 'sourceCardTypeIds' => null, 'phase' => null,
            ];
        }

        // Two or more items is the whole point of this method - a single one
        // is already handled, and better, by InEffectConditionParser.
        $effectTokens = array_slice($sentence, $thisTurnIndex + 1);
        if (count($conditions) < 2 || $effectTokens === []) {
            return null;
        }

        return [
            'kind' => 'conditional',
            'condition' => ['kind' => 'logical', 'op' => 'and', 'conditions' => $conditions],
            'then' => $this->parseWithPossiblePronounSubject($effectTokens),
            'else' => null,
        ];
    }

    private function tryParseIgnoreKeywordWhilePayingOwnCost(array $sentence): ?array
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (($canon[0] ?? null) !== 'ignore' || array_slice($canon, 2) !== ['while', 'paying', 'this', "spell's", 'cost']) {
            return null;
        }

        $keywordId = TermNormalizer::normalize($canon[1] ?? '');
        if ($keywordId === '' || $this->keywordLookup?->isKnownKeywordId($keywordId) !== true) {
            return null;
        }

        return [
            'kind' => 'modifier',
            'layer' => 'ability',
            'operation' => 'ignore_keyword',
            'target' => TargetNodeFactory::forReference(['role' => 'controller']),
            'attribute' => null,
            'amount' => null,
            'grantedKeywordId' => $keywordId,
            'duration' => ['kind' => 'while_paying', 'condition' => null],
        ];
    }

    /**
     * "Play two 1 [M] Recruit unit tokens to your base. If you showed off, PLAY FOUR TO YOUR BASE instead."
     * (Rousing Display rad-127-167, task-224) - rule 158.2's substitution of an earlier instruction, the
     * elliptic way: the replacing branch restates only the COUNT (and, redundantly, the destination) of the
     * tokens the previous step plays (rule 187.1), so it is that same step with another count. Only a
     * `create_token` (bare or repeated) is read, and a stated destination must be the one it already has:
     * anything else stays with the generic parse.
     *
     * @param list<LexicalToken> $thenTokens
     * @param list<array<string, mixed>> $steps
     *
     * @return array<string, mixed>|null
     */
    private function tryParseCountOverrideOfPreviousToken(array $thenTokens, array $steps): ?array
    {
        $previous = $steps === [] ? null : $steps[array_key_last($steps)];
        $token = ($previous['kind'] ?? null) === 'repeat' ? ($previous['effect'] ?? null) : $previous;
        if (!is_array($token) || ($token['kind'] ?? null) !== 'create_token') {
            return null;
        }

        $canon = $this->canonicalWords($thenTokens);
        $counts = ['one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6];
        $count = ctype_digit($canon[1] ?? '') ? (int) $canon[1] : ($counts[$canon[1] ?? ''] ?? null);
        if (($canon[0] ?? null) !== 'play' || $count === null) {
            return null;
        }

        $rest = array_slice($canon, 2);
        $destination = $token['destination'] ?? null;
        $statesItsBase = $rest === ['to', 'your', 'base'] && ($destination['zoneId'] ?? null) === 'base'
            && ($destination['owner']['role'] ?? null) === 'controller';
        if ($rest !== [] && !$statesItsBase) {
            return null;
        }

        return $count === 1 ? $token : ['kind' => 'repeat', 'times' => ['kind' => 'constant', 'amount' => $count], 'effect' => $token];
    }

    /**
     * "Your units have +1 [Might]. If I'm [Empowered], THEY HAVE +2 [MIGHT]
     * INSTEAD." (Rage Amplifier, ven-018-166, the only corpus card with this
     * shape).
     *
     * The grant twin of tryParseCostOverrideOfPreviousModifier above, and
     * for the same reason: "they" points at the class of objects the
     * PRECEDING step's ModifierEffectNode already describes, and no leaf
     * parser can see that far. Only the amount and the direction are re-read
     * from this sentence; the target, attribute and duration are copied, so
     * the two nodes differ exactly where the printed text differs.
     *
     * "instead" gets no node of its own, matching the convention already
     * established for the "X. If C, Y instead." family (LeBlanc, Fragmented
     * unl-172-219): the conditional branch structure carries the override.
     *
     * @param list<LexicalToken> $thenTokens
     * @param list<array<string, mixed>> $steps steps built so far in this sequence
     * @return array<string, mixed>|null
     */
    private function tryParseGrantOverrideOfPreviousModifier(array $thenTokens, array $steps): ?array
    {
        $previous = $steps === [] ? null : $steps[array_key_last($steps)];
        if (($previous['kind'] ?? null) !== 'modifier' || ($previous['layer'] ?? null) !== 'arithmetic') {
            return null;
        }

        // Read with punctuation KEPT, like ModifierGrantParser itself: the
        // Lexer drops a '+' entirely but keeps '-' as a Punctuation token, so
        // the sign is the only thing distinguishing a buff from a debuff and
        // stripping it here would silently turn one into the other.
        $words = ModifierGrantParser::stripPunctuationKeepSigns($thenTokens);
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (($canon[0] ?? null) !== 'they' || !in_array($canon[1] ?? null, ['have', 'has'], true)) {
            return null;
        }

        $pos = 2;
        $operation = 'increase';
        if (($canon[$pos] ?? null) === '-') {
            $operation = 'decrease';
            $pos++;
        }
        if (!ctype_digit($canon[$pos] ?? '') || ($canon[$pos + 1] ?? null) !== ($previous['attribute'] ?? null)) {
            return null;
        }
        $amount = (int) $canon[$pos];
        $pos += 2;
        if (($canon[$pos] ?? null) === 'instead') {
            $pos++;
        }
        if (isset($canon[$pos])) {
            return null;
        }

        $override = $previous;
        $override['operation'] = $operation;
        $override['amount'] = ['kind' => 'constant', 'amount' => $amount];

        return $override;
    }

    private function tryParseBanishOwnZonesThenBurn(array $sentence): ?array
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        if (count($words) !== 8
            || array_slice($canon, 0, 7) !== ['banish', 'your', 'hand', 'and', 'trash', 'then', 'burn']
            || $words[7]->type !== LexicalTokenType::Number
        ) {
            return null;
        }

        $allCardsInZone = static fn (string $zoneId): array => [
            'kind' => 'action', 'effectId' => 'banish', 'amount' => null,
            'target' => [
                'bindingId' => null, 'determiner' => 'all', 'quantity' => null,
                'filter' => ['cardTypeIds' => [], 'tags' => [], 'lacksTags' => [], 'controller' => null,
                    'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [],
                    'excludes' => null, 'statComparisons' => []],
                'zone' => null, 'reference' => null,
            ],
            'source' => null,
            'fromZone' => ['zoneId' => $zoneId, 'owner' => ['role' => 'controller']],
            'toZone' => null, 'resource' => null, 'domain' => null, 'attribute' => null, 'attributeB' => null,
            'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
        ];

        return [
            $allCardsInZone('hand'),
            $allCardsInZone('trash'),
            [
                'kind' => 'action', 'effectId' => 'burn',
                'amount' => ['kind' => 'constant', 'amount' => (int) $words[7]->raw],
                'target' => null, 'source' => null, 'fromZone' => null, 'toZone' => null,
                'resource' => null, 'domain' => null, 'attribute' => null, 'attributeB' => null,
                'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
            ],
        ];
    }

    private function tryParseIfBanishedWithMeThenClear(array $sentence): ?array
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        if (count($words) < 19 || array_slice($canon, 0, 3) !== ['if', 'there', 'are']) {
            return null;
        }
        $matchCount = self::NUMBER_WORDS[$canon[3]] ?? null;
        if ($matchCount === null || !in_array($canon[4] ?? null, ['spell', 'unit', 'gear', 'rune'], true)) {
            return null;
        }
        $cardType = $canon[4];
        if (array_slice($canon, 5, 3) !== ['banish', 'with', 'me']
            || array_slice($canon, 8, 5) !== ['put', 'each', 'in', 'its', 'trash']
            || ($canon[13] ?? null) !== 'channel' || !isset($words[14]) || $words[14]->type !== LexicalTokenType::Number
            || ($canon[15] ?? null) !== 'rune' || array_slice($canon, 16, 2) !== ['and', 'draw']
            || !isset($words[18]) || $words[18]->type !== LexicalTokenType::Number || isset($canon[19])
        ) {
            return null;
        }
        $channelAmount = $words[14]->numericValue ?? (int) $words[14]->raw;
        $drawAmount = $words[18]->numericValue ?? (int) $words[18]->raw;

        $emptyFilter = ['tags' => [], 'lacksTags' => [], 'controller' => null, 'namedConditions' => ['is_banished_with_me'], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => [], 'hasNamedTag' => null];
        $filter = ['cardTypeIds' => [$cardType], ...$emptyFilter];
        $zone = ['zoneId' => 'banishment', 'owner' => ['role' => 'controller']];
        $bareAction = static fn (string $effectId, ?array $target, ?array $amount): array => [
            'kind' => 'action', 'effectId' => $effectId, 'amount' => $amount, 'target' => $target, 'source' => null,
            'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
            'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
            '_unparsedContext' => [],
        ];

        $moveEach = $bareAction('place_in_zone', ['bindingId' => null, 'determiner' => 'each', 'quantity' => null, 'filter' => $filter, 'zone' => $zone, 'reference' => null], null);
        $moveEach['toZone'] = ['zoneId' => 'trash', 'owner' => ['role' => 'controller']];

        $channelAction = $bareAction('channel', ['bindingId' => null, 'determiner' => 'a', 'quantity' => null, 'filter' => ['cardTypeIds' => ['rune'], ...$emptyFilter, 'namedConditions' => []], 'zone' => null, 'reference' => null], ['kind' => 'constant', 'amount' => $channelAmount]);

        $drawAction = $bareAction('draw', null, ['kind' => 'constant', 'amount' => $drawAmount]);

        return [
            'kind' => 'conditional',
            'condition' => [
                'kind' => 'existence', 'negated' => false,
                'target' => ['bindingId' => null, 'determiner' => 'exactly', 'quantity' => ['kind' => 'constant', 'amount' => $matchCount], 'filter' => $filter, 'zone' => $zone],
            ],
            'then' => ['kind' => 'sequence', 'steps' => [$moveEach, $channelAction, $drawAction]],
            'else' => null,
        ];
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
    private function parseChosenPlayerCompoundAction(array $sentence, string $choiceBindingId, string $role = 'chosen_player'): ?array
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
        $chosenAction['source'] = ['role' => $role, 'targetBindingId' => $choiceBindingId];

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

    /**
     * "THE NEXT TIME IT DIES THIS TURN, recall it exhausted instead." — a Delayed Ability
     * watching one already-chosen object for one occurrence of one event.
     *
     * This method used to be a strip: it dropped every word up to the comma and returned the
     * effect alone. Nothing recorded that the effect was conditional, delayed, or one-shot, so
     * Highlander (ogs-020-024) read as "recall the chosen unit" outright — a free recall
     * rather than a death-replacement — and Unlicensed Armory (ogn-023-298), Tactical Retreat
     * (unl-175-219), Noxian Guillotine (ogn-254-298) and Nami, Headstrong (unl-052-219) lost
     * the same window. No diagnostic, no residual text, nothing in the artifact to notice:
     * the clause simply never existed. `docs/CARDAST.md` had it listed as a known nuance
     * "silently lost"; this is the node it was waiting for.
     *
     * DelayedEffectNode already models exactly this, down to the field added for it:
     * `boundTo` (schema 2.101) exists for a delayed ability watching THE SAME object an
     * earlier step chose, rather than a filtered category of future objects — and its own
     * $comment says a filter would be semantically wrong here, since it would also fire for a
     * different unit dying. The binding is left dangling for the antecedent pass in parse()
     * to fill, which is the mechanism "it" already resolves through everywhere else.
     *
     * `quantifier` is 'first' and `scope` is 'this_turn' straight from the words "the NEXT
     * time" and "THIS TURN".
     *
     * Returns the sentence unchanged when the clause is absent, or when its event is not one
     * this maps — "the next time" followed by something unevidenced falls through to the old
     * behaviour rather than being forced into a node.
     *
     * @param list<LexicalToken> $sentence
     *
     * @return array{0: list<LexicalToken>, 1: array<string, mixed>|null} the effect tokens,
     *     and the delayed wrapper to put the parsed effect inside (null if there is none)
     */
    private function splitNextTimeIt(array $sentence): array
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        // "IF IT WOULD DIE THIS TURN, banish it instead." (Smite unl-007-219) - rule 391.3's
        // replacement written with "if" rather than "the next time": "specifying the effect they
        // are replacing at a specific time" is what the modal + "this turn" + the trailing
        // "instead" say together. It used to reach InEffectConditionParser as the SAME negated
        // existence as Disintegrate's "If this kills it, draw 1." - byte for byte, one a 391.3
        // replacement and the other a check read at execution (323.4), which is the collision
        // schema 2.158 was introduced to end for Highlander / Deadly Flourish. All three markers
        // are required, so a bare "if it would die" stays where it was.
        if (array_slice($canon, 0, 5) === ['if', 'it', 'would', 'die', 'this turn']) {
            return $this->splitIfItWouldDieThisTurn($sentence);
        }

        // "Kill it THE NEXT TIME IT TAKES DAMAGE THIS TURN." (Noxian Guillotine ogn-254-298) -
        // the same window clause, written after the effect instead of before it and with no
        // comma to split on. Located by scanning for the phrase rather than by testing
        // position 0, so both orders reach the one builder below.
        $clauseAt = null;
        foreach ($canon as $index => $word) {
            if ($word === 'the' && array_slice($canon, $index, 3) === ['the', 'next', 'time']
                && in_array($canon[$index + 3] ?? null, ['it', 'this'], true)
            ) {
                $clauseAt = $index;
                break;
            }
        }
        if ($clauseAt === null) {
            return [$sentence, null];
        }

        if ($clauseAt > 0) {
            // Trailing form: the effect is everything BEFORE the clause, and the clause runs
            // to the end of the sentence.
            $canon = array_slice($canon, $clauseAt);
            $effectTokens = array_slice($words, 0, $clauseAt);
        } else {
            $commaIndex = null;
            foreach ($sentence as $i => $token) {
                if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                    $commaIndex = $i;
                    break;
                }
            }
            if ($commaIndex === null) {
                return [$sentence, null];
            }
            $effectTokens = array_slice($sentence, $commaIndex + 1);
        }

        // "…recall it exhausted INSTEAD." - the word is one of the two markers rule 391.3 names
        // for a Delayed REPLACEMENT, and it is RECORDED (schema 2.158, `replacesEvent`) before
        // being dropped from the effect tokens. It used to be dropped and nothing else: the
        // comment here claimed "the delayed node about to be built is itself the statement of"
        // the replacement, which is false - Deadly Flourish ("When it dies this turn, play a Gold
        // gear token") and Highlander ("The next time it dies this turn, recall it exhausted
        // instead") produced the SAME node byte for byte, one a 391.2 trigger and the other a
        // 391.3 replacement.
        $replacesEvent = false;
        $lastEffectToken = $effectTokens === [] ? null : $effectTokens[array_key_last($effectTokens)];
        if ($lastEffectToken !== null && mb_strtolower($lastEffectToken->canonical ?? $lastEffectToken->raw) === 'instead') {
            $replacesEvent = true;
            array_pop($effectTokens);
        }

        // "it DIES" lexes as an Event token ('die'); "it TAKES DAMAGE" as the plain word
        // "takes" plus the Action 'damage' - two shapes, verified at the tokenizer, because
        // only one of the two verbs has a Lexicon entry.
        // "the next time it WOULD DIE this turn" (Tactical Retreat unl-175-219) alongside "the
        // next time it DIES this turn" (Highlander) - rule 391.3's replacement phrasing and the
        // plain event phrasing, watching the same event. The modal is the SECOND marker of 391.3
        // ("specifying the effect they are replacing at a specific time"), so it is RECORDED
        // alongside the trailing "instead" rather than skipped: the claim that "the node already
        // says the effect replaces the event" was the very thing the node could not say.
        $verbAt = ($canon[4] ?? null) === 'would' ? 5 : 4;
        if ($verbAt === 5) {
            $replacesEvent = true;
        }
        $eventId = match (true) {
            ($canon[$verbAt] ?? null) === 'die' => 'permanent_killed',
            ($canon[$verbAt] ?? null) === 'takes' && ($canon[$verbAt + 1] ?? null) === 'damage' => 'deal_damage',
            default => null,
        };
        if ($eventId === null) {
            return [$effectTokens, null];
        }

        return [$effectTokens, [
            'kind' => 'delayed',
            'filter' => null,
            'boundTo' => ['role' => 'target_binding', 'targetBindingId' => null],
            'scope' => 'this_turn',
            'quantifier' => 'first',
            'eventId' => $eventId,
            'replacesEvent' => $replacesEvent,
            'appliedEffect' => null,
        ]];
    }

    /**
     * "If it would die this turn, <effect> instead." (Smite unl-007-219) - see the caller.
     *
     * The window is `this_turn` and the quantifier `first`: a replaced death that banishes the
     * unit leaves nothing to die a second time, so `first` and `each` cannot be told apart and
     * `first` is the reading that retires the entry once it has served (`Kill::isReplaced()`).
     * Without the trailing "instead" the sentence is not a replacement and is returned untouched.
     *
     * @param list<LexicalToken> $sentence
     *
     * @return array{0: list<LexicalToken>, 1: array<string, mixed>|null}
     */
    private function splitIfItWouldDieThisTurn(array $sentence): array
    {
        $commaIndex = null;
        foreach ($sentence as $i => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                $commaIndex = $i;
                break;
            }
        }
        if ($commaIndex === null) {
            return [$sentence, null];
        }

        $effectTokens = array_values(array_filter(
            array_slice($sentence, $commaIndex + 1),
            static fn (LexicalToken $t): bool => !($t->type === LexicalTokenType::Punctuation && $t->raw === '.'),
        ));
        $last = $effectTokens === [] ? null : $effectTokens[array_key_last($effectTokens)];
        if ($last === null || mb_strtolower($last->canonical ?? $last->raw) !== 'instead') {
            return [$sentence, null];
        }
        array_pop($effectTokens);

        return [$effectTokens, [
            'kind' => 'delayed',
            'filter' => null,
            'boundTo' => ['role' => 'target_binding', 'targetBindingId' => null],
            'scope' => 'this_turn',
            'quantifier' => 'first',
            'eventId' => 'permanent_killed',
            'replacesEvent' => true,
            'appliedEffect' => null,
        ]];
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
     * Generalizes isIfYouDo to any subject pronoun ("If THEY do," - Dancing
     * Grenade unl-020-219, whose optional cost is paid by "its controller",
     * not "you") - afterIfYouDo already skips exactly 3 words + a comma
     * regardless of which pronoun the middle one is, so no separate
     * "after" method is needed for this case.
     *
     * @param list<LexicalToken> $sentence
     */
    private function isIfPronounDo(array $sentence): bool
    {
        $words = $this->canonicalWords($sentence);

        return ($words[0] ?? null) === 'if' && ($words[2] ?? null) === 'do'
            && in_array($words[1] ?? null, ['you', 'they', 'it'], true);
    }

    /**
     * @param list<LexicalToken> $sentence
     */
    private function isIfYouCant(array $sentence): bool
    {
        $words = $this->canonicalWords($sentence);
        $lead = array_slice($words, 0, 3);

        return $lead === ['if', 'you', "can't"] || $lead === ['if', 'you', "couldn't"];
    }

    /**
     * @param list<LexicalToken> $sentence
     * @return list<LexicalToken>
     */
    private function afterIfYouCant(array $sentence): array
    {
        // Unlike afterIfYouDo (always exactly 3 words: "if"/"you"/"do"),
        // the words between "if you can't/couldn't" and the comma vary -
        // sometimes nothing at all ("If you can't, draw 1." - Mobilize),
        // sometimes a full restatement of the action ("If you couldn't
        // channel 2 runes this way," - Catalyst of Aeons) that carries no
        // new information (the action itself is already 'action' on the
        // ShortfallEffectNode) - skipped by finding the comma directly
        // rather than a fixed word count.
        foreach ($sentence as $i => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                return array_slice($sentence, $i + 1);
            }
        }

        return [];
    }

    /**
     * @param list<LexicalToken> $sentence
     */
    /**
     * "<effect> IF <condition>." — the same conditional as the leading "If <condition>,
     * <effect>" shape, written the other way round.
     *
     * isEmbeddedIf only ever tested position 0, so a sentence that states its effect first
     * never became a conditional at all: the condition stayed in the leaf action's
     * `_unparsedContext` and the effect read as unconditional. "Draw 1 IF YOU HAVE ONE OR
     * FEWER CARDS IN YOUR HAND" (Loose Cannon ogn-251-298 and two reprints) therefore drew
     * unconditionally, and "Kill it IF IT HAS 3 [M] OR LESS" (Lacerate ven-127-166) killed
     * anything. Seven nodes, and the condition each of them dropped is the whole point of the
     * card.
     *
     * Both halves must parse for this to claim the sentence — a real condition from
     * InEffectConditionParser and a non-unresolved effect. That is what keeps it off the
     * sentences where "if" introduces something else: the split is attempted, fails to
     * produce two good halves, and the sentence falls through to the handlers below exactly
     * as before. Split at the FIRST "if" for the same reason a conditional has one condition.
     *
     * @param list<LexicalToken> $sentence
     *
     * @return array<string, mixed>|null
     */
    private function tryParseTrailingIf(array $sentence): ?array
    {
        $words = array_values(array_filter(
            $sentence,
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));

        $ifIndex = null;
        foreach ($words as $index => $token) {
            if ($index > 0 && $token->type === LexicalTokenType::Condition
                && mb_strtolower($token->canonical ?? $token->raw) === 'if'
            ) {
                $ifIndex = $index;
                break;
            }
        }
        if ($ifIndex === null) {
            return null;
        }

        $condition = $this->conditionParser->parse(array_slice($words, $ifIndex + 1));
        if ($condition === null || ($condition['kind'] ?? null) === 'unresolved') {
            return null;
        }

        $thenEffect = $this->parseWithPossiblePronounSubject(array_slice($words, 0, $ifIndex));
        if (($thenEffect['kind'] ?? null) === 'unresolved') {
            return null;
        }

        // "This costs [E]2 less IF YOU CONTROL A MECH." (Production Surge sfd-076-221) - a
        // cost modifier already says "when does the discount apply" in its own fields, and
        // building it was never blocked on this clause: the card resolved correctly before,
        // condition included. Wrapping it in a conditional would replace a working
        // representation with a second one, which is a regression even though the counter
        // does not notice - the only cards this branch should claim are those that were
        // DROPPING the condition.
        if (($thenEffect['kind'] ?? null) === 'cost_modifier') {
            return null;
        }

        [$condition, $thenEffect] = self::bindTheExcludedDesignation($condition, $thenEffect);

        return ['kind' => 'conditional', 'condition' => $condition, 'then' => $thenEffect, 'else' => null];
    }

    /** Task-213 - the fixed literals of the two "each other" participants an earlier pair of steps designates. */
    private const MUTUAL_PARTICIPANTS = ['mutual_participant_1', 'mutual_participant_2'];

    /**
     * A step (action or modifier) that designates ONE described object it has not named yet - an "a/an" target with a
     * filter and no reference, the shape whose binding "each other" can supply (task-213).
     *
     * @param mixed $step
     */
    private function designatesADescribedObject(mixed $step): bool
    {
        $target = is_array($step) ? ($step['target'] ?? null) : null;

        return is_array($step) && in_array($step['kind'] ?? null, ['action', 'modifier'], true)
            && is_array($target) && ($target['bindingId'] ?? null) === null && ($target['reference'] ?? null) === null
            && ($target['determiner'] ?? null) === 'a' && is_array($target['filter'] ?? null);
    }

    /** Task-205 - the fixed literal of `bindForwardChoice()`, never a counter draw. */
    public const FORWARD_CHOICE_BINDING = 'forward_choice_1';

    /**
     * Rule 356.4.b / 355.5 (task-205) - "This costs [2] less IF YOU CHOOSE a Bird, Cat, Dog, or
     * Poro. Play a unit ... from your trash" (Undying Loyalty unl-168-219): a discount whose
     * condition reads what a LATER instruction of the same spell designates. Discounts are applied
     * at step 3 of playing, after the choices of step 2, so the antecedent is forward - the one
     * direction every other antecedent pass of this parser never looks.
     *
     * Bound only for a `conditional` cost modifier whose condition is a `matches_filter` on a
     * dangling `target_binding`, to the FIRST later instruction (action or modifier) that
     * designates a described, unbound target; nothing else moves. The id is a fixed literal
     * (docs/CARDAST.md#discipline-schema).
     *
     * @param array<array<string, mixed>> $steps
     *
     * @return list<array<string, mixed>>
     */
    private static function bindForwardChoice(array $steps): array
    {
        foreach ($steps as $i => $step) {
            $of = $step['condition']['of'] ?? null;

            if (($step['kind'] ?? null) !== 'conditional' || ($step['then']['kind'] ?? null) !== 'cost_modifier'
                || ($step['condition']['kind'] ?? null) !== 'matches_filter' || !is_array($of)
                || ($of['role'] ?? null) !== 'target_binding' || ($of['targetBindingId'] ?? null) !== null
            ) {
                continue;
            }

            foreach (array_slice($steps, $i + 1, null, true) as $j => $later) {
                $target = $later['target'] ?? null;

                if (!in_array($later['kind'] ?? null, ['action', 'modifier'], true) || !is_array($target)
                    || ($target['bindingId'] ?? null) !== null || ($target['reference'] ?? null) !== null
                ) {
                    continue;
                }

                $steps[$j]['target']['bindingId'] = self::FORWARD_CHOICE_BINDING;
                $steps[$i]['condition']['of']['targetBindingId'] = self::FORWARD_CHOICE_BINDING;

                break;
            }
        }

        return array_values($steps);
    }

    /** Task-205 - the fixed literal of `bindTheExcludedDesignation()`, never a counter draw. */
    public const EXCLUDED_DESIGNATION_BINDING = 'excluded_designation_1';

    /**
     * Rule 355.9.b / 420.4.b (task-205) - "Counter a spell if an opponent has played ANOTHER
     * spell this turn" (Crumbling Sands ven-039-166): the condition's turn fact must not count
     * the object the guarded instruction DESIGNATES. `InEffectConditionParser` writes the
     * exclusion as a dangling `target_binding`; this binds it to the designation of the
     * instruction of the same sentence, for whatever instruction designates (an action or a
     * modifier with a described, unbound target) - never for the printed card.
     *
     * The id is a fixed literal (docs/CARDAST.md#discipline-schema): a counter draw here would
     * renumber every artifact after this one. Nothing is bound when the guarded instruction
     * designates nothing: the reference stays dangling, which `report-gaps` shows.
     *
     * @param array<string, mixed> $condition
     * @param array<string, mixed> $then
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private static function bindTheExcludedDesignation(array $condition, array $then): array
    {
        $excludes = $condition['filter']['excludes'] ?? null;
        $target = $then['target'] ?? null;

        if (($condition['kind'] ?? null) !== 'event_occurred' || !is_array($excludes)
            || ($excludes['role'] ?? null) !== 'target_binding' || ($excludes['targetBindingId'] ?? null) !== null
            || !in_array($then['kind'] ?? null, ['action', 'modifier'], true) || !is_array($target)
            || ($target['bindingId'] ?? null) !== null || ($target['reference'] ?? null) !== null
        ) {
            return [$condition, $then];
        }

        $then['target']['bindingId'] = self::EXCLUDED_DESIGNATION_BINDING;
        $condition['filter']['excludes']['targetBindingId'] = self::EXCLUDED_DESIGNATION_BINDING;

        return [$condition, $then];
    }

    private function isEmbeddedIf(array $sentence): bool
    {
        $words = $this->canonicalWords($sentence);

        return ($words[0] ?? null) === 'if';
    }

    /**
     * "THE KILLED UNIT" (359.3.e.14, linked instructions) - the object the previous `kill` step
     * acted on. The marker TargetPhraseParser::KILLED_UNIT is replaced by that step's binding
     * (minted when the step has none); without a kill step before it, it falls back to a plain
     * dangling reference, visible to report-gaps like any other.
     *
     * @param array<array<string, mixed>> $steps
     *
     * @return array<array<string, mixed>>
     */
    private function resolveKilledUnitReferences(array $steps): array
    {
        if (!str_contains(json_encode($steps) ?: '', TargetPhraseParser::KILLED_UNIT)) {
            return $steps;
        }

        $killed = null;

        foreach ($steps as $at => $step) {
            if (($step['kind'] ?? null) === 'action' && ($step['effectId'] ?? null) === 'kill'
                && is_array($step['target'] ?? null) && ($step['target']['reference'] ?? null) === null
            ) {
                if (!is_string($step['target']['bindingId'] ?? null)) {
                    $steps[$at]['target']['bindingId'] = 'binding_' . $this->nextBindingId++;
                }
                $killed = $steps[$at]['target']['bindingId'];

                continue;
            }

            // Without a kill step before it, the marker stays for the caller: a spell whose kill is
            // its ADDITIONAL COST resolves it there (AstAssembler::resolveKilledByCost, task-183).
            $replaced = $killed === null ? $step : $this->replaceKilledUnitMarker($step, $killed);
            if (is_array($replaced)) {
                $steps[$at] = $replaced;
            }
        }

        return $steps;
    }

    /**
     * @param mixed $node
     *
     * @return mixed
     */
    private function replaceKilledUnitMarker($node, ?string $killed)
    {
        if (!is_array($node)) {
            return $node;
        }

        if (($node['targetBindingId'] ?? null) === TargetPhraseParser::KILLED_UNIT) {
            $node['targetBindingId'] = $killed;

            return $node;
        }

        foreach ($node as $key => $value) {
            $node[$key] = $this->replaceKilledUnitMarker($value, $killed);
        }

        return $node;
    }

    /**
     * "For each buff SPENT" - a participle that names what the previous instruction did (359.3.e.14).
     *
     * The closed map is measured: one card of the corpus writes it (Albus Ferros, "spend any number
     * of buffs. For each buff spent, ..."). Any other participle, or a previous step without a
     * binding, leaves the population as the target parser read it.
     *
     * @param list<LexicalToken>        $eachWords
     * @param array<string, mixed>      $eachTarget
     * @param list<array<string, mixed>> $steps
     *
     * @return array<string, mixed>
     */
    private function linkedToThePreviousStep(array $eachWords, array $eachTarget, array &$steps): array
    {
        $last = $eachWords === [] ? null : mb_strtolower(end($eachWords)->raw);
        $at = $steps === [] ? null : array_key_last($steps);
        $previous = $at === null ? null : $steps[$at];

        if ($last !== 'spent'
            || !is_array($previous)
            || ($previous['effectId'] ?? null) !== 'spend_buff'
            || !is_array($previous['target'] ?? null)
        ) {
            return $eachTarget;
        }

        // The spent objects are named by the previous step's binding, minted here when that step
        // did not already carry one - the counter every binding of a run shares.
        $binding = $previous['target']['bindingId'] ?? null;
        if (!is_string($binding)) {
            $binding = 'binding_' . $this->nextBindingId++;
            $steps[$at]['target']['bindingId'] = $binding;
        }

        $eachTarget['reference'] = ['role' => 'target_binding', 'targetBindingId' => $binding];

        return $eachTarget;
    }
    /**
     * "for each unit THIS KILLS" (task-186): the each-target re-pointed at the previous Deal's binding
     * (a fixed literal id when it has none), or null when the clause is anything else.
     *
     * @param list<string>               $eachCanon
     * @param array<string, mixed>       $eachTarget
     * @param array<int|string, mixed>   $steps      mutated in place when a binding is minted
     *
     * @return array<string, mixed>|null
     */
    private function killedByThePreviousStep(array $eachCanon, array $eachTarget, array &$steps): ?array
    {
        $at = $steps === [] ? null : array_key_last($steps);
        $previous = $at === null ? null : $steps[$at];

        if (array_slice($eachCanon, -2) !== ['this', 'kill'] || !is_array($previous)
            || ($previous['effectId'] ?? null) !== 'deal_damage' || !is_array($previous['target'] ?? null)
            || !is_array($steps[$at])
        ) {
            return null;
        }

        $binding = $previous['target']['bindingId'] ?? null;
        if (!is_string($binding)) {
            // A fixed literal, never the run-wide counter (docs/CARDAST.md#discipline-schema).
            $binding = 'killing_deal_1';
            $steps[$at]['target']['bindingId'] = $binding;
        }

        $eachTarget['reference'] = ['role' => 'target_binding', 'targetBindingId' => $binding];

        return $eachTarget;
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
     * Rule 388.1 - does this sentence carry the "do this:" body marker of a Reflexive Trigger?
     *
     * @param list<LexicalToken> $sentence
     */
    private function splitsAtDoThis(array $sentence): bool
    {
        $n = count($sentence);
        for ($i = 0; $i < $n - 2; $i++) {
            if ($sentence[$i]->type !== LexicalTokenType::Punctuation
                && mb_strtolower($sentence[$i]->canonical ?? $sentence[$i]->raw) === 'do'
                && $sentence[$i + 1]->type !== LexicalTokenType::Punctuation
                && mb_strtolower($sentence[$i + 1]->canonical ?? $sentence[$i + 1]->raw) === 'this'
                && $sentence[$i + 2]->type === LexicalTokenType::Punctuation && $sentence[$i + 2]->raw === ':'
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Schema 2.169 (task-191) - "if you revealed X" after this sequence's own reveal of ONE card from
     * among a looked-at pool: a `matches_filter` on that reveal's binding (rule 425.1, the card revealed
     * by this resolution). Any other shape is returned unchanged.
     *
     * @param mixed                     $condition
     * @param list<array<string, mixed>> $steps
     *
     * @return mixed
     */
    private function revealedThisWay(mixed $condition, array $steps): mixed
    {
        if (!is_array($condition) || ($condition['kind'] ?? null) !== 'event_occurred'
            || ($condition['eventId'] ?? null) !== 'reveal' || ($condition['scope'] ?? null) !== 'this_turn'
            || ($condition['count'] ?? null) !== null
        ) {
            return $condition;
        }

        // The pool selection's binding is pinned after the whole sentence list is read
        // (`bindPoolSelection()`), so the reference is left dangling here and filled by the same pass
        // that fills "draw IT" - the one antecedent a pool has.
        $reveals = false;
        foreach ($steps as $step) {
            $action = ($step['kind'] ?? null) === 'optional' ? ($step['effect'] ?? null) : $step;
            if (is_array($action) && ($action['kind'] ?? null) === 'action' && ($action['effectId'] ?? null) === 'reveal'
                && is_array($action['target']['fromAmong'] ?? null)
            ) {
                $reveals = true;
            }
        }

        if (!$reveals) {
            return $condition;
        }

        return [
            'kind' => 'matches_filter',
            'of' => ['role' => 'target_binding', 'targetBindingId' => null],
            'filter' => $condition['filter'],
        ];
    }

    /**
     * Same "condition/each-clause, then effect" split as splitAtFirstComma,
     * but looks for an explicit "do this:" intro FIRST ("Then if you
     * revealed a Bird, Cat, Dog, or Poro, do this: [Buff] a friendly unit."
     * - Ivern, Nurturer unl-051-219/unl-051a-219; "for each unit this
     * kills, do this: Gain 1 XP." - Alpha Strike unl-192-219, the only 2
     * corpus cards with "do this:") - splitAtFirstComma alone would cut at
     * the FIRST comma inside an "X, Y, or Z" list embedded in the
     * condition/each-clause itself, truncating it (found on Ivern: "if you
     * revealed a Bird" only, silently losing ", Cat, Dog, or Poro"). "do
     * this:" is this project's own effect-intro vocabulary (rule text,
     * not part of any condition/count grammar), so finding it explicitly
     * is safe and unambiguous, unlike guessing which comma is the "real"
     * separator. Falls back to the original first-comma behavior when "do
     * this:" is absent (every other embedded-if/for-each sentence in the
     * corpus).
     *
     * @param list<LexicalToken> $sentence
     * @return array{0: list<LexicalToken>, 1: list<LexicalToken>}
     */
    private function splitAtDoThisOrFirstComma(array $sentence): array
    {
        $n = count($sentence);
        for ($i = 0; $i < $n - 2; $i++) {
            $t0 = $sentence[$i];
            $t1 = $sentence[$i + 1];
            $t2 = $sentence[$i + 2];
            if ($t0->type !== LexicalTokenType::Punctuation && mb_strtolower($t0->canonical ?? $t0->raw) === 'do'
                && $t1->type !== LexicalTokenType::Punctuation && mb_strtolower($t1->canonical ?? $t1->raw) === 'this'
                && $t2->type === LexicalTokenType::Punctuation && $t2->raw === ':'
            ) {
                $conditionTokens = array_slice($sentence, 0, $i);
                while ($conditionTokens !== [] && end($conditionTokens)->type === LexicalTokenType::Punctuation) {
                    array_pop($conditionTokens);
                }

                return [$conditionTokens, array_slice($sentence, $i + 3)];
            }
        }

        return $this->splitAtFirstComma($sentence);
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
     * Le « *you may* » que `stripLeadingYouMay()` retire — lu, et non déduit de la longueur.
     *
     * Il existe parce que la 383.3.a en fait une **règle** et non une tournure : sur une capacité
     * déclenchée, « you may » en tête décide si son contrôleur peut la décliner à la finalisation,
     * là où son absence rend son coût de base obligatoire (383.3.b.1). Les deux moitiés doivent
     * donc répondre à la même question sur la même phrase, d'où un prédicat à côté du découpeur
     * plutôt qu'un second découpage qui pourrait en diverger.
     *
     * @param list<LexicalToken> $sentence
     */
    private function leadsWithYouMay(array $sentence): bool
    {
        $words = $this->canonicalWords($sentence);

        return ($words[0] ?? null) === 'you' && ($words[1] ?? null) === 'may';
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

    /**
     * "one you haven't ALREADY chosen" (Curtain Call) - a negation, then "already chosen" closing the
     * restriction, and no "this turn" (schema 2.177, the [Repeat] idiom).
     *
     * @param list<LexicalToken> $restrictionWords
     */
    private function restrictsToModesNotAlreadyChosen(array $restrictionWords): bool
    {
        $raw = array_map(static fn (LexicalToken $t): string => strtolower($t->raw), $restrictionWords);

        if (count($raw) < 3 || array_slice($raw, -2) !== ['already', 'chosen']) {
            return false;
        }

        foreach (array_slice($raw, 0, -2) as $word) {
            if ($word === 'not' || str_ends_with($word, "n't") || str_ends_with($word, "n’t")) {
                return true;
            }
        }

        return false;
    }

    /**
     * Schema 2.163 - does the clause between "Choose one" and the dash bound the choice to the modes
     * NOT chosen THIS TURN? Read on the RAW words (the Lexer canonicalises "chosen" and "turn"
     * differently across the two wordings), and only on the whole idiom: a negation, then
     * "chosen" and the DURATION token "this turn" (one token, verified at the tokenizer) as the
     * clause's last two.
     *
     * @param list<LexicalToken> $restrictionWords
     */
    private function restrictsToModesNotChosenThisTurn(array $restrictionWords): bool
    {
        $raw = array_map(static fn (LexicalToken $t): string => strtolower($t->raw), $restrictionWords);
        $count = count($raw);

        if ($count < 3 || array_slice($raw, -2) !== ['chosen', 'this turn']) {
            return false;
        }

        foreach (array_slice($raw, 0, -2) as $word) {
            if ($word === 'not' || str_ends_with($word, "n't") || str_ends_with($word, "n’t")) {
                return true;
            }
        }

        return false;
    }

    /**
     * "It can't move this turn." (Hunker Down rad-034-167) / "I can't move this turn." (Entrenched Boar
     * rad-026-167, task-210) - rules 421.1 / 447: the restriction sits on the OBJECT that would move, with the
     * object as the sentence's own subject. The same node "They can't move IT this turn" (Vex, Apathetic)
     * already writes - permissionId 'move' on the object, the "Units can't move to base" convention - so a
     * subject pronoun and an object pronoun read the same restriction. "It" is left a DANGLING target_binding
     * for the antecedent pass; "I" is the source itself. Only a bare "this turn" duration is read, and
     * nothing may follow it: any other tail returns null and the sentence keeps its previous path.
     *
     * @param list<LexicalToken> $sentence
     *
     * @return array<string, mixed>|null
     */
    private function tryParseObjectCantMove(array $sentence): ?array
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        if (count($canon) !== 4 || !in_array($canon[0], ['it', 'i'], true) || !in_array($canon[1], ["can't", 'cannot'], true)
            || $canon[2] !== 'move' || $words[3]->type !== LexicalTokenType::Duration || $canon[3] !== 'this turn'
        ) {
            return null;
        }

        $reference = $canon[0] === 'i'
            ? ['role' => 'self']
            : ['role' => 'target_binding', 'targetBindingId' => null];

        return [
            'kind' => 'modifier', 'layer' => 'ability', 'operation' => 'restrict_permission',
            'target' => TargetNodeFactory::forReference($reference),
            'attribute' => null, 'amount' => null, 'grantedKeywordId' => null, 'permissionId' => 'move',
            'duration' => ['kind' => 'this_turn', 'condition' => null],
        ];
    }

    /**
     * "Until your next Ending Phase, you may play that card." (Runeblade Anvil rad-012-167, Akali, Brash
     * rad-015-167, task-210) - rule 420.1.a: a player plays from their hand by default, and this sentence
     * PERMITS the play of one named card from wherever it is (the Banishment a "banish the top card" just put
     * it in, 428.1), for a window that spans turns (317: the window closes as that player's next Ending
     * Phase begins). The permission sits on the CARD - permissionId 'be_played', the right "Ol' Poro"
     * restricts - granted rather than restricted, with the window as its duration
     * ('until_next_ending_phase', schema 2.179). "that card"/"it" is left a DANGLING target_binding for the
     * antecedent pass. The reminder "(You still pay its costs.)" is the absence of any waiver: none is read.
     *
     * @param list<LexicalToken> $sentence
     *
     * @return array<string, mixed>|null
     */
    private function tryParseWindowedPlayPermission(array $sentence): ?array
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        $windows = ['ending phase' => 'until_next_ending_phase'];

        if (array_slice($canon, 0, 3) !== ['until', 'your', 'next'] || !isset($windows[$canon[3] ?? ''])
            || array_slice($canon, 4, 3) !== ['you', 'may', 'play']
            || !in_array(array_slice($canon, 7), [['that', 'card'], ['it']], true)
        ) {
            return null;
        }

        return [
            'kind' => 'modifier', 'layer' => 'ability', 'operation' => 'grant_permission',
            'target' => TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => null]),
            'attribute' => null, 'amount' => null, 'grantedKeywordId' => null, 'permissionId' => 'be_played',
            'duration' => ['kind' => $windows[$canon[3]], 'condition' => null],
        ];
    }
}
