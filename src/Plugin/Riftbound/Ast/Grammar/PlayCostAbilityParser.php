<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;

/**
 * Parses "You may <cost> as an additional cost[ to play me].[ <consequence
 * sentence>]" - confirmed as the SINGLE LARGEST sub-pattern in the whole
 * Static-shape backlog (11+ corpus cards: Akshan, Bard, Blast Corps Cadet,
 * Nami, Frostcoat Cub, Pyke Dockside Butcher, Sea Monkey, Safety Inspector,
 * Zaun Punk, Crescent Guardian, Poppy, Brazen Buccaneer, Clockwork Keeper,
 * Commander Ledros, Kraken Hunter...). Produces an AdditionalCostAbilityNode
 * with keywordId=null (a bare additional cost, no KeywordDictionary entry
 * involved - unlike Repeat/Accelerate, which KeywordAbilityResolver handles).
 *
 * Reuses CostClauseParser.parseSegment() for the cost itself - the same
 * segment classifier used for Activated-ability costs and Repeat/Accelerate's
 * trailers, not a fourth copy.
 *
 * Two consequence shapes, both optional (most corpus cards have NEITHER - the
 * mere act of paying enables playing the card, nothing more is stated):
 *
 *   - "If you do, <effect>." -> the consequence is an EffectNode, parsed via
 *     SequenceEffectParser (e.g. Crescent Guardian: "If you do, I enter
 *     ready.").
 *   - "Reduce my cost by <resource>[ for each <target>]." -> the consequence
 *     is a CostModifierNode, reusing the same node built for Static's
 *     "I cost X less" family rather than a third cost-reduction shape. The
 *     "for each X" target is best-effort: if it cannot be resolved (e.g.
 *     "for each killed this way" has no explicit noun to parse, referring
 *     back implicitly to whatever the additional cost killed), the whole
 *     consequence falls back to an UnresolvedEffectNode rather than silently
 *     guessing whether the reduction is fixed or scaled - that distinction
 *     matters and should not be invented.
 */
final class PlayCostAbilityParser
{
    private int $nextBindingId = 1;

    public function __construct(
        private readonly CostClauseParser $costParser,
        private readonly TargetPhraseParser $targetParser,
        private readonly SequenceEffectParser $sequenceParser,
        private readonly DynamicCostReductionParser $costReductionParser,
    ) {
    }

    /**
     * Assigns a fresh bindingId to a cost choice's own target, when it has
     * one - so "for each killed this way" (Commander Ledros) can reference
     * back to it in the consequence sentence, the same binding mechanism
     * SequenceEffectParser's Choose steps already use for later pronouns.
     * Harmless when nothing ends up referencing it (an unused bindingId
     * field, same as an unused Choose binding).
     */
    private function bindCostChoiceTarget(array $costChoice): array
    {
        if (isset($costChoice['target']) && is_array($costChoice['target']) && ($costChoice['target']['bindingId'] ?? null) === null) {
            $costChoice['target']['bindingId'] = 'cost_binding_' . $this->nextBindingId++;
        }

        return $costChoice;
    }

    /**
     * @param list<LexicalToken> $tokens the whole Static-shape group's tokens
     * @return array|null an AdditionalCostAbilityNode-shaped array, or null if
     *     this is not the "You may ... as an additional cost" pattern at all
     */
    public function parse(array $tokens): ?array
    {
        return $this->parseInternal($tokens)['ability'] ?? null;
    }

    /**
     * Same match as parse(), but ALSO reports the tokens left over after the
     * cost clause (+ its optional consequence sentence) - needed when this
     * leading clause is reached from a SPELL's own effect text (Wallop, Call
     * to Glory: "As you play this, you may <cost> as an additional cost. If
     * you do, <effect>. <the spell's own remaining effect sentences>.")
     * rather than being the WHOLE content of a Static-shape group the way
     * every other caller of this class uses it (a permanent's "As you play
     * ME..." ability has nothing else after it to hand back).
     *
     * @param list<LexicalToken> $tokens
     * @return array{ability: array, remainder: list<LexicalToken>}|null
     */
    public function parseWithRemainder(array $tokens): ?array
    {
        return $this->parseInternal($tokens);
    }

