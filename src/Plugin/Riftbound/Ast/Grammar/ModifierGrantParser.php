<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;
use App\Plugin\Riftbound\Ast\Segmentation\KeywordIdLookupInterface;

/**
 * Parses the "grant" part of a modifier sentence - everything AFTER the target
 * is already resolved, shared by both surface forms found in the corpus:
 *
 *   - Imperative, verb-first: "Give <target> <GRANT>" (40 corpus sentences)
 *   - Declarative, subject-first: "<target> have/has/becomes <GRANT>" (the
 *     entire content of most Static-shape abilities)
 *
 * Two grant shapes, both validated against the corpus:
 *
 *   - Arithmetic: "[+|-]N <stat>[, to a minimum/maximum of M <stat>]" e.g.
 *     "+2 Might this turn", "-4 Might this turn, to a minimum of 1 Might".
 *     The sign is a separate Punctuation token ("-4" tokenizes as PUNCT('-'),
 *     NUMBER('4')), not part of the number itself - checked explicitly.
 *   - Keyword grant(s): one or more KeywordDictionary names, joined by "and"
 *     (e.g. "Shield 3 and Tank"), each optionally carrying its own numeric
 *     parameter (Assault 2, Shield 3). Keyword names are NOT in Lexicon.json
 *     (that vocabulary lives in KeywordDictionary only) so this class does its
 *     own case-insensitive KeywordDictionary lookup via KeywordIdLookupInterface,
 *     the same interface AbilitySegmenter already depends on.
 *
 * Returns a LIST because "Shield 3 and Tank" grants two separate keywords -
 * two ModifierEffectNode entries, not one node with two keyword ids.
 */
final class ModifierGrantParser
{
    /**
     * The standard strip-all-punctuation filter every caller applies to a
     * sentence, EXCEPT that a '-' sign sitting immediately before a Number
     * token is kept. parse() below has always checked for that PUNCT('-')
     * to emit operation='decrease' (see the class docblock), but every
     * caller was stripping ALL punctuation first, so the check never fired:
     * all 25 corpus "-N <stat>" debuffs (Give a unit -4 Might..., Stunned
     * enemy units here have -8 Might...) were silently recorded as
     * operation='increase' - a full semantic inversion with zero
     * diagnostics. ('+' needs no such treatment: the Lexer drops it before
     * tokens exist, so a signless number was already correctly 'increase'.)
     *
     * @param list<LexicalToken> $tokens
     * @return list<LexicalToken>
     */
    public static function stripPunctuationKeepSigns(array $tokens): array
    {
        $tokens = array_values($tokens);
        $result = [];
        foreach ($tokens as $i => $token) {
            if ($token->type === LexicalTokenType::Punctuation
                && !($token->raw === '-' && isset($tokens[$i + 1]) && $tokens[$i + 1]->type === LexicalTokenType::Number)
            ) {
                continue;
            }
            $result[] = $token;
        }

        return $result;
    }

    public function __construct(
        private readonly KeywordIdLookupInterface $keywordLookup,
        private readonly TargetPhraseParser $targetParser,
    ) {
    }

