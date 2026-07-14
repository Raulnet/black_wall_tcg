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
        if ($verb === 'gain') {
            $pos = 2; // consume "gain" + "xp"
        }

        $amount = null;
        if ($pos < count($canonicalWords) && ctype_digit($canonicalWords[$pos])) {
            $amount = ['kind' => 'constant', 'amount' => (int) $canonicalWords[$pos]];
            $pos++;
        }

        $target = null;
        $remaining = array_slice($canonicalWords, $pos);
        // Skip a leading "to"/"a friendly unit" preposition before the target phrase.
        if (($remaining[0] ?? null) === 'to') {
            $remaining = array_slice($remaining, 1);
            $pos++;
        }
        $targetMatch = $this->targetParser->parse($remaining);
        if ($targetMatch !== null) {
            $target = $targetMatch['target'];
            $pos += $targetMatch['consumed'];
        }

        return [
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
            // Trailing words not yet consumed (e.g. "here", "at a battlefield",
            // "this turn") - surfaced rather than discarded, for the zone/
            // duration-parsing stages to consume later.
            '_unparsedContext' => array_map(
                static fn (LexicalToken $t): string => $t->raw,
                array_slice($words, $pos),
            ),
        ];
    }
}