    /**
     * @param list<LexicalToken> $tokens
     * @return array{ability: array, remainder: list<LexicalToken>}|null
     */
    private function parseInternal(array $tokens): ?array
    {
        $sentences = $this->splitIntoSentences($tokens);
        if ($sentences === []) {
            // Empty or punctuation-only content (e.g. a card with blank
            // rules.text still reaching this parser as a Static-shape group) -
            // not this parser's concern, let the caller fall through.
            return null;
        }
        $first = array_values(array_filter($sentences[0], static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $first);

        // "As an additional cost to play me/this, <cost>." - the leading-
        // marker mirror of "You may <cost> as an additional cost...": the cost
        // clause comes AFTER this prefix, in the same sentence, not before "as
        // an additional cost" and not in a separate "you may" sentence. "me"
        // is a permanent (Cruel Patron, Legion Quartermaster, Stalking Wolf);
        // "this" is a SPELL (Heedless Resurrection, Sacrifice, Meditation),
        // reached here via AstAssembler::buildSpellEffectAbility instead of a
        // Static-shape group - previously never matched (the prefix hard-coded
        // "me"), so a spell's play-time additional cost was silently flattened
        // into its RESOLUTION effect (a cost_gated / a plain kill action) with
        // additionalCost left null, confusing rule 349's play phase with the
        // spell's resolution - the "silent-but-wrong" class of bug this
        // project keeps finding. Rule 356 distinguishes MANDATORY additional
        // costs from OPTIONAL ("you may") ones; that distinction is now carried
        // by the 'optional' flag (essential for the engine's legal-move
        // generator - only an optional cost creates a "pay / don't pay" branch
        // at play time).
        if (array_slice($canon, 0, 6) === ['as', 'a', 'additional', 'cost', 'to', 'play']
            && in_array($canon[6] ?? null, ['me', 'this'], true)
        ) {
            $pronoun = $canon[6];
            $afterMarker = array_slice($first, 7);
            $afterMarkerCanon = array_slice($canon, 7);

            // Optional leading form "...to play this, you may <cost>. If you
            // do, <effect>. Otherwise, <effect>." (Meditation) - the "you may"
            // makes the cost optional, and the "If you do/Otherwise" is the
            // SPELL'S OWN effect (a conditional on paid_additional_cost, built
            // downstream by SequenceEffectParser from the remainder), NOT a
            // cost-local consequence.
            $optional = ($afterMarkerCanon[0] ?? null) === 'you' && ($afterMarkerCanon[1] ?? null) === 'may';
            $costTokens = $optional ? array_slice($afterMarker, 2) : $afterMarker;

            $costResult = $this->costParser->parseSegment($costTokens);
            if ($costResult === [] || $costResult[0]['kind'] === 'unresolved') {
                return null;
            }
            $costChoice = $this->bindCostChoiceTarget($costResult[0]);

            if ($optional) {
                // The whole "If you do, X. Otherwise, Y." effect stays in the
                // remainder for the effect builder - never consumed here.
                $consumedSentences = 1;
                $consequence = null;
            } elseif ($pronoun === 'me') {
                // Permanent: unchanged behavior - a lone trailing sentence is
                // this cost's own consequence (a permanent's Static-shape group
                // has no separate main effect after the cost).
                $consumedSentences = count($sentences) > 1 ? 2 : 1;
                $consequence = $consumedSentences === 2 ? $this->parseConsequence($sentences[1], $costChoice) : null;
            } else {
                // Spell ("play this"), MANDATORY cost: the sentences after the
                // cost are the SPELL'S OWN effect, not a consequence - only
                // consume the next one as a consequence if it actually resolves
                // to a real consequence shape (the same guard the "you may ...
                // as an additional cost" spell path below applies, to avoid
                // swallowing the spell's main effect - Heedless Resurrection,
                // Sacrifice both keep their effect this way).
                $consumedSentences = 1;
                $consequence = null;
                if (count($sentences) > 1) {
                    $candidateConsequence = $this->parseConsequence($sentences[1], $costChoice);
                    if (($candidateConsequence['kind'] ?? null) !== 'unresolved') {
                        $consequence = $candidateConsequence;
                        $consumedSentences = 2;
                    }
                }
            }

            return [
                'ability' => [
                    'kind' => 'additional_cost',
                    'optional' => $optional,
                    'keywordId' => null,
                    'costChoices' => [$costChoice],
                    'consequence' => $consequence,
                ],
                'remainder' => $this->remainderAfterSentences($tokens, $consumedSentences),
            ];
        }

        // "As you play me, you may discard 1 as an additional cost. If you
        // do, reduce my cost by [1]." (Brazen Buccaneer, Clockwork Keeper,
        // Commander Ledros) - a THIRD leading phrase for the same "you may
        // X as an additional cost" shape, alongside the bare "You may X..."
        // form and the mandatory "As an additional cost to play me, X" form
        // above. Semantically redundant with "You may..." on its own - "as
        // you play me" just states the obvious (this is about playing the
        // card) - so it is simply skipped rather than given its own separate
        // branch. Found by the user asking specifically about this exact
        // card (ogn-002-298 / Brazen Buccaneer) after this class's own
        // docblock already listed it as a card this parser was SUPPOSED to
        // handle - it never did, because the prefix was never accounted for.
        // "As you play THIS" (Wallop, Call to Glory - both SPELLS, unlike
        // every "...play ME" card above, all permanents) is the identical
        // shape, just with the pronoun a spell's own text uses for itself.
        if (array_slice($canon, 0, 3) === ['as', 'you', 'play'] && in_array($canon[3] ?? null, ['me', 'this'], true)) {
            $first = array_slice($first, 4);
            $canon = array_slice($canon, 4);
        }

        if (($canon[0] ?? null) !== 'you' || ($canon[1] ?? null) !== 'may') {
            return null;
        }

        $asIndex = null;
        for ($i = 2, $n = count($canon); $i + 3 < $n; $i++) {
            if ($canon[$i] === 'as' && in_array($canon[$i + 1], ['a', 'an'], true)
                && $canon[$i + 2] === 'additional' && $canon[$i + 3] === 'cost'
            ) {
                $asIndex = $i;
                break;
            }
        }
        if ($asIndex === null) {
            return null;
        }

        $costTokens = array_slice($first, 2, $asIndex - 2);
        $costResult = $this->costParser->parseSegment($costTokens);
        if ($costResult === [] || $costResult[0]['kind'] === 'unresolved') {
            return null;
        }
        $costChoice = $this->bindCostChoiceTarget($costResult[0]);

        // "You may spend 5 XP as an additional cost to play this. Choose an
        // enemy unit at a battlefield with 3 Might or less. ..." (Conscription,
        // unl-140-219) - unconditionally consuming a second sentence as a
        // "consequence" (below) is only correct for a PERMANENT's Static-
        // shape group, where "most corpus cards have neither" a
        // consequence sentence AT ALL (this class's own docblock) - those
        // groups simply END after the cost clause, so $sentences never has
        // a second entry to wrongly grab. A SPELL's own main effect text
        // (reached via buildSpellEffectAbility, not a Static-shape group)
        // ALWAYS follows the cost clause, so count($sentences) > 1 is true
        // even with no real consequence - previously swallowing the
        // spell's own next sentence into an UnresolvedEffectNode
        // consequence, and permanently losing it (never reaching
        // sequenceParser as the spell's real effect). Only consumed when
        // parseConsequence() actually resolves it to a real shape.
        $consumedSentences = 1;
        $consequence = null;
        if (count($sentences) > 1) {
            $candidateConsequence = $this->parseConsequence($sentences[1], $costChoice);
            if (($candidateConsequence['kind'] ?? null) !== 'unresolved') {
                $consequence = $candidateConsequence;
                $consumedSentences = 2;
            }
        }

        return [
            'ability' => [
                'kind' => 'additional_cost',
                // "You may <cost> as an additional cost" is rule 356's OPTIONAL
                // additional cost by construction (the "you may").
                'optional' => true,
                'keywordId' => null,
                'costChoices' => [$costChoice],
                'consequence' => $consequence,
            ],
            'remainder' => $this->remainderAfterSentences($tokens, $consumedSentences),
        ];
    }

    /**
     * @param list<LexicalToken> $tokens the ORIGINAL, unsliced tokens (still
     *     has punctuation) $sentences was split from
     * @return list<LexicalToken> everything after the Nth sentence-ending
     *     period (empty if there is nothing left, as for every EXISTING
     *     Static-shape caller of this class, where the whole group's content
     *     is fully consumed by the cost + consequence)
     */
    private function remainderAfterSentences(array $tokens, int $sentenceCount): array
    {
        $seen = 0;
        foreach ($tokens as $i => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === '.') {
                $seen++;
                if ($seen === $sentenceCount) {
                    return array_slice($tokens, $i + 1);
                }
            }
        }

        return [];
    }