    /**
     * @param list<LexicalToken> $tokens tokens after the target has already
     *     been consumed by the caller
     * @param array $target the already-resolved TargetNode-shaped array
     * @return list<array> one or more ModifierEffectNode-shaped arrays, or a
     *     single UnresolvedEffectNode-shaped array if nothing recognized
     */
    public function parse(array $tokens, array $target): array
    {
        $duration = $this->extractTrailingDuration($tokens);
        $tokens = $duration['remaining'];

        $keywordsCopyGrant = $this->tryParseMyKeywordsAndMightGrant($tokens, $target, $duration['duration']);
        if ($keywordsCopyGrant !== null) {
            return $keywordsCopyGrant;
        }

        // "I have +2 Might and [Ganking]." (Sivir, Mercenary sfd-143-221/
        // sfd-143a-221; Level-dependent unl-075-219/unl-047-219; unl-108-219
        // - 5 corpus cards, 3 of them already counted "resolved" before this
        // fix) - tryParseArithmetic has no concept of a trailing "and
        // KEYWORD" continuation (only "to a minimum/maximum of..."/"for
        // each..."), so it silently ignored everything after the Might
        // amount and the keyword grant vanished with ZERO diagnostics - the
        // same "0 diagnostic but semantically wrong" bug class found
        // repeatedly in this pipeline. Stripped here, before arithmetic
        // parsing, so tryParseArithmetic never even sees the trailing words
        // it would have silently dropped.
        $wordsForTrailer = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $trailingKeywordGrant = null;
        $arithmeticTokens = $tokens;
        if (count($wordsForTrailer) >= 2) {
            $lastWord = $wordsForTrailer[count($wordsForTrailer) - 1];
            $secondLastWord = $wordsForTrailer[count($wordsForTrailer) - 2];
            $lastNormalized = mb_strtolower(str_replace('-', '_', $lastWord->raw));
            if (mb_strtolower($secondLastWord->canonical ?? $secondLastWord->raw) === 'and'
                && $this->keywordLookup->isKnownKeywordId($lastNormalized)
            ) {
                $trailingKeywordGrant = [
                    'kind' => 'modifier', 'layer' => 'ability', 'operation' => 'grant_keyword',
                    'target' => $target, 'attribute' => null, 'amount' => null,
                    'grantedKeywordId' => $lastNormalized, 'duration' => $duration['duration'],
                ];
                // Drop the trailing "and KEYWORD" from what arithmetic
                // parsing sees - locate it by TOKEN identity (not just word
                // count) so any punctuation between/around it is dropped too.
                foreach ($tokens as $ti => $t) {
                    if ($t === $secondLastWord) {
                        $arithmeticTokens = array_slice($tokens, 0, $ti);
                        break;
                    }
                }
            }
        }

        // "I have +1 Might AND ENTER READY." (Scorchclaw unl-016-219, Monch
        // unl-035-219 - the latter reaches an identical bail-out in
        // DynamicCostReductionParser instead, for its "cost X less" variant)
        // - the trailing clause is a Replacement-shaped entry-state override
        // (rule 182.1.d/390.3: a unit's default entry state), not a second
        // arithmetic/keyword grant ModifierEffectNode has any operation for.
        // Stripped the same way the trailing "and KEYWORD" case above is
        // (mutually exclusive with it in the corpus - never both), but
        // instead of producing a second 'modifier' grant entry, this appends
        // a marker entry (kind='entry_state') StaticAbilityParser recognizes
        // and pulls out to signal a companion top-level ReplacementAbilityNode
        // is needed - ReplacementAbilityNode's own watchedEvent/replacement
        // structure cannot be embedded as a Sequence step alongside a
        // ModifierEffectNode, so it has to become a SECOND AbilityNode
        // (built by AstAssembler, which owns the ability list) rather than
        // living inside this one's 'modifier'.
        $entryStateEffectId = null;
        if ($trailingKeywordGrant === null && count($wordsForTrailer) >= 3) {
            $tailWords = array_slice($wordsForTrailer, -3);
            $tailCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $tailWords);
            if ($tailCanon === ['and', 'entered_board', 'ready'] || $tailCanon === ['and', 'entered_board', 'exhaust']) {
                $entryStateEffectId = $tailCanon[2];
                foreach ($tokens as $ti => $t) {
                    if ($t === $tailWords[0]) {
                        $arithmeticTokens = array_slice($tokens, 0, $ti);
                        break;
                    }
                }
            }
        }

        $arithmetic = $this->tryParseArithmetic($arithmeticTokens, $target, $duration['duration']);
        if ($arithmetic !== null) {
            if ($entryStateEffectId !== null) {
                return [$arithmetic, ['kind' => 'entry_state', 'effectId' => $entryStateEffectId]];
            }

            return $trailingKeywordGrant !== null ? [$arithmetic, $trailingKeywordGrant] : [$arithmetic];
        }

        $keywordGrants = $this->tryParseKeywordGrants($tokens, $target, $duration['duration']);
        if ($keywordGrants !== []) {
            return $keywordGrants;
        }

