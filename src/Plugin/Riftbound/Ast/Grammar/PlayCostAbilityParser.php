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
    public function __construct(
        private readonly CostClauseParser $costParser,
        private readonly TargetPhraseParser $targetParser,
        private readonly SequenceEffectParser $sequenceParser,
    ) {
    }

    /**
     * @param list<LexicalToken> $tokens the whole Static-shape group's tokens
     * @return array|null an AdditionalCostAbilityNode-shaped array, or null if
     *     this is not the "You may ... as an additional cost" pattern at all
     */
    public function parse(array $tokens): ?array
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

        $consequence = null;
        if (count($sentences) > 1) {
            $consequence = $this->parseConsequence($sentences[1]);
        }

        return [
            'kind' => 'additional_cost',
            'keywordId' => null,
            'costChoices' => [$costResult[0]],
            'consequence' => $consequence,
        ];
    }

    /**
     * @param list<LexicalToken> $sentence
     */
    private function parseConsequence(array $sentence): array
    {
        $words = array_values(array_filter($sentence, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        if (array_slice($canon, 0, 3) === ['if', 'you', 'do']) {
            $thenWords = array_values(array_filter(
                array_slice($sentence, 3),
                static fn (LexicalToken $t): bool => !($t->type === LexicalTokenType::Punctuation && $t->raw === ','),
            ));

            return $this->sequenceParser->parse($thenWords);
        }

        if (array_slice($canon, 0, 4) === ['reduce', 'my', 'cost', 'by']) {
            return $this->parseReduceMyCost($words, $canon);
        }

        return [
            'kind' => 'unresolved',
            'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $words)),
            'reason' => 'additional-cost consequence was neither "if you do" nor "reduce my cost by"',
        ];
    }

    /**
     * @param list<LexicalToken> $words
     * @param list<string> $canon
     */
    private function parseReduceMyCost(array $words, array $canon): array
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
            if ($targetMatch === null) {
                // "for each killed this way" has no explicit noun (refers back
                // implicitly to whatever the additional cost killed/discarded) -
                // not guessed at; the whole consequence is surfaced as
                // unresolved rather than silently choosing fixed vs scaled.
                return [
                    'kind' => 'unresolved',
                    'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $words)),
                    'reason' => '"for each" target in a reduce-my-cost consequence did not resolve (likely an implicit reference back to the additional cost\'s own target)',
                ];
            }
            $countedBy = ['kind' => 'count', 'of' => $targetMatch['target']];
        }

        return [
            'appliesTo' => 'own_play_cost',
            'reductionPerMatch' => $reduction,
            'countedBy' => $countedBy,
            'minimumCost' => null,
            'linkedCostBinding' => null,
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
