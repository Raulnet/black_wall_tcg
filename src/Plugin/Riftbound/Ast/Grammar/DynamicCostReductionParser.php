<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;

/**
 * Parses "I/This cost(s) <reduction> less [for each <target>][, to a minimum
 * of <reduction>]" into a CostModifierNode - the third distinct Static-shape
 * sub-pattern, alongside the "have"/"has" grant (ModifierGrantParser) and the
 * "can"/"can't"/"must"/"don't" permission family (PermissionModifierParser).
 * Confirmed by 21 corpus cards.
 *
 * A leading "If <condition>," (Find Your Center, Production Surge, Spoils of
 * War, Undying Loyalty) is already stripped by StaticAbilityParser's
 * splitLeadingCondition before this class ever sees the tokens - no extra
 * handling needed here for that case.
 *
 * Deliberately NOT handled (returns null, caller surfaces Unresolved):
 *
 *   - A reduction spanning MULTIPLE resource symbols (Master Yi, Unstoppable:
 *     "[E4][Calm][Calm]") - CostModifierNode.reductionPerMatch is a single
 *     ResourceCostNode; a multi-symbol reduction does not fit without a
 *     schema change not made today.
 *   - "for each card you've played this turn" (Battering Ram) / "for each
 *     Energy it costs" (Atakhan, linkedCostBinding's intended case) - counting
 *     actions-this-turn or a sacrificed object's own cost is different from
 *     counting present objects matching a filter (TargetPhraseParser's
 *     territory); only the plain filtered-object count ("for each of your
 *     [Mighty] units", "for each card in your trash") is handled.
 *   - A reduction applying to something OTHER than this card's own play cost
 *     (Bashful Bloom: "This ability costs [1] less..." - an activated
 *     ability's cost, not the card's; Ornn's Forge: another object's cost;
 *     Marai Spire: a category of costs "friendly Repeat costs") - appliesTo
 *     is fixed to 'own_play_cost' here; the others need their subject/target
 *     resolved differently, not attempted today.
 */
final class DynamicCostReductionParser
{
    public function __construct(
        private readonly TargetPhraseParser $targetParser,
    ) {
    }

    /**
     * @param list<LexicalToken> $bodyTokens tokens after the subject ("I"/
     *     "This") has already been consumed by the caller
     * @return array|null a CostModifierNode-shaped array, or null if this
     *     is not the cost-reduction pattern at all
     */
    public function parse(array $bodyTokens): ?array
    {
        $words = array_values(array_filter($bodyTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($words === [] || !in_array(mb_strtolower($words[0]->raw), ['cost', 'costs'], true)) {
            return null;
        }

        $i = 1;
        $count = count($words);
        if ($i >= $count || $words[$i]->type !== LexicalTokenType::Symbol) {
            return null;
        }
        // Single-symbol reduction only (see docblock) - a second consecutive
        // symbol means a multi-resource reduction this class does not support.
        if ($i + 1 < $count && $words[$i + 1]->type === LexicalTokenType::Symbol) {
            return null;
        }
        $reduction = $this->symbolToResourceCost($words[$i]);
        $i++;

        if ($i >= $count || mb_strtolower($words[$i]->canonical ?? $words[$i]->raw) !== 'less') {
            return null;
        }
        $i++;

        $countedBy = null;
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), array_slice($words, $i));
        if (array_slice($canon, 0, 2) === ['for', 'each']) {
            $targetMatch = $this->targetParser->parse(array_slice($canon, 2));
            if ($targetMatch === null) {
                return null;
            }
            $countedBy = ['kind' => 'count', 'of' => $targetMatch['target']];
            $i += 2 + $targetMatch['consumed'];
        }

        $minimumCost = null;
        $rest = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), array_slice($words, $i));
        if (array_slice($rest, 0, 3) === ['to', 'a', 'minimum']
            && ($rest[3] ?? null) === 'of'
        ) {
            $minSymbolIndex = $i + 4;
            if ($minSymbolIndex < $count && $words[$minSymbolIndex]->type === LexicalTokenType::Symbol) {
                $minimumCost = $this->symbolToResourceCost($words[$minSymbolIndex]);
            }
        }

        return [
            'appliesTo' => 'own_play_cost',
            'reductionPerMatch' => $reduction,
            'countedBy' => $countedBy,
            'minimumCost' => $minimumCost,
            'linkedCostBinding' => null,
        ];
    }

    private function symbolToResourceCost(LexicalToken $symbolToken): array
    {
        $isEnergy = str_starts_with($symbolToken->raw, ':rb_energy_');

        return [
            'kind' => 'resource',
            'resource' => $isEnergy ? 'energy' : 'power',
            'amount' => $isEnergy ? ($symbolToken->numericValue ?? 1) : 1,
            'domain' => ($isEnergy || $symbolToken->canonical === null || $symbolToken->canonical === 'rune_any')
                ? null
                : (str_starts_with($symbolToken->canonical, 'rune_') ? substr($symbolToken->canonical, 5) : null),
        ];
    }
}