        return [[
            'kind' => 'unresolved',
            'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $tokens)),
            'reason' => 'grant did not match a recognized arithmetic or keyword-grant shape',
        ]];
    }

    /**
     * "give a friendly unit my keywords and +[Might] equal to my Might this
     * turn." (Kato the Arm, sfd-112-221, the only corpus card with this
     * shape) - a COMPOUND grant joining two entirely different mechanisms
     * with "and": copying all of the source's currently-active KEYWORDS
     * (become_copy_of, copyScope='keywords_only', schema 2.77 - distinct
     * from grant_ability_pool, which is scoped to Exhaust-cost Activated
     * Abilities specifically, not printed keywords) and a dynamic Might
     * buff sized by the source's OWN current Might (a StatRefValueNode, not
     * a printed number). Neither tryParseArithmetic (expects a leading
     * sign/number) nor tryParseKeywordGrants (expects a leading known
     * KeywordId token) can even start matching "my keywords...", so this is
     * checked first as its own exact skeleton rather than folded into
     * either.
     *
     * @param list<LexicalToken> $tokens
     * @return list<array>|null
     */
    private function tryParseMyKeywordsAndMightGrant(array $tokens, array $target, array $duration): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if ($canon !== ['my', 'keywords', 'and', 'might', 'equal', 'to', 'my', 'might']) {
            return null;
        }

        $selfTarget = TargetNodeFactory::forReference(['role' => 'self']);

        return [
            [
                'kind' => 'modifier', 'layer' => 'ability', 'operation' => 'become_copy_of',
                'target' => $target, 'attribute' => null, 'amount' => null, 'grantedKeywordId' => null,
                'copySource' => $selfTarget, 'copyScope' => 'keywords_only',
                'duration' => $duration,
            ],
            [
                'kind' => 'modifier', 'layer' => 'arithmetic', 'operation' => 'increase',
                'target' => $target, 'attribute' => 'might',
                'amount' => ['kind' => 'stat_ref', 'stat' => 'might', 'of' => $selfTarget, 'aggregation' => null],
                'grantedKeywordId' => null,
                'duration' => $duration,
            ],
        ];
    }

    /**
     * @param list<LexicalToken> $tokens
     */
    private function tryParseArithmetic(array $tokens, array $target, array $duration): ?array
    {
        $i = 0;
        $count = count($tokens);
        $isDecrease = false;

        if ($i < $count && $tokens[$i]->type !== LexicalTokenType::Punctuation
            && mb_strtolower($tokens[$i]->canonical ?? $tokens[$i]->raw) === 'each'
        ) {
            // "Give two friendly units EACH 2 Might" - redundant emphasis
            // (the target already carries the "exactly two" count), not a
            // second determiner or part of the amount itself.
            $i++;
        }

        if ($i + 1 < $count && $tokens[$i]->type !== LexicalTokenType::Punctuation
            && mb_strtolower($tokens[$i]->canonical ?? $tokens[$i]->raw) === 'a'
            && $tokens[$i + 1]->type !== LexicalTokenType::Punctuation
            && mb_strtolower($tokens[$i + 1]->canonical ?? $tokens[$i + 1]->raw) === 'additional'
        ) {
            // "I have AN ADDITIONAL +1 Might." (Wizened Elder) - redundant
            // emphasis (this modifier is on top of the unit's base stat),
            // not a separate quantity or part of the amount itself, the
            // SAME idea as "each" above.
            $i += 2;
        }

        if ($i < $count && $tokens[$i]->type === LexicalTokenType::Punctuation && $tokens[$i]->raw === '-') {
            $isDecrease = true;
            $i++;
        } elseif ($i < $count && $tokens[$i]->type === LexicalTokenType::Punctuation && $tokens[$i]->raw === '+') {
            $i++;
        }

        // "give that unit +[Might] EQUAL TO THAT SPELL'S ENERGY COST this turn." (Riposte
        // sfd-206-221) - a stat grant with NO number at all, because the number is what the
        // trailing phrase computes. This check used to demand one and bail, so the whole
        // second half of the card's only sentence was dropped and the "that unit" it grants
        // to was never bound to anything.
        //
        // Left null here and required below: a missing count is only acceptable when the
        // dynamic amount is actually found, so a genuinely malformed grant still fails.
        $amount = null;
        if ($i < $count && $tokens[$i]->type === LexicalTokenType::Number) {
            $amount = $tokens[$i]->numericValue ?? 1;
            $i++;
        }

        if ($i >= $count) {
            return null;
        }
        $isStatToken = $tokens[$i]->type === LexicalTokenType::Stat;
        // "Might" is frequently written as the :rb_might: SYMBOL rather than
        // the plain word - found while tracing why "2 :rb_might: for each
        // enemy unit there" (Against the Odds) failed entirely: this check
        // only ever accepted the Stat token type, silently rejecting the far
        // more common symbol-encoded form.
        $isSymbolStat = $tokens[$i]->type === LexicalTokenType::Symbol && $tokens[$i]->canonical === 'might';
        if (!$isStatToken && !$isSymbolStat) {
            return null;
        }
        $attribute = $tokens[$i]->canonical;
        $i++;

        $minimum = null;
        $maximum = null;
        // ", to a minimum of M <stat>" / ", to a maximum of M <stat>"
        $rest = array_slice($tokens, $i);
        $restWords = array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
            array_values(array_filter($rest, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation)),
        );
        if (($restWords[0] ?? null) === 'to' && ($restWords[1] ?? null) === 'a'
            && in_array($restWords[2] ?? null, ['minimum', 'maximum'], true) && ($restWords[3] ?? null) === 'of'
        ) {
            $boundKind = $restWords[2];
            $boundValue = isset($restWords[4]) && ctype_digit($restWords[4]) ? (int) $restWords[4] : null;
            if ($boundValue !== null) {
                if ($boundKind === 'minimum') {
                    $minimum = ['kind' => 'constant', 'amount' => $boundValue];
                } else {
                    $maximum = ['kind' => 'constant', 'amount' => $boundValue];
                }
            }
        }

        $forEachScale = null;
        if (($restWords[0] ?? null) === 'for' && ($restWords[1] ?? null) === 'each') {
            // "for each time I'm [Empowered]" is tried FIRST, because what follows "for each"
            // is not an object here and the target parser answers null on it - which used to
            // leave the scale null and flatten the whole clause into a bare constant. See
            // `matchEmpoweredCountScale()` for why that silence was worse than a failure.
            $forEachScale = $this->matchEmpoweredCountScale(array_slice($restWords, 2));

            if ($forEachScale === null) {
                $scaleMatch = $this->targetParser->parse(array_slice($restWords, 2));
                if ($scaleMatch !== null) {
                    $forEachScale = ['kind' => 'count', 'of' => $scaleMatch['target']];
                }
            }
        }

        // "I have +1 Might AND ENTER READY." (Scorchclaw unl-016-219, Monch
        // unl-035-219) - the trailing "and enter ready/exhausted" clause is
        // now stripped by parse() BEFORE this method ever sees it (see that
        // method's own $entryStateEffectId handling), which builds a
        // companion top-level ReplacementAbilityNode instead. No bail-out
        // needed here anymore; kept as a historical note since this was
        // previously where the compound silently would have gone wrong.

        if ($amount === null) {
            $dynamic = $this->matchEqualToPossessedStat($restWords);
            if ($dynamic === null) {
                return null;
            }

            return [
                'kind' => 'modifier',
                'layer' => 'arithmetic',
                'operation' => $isDecrease ? 'decrease' : 'increase',
                'target' => $target,
                'attribute' => $attribute,
                'amount' => $dynamic,
                'grantedKeywordId' => null,
                'duration' => $duration,
            ];
        }

        $amountValue = $minimum !== null || $maximum !== null
            ? ['kind' => 'range', 'amount' => ['kind' => 'constant', 'amount' => $amount], 'minimum' => $minimum, 'maximum' => $maximum]
            : ($forEachScale !== null
                ? ['kind' => 'binary', 'op' => 'multiply', 'left' => ['kind' => 'constant', 'amount' => $amount], 'right' => $forEachScale]
                : ['kind' => 'constant', 'amount' => $amount]);

        return [
            'kind' => 'modifier',
            'layer' => 'arithmetic',
            'operation' => $isDecrease ? 'decrease' : 'increase',
            'target' => $target,
            'attribute' => $attribute,
            'amount' => $amountValue,
            'grantedKeywordId' => null,
            'duration' => $duration,
        ];
    }


    /**
     * "for each time I'm [Empowered]" - how many times this object has been Empowered.
     *
     * **The branch exists because its absence produced a wrong node, not a missing one.**
     * Everything after "for each" was handed to the target parser, which reads *objects*;
     * "time I'm Empowered" is not one, so it answered null, the scale stayed null, and the
     * modifier came out as a plain permanent `+2 Might` with no condition. `Kayle, Justified`
     * was therefore asserted to have a bonus she does not have while un-Empowered — and
     * nothing could contradict it, because no KPI reads Empower at all
     * (`document/deck-analyse/limits.md#mecaniques-ecartees`). It was found by a player's deck
     * guide describing the card's engine while the analysis answered 0,000.
     *
     * The value is a `stat_ref` on `empowered` rather than a `count` of objects: rule **827.4**
     * makes Empower "a characteristic of those Game Objects … may be checked or referenced by
     * other Game Effects", which is exactly how `xp` is already read for `[Level]`. It is *not*
     * the `is_empowered` predicate — that one is the boolean status gating an Empowered Ability
     * (828.1.b.1), and it differs from this count only on cards carrying the
     * `be_empowered_again` permission, since **827.1.c.1** otherwise caps Empower at one
     * ("Play only if not Empowered").
     *
     * The words are matched on the **verified** tokenisation, never a guessed one — and
     * verifying is what caught the trap. The two printings of this one card differ by a single
     * glyph, and the lexer treats them differently:
     *
     * | Texte imprimé | Tokens |
     * |---|---|
     * | `I’m` (apostrophe **courbe**, ven-185-166) | deux mots, `I` puis `m` |
     * | `I'm` (apostrophe **droite**, ven-134-166) | **un seul** mot, `I'm` |
     *
     * Matching only the first form fixed one printing and left the other flattened — the same
     * card, half corrected, which is worse than not corrected at all. All three spellings are
     * therefore dropped, plus the spelled-out "I am" that no corpus card uses yet but a
     * reprint may.
     *
     * @param list<string> $words lowercased canonical words following "for each"
     *
     * @return array<string, mixed>|null
     */
    private function matchEmpoweredCountScale(array $words): ?array
    {
        if (($words[0] ?? null) !== 'time') {
            return null;
        }

        $rest = array_values(array_filter(
            array_slice($words, 1),
            static fn (string $word): bool => !in_array($word, ['i', 'm', 'am', "i'm", 'i’m'], true),
        ));

        if ($rest !== ['empowered']) {
            return null;
        }

        return [
            'kind' => 'stat_ref',
            'stat' => 'empowered',
            'of' => TargetNodeFactory::forReference(['role' => 'self']),
            'aggregation' => null,
        ];
    }

    /**
     * @param list<LexicalToken> $tokens
     * @return list<array>
     */
    private function tryParseKeywordGrants(array $tokens, array $target, array $duration): array
    {
        $tokens = $this->mergeHyphenatedKeywordTokens($tokens);
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $grants = [];
        $i = 0;
        $count = count($words);

        while ($i < $count) {
            $normalized = mb_strtolower(str_replace('-', '_', $words[$i]->raw));
            if (!$this->keywordLookup->isKnownKeywordId($normalized)) {
                break;
            }
            $i++;
            $value = null;
            $grantedCost = null;
            // "[Repeat] equal to its cost" (Temporal Portal sfd-078-221) /
            // "[Repeat] equal to its base cost" (unl-216-219) - unlike
            // Shield/Deflect/Predict's plain NUMBER parameter (the
            // ctype_digit check just below), 'repeat'/'accelerate' declare a
            // COST-typed parameter in KeywordDictionary.json - checked only
            // for these two ids so a hypothetical future "[Shield] equal
            // to..." (not evidenced) would never be silently misread.
            if (in_array($normalized, ['repeat', 'accelerate'], true)) {
                $costPhraseLen = $this->matchEqualToItsCost($words, $i);
                if ($costPhraseLen > 0) {
                    $grantedCost = $target['reference'] ?? ['role' => 'self'];
                    $i += $costPhraseLen;
                }
            }
            if ($grantedCost === null && $i < $count && ctype_digit($words[$i]->raw)) {
                $value = (int) $words[$i]->raw;
                $i++;
            }
            $grants[] = [
                'kind' => 'modifier',
                'layer' => 'ability',
                'operation' => 'grant_keyword',
                'target' => $target,
                'attribute' => null,
                'amount' => $value !== null ? ['kind' => 'constant', 'amount' => $value] : null,
                'grantedKeywordId' => $normalized,
                'grantedCost' => $grantedCost,
                'duration' => $duration,
            ];

            if ($i < $count) {
                // "I have [Deflect], [Ganking], and [Shield]." (Fiora,
                // Victorious) - a 3+-item Oxford-comma list, the SAME shape
                // ModifierGrantParser's own arithmetic sibling and
                // SequenceEffectParser's Choose step already had to handle
                // for type/target lists (Heimerdinger, Inventor: "legends,
                // units, and gear"). Commas are already stripped by the
                // caller before these tokens arrive, so list items sit
                // ADJACENT with no connector at all except right before the
                // LAST one - checked BEFORE the "and" check below, which
                // only ever matched a plain 2-item "X and Y" list and
                // silently dropped every keyword after the first past that.
                $nextNormalized = mb_strtolower(str_replace('-', '_', $words[$i]->raw));
                if ($this->keywordLookup->isKnownKeywordId($nextNormalized)) {
                    continue;
                }
                if (mb_strtolower($words[$i]->canonical ?? $words[$i]->raw) === 'and') {
                    $i++;
                    continue;
                }
            }
            break;
        }

        return $grants;
    }

    /**
     * "EQUAL TO THAT SPELL'S ENERGY COST" - a grant amount read off another object's stat.
     *
     * The possessor is parsed by TargetPhraseParser like any other phrase, so "that spell"
     * arrives as a dangling reference the sequence's antecedent pass binds to the Choose that
     * named it - the amount and the counter on Riposte (sfd-206-221) then point at the same
     * spell, which is what makes the card's two halves one sentence.
     *
     * "Energy cost"/"Power cost" are two tokens (a Resource and the plain word "cost") and
     * fold onto the single stat names `energy_cost`/`power_cost` that `stat_ref` already uses
     * everywhere else; "Might" is one token and needs no folding.
     *
     * @param list<string> $restWords canonicals after the granted stat, punctuation removed
     *
     * @return array<string, mixed>|null a ValueNode, or null if this is not that phrase
     */
    private function matchEqualToPossessedStat(array $restWords): ?array
    {
        if (array_slice($restWords, 0, 2) !== ['equal', 'to']) {
            return null;
        }

        $phrase = array_slice($restWords, 2);
        // A trailing window belongs to the grant, not to the amount; the caller has already
        // read it into $duration.
        if (in_array(end($phrase), ['this turn', 'this combat'], true)) {
            array_pop($phrase);
        }

        $stat = null;
        if (end($phrase) === 'cost' && in_array(prev($phrase), ['energy', 'power'], true)) {
            $stat = current($phrase) . '_cost';
            $phrase = array_slice($phrase, 0, count($phrase) - 2);
        } elseif (end($phrase) === 'might') {
            $stat = 'might';
            $phrase = array_slice($phrase, 0, count($phrase) - 1);
        }
        if ($stat === null || $phrase === []) {
            return null;
        }

        $last = count($phrase) - 1;
        $phrase[$last] = preg_replace("/(?:'s|’s)$/u", '', $phrase[$last]) ?? $phrase[$last];
        $match = $this->targetParser->parse($phrase);
        if ($match === null || $match['consumed'] !== count($phrase)) {
            return null;
        }

        return ['kind' => 'stat_ref', 'stat' => $stat, 'of' => $match['target'], 'aggregation' => null];
    }

    /**
     * "equal to its cost" (Temporal Portal sfd-078-221) / "equal to its
     * base cost" (unl-216-219) - the granted Repeat/Accelerate's own cost
     * parameter, copied wholesale from whatever object is being granted the
     * keyword (see ModifierEffectNode.grantedCost's own $comment for why
     * this is a ReferenceNode rather than a decomposed ResourceCostNode:
     * the domain of "its cost" isn't known until the referenced object is
     * actually played). "base" canonicalizes as a Zone token ('base', the
     * board zone) here - a coincidental collision with the adjective
     * meaning "printed/original", resolved positionally (checked only
     * immediately before the literal word "cost").
     *
     * @param list<LexicalToken> $words
     * @return int words consumed, 0 if no match
     */
    private function matchEqualToItsCost(array $words, int $start): int
    {
        $canon = array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
            array_slice($words, $start, 5),
        );
        if (array_slice($canon, 0, 3) !== ['equal', 'to', 'its']) {
            return 0;
        }
        if (($canon[3] ?? null) === 'cost') {
            return 4;
        }
        if (($canon[3] ?? null) === 'base' && ($canon[4] ?? null) === 'cost') {
            return 5;
        }

        return 0;
    }

    /**
     * "has [Quick-Draw]." (Jax, Unmatched - sfd-054-221/sfd-054a-221, the
     * only corpus cards granting this keyword via a "SUBJECT have KEYWORD"
     * sentence rather than as the card's own bracketed ability) - by the
     * time tokens reach this parser, StaticAbilityParser's caller has
     * already run stripPunctuationKeepSigns on the whole sentence, so
     * "Quick-Draw"'s hyphen is long gone; the Lexer itself splits it into
     * TWO separate tokens either side of that hyphen (Word "Quick", Action
     * "draw" - "Draw" alone happens to match the ordinary draw-a-card verb)
     * rather than one hyphenated token, unlike whatever path handles this
     * same text when "[Quick-Draw]" is a card's OWN standalone keyword
     * ability (AbilitySegmenter's territory, never reaching this parser at
     * all). 'quick_draw' is the only hyphenated id in KeywordDictionary.json,
     * so merging any two adjacent word-like tokens this way only ever
     * matches on this exact pair.
     *
     * @param list<LexicalToken> $tokens
     * @return list<LexicalToken>
     */
    private function mergeHyphenatedKeywordTokens(array $tokens): array
    {
        $merged = [];
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            if ($i + 1 < $count
                && $tokens[$i]->type !== LexicalTokenType::Punctuation
                && $tokens[$i + 1]->type !== LexicalTokenType::Punctuation
                && $this->keywordLookup->isKnownKeywordId(mb_strtolower($tokens[$i]->raw . '_' . $tokens[$i + 1]->raw))
            ) {
                $merged[] = new LexicalToken($tokens[$i]->raw . '-' . $tokens[$i + 1]->raw, LexicalTokenType::Word);
                $i++;
                continue;
            }
            $merged[] = $tokens[$i];
        }

        return $merged;
    }

    /**
     * @param list<LexicalToken> $tokens
     * @return array{duration: array, remaining: list<LexicalToken>}
     */
    private function extractTrailingDuration(array $tokens): array
    {
        foreach ($tokens as $i => $token) {
            if ($token->type === LexicalTokenType::Duration && $token->canonical === 'this turn') {
                $remaining = $tokens;
                unset($remaining[$i]);

                return ['duration' => ['kind' => 'this_turn', 'condition' => null], 'remaining' => array_values($remaining)];
            }
            if ($token->type === LexicalTokenType::Duration && $token->canonical === 'this combat') {
                // "It gains [Shield 2] this combat." (Fortified Position) -
                // distinct from 'this turn' (a combat can be shorter than a
                // turn).
                $remaining = $tokens;
                unset($remaining[$i]);

                return ['duration' => ['kind' => 'this_combat', 'condition' => null], 'remaining' => array_values($remaining)];
            }
        }

        // Rule 801.3.a.3: a keyword grant with no stated duration lasts as long
        // as the object remains on the board - closest existing DurationNode
        // kind is 'permanent' (an approximation; a dedicated 'while_on_board'
        // kind would be more precise but does not exist in the schema yet).
        return ['duration' => ['kind' => 'permanent', 'condition' => null], 'remaining' => $tokens];
    }
}
