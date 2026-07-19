<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;

/**
 * Stage 3d of the CardAst generation pipeline: parses a SINGLE, already-isolated
 * effect clause (no "you may" wrapper, no "if" condition, no duration suffix,
 * one sentence - see class docblock on the not-yet-built wrapper stages below)
 * into an ActionEffectNode-shaped array.
 *
 * Handles the direct-action leaf case only: <VERB> [<amount>] [<target>]. Two
 * verb categories are deliberately OUT of scope for this class, each requiring
 * different handling built on top of it rather than inside it:
 *
 *   - "give" (e.g. "give a unit +1 Might", "give me [Assault]") does not map to
 *     an EffectDictionary id at all - it signals a ModifierEffectNode (rules
 *     472.1.c/472.2.b), a structurally different node. Not handled here.
 *   - "choose"/"chosen" (e.g. "Choose a friendly unit.") establishes a target
 *     BINDING for a later sentence to reference via "it"/"them" - it is not an
 *     action with a game effect of its own. Not handled here.
 *
 * NOT YET BUILT (deliberately, to keep this delivery scoped): the wrapper
 * layers that sit above this leaf parser - OptionalEffectNode ("you may..."),
 * CostGatedEffectNode ("...to..."/"...if you do..." - the cost side would reuse
 * CostClauseParser's segment classification), SequenceEffectNode (splitting
 * multi-sentence effects and wiring "it" pronoun references back to earlier
 * Choose bindings), ConditionalEffectNode ("if..."), DurationEffectNode ("this
 * turn"). Each is its own follow-up stage consuming this class's output.
 *
 * Validated in Python against representative samples drawn from the 961
 * single-sentence effect clauses found across Triggered/Activated/Spell
 * abilities in the 952-card corpus (see effect_verb_frequency_against_corpus.py).
 * PHP was not available to execute in the authoring environment; transcribed
 * carefully from the validated Python logic, as with every prior stage.
 */
final class ActionEffectParser
{
    public function __construct(
        private readonly EffectVerbMap $verbMap,
        private readonly TargetPhraseParser $targetParser,
    ) {
    }

    /**
     * @param list<LexicalToken> $clauseTokens a single sentence's tokens, no
     *     leading "you may", no trailing period
     * @return array|null an ActionEffectNode-shaped array, or null if the
     *     leading verb is not recognized (caller should fall back to
     *     UnresolvedEffectNode)
     */
    public function parse(array $clauseTokens): ?array
    {
        $words = array_values(array_filter(
            $clauseTokens,
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));
        if ($words === []) {
            return null;
        }

        $canonicalWords = array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
            $words,
        );

        $verb = $canonicalWords[0];
        $pos = 1;

        if ($verb === 'gain') {
            $effectId = $this->verbMap->matchGain($canonicalWords);
        } else {
            $effectId = $this->verbMap->match($verb);
        }
        if ($effectId === null) {
            return null;
        }
        if ($effectId === 'deal_damage' && ($canonicalWords[$pos] ?? null) === 'damage') {
            // "Deal damage equal to my Might..." (21 corpus cards) - "damage"
            // is a redundant noun right after "deal" here (effectId already
            // says "deal_damage"), not part of the amount itself.
            $pos++;
        }
        $amount = null;
        if ($verb === 'gain') {
            // "gain N XP" is the confirmed real corpus order (number before
            // the word XP), not "gain XP N" - matchGain() already checks
            // both; this extracts the amount from whichever position matched.
            $numberThenXp = ctype_digit($canonicalWords[1] ?? '') && (($canonicalWords[2] ?? null) === 'xp');
            if ($numberThenXp) {
                $amount = ['kind' => 'constant', 'amount' => (int) $canonicalWords[1]];
                $pos = 3;
            } else {
                $pos = 2; // bare "gain XP", no number
            }
        } elseif ($pos < count($canonicalWords) && ctype_digit($canonicalWords[$pos])) {
            $amount = ['kind' => 'constant', 'amount' => (int) $canonicalWords[$pos]];
            $pos++;
        } elseif (array_slice($canonicalWords, $pos, 2) === ['equal', 'to']) {
            // "...equal to my Might" - a dynamic amount via the same
            // StatRefValueNode Sky Splitter needed, just a simpler
            // "POSSESSIVE STAT" shape (no "the highest/lowest... among"
            // aggregation).
            $possessive = $canonicalWords[$pos + 2] ?? null;
            $stat = $canonicalWords[$pos + 3] ?? null;
            $possessiveRef = ['my' => ['role' => 'self'], 'its' => ['role' => 'self'], 'their' => ['role' => 'self'], 'your' => ['role' => 'controller']];
            $stats = ['might', 'xp', 'hand_size', 'energy_cost', 'power_cost'];
            if (isset($possessiveRef[$possessive ?? '']) && in_array($stat, $stats, true)) {
                $amount = [
                    'kind' => 'stat_ref', 'stat' => $stat,
                    'of' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null, 'reference' => $possessiveRef[$possessive]],
                    'aggregation' => null,
                ];
                $pos += 4;
            }
        }

        // "gain 1 XP for each friendly unit" - a scaling factor on the amount,
        // not the effect's target. Mirrors the same "for each" scaling built
        // for ModifierGrantParser's arithmetic grants - reuses BinaryValueNode
        // (multiply) rather than a parallel concept.
        if ($amount !== null && array_slice($canonicalWords, $pos, 2) === ['for', 'each']) {
            $scaleMatch = $this->targetParser->parse(array_slice($canonicalWords, $pos + 2));
            if ($scaleMatch !== null) {
                $amount = ['kind' => 'binary', 'op' => 'multiply', 'left' => $amount, 'right' => ['kind' => 'count', 'of' => $scaleMatch['target']]];
                $pos += 2 + $scaleMatch['consumed'];
            }
        }

        $target = null;
        $remaining = array_slice($canonicalWords, $pos);
        // Skip a leading "to"/"of" preposition before the target phrase -
        // "Deal 3 TO a unit" vs "Gain control OF a spell" (Mystic Reversal).
        if (in_array($remaining[0] ?? null, ['to', 'of'], true)) {
            $remaining = array_slice($remaining, 1);
            $pos++;
        }
        $targetMatch = $this->targetParser->parse($remaining);
        if ($targetMatch !== null) {
            $target = $targetMatch['target'];
            $pos += $targetMatch['consumed'];
        }

        $firstAction = [
            'kind' => 'action',
            'effectId' => $effectId,
            'amount' => $amount,
            'target' => $target,
            'source' => null,
            'fromZone' => null,
            'toZone' => null,
            'resource' => null,
            'domain' => null,
            'attribute' => null,
            'attributeB' => null,
            'enterExhausted' => null,
            '_unparsedContext' => array_map(
                static fn (LexicalToken $t): string => $t->raw,
                array_slice($words, $pos),
            ),
        ];

        // "Draw 1 and channel 1 rune exhausted." (Find Your Center) - a
        // SECOND action joined by "and" within the SAME sentence was only
        // ever kept as raw _unparsedContext strings before, never actually
        // re-parsed into its own action node - found by re-checking a card
        // believed already fixed and noticing its second half never turned
        // into real structure, just leftover text.
        if (($canonicalWords[$pos] ?? null) === 'and') {
            $secondAction = $this->parse(array_slice($words, $pos + 1));
            if ($secondAction !== null) {
                return ['kind' => 'sequence', 'steps' => [$firstAction, $secondAction]];
            }
        }

        return $firstAction;
    }
}