    /**
     * @param list<LexicalToken> $sentence
     * @param array $costChoice the additional cost this consequence follows -
     *     needed so "for each killed this way" (Commander Ledros) can
     *     reference back to the cost's own (now-bound) target.
     */
    private function parseConsequence(array $sentence, array $costChoice): array
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        if (array_slice($canon, 0, 3) === ['if', 'you', 'do']) {
            $thenWords = array_values(array_filter(
                array_slice($sentence, 3),
                static fn (LexicalToken $t): bool => !($t->type === LexicalTokenType::Punctuation && $t->raw === ','),
            ));

            // "If you do, reduce my cost by X" combines BOTH patterns in one
            // sentence - "if you do" wraps a "reduce my cost by" consequence,
            // not a plain effect. Found by executing Brazen Buccaneer's exact
            // text and seeing the reduction silently become a generic
            // "unrecognized leaf effect" instead of a CostModifierNode.
            $thenCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $thenWords);
            if (array_slice($thenCanon, 0, 4) === ['reduce', 'my', 'cost', 'by']) {
                return $this->parseReduceMyCost($thenWords, $thenCanon, $costChoice);
            }

            // "If you do, ignore this spell's cost." (Wallop, Call to Glory)
            // - rule 356.1.b.1 applied to the ability's OWN base cost, a
            // THIRD "if you do" consequence shape alongside the plain-effect
            // and reduce-my-cost ones above.
            if (array_slice($thenCanon, 0, 4) === ['ignore', 'this', "spell's", 'cost']) {
                return ['kind' => 'waive_own_cost', 'resource' => 'all'];
            }

