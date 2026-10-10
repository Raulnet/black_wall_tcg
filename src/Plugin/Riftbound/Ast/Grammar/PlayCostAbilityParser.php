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

    /**
     * Deliberately NOT the same counter as $nextBindingId: both are global to
     * a whole corpus run (bindings only need to be unique within one card),
     * so drawing appliesTo names from the shared sequence would renumber the
     * cost_binding_N of every card parsed after Dragon Roost - a corpus-wide
     * artifact diff saying nothing at all.
     */
    private int $nextAppliesToBindingId = 1;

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
        $sentences = SentenceSplitter::split($tokens);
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

        // "As an additional cost to play A SPELL, you may exhaust me and three friendly units to reduce the cost
        // of that spell by [2]." (Starry-Eyed Songstress rad-151-167 / rad-174-167, task-219) - rule 204.2 /
        // 356.2.b.1 "or another card": an OPTIONAL additional cost a passive offers to OTHER cards (the taxed
        // card is the appliesTo trailer, Dragon Roost's field), whose consequence is a DISCOUNT of that card
        // (356.4.f / 356.4.a) written in the same sentence after "to". Written with existing nodes only.
        $offered = $this->parseOfferedReducingCost($first, $canon);
        if ($offered !== null) {
            return [
                'ability' => $offered,
                'remainder' => $this->remainderAfterSentences($tokens, 1),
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

        // "ANY PLAYER may pay [Rainbow][Rainbow] as an additional cost to play
        // a Dragon." (Dragon Roost, ven-157-166, the only corpus card with a
        // subject other than "you" here) - a BATTLEFIELD offering the cost to
        // everyone, so the payer is not this parser's usual implicit default
        // (the ability's own controller) and has to be stated. Same field
        // name and same null-means-controller convention as
        // CostGatedEffectNode.payer, which solved the identical problem for
        // "its controller may pay X to Y" (Altar of Blood, unl-206-219).
        $subjectLength = 2;
        $payer = null;
        if (($canon[0] ?? null) === 'any' && ($canon[1] ?? null) === 'player' && ($canon[2] ?? null) === 'may') {
            $subjectLength = 3;
            $payer = ['role' => 'any_player'];
        } elseif (($canon[0] ?? null) !== 'you' || ($canon[1] ?? null) !== 'may') {
            return null;
        }

        $asIndex = null;
        for ($i = $subjectLength, $n = count($canon); $i + 3 < $n; $i++) {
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

        $costTokens = array_slice($first, $subjectLength, $asIndex - $subjectLength);
        $costResult = $this->costParser->parseSegment($costTokens);
        if ($costResult === [] || $costResult[0]['kind'] === 'unresolved') {
            return null;
        }
        $costChoice = $this->bindCostChoiceTarget($costResult[0]);

        // A symbol run like "[E]1[Fury]" or "[Rainbow][Rainbow]" parses to
        // SEVERAL CostNodes, all of which must be paid (an AND). Only
        // $costResult[0] was ever kept here, which silently DISCARDED the
        // rest - Blast Corps Cadet (sfd-013-221) recorded "[E]1" alone for
        // "[E]1[Fury]", Akshan (sfd-109-221) one Body rune for two, and
        // Dragon Roost (ven-157-166) one Rainbow for two. Kept as ONE
        // alternative holding a CostNode LIST, since costChoices is an OR of
        // alternatives (see its own $comment) - flattening them into separate
        // entries would have said "pay any ONE of these" instead.
        $andJoinedCost = null;
        if (count($costResult) > 1) {
            $rest = array_slice($costResult, 1);
            foreach ($rest as $node) {
                if (($node['kind'] ?? null) === 'unresolved') {
                    return null;
                }
            }
            $andJoinedCost = array_merge([$costChoice], array_map($this->bindCostChoiceTarget(...), $rest));
        }

        // "...as an additional cost TO PLAY A DRAGON." - every other corpus
        // card ends this trailer with "me"/"this" (the ability's own source),
        // which is the implicit default and stays unrepresented; Dragon Roost
        // taxes a DIFFERENT card instead, so the trailer has to be parsed and
        // carried. Bound so the consequence's "it" has something to point at.
        $appliesTo = $this->parseAppliesToTrailer(array_slice($first, $asIndex + 4));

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
            $candidateConsequence = $this->parseConsequence($sentences[1], $costChoice, $appliesTo);
            if (($candidateConsequence['kind'] ?? null) !== 'unresolved') {
                $consequence = $candidateConsequence;
                $consumedSentences = 2;
            }
        }

        $ability = [
            'kind' => 'additional_cost',
            // "You may <cost> as an additional cost" is rule 356's OPTIONAL
            // additional cost by construction (the "you may").
            'optional' => true,
            'keywordId' => null,
            'costChoices' => [$andJoinedCost ?? $costChoice],
            'consequence' => $consequence,
        ];
        // Both keys added CONDITIONALLY: this node is built for 20+ corpus
        // cards, and an unconditional null default would rewrite every one of
        // their artifacts to say nothing new.
        if ($payer !== null) {
            $ability['payer'] = $payer;
        }
        if ($appliesTo !== null) {
            $ability['appliesTo'] = $appliesTo;
        }

        return [
            'ability' => $ability,
            'remainder' => $this->remainderAfterSentences($tokens, $consumedSentences),
        ];
    }

    /**
     * "As an additional cost to play a spell, you may <cost> to reduce the cost of that spell by <amount>."
     * (Starry-Eyed Songstress, task-219) - see the call site. Null when the sentence is not exactly this shape.
     *
     * @param list<LexicalToken> $first the sentence, punctuation stripped
     * @param list<string> $canon its lower-cased canonical words
     * @return array<string, mixed>|null an AdditionalCostAbilityNode-shaped array
     */
    private function parseOfferedReducingCost(array $first, array $canon): ?array
    {
        if (array_slice($canon, 0, 6) !== ['as', 'a', 'additional', 'cost', 'to', 'play']
            || in_array($canon[6] ?? null, ['me', 'this', null], true)
        ) {
            return null;
        }

        $may = null;
        $reduce = null;
        foreach ($canon as $i => $word) {
            if ($may === null && $word === 'you' && ($canon[$i + 1] ?? null) === 'may') {
                $may = $i;
            } elseif ($may !== null && $word === 'to' && ($canon[$i + 1] ?? null) === 'reduce') {
                $reduce = $i;
                break;
            }
        }

        if ($may === null || $reduce === null
            || array_slice($canon, $reduce + 2, 5) !== ['the', 'cost', 'of', 'that', $canon[6 + 1] ?? '']
            || ($canon[$reduce + 7] ?? null) !== 'by' || count($canon) !== $reduce + 9
            || $first[$reduce + 8]->type !== LexicalTokenType::Symbol
            || !str_starts_with($first[$reduce + 8]->raw, ':rb_energy_')
        ) {
            return null;
        }

        $appliesTo = $this->parseAppliesToTrailer(array_slice($first, 4, $may - 4), bind: false);
        $costs = $this->parseCostAnd(array_slice($first, $may + 2, $reduce - $may - 2));
        if ($appliesTo === null || $costs === null) {
            return null;
        }

        return [
            'kind' => 'additional_cost',
            'optional' => true,
            'keywordId' => null,
            'costChoices' => [count($costs) === 1 ? $costs[0] : $costs],
            'consequence' => [
                'kind' => 'cost_modifier',
                'appliesTo' => 'matching_play_cost',
                'appliesToFilter' => $appliesTo['filter'],
                'reductionPerMatch' => [
                    'kind' => 'resource', 'resource' => 'energy',
                    'amount' => $first[$reduce + 8]->numericValue ?? 1, 'domain' => null,
                ],
                'reductionIsChoice' => null,
                'countedBy' => null,
                'minimumCost' => null,
                'linkedCostBinding' => null,
                'direction' => 'decrease',
            ],
            'appliesTo' => $appliesTo,
        ];
    }

    /**
     * "exhaust me AND three friendly units" - two costs of the same verb joined by "and" (rule 356.7: a compound
     * cost is the sum of its parts), each read by the shared cost parser. Null unless both halves resolve.
     *
     * @param list<LexicalToken> $tokens
     * @return list<array<string, mixed>>|null
     */
    private function parseCostAnd(array $tokens): ?array
    {
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $tokens);
        $and = array_search('and', $canon, true);
        $parts = is_int($and) && $and > 0
            ? [array_slice($tokens, 0, $and), [$tokens[0], ...array_slice($tokens, $and + 1)]]
            : [$tokens];
        $costs = [];

        foreach ($parts as $part) {
            $parsed = $this->costParser->parseSegment($part);
            if (count($parsed) !== 1 || ($parsed[0]['kind'] ?? null) === 'unresolved') {
                return null;
            }
            $costs[] = $parsed[0];
        }

        return $costs;
    }

    /**
     * "...as an additional cost TO PLAY A DRAGON." -> the TargetNode for the
     * card being taxed. Returns null both when the trailer is absent and when
     * it names the ability's own source ("to play me"/"to play this"), which
     * is the implicit default AdditionalCostAbilityNode has always assumed -
     * keeping every existing corpus artifact byte-identical.
     *
     * @param list<LexicalToken> $afterMarker tokens following "as an additional cost"
     */
    private function parseAppliesToTrailer(array $afterMarker, bool $bind = true): ?array
    {
        $words = array_values(array_filter($afterMarker, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        if (array_slice($canon, 0, 2) !== ['to', 'play'] || in_array($canon[2] ?? null, ['me', 'this', null], true)) {
            return null;
        }

        $match = $this->targetParser->parse(array_slice($canon, 2));
        if ($match === null || $match['consumed'] !== count($canon) - 2) {
            return null;
        }

        $target = $match['target'];
        // Not minted when nothing refers back to the taxed card (task-219, Starry-Eyed Songstress): the counter is
        // shared by the whole run, and an id drawn for nothing would renumber every later card (docs/CARDAST.md §4).
        if ($bind) {
            $target['bindingId'] ??= 'additional_cost_card_' . $this->nextAppliesToBindingId++;
        }

        return $target;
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
     * @param array|null $appliesTo the bound TargetNode for the taxed card,
     *     when the cost applies to something other than the ability's own
     *     source - so "they play IT" has a referent (Dragon Roost).
     */
    private function parseConsequence(array $sentence, array $costChoice, ?array $appliesTo = null): array
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        // "If they do, they play it to this battlefield." (Dragon Roost,
        // ven-157-166, the only corpus card with this shape) - the
        // any_player twin of "If you do, ...": "they" is whoever took the
        // pay/don't-pay decision, and "it" is the taxed card the trailer
        // above already bound. Hand-built rather than routed through
        // SequenceEffectParser, which has no visibility into this parser's
        // appliesTo binding and resolves both pronouns to a null
        // targetBindingId - schema-valid but pointing at nothing.
        if (array_slice($canon, 0, 3) === ['if', 'they', 'do']
            && array_slice($canon, 3) === ['they', 'play', 'it', 'to', 'this', 'battlefield zone']
            && isset($appliesTo['bindingId'])
        ) {
            return [
                'kind' => 'action', 'effectId' => 'play', 'amount' => null,
                'target' => TargetNodeFactory::forReference(
                    ['role' => 'target_binding', 'targetBindingId' => $appliesTo['bindingId']],
                ),
                'source' => null, 'fromZone' => null,
                'toZone' => [
                    'zoneId' => 'battlefield',
                    'owner' => null,
                    'location' => TargetNodeFactory::forReference(['role' => 'self']),
                ],
                'resource' => null, 'domain' => null,
                'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
                '_unparsedContext' => [],
            ];
        }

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
                    'target' => TargetNodeFactory::forReference(['role' => 'self']),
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
                'target' => TargetNodeFactory::forReference(['role' => 'self']),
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
            // "for each buff you spend" (Kraken Hunter, ogn-150-298) - the SAME back-reference as
            // "for each killed this way" below, written with its noun: 702.2.b makes a spent buff
            // one counter removed from one unit, so the buffs spent ARE the units this additional
            // cost designated. Tested BEFORE the target parser, which reads "buff you" as "each
            // friendly" and would count every friendly object (a valid node, and a false one -
            // docs/CARDAST.md §2). "spend" canonicalises to `lose`, hence the raw word check.
            $restRaw = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->raw), array_slice($words, 7));
            $spendsTheCostsBuffs = ($costChoice['kind'] ?? null) === 'spend_buff'
                && $restRaw === ['buff', 'you', 'spend']
                && isset($costChoice['target']['bindingId']);
            $targetMatch = $spendsTheCostsBuffs ? null : $this->targetParser->parse($rest);
            if ($spendsTheCostsBuffs) {
                $countedBy = ['kind' => 'count', 'of' => [
                    'bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null,
                    'reference' => ['role' => 'target_binding', 'targetBindingId' => $costChoice['target']['bindingId']],
                ]];
            } elseif ($targetMatch !== null) {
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
            'appliesToFilter' => null,
            'reductionPerMatch' => $reduction,
            'reductionIsChoice' => null,
            'countedBy' => $countedBy,
            'minimumCost' => null,
            'linkedCostBinding' => null,
            'direction' => 'decrease',
        ];
    }

}
