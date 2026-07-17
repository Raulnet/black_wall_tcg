<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;

/**
 * Parses an embedded "if <condition>" clause WITHIN an effect sentence (as
 * opposed to a trigger clause's own leading condition, or the ability-level
 * "While/As <condition>," handled by StaticAbilityParser) into a ConditionNode.
 * Confirmed as the largest sub-pattern in "unrecognized leaf effect": 59 of
 * 178 distinct remaining sentences start with "if".
 *
 * Four sub-patterns, all reusing existing ConditionNode variants rather than
 * inventing a new one:
 *
 *   - "if you paid the additional cost" -> NamedConditionNode('paid_
 *     additional_cost') - by far the most common single phrase (Akshan, Bard
 *     Mercurial, Blast Corps Cadet, Frostcoat Cub, Conscription, Nami,
 *     Pyke Dockside, Sea Monkey, Zaun Punk...), tied to the additional-cost-
 *     to-play family (PlayCostAbilityParser) but appearing here as a
 *     TRIGGERED ability's own condition ("When you play me, if you paid the
 *     additional cost, <effect>"), not paired with a preceding cost sentence.
 *   - "if it's/it is/it was [already] a/an <TYPE>" -> MatchesFilterConditionNode
 *     checking a bound reference's card type.
 *   - "if it's/it is/it was [already] <adjective>" (stunned/equipped/buffed)
 *     -> NamedConditionNode on the same bound reference.
 *   - "if you control/have <target phrase>" -> ExistenceConditionNode.
 *
 * Everything else (numeric comparisons like "if you have exactly 4 cards",
 * "if an opponent's score is within 3 points of the Victory Score", negated
 * "if you couldn't/don't") is surfaced as UnresolvedConditionNode rather than
 * guessed at - each is a real, narrower pattern that would need its own
 * grounding, not safely covered by generalizing from these four.
 */
final class InEffectConditionParser
{
    private const ADJECTIVE_STATE_WORDS = ['stun' => 'is_stunned', 'buff' => 'is_buffed', 'exhaust' => 'is_exhausted', 'ready' => 'is_ready'];

    public function __construct(
        private readonly TargetPhraseParser $targetParser,
    ) {
    }

    /**
     * @param list<LexicalToken> $conditionTokens the tokens between "if" and
     *     the following comma (the "if" token itself already excluded)
     * @return array a ConditionNode-shaped array
     */
    public function parse(array $conditionTokens): array
    {
        $words = array_values(array_filter($conditionTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        if (array_slice($canon, 0, 5) === ['you', 'pay', 'the', 'additional', 'cost']) {
            return [
                'kind' => 'named',
                'conditionId' => 'paid_additional_cost',
                'of' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null],
            ];
        }

        $pos = null;
        if (($canon[0] ?? null) === "it's") {
            $pos = 1;
        } elseif (($canon[0] ?? null) === 'it' && in_array($canon[1] ?? null, ['is', 'was'], true)) {
            $pos = 2;
        }
        if ($pos !== null) {
            if (($canon[$pos] ?? null) === 'already') {
                $pos++;
            }
            $boundReference = ['role' => 'target_binding', 'targetBindingId' => null];

            $rest = array_slice($canon, $pos);
            if (isset(self::ADJECTIVE_STATE_WORDS[$rest[0] ?? null])) {
                return ['kind' => 'named', 'conditionId' => self::ADJECTIVE_STATE_WORDS[$rest[0]], 'of' => $this->asTargetNode($boundReference)];
            }

            $targetMatch = $this->targetParser->parse($rest);
            if ($targetMatch !== null && $targetMatch['target']['filter']['cardTypeIds'] !== []) {
                return [
                    'kind' => 'matches_filter',
                    'of' => $boundReference,
                    'filter' => $targetMatch['target']['filter'],
                ];
            }
        }

        if (($canon[0] ?? null) === 'you' && in_array($canon[1] ?? null, ['control', 'have'], true)) {
            $targetMatch = $this->targetParser->parse(array_slice($canon, 2));
            if ($targetMatch !== null) {
                return ['kind' => 'existence', 'negated' => false, 'target' => $targetMatch['target']];
            }
        }

        return [
            'kind' => 'unresolved',
            'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $words)),
            'reason' => 'embedded "if" condition did not match a recognized shape (paid-additional-cost / type-check / named-state / existence)',
        ];
    }

    /** NamedConditionNode.of is a TargetNode, not a ReferenceNode - wrap the bound reference the same way pronoun targets already do elsewhere. */
    private function asTargetNode(array $reference): array
    {
        return ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null, 'reference' => $reference];
    }
}