            // "If you do, I enter ready." (Crescent Guardian, unl-122-219,
            // the only corpus card with this shape) - "enter
            // ready/exhausted" (rule 181.1's entry-state override) is
            // otherwise ONLY ever built by ReplacementAbilityParser as its
            // own top-level ReplacementAbilityNode, which has no way to sit
            // as a nested AdditionalCostAbilityNode.consequence (a plain
            // EffectNode slot). Reuses that SAME parser's exact
            // effectId='ready'/'exhaust' action shape directly here instead
            // - functionally the same override, just applied as this
            // consequence's own effect rather than wrapped in a separate
            // watchedEvent/replacement pair (the "if you do" gating already
            // IS the condition under which entry is overridden, so no
            // watchedEvent is needed to re-express that).
            if (array_slice($thenCanon, 0, 2) === ['i', 'entered_board'] && in_array($thenCanon[2] ?? null, ['ready', 'exhaust'], true) && !isset($thenCanon[3])) {
                return [
                    'kind' => 'action', 'effectId' => $thenCanon[2], 'amount' => null,
                    'target' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null, 'reference' => ['role' => 'self']],
                    'source' => null, 'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
                    'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
                    '_unparsedContext' => [],
                ];
            }

            // "If you do, I cost [E]1 less for each Energy it costs and
            // [O]1 less for each Power it costs." (Atakhan, unl-170-219, the
            // only corpus card with this shape) - a FIFTH "if you do"
            // consequence shape: DynamicCostReductionParser's own "I cost X
            // less..." grammar (normally only reached from a top-level
            // Static ability), fed the killed cost-choice's own bindingId so
            // "it" resolves to the just-sacrificed object (rule 356's own
            // additional-cost target, linkedCostBinding's intended case -
            // see that class's own docblock). Returns either a single
            // CostModifierNode or (Atakhan's own two "and"-joined Energy/
            // Power reductions) a 2-element array - both accepted by
            // AdditionalCostAbilityNode.consequence's single-or-array shape
            // (schema 2.116).
            if (($thenCanon[0] ?? null) === 'i' && in_array($thenCanon[1] ?? null, ['cost', 'costs'], true)
                && isset($costChoice['target']['bindingId'])
            ) {
                $linked = $this->costReductionParser->parse(array_slice($thenWords, 1), $costChoice['target']['bindingId']);
                if ($linked !== null) {
                    return $linked;
                }
            }

            return $this->sequenceParser->parse($thenWords);
        }

        if (array_slice($canon, 0, 4) === ['reduce', 'my', 'cost', 'by']) {
            return $this->parseReduceMyCost($words, $canon, $costChoice);
        }

        // "You may play me to its battlefield (even if you don't have other
        // units there)." (Stalking Wolf, unl-166-219, the only corpus card
        // with this shape) - a FOURTH consequence shape: instead of a
        // follow-up effect or a cost reduction, this WIDENS the play
        // destination itself (rule 355.2) beyond the normal set (the Ambush
        // reminder text on this same card already states the default: "a
        // battlefield where you have units"). "its battlefield" is the
        // killed object's own location, resolved via the SAME bindingId
        // bindCostChoiceTarget() already assigned to the cost's own target -
        // an ActionEffectNode(effectId='play', toZone.location=target_binding)
        // pointed at an explicit destination already overrides the default
        // filtered set, so "even if you don't have other units there" is
        // consumed as a fixed trailing clause rather than modeled as a
        // separate permission (nothing else in the corpus needs that
        // trailer represented on its own).
        if (array_slice($canon, 0, 7) === ['you', 'may', 'play', 'me', 'to', 'its', 'battlefield zone']
            && array_slice($canon, 7) === ['even', 'if', 'you', "don't", 'have', 'other', 'unit', 'there']
            && isset($costChoice['target']['bindingId'])
        ) {
            return [
                'kind' => 'action', 'effectId' => 'play', 'amount' => null,
                'target' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null, 'reference' => ['role' => 'self']],
                'source' => null, 'fromZone' => null,
                'toZone' => [
                    'zoneId' => 'battlefield',
                    'owner' => null,
                    'location' => [
                        'bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null,
                        'reference' => ['role' => 'target_binding', 'targetBindingId' => $costChoice['target']['bindingId']],
                    ],
                ],
                'resource' => null, 'domain' => null,
                'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
                '_unparsedContext' => [],
            ];
        }

        return [
            'kind' => 'unresolved',
            'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $words)),
            'reason' => 'additional-cost consequence was neither "if you do" nor "reduce my cost by" nor "you may play me to its ZONE"',
        ];
    }

    /**
     * @param list<LexicalToken> $words
     * @param list<string> $canon
     * @param array $costChoice the additional cost this consequence follows
     */
    private function parseReduceMyCost(array $words, array $canon, array $costChoice): array
    {
        if (!isset($words[4]) || $words[4]->type !== LexicalTokenType::Symbol) {
            return ['kind' => 'unresolved', 'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $words)), 'reason' => 'reduce-my-cost amount was not a symbol'];
        }
        $isEnergy = str_starts_with($words[4]->raw, ':rb_energy_');
        $reduction = [
            'kind' => 'resource',
            'resource' => $isEnergy ? 'energy' : 'power',
            'amount' => $isEnergy ? ($words[4]->numericValue ?? 1) : 1,
            'domain' => ($isEnergy || $words[4]->canonical === null || $words[4]->canonical === 'rune_any')
                ? null
                : (str_starts_with($words[4]->canonical, 'rune_') ? substr($words[4]->canonical, 5) : null),
        ];

        $countedBy = null;
        if (array_slice($canon, 5, 2) === ['for', 'each']) {
            $rest = array_slice($canon, 7);
            $targetMatch = $this->targetParser->parse($rest);
            if ($targetMatch !== null) {
                $countedBy = ['kind' => 'count', 'of' => $targetMatch['target']];
            } elseif (($rest[0] ?? null) === ($costChoice['kind'] ?? null) && array_slice($rest, 1) === ['this', 'way']
                && isset($costChoice['target']['bindingId'])
            ) {
                // "for each killed this way" (Commander Ledros) - no explicit
                // noun at all, an implicit back-reference to whatever the
                // additional cost itself killed (rest[0]='kill' matches the
                // cost's own 'kind'). Reuses the SAME bindingId
                // bindCostChoiceTarget() already assigned to the cost's own
                // target, rather than re-deriving a filter from scratch -
                // "for each X killed this way" always means "for each object
                // that satisfied THIS additional cost", never a fresh count.
                $countedBy = ['kind' => 'count', 'of' => [
                    'bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null,
                    'reference' => ['role' => 'target_binding', 'targetBindingId' => $costChoice['target']['bindingId']],
                ]];
            } else {
                // No explicit noun AND no recognized back-reference shape -
                // not guessed at; the whole consequence is surfaced as
                // unresolved rather than silently choosing fixed vs scaled.
                return [
                    'kind' => 'unresolved',
                    'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $words)),
                    'reason' => '"for each" target in a reduce-my-cost consequence did not resolve (likely an implicit reference back to the additional cost\'s own target)',
                ];
            }
        }

        return [
            'kind' => 'cost_modifier',
            'appliesTo' => 'own_play_cost',
            'reductionPerMatch' => $reduction,
            'reductionIsChoice' => null,
            'countedBy' => $countedBy,
            'minimumCost' => null,
            'linkedCostBinding' => null,
            'direction' => 'decrease',
        ];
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
}
