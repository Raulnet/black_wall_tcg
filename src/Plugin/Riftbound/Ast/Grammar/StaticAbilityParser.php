<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;

/**
 * Parses the declarative "<subject> have/has/becomes <grant>" shape that makes
 * up most Static-shape ContentAbility groups (see AbilityShapeClassifier) -
 * the one shape AstAssembler previously always surfaced as Unresolved.
 *
 * Subject parsing tries TargetPhraseParser first (an object description -
 * "Other friendly units", "Units here with [Temporary]", "A unit" - the vast
 * majority of cases), falling back to matchRoleSubject() for the rarer bare
 * plural PLAYER reference ("Opponents can't score points.") - corrected after
 * corpus validation contradicted this class's original assumption that a
 * Static subject is always an object, never a bare player reference.
 *
 * The verb after the subject determines which sub-parser handles the rest:
 * "have"/"has" -> ModifierGrantParser (arithmetic/keyword grants); "cost(s)"
 * -> DynamicCostReductionParser (own_play_cost reductions); anything else ->
 * PermissionModifierParser (the "can"/"can't"/"must"/"don't" family - see its
 * own docblock). "have any number of buffs" is the one case where the verb is
 * "have" but the shape is actually a permission grant, not a normal
 * arithmetic/keyword one - handled by trying PermissionModifierParser as a
 * fallback when ModifierGrantParser can't make sense of what follows "have".
 *
 * A leading "While <condition>," / "As long as <condition>," clause (e.g. "As
 * you play me, ..." or "While I'm at a battlefield, ...") is detected but NOT
 * parsed into a real ConditionNode yet - the in-effect condition parser this
 * would need is the same one flagged as missing since SequenceEffectParser was
 * built (embedded "if"/"otherwise" clauses). Surfaced as a raw prefix on the
 * resulting StaticAbilityNode's condition field via UnresolvedConditionNode
 * rather than dropped.
 */
final class StaticAbilityParser
{
    public function __construct(
        private readonly TargetPhraseParser $subjectParser,
        private readonly ModifierGrantParser $grantParser,
        private readonly PermissionModifierParser $permissionParser,
        private readonly DynamicCostReductionParser $costReductionParser,
        private readonly InEffectConditionParser $conditionParser,
    ) {
    }

    /**
     * A Static ability's subject is usually an object description (see class
     * docblock), but a bare plural PLAYER reference does occur ("Opponents
     * can't score points.", "Opponents can only play units to their base." -
     * confirmed by corpus validation, contradicting what this class originally
     * assumed). Tried only as a fallback when TargetPhraseParser's object
     * match fails.
     *
     * @param list<string> $canonicalWords
     * @return array{reference: array, consumed: int}|null
     */
    private function matchRoleSubject(array $canonicalWords): ?array
    {
        if (($canonicalWords[0] ?? null) === 'opponent') {
            // Lexicon canonicalizes "opponents"/"enemies" -> "opponent" (singular).
            return ['reference' => ['role' => 'all_opponents'], 'consumed' => 1];
        }

        return null;
    }

