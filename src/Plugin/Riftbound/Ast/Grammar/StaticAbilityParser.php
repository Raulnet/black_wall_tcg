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
 * Subject parsing reuses TargetPhraseParser as-is: a Static ability's subject
 * ("Other friendly units", "Units here with [Temporary]", "A unit") has
 * exactly the same shape as any other target phrase - determiner, optional
 * controller word, card type(s), optional keyword filter. No separate
 * subject-matcher was needed here, unlike TriggerSubjectParser's role/object
 * split, because a Static ability's subject is ALWAYS an object description,
 * never a bare player reference ("You have..." does not occur as a Static
 * ability opener in the corpus).
 *
 * A leading "While <condition>," / "As long as <condition>," clause (e.g. "As
 * you play me, ..." or "While I'm at a battlefield, ...") is detected but NOT
 * parsed into a real ConditionNode yet - the in-effect condition parser this
 * would need is the same one flagged as missing since SequenceEffectParser was
 * built (embedded "if"/"otherwise" clauses). Surfaced as a raw prefix on the
 * resulting StaticAbilityNode's condition field via UnresolvedConditionNode
 * rather than dropped.
 */
final readonly class StaticAbilityParser
{
    public function __construct(
        private TargetPhraseParser  $subjectParser,
        private ModifierGrantParser $grantParser,
    ) {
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
            $condition = [
                'kind' => 'unresolved',
                'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $conditionTokens)),
                'reason' => 'leading While/As/If condition clause not yet parsed into a real ConditionNode',
            ];
        }

        $words = array_values(array_filter($bodyTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canonicalWords = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        $subjectMatch = $this->subjectParser->parse($canonicalWords);
        if ($subjectMatch === null) {
            return [
                'kind' => 'unresolved',
                'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $bodyTokens)),
                'reason' => 'static ability subject did not match a recognized target phrase',
            ];
        }

        $pos = $subjectMatch['consumed'];
        if (($canonicalWords[$pos] ?? null) !== 'have') {
            return [
                'kind' => 'unresolved',
                'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $bodyTokens)),
                'reason' => 'static ability verb after subject was not have/has (become(s)/is/are not yet handled)',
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