    /**
     * @param list<LexicalToken> $tokens the whole Static-shape group's tokens
     * @return array a StaticAbilityNode-shaped array, or an unresolved array
     */
    public function parse(array $tokens): array
    {
        [$conditionTokens, $bodyTokens] = $this->splitLeadingCondition($tokens);

        $condition = null;
        if ($conditionTokens !== []) {
            // The leading word (While/As/If) is not part of the condition's
            // own content - InEffectConditionParser expects tokens AFTER it,
            // same shape as an embedded "if" clause within an effect sentence
            // (this is the ability-level counterpart of that same grammar).
            $condition = $this->conditionParser->parse(array_slice($conditionTokens, 1));
        }

        $words = array_values(array_filter($bodyTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canonicalWords = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        $subjectMatch = $this->subjectParser->parse($canonicalWords);
        if ($subjectMatch === null) {
            $roleMatch = $this->matchRoleSubject($canonicalWords);
            if ($roleMatch === null) {
                return [
                    'kind' => 'unresolved',
                    'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $bodyTokens)),
                    'reason' => 'static ability subject did not match a recognized target phrase',
                ];
            }
            // Wrap the role as a TargetNode carrying a reference, same trick
            // TargetPhraseParser's own pronoun handling uses, so the rest of
            // this class's machinery (grant/permission/cost-reduction parsers)
            // can keep working with a single $target shape regardless of
            // whether the subject was an object or a bare player reference.
            $subjectMatch = [
                'target' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null, 'reference' => $roleMatch['reference']],
                'consumed' => $roleMatch['consumed'],
            ];
        }

        $pos = $subjectMatch['consumed'];
        if (($canonicalWords[$pos] ?? null) === 'each') {
            // "Your Equipment EACH give Assault." - redundant emphasis (the
            // subject's determiner is already plural/each-implied from "Your
            // X"), not a second determiner or a verb. Skipped so the real
            // verb ("give"/"have") is found right after.
            $pos++;
        }
        $verb = $canonicalWords[$pos] ?? null;

        if ($verb !== 'have' && $verb !== 'give') {
            // Try the cost-reduction family first ("I/This cost(s) X less...").
            $costModifier = $this->costReductionParser->parse(array_slice($words, $pos));
            if ($costModifier !== null) {
                return ['kind' => 'static', 'condition' => $condition, 'modifier' => $costModifier];
            }

            // Not "have"/cost-reduction - try the "can"/"can't"/"must"/"don't"
            // permission family (PermissionModifierParser) before giving up.
            $permission = $this->permissionParser->parse(array_slice($words, $pos), $subjectMatch['target']);
            if ($permission !== null) {
                return ['kind' => 'static', 'condition' => $condition, 'modifier' => $permission];
            }

            return [
                'kind' => 'unresolved',
                'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $bodyTokens)),
                'reason' => 'static ability verb after subject was not have/has, and did not match the cost-reduction or can/can\'t/must/don\'t permission catalogs either',
            ];
        }
        $pos++;

        $grantTokens = array_slice($words, $pos);
        $grants = $this->grantParser->parse($grantTokens, $subjectMatch['target']);

        if (count($grants) === 1 && ($grants[0]['kind'] ?? null) === 'modifier') {
            return ['kind' => 'static', 'condition' => $condition, 'modifier' => $grants[0]];
        }

        if (count($grants) > 1 && array_reduce($grants, static fn (bool $ok, array $g): bool => $ok && ($g['kind'] ?? null) === 'modifier', true)) {
            // Multi-keyword grant ("have Shield and Tank") - StaticAbilityNode.modifier
            // accepts an EffectNode, so a Sequence of ModifierEffectNode steps is
            // valid (rule 803: even simultaneous grants have an execution order).
            return ['kind' => 'static', 'condition' => $condition, 'modifier' => ['kind' => 'sequence', 'steps' => $grants]];
        }

        // "have" followed by something the normal grant parser could not
        // resolve - try the permission catalog's special case ("have any
        // number of buffs") before giving up.
        $permission = $this->permissionParser->parse(array_slice($words, $pos - 1), $subjectMatch['target']);
        if ($permission !== null) {
            return ['kind' => 'static', 'condition' => $condition, 'modifier' => $permission];
        }

        return [
            'kind' => 'unresolved',
            'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $bodyTokens)),
            'reason' => 'grant after have/has did not resolve to (a sequence of) ModifierEffectNode',
        ];
    }

    /**
     * @param list<LexicalToken> $tokens
     * @return array{0: list<LexicalToken>, 1: list<LexicalToken>}
     */
    private function splitLeadingCondition(array $tokens): array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($words === []) {
            return [[], $tokens];
        }
        $first = mb_strtolower($words[0]->canonical ?? $words[0]->raw);
        if (!in_array($first, ['while', 'as', 'if'], true)) {
            return [[], $tokens];
        }

        foreach ($tokens as $i => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                return [array_slice($tokens, 0, $i), array_slice($tokens, $i + 1)];
            }
        }

        return [[], $tokens];
    }
}
