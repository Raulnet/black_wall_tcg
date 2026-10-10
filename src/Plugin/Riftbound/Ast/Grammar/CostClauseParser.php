<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;

/**
 * Stage 3c of the CardAst generation pipeline: parses the cost clause of an
 * Activated-shape ContentAbility group (everything before the first top-level
 * colon - see AbilityShapeClassifier) into a list of CostNode-shaped arrays
 * (CardAst.schema.json).
 *
 * A cost clause is one or more comma-separated cost segments, e.g. Assembly
 * Rig's "[1][Fury], Recycle a unit from your trash, [Exhaust]" - three segments,
 * joined implicitly by AND (GrammarDefinition's cost_compound_list_colon_effect).
 * Each segment is independently classified and parsed; this class does not
 * parse the effect that follows the colon.
 *
 * Validated against all 168 cost segments derived from the 115 Activated-shape
 * groups in the 952-card corpus: 165/168 (98.2%) resolve. The remaining 3 are
 * ALL the same known, undocumented-until-now limitation of AbilityShapeClassifier:
 * Forge of the Fluft and Gardens of Becoming are actually STATIC abilities that
 * grant a whole new activated ability to other objects, with the granted
 * ability's own text quoted inline (e.g. 'friendly legends have "[Exhaust]:
 * Attach an Equipment..."'). The colon inside that quoted, granted text is not
 * this ability's own cost:effect delimiter, but AbilityShapeClassifier's colon
 * check does not track quoting/nesting and misreads the whole thing as
 * Activated. Only 2 of 952 cards are affected; flagged here rather than solved,
 * since fixing it requires quote-aware segmentation, a bigger change to an
 * earlier stage.
 *
 * As with every prior stage, PHP was not available to execute in the authoring
 * environment; the algorithm was validated in Python against the full corpus
 * and transcribed carefully.
 */
final class CostClauseParser
{
    public function __construct(
        private readonly TargetPhraseParser $targetParser,
    ) {
    }

    /**
     * @param list<LexicalToken> $costClauseTokens tokens before the ability's
     *     first top-level colon (comma-separated cost segments)
     * @return list<array>
     */
    public function parse(array $costClauseTokens): array
    {
        $costs = [];
        foreach ($this->splitOnTopLevelCommas($costClauseTokens) as $segmentTokens) {
            $costs = [...$costs, ...$this->parseSegment($segmentTokens)];
        }

        return $costs;
    }

    /**
     * @param list<LexicalToken> $tokens
     * @return list<list<LexicalToken>>
     */
    private function splitOnTopLevelCommas(array $tokens): array
    {
        $segments = [];
        $current = [];
        foreach ($tokens as $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                $segments[] = $current;
                $current = [];
                continue;
            }
            $current[] = $token;
        }
        if ($current !== []) {
            $segments[] = $current;
        }

        return $segments;
    }

    /**
     * Parses a single cost segment (already split from its siblings by the
     * caller). Public so EffectWrapperParser can reuse it for the "cost part"
     * of a compact "<cost> to <effect>" clause, without duplicating the
     * classification logic.
     *
     * @param list<LexicalToken> $segmentTokens
     * @return list<array>
     */
    public function parseSegment(array $segmentTokens): array
    {
        // "Pay :rb_energy_1: to..." - "pay" is a skippable verb signalling that
        // what follows is a symbol-based resource cost; the symbol group itself
        // carries the actual amount/domain.
        if ($segmentTokens !== []
            && mb_strtolower($segmentTokens[0]->canonical ?? $segmentTokens[0]->raw) === 'pay'
        ) {
            $segmentTokens = array_slice($segmentTokens, 1);
        }

        // "Pay ANY AMOUNT OF [A] to deal that much damage..." (Bullet Time
        // ogn-268-298; sfd-083-221 is the rune-paying Add sibling, sfd-117-221
        // pays Energy as the plain word) - a variable X cost chosen at pay
        // time, represented as a ResourceCostNode whose amount is the shared
        // ChosenAmountValueNode the effect's "that much" refers back to. Only
        // matches when the segment is EXACTLY these four tokens - anything
        // trailing falls through to the ordinary paths below.
        $headCanon = array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
            array_slice($segmentTokens, 0, 3),
        );
        if ($headCanon === ['any', 'amount', 'of'] && count($segmentTokens) === 4) {
            $payee = $segmentTokens[3];
            if ($payee->type === LexicalTokenType::Symbol && str_starts_with($payee->raw, ':rb_rune_')) {
                return [[
                    'kind' => 'resource', 'resource' => 'power',
                    'amount' => ['kind' => 'chosen_amount'],
                    'domain' => $this->domainFromSymbolId($payee->canonical),
                ]];
            }
            if (mb_strtolower($payee->canonical ?? $payee->raw) === 'energy') {
                return [[
                    'kind' => 'resource', 'resource' => 'energy',
                    'amount' => ['kind' => 'chosen_amount'],
                    'domain' => null,
                ]];
            }
            // "As an additional cost to play this, pay any amount of POWER." (Chronobreak rad-140-167, task-220, rule
            // 204.2) - Power as the plain word, the sibling of "Energy" above: any domain, so no domain is recorded.
            if (mb_strtolower($payee->canonical ?? $payee->raw) === 'power') {
                return [[
                    'kind' => 'resource', 'resource' => 'power',
                    'amount' => ['kind' => 'chosen_amount'],
                    'domain' => null,
                ]];
            }
        }

        // "pay 2 XP to choose a card from their hand." (Insightful
        // Investigator, unl-135-219, the only corpus card with this shape)
        // - a bare "N XP" cost was already supported after "spend"/"lose"
        // (see parseSpend() below), just never reachable from "pay" too -
        // "pay" strips to a bare number here, which the main verb switch
        // further down has no case for (its cases are all VERBS, not
        // digits). Checked right after the "pay" strip, before the Symbol
        // dispatch, since "2 XP" is never a Symbol token.
        if (count($segmentTokens) === 2 && ctype_digit($segmentTokens[0]->raw)
            && mb_strtolower($segmentTokens[1]->canonical ?? $segmentTokens[1]->raw) === 'xp'
        ) {
            return [['kind' => 'resource', 'resource' => 'xp', 'amount' => (int) $segmentTokens[0]->raw, 'domain' => null]];
        }

        if ($segmentTokens !== [] && $segmentTokens[0]->type === LexicalTokenType::Symbol) {
            // "pay [rune] AND EXHAUST this/me" (Mistfall, Spirit Wheel, The
            // Boss) - a compound cost joined by "and" rather than a comma
            // (the ordinary comma-separated compound-cost shape parse()
            // already handles one level up, e.g. Assembly Rig's "[1][Fury],
            // Recycle a unit..., [Exhaust]") - found specifically in the
            // "<cost> to <effect>" / "you may <cost>. If you do, <effect>."
            // shapes, where the whole cost clause arrives as ONE comma-free
            // segment. Previously fell straight into parseSymbolGroup with
            // "and exhaust..." still attached, which only accepts a run of
            // Symbol tokens and surfaced 'and' as "non-symbol token
            // interrupting a symbol cost run" - correct behavior for a
            // genuinely unexpected non-symbol token, wrong for this specific,
            // real, recurring shape.
            $symbolRun = [];
            $i = 0;
            while ($i < count($segmentTokens) && $segmentTokens[$i]->type === LexicalTokenType::Symbol) {
                $symbolRun[] = $segmentTokens[$i];
                $i++;
            }
            $rest = array_slice($segmentTokens, $i);
            $restCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $rest);
            if (($restCanon[0] ?? null) === 'and' && ($restCanon[1] ?? null) === 'exhaust') {
                $exhaustCost = $this->parseExhaustWord(array_slice($restCanon, 2));
                if ($exhaustCost !== null) {
                    return [...$this->parseSymbolGroup($symbolRun), $exhaustCost];
                }
            }

            // "pay [Energy]1 AND RETURN a unit you control here to its
            // owner's hand" (Emperor's Dais, sfd-207-221/sfd-249-221 - a
            // TRIGGERED ability's own optional cost, "you may <cost>. If
            // you do, <effect>.") - the SAME "and VERB" compound-cost shape
            // as "and exhaust" above, for RecallCostNode (already defined
            // in the schema for Legion Quartermaster's additional-cost
            // text but never wired into this shared parser - see
            // CostNode's own $comment on why: making 'return' a GENERAL
            // leading cost verb in the match() below regressed a much more
            // common ACTION-sentence pattern). Safe here specifically
            // because this branch only fires already gated behind a
            // LEADING SYMBOL + "and" - it does not touch the general verb
            // switch that caused that regression.
            if (($restCanon[0] ?? null) === 'and' && ($restCanon[1] ?? null) === 'return') {
                $afterReturnCanon = array_slice($restCanon, 2);
                $targetMatch = $this->targetParser->parse($afterReturnCanon);
                if ($targetMatch !== null) {
                    $trailer = array_slice($afterReturnCanon, $targetMatch['consumed']);
                    if (count($trailer) === 4 && $trailer[0] === 'to'
                        && in_array($trailer[1], ['its', 'their', 'my'], true)
                        && in_array($trailer[2], ["owner's", "owners'"], true)
                        && in_array($trailer[3], ['hand', 'hands'], true)
                    ) {
                        return [...$this->parseSymbolGroup($symbolRun), ['kind' => 'recall', 'target' => $targetMatch['target']]];
                    }
                }
            }

            return $this->parseSymbolGroup($segmentTokens);
        }

        $canonicalWords = array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
            $segmentTokens,
        );
        $rest = array_slice($canonicalWords, 1);

        // "you may DISCARD 1 AND EXHAUST ME to …" (Deceiver unl-199-219, task-208, schema 2.178) - two WORD costs
        // joined by "and", the word-verb twin of the "[rune] and exhaust" branch above (rule 356.7: a compound cost is
        // the sum of its parts). Read only when BOTH halves are costs this parser knows; otherwise the segment keeps
        // its single-verb reading below.
        $and = array_search('and', $canonicalWords, true);
        if (is_int($and) && $and > 0 && $canonicalWords[0] === 'discard') {
            $left = $this->parseSegment(array_slice($segmentTokens, 0, $and));
            $right = $this->parseSegment(array_slice($segmentTokens, $and + 1));
            $known = static fn (array $costs): bool => $costs !== [] && !in_array('unresolved', array_column($costs, 'kind'), true);
            if ($known($left) && $known($right)) {
                return [...$left, ...$right];
            }
        }

        $cost = match ($canonicalWords[0] ?? null) {
            'recycle' => $this->parseRecycle($rest),
            'discard' => $this->parseDiscard($rest),
            // "you may [BURN 1] TO give me +1 [M] this turn." (Shadow Order Disciple
            // ven-095-166) - rule 432's Burn action paid as a cost. Every other cost verb in
            // this table was already here; this one was only ever an EFFECT, so the clause
            // parsed as a bare burn and lost the purpose clause it exists for.
            'burn' => $this->parseBurn($rest),
            'kill' => $this->parseKill($rest, array_slice($segmentTokens, 1)),
            'banish' => $this->parseBanish($rest),
            'channel' => $this->parseChannel($rest),
            // "spend" canonicalizes to "lose" (Lexicon.json ACTION "lose" aliases).
            'lose' => $this->parseSpend($rest),
            // "exhaust me"/"exhaust this" as the bare WORD (canonical 'exhaust',
            // added for the "enters exhausted" replacement effect) - distinct
            // from the :rb_exhaust: SYMBOL form already handled above by
            // parseSymbolGroup. Found via corpus validation ("exhaust me to
            // draw 1", "exhaust this to channel 1 rune exhausted").
            'exhaust' => $this->parseExhaustWord($rest),
            // "Disempower this, [E]1, [Exhaust]: Draw 1." (Questionable Tome
            // ven-054-166 and 7 other Vendetta cards) - rule 443.1:
            // "Disempowering is the act of removing the Empowered status from
            // one or more Game Objects", here spent as a cost rather than
            // performed as an effect. Its own CostNode kind (schema 2.130),
            // exactly like the exhaust/kill/banish action-costs beside it.
            'disempower' => $this->parseDisempower($rest),
            // "As an additional cost to play me, RETURN a friendly gear TO ITS OWNER'S HAND."
            // (Legion Quartermaster sfd-044-221) - the bounce of rule 124 paid as a mandatory
            // additional cost (356.2.a.1, 357.2). Its own CostNode kind (schema 2.166): the
            // destination is fixed by the phrase and never varies, so only the object is stored.
            'return' => $this->parseReturn($rest),
            default => null,
        };

        if ($cost !== null) {
            return [$cost];
        }

        return [[
            'kind' => 'unresolved',
            'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $segmentTokens)),
            'reason' => 'unrecognized cost segment shape',
        ]];
    }

    /**
     * @param list<LexicalToken> $symbolTokens all Symbol-typed
     * @return list<array>
     */
    private function parseSymbolGroup(array $symbolTokens): array
    {
        $costs = [];
        foreach ($symbolTokens as $token) {
            if ($token->type !== LexicalTokenType::Symbol) {
                // A non-symbol token appeared mid-run (not seen in the corpus) -
                // surface it rather than silently dropping or misparsing it.
                return [['kind' => 'unresolved', 'rawText' => $token->raw, 'reason' => 'non-symbol token interrupting a symbol cost run']];
            }
            if ($token->canonical === 'exhaust') {
                $costs[] = [
                    'kind' => 'exhaust',
                    'target' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null],
                ];
                continue;
            }
            // energy or rune_<domain>/rune_rainbow/rune_any symbol.
            $isEnergy = str_starts_with($token->raw, ':rb_energy_');
            $costs[] = [
                'kind' => 'resource',
                'resource' => $isEnergy ? 'energy' : 'power',
                'amount' => $isEnergy ? ($token->numericValue ?? 1) : 1,
                'domain' => $isEnergy ? null : $this->domainFromSymbolId($token->canonical),
            ];
        }

        return $costs;
    }

    private function domainFromSymbolId(?string $symbolId): ?string
    {
        // e.g. "rune_fury" -> "fury"; "rune_any"/"rune_rainbow" -> null (any domain).
        if ($symbolId === null || $symbolId === 'rune_any') {
            return null;
        }

        return str_starts_with($symbolId, 'rune_') ? substr($symbolId, 5) : null;
    }

    /**
     * La zone d'où un coût prend ses cartes — « … FROM YOUR TRASH ».
     *
     * Un coût est le seul endroit où « from » peut être avalé sans dommage : un
     * `ActionEffectNode` range cette zone dans son propre `fromZone`, un `CostNode` n'a pas ce
     * champ, et c'est précisément pourquoi la zone y était perdue. La préposition est donc
     * ouverte ici et nulle part ailleurs — voir `TargetPhraseParser::matchOwnZoneTrailer()`,
     * dont le docblock porte la mesure qui l'a établi.
     *
     * @param list<string> $words
     *
     * @return array{zoneId: string, owner: array{role: string}|null}|null
     */
    private function sourceZone(array $words, int $pos): ?array
    {
        return $this->targetParser->matchOwnZoneTrailer($words, $pos, ['from', 'in'])['zone'] ?? null;
    }

    /** @param list<string> $words words after "recycle" */
    private function parseRecycle(array $words): ?array
    {
        // "3 from your trash" -> amount 3, generic target.
        //
        // La zone était perdue ici, et le commentaire d'origine la citait sans la lire.
        // Ce n'est pas un détail de forme : « Recycle 3 from your trash » est un coût qui
        // EXIGE une trash garnie, donc le seul lien entre `Vi, Destructive` et les 39 cartes
        // qui alimentent cette pile — l'exemple même de l'axe Cost-enabling de l'étape 12,
        // invisible aux trois rapports parce que la clause résolvait proprement sans elle.
        //
        // "2 CARDS from your trash" (Last Rites) glisse un nom entre le nombre et la
        // préposition ; le nombre l'a déjà dit, donc il est sauté plutôt que représenté.
        if (($words[0] ?? null) !== null && ctype_digit($words[0])) {
            $zoneAt = ($words[1] ?? null) === 'card' ? 2 : 1;

            return [
                'kind' => 'recycle',
                'amount' => ['kind' => 'constant', 'amount' => (int) $words[0]],
                'target' => [
                    'bindingId' => null,
                    'determiner' => 'a',
                    'quantity' => null,
                    'filter' => (object) [],
                    'zone' => $this->sourceZone($words, $zoneAt),
                ],
            ];
        }

        // "a unit from your trash" -> amount 1 (implied), filtered target.
        $targetMatch = $this->targetParser->parse($words);
        if ($targetMatch !== null) {
            $target = $targetMatch['target'];

            // La phrase de cible s'arrête avant « from … » (elle a consommé « a unit ») :
            // la zone se lit donc à partir de là, et non depuis le début de la clause.
            $target['zone'] ??= $this->sourceZone($words, $targetMatch['consumed']);

            return [
                'kind' => 'recycle',
                'amount' => ['kind' => 'constant', 'amount' => 1],
                'target' => $target,
            ];
        }

        return null;
    }

    /**
     * "[Burn 1]" - rule 432: put the top N cards of your Main Deck into your trash.
     *
     * Numeric only: the rule fixes WHICH cards are burnt (the top ones), so there is nothing
     * for a target to say, and a "burn" followed by anything else is not this cost.
     *
     * @param list<string> $words words after "burn"
     */
    private function parseBurn(array $words): ?array
    {
        if (count($words) !== 1 || !ctype_digit($words[0])) {
            return null;
        }

        return ['kind' => 'burn', 'amount' => ['kind' => 'constant', 'amount' => (int) $words[0]]];
    }

    /** @param list<string> $words words after "discard" */
    private function parseDiscard(array $words): ?array
    {
        if (($words[0] ?? null) !== null && ctype_digit($words[0])) {
            return ['kind' => 'discard', 'amount' => ['kind' => 'constant', 'amount' => (int) $words[0]]];
        }

        // "Discard A GEAR, [E]1, [Exhaust]: ..." (Sky Cruiser ven-060-166) /
        // "[Empower] - Discard A SPELL" (Mel, Defiant Soul ven-110-166/
        // ven-110a-166/ven-188-166) - a discard cost constrained by WHAT
        // must be discarded, not just how many. Rule 423.1's Discard is
        // per-card either way, so the count is 1 and the target carries the
        // restriction, the same split kill/banish already use.
        $targetMatch = $this->targetParser->parse($words);
        if ($targetMatch !== null && $targetMatch['consumed'] === count($words)
            && ($targetMatch['target']['filter']['cardTypeIds'] ?? []) !== []
        ) {
            return [
                'kind' => 'discard',
                'amount' => ['kind' => 'constant', 'amount' => 1],
                'target' => $targetMatch['target'],
            ];
        }

        return null;
    }

    /** @param list<string> $words words after "disempower" */
    private function parseDisempower(array $words): ?array
    {
        $targetMatch = $this->targetParser->parse($words);

        return $targetMatch !== null ? ['kind' => 'disempower', 'target' => $targetMatch['target']] : null;
    }

    /**
     * "kill a gear with Energy cost no more than [1]" (Pickpocket sfd-074-221) - the target
     * phrase parser stops at "with" and this method used to keep only `['target']`, DROPPING the
     * trailer with no diagnostic: the card reported "fully resolved" while its artifact described
     * ANY gear. Harmless while every designating kill cost was refused at the compiler
     * (`cost_gated:optional:kill:other`); the moment task-117 read that cost as a TARGET (355.12),
     * the same artifact would have let the engine kill a gear the card never allowed - offering
     * MORE than the card, which is the one thing this pipeline must never do.
     *
     * The unconsumed trailer therefore raises `unrecordedRestriction`, the aveu the schema already
     * carries (2.153) and that `RiftboundEffectCompiler::requirement()` refuses by its name. It is
     * raised HERE and not in the sibling cost verbs: `kill` is the only one this engine reads as a
     * target, and marking the others would rename refusals no measurement asked about.
     *
     * Task-166 READS the one trailer the corpus writes there - "with Energy cost no more than
     * [N]" (rule 206: the PRINTED cost; 185.3.a.1: a token's is 0) - into the same
     * `statComparisons` entry `ActionEffectParser::matchCostLimit()` writes for a `play`
     * ("a gear with Energy cost no more than [7]", Jayce). The amount lives on the SYMBOL token
     * (`:rb_energy_1:` canonicalises to plain `energy`), hence the token slice. Any other trailer
     * keeps the aveu.
     *
     * @param list<string>       $words  words after "kill"
     * @param list<LexicalToken> $tokens the same span as tokens
     */
    private function parseKill(array $words, array $tokens = []): ?array
    {
        $targetMatch = $this->targetParser->parse($words);

        if ($targetMatch === null) {
            return null;
        }

        $target = $targetMatch['target'];
        $trailer = array_slice($words, $targetMatch['consumed']);
        $ceiling = $this->energyCeiling($trailer, array_slice($tokens, $targetMatch['consumed']));

        if ($ceiling !== null && is_array($target['filter'] ?? null)) {
            $target['filter']['statComparisons'] = [
                ...($target['filter']['statComparisons'] ?? []),
                [
                    'kind' => 'comparison',
                    'operator' => 'less_than_or_equal',
                    'left' => [
                        'kind' => 'stat_ref',
                        'stat' => 'energy_cost',
                        'of' => TargetNodeFactory::forReference(['role' => 'filtered_object']),
                        'aggregation' => null,
                    ],
                    'right' => ['kind' => 'constant', 'amount' => $ceiling],
                ],
            ];
        } elseif ($trailer !== []) {
            $target['unrecordedRestriction'] = true;
        }

        return ['kind' => 'kill', 'target' => $target];
    }

    /**
     * "with [Energy] cost no more than [N]" - exactly that trailer, or null. "no more than" is ONE
     * `at most` Operator token (checked at the tokenizer), and the amount is the energy symbol's.
     *
     * @param list<string>       $trailer
     * @param list<LexicalToken> $tokens
     */
    private function energyCeiling(array $trailer, array $tokens): ?int
    {
        $symbol = $tokens[count($trailer) - 1] ?? null;
        $expected = count($trailer) === 5
            ? ['with', 'energy', 'cost', 'at most', 'energy']
            : ['with', 'cost', 'at most', 'energy'];

        if ($trailer !== $expected || $symbol === null || $symbol->type !== LexicalTokenType::Symbol
            || !str_starts_with($symbol->raw, ':rb_energy_') || $symbol->numericValue === null
        ) {
            return null;
        }

        return $symbol->numericValue;
    }

    /**
     * "return a friendly gear to its owner's hand" - the object, and only when the phrase ends on
     * the owner's hand: any other destination would be a different action, left unresolved.
     *
     * @param list<string> $words words after "return"
     * @return array<string, mixed>|null
     */
    private function parseReturn(array $words): ?array
    {
        $targetMatch = $this->targetParser->parse($words);

        if ($targetMatch === null
            || array_slice($words, $targetMatch['consumed']) !== ['to', 'its', "owner's", 'hand']
        ) {
            return null;
        }

        return ['kind' => 'return', 'target' => $targetMatch['target']];
    }

    /** @param list<string> $words words after "exhaust" (bare word form) */
    private function parseExhaustWord(array $words): ?array
    {
        $targetMatch = $this->targetParser->parse($words);

        return $targetMatch !== null ? ['kind' => 'exhaust', 'target' => $targetMatch['target']] : null;
    }

    /** @param list<string> $words words after "banish" */
    private function parseBanish(array $words): ?array
    {
        $targetMatch = $this->targetParser->parse($words);

        if ($targetMatch === null) {
            return null;
        }

        // "banish a card FROM ANY TRASH to give a unit [Assault 2]" (Gust Monk ven-101-166) - rule
        // 428.1: a card is banished "from any other zone", so the zone is half of the cost, and
        // the target phrase stops before "from …" exactly as it does for parseRecycle above. The
        // trailer was dropped here without trace. "any trash" names EVERY player's Trash (108.2.a,
        // "Each player has their own Trash") - the ownerless zone that "from trashes" already
        // writes for Forge of the Future (ogn-212-298); "your trash" keeps the controller's.
        $target = $targetMatch['target'];
        $at = $targetMatch['consumed'];

        if (array_slice($words, $at) === ['from', 'any', 'trash']) {
            $target['zone'] = ['zoneId' => 'trash', 'owner' => null];
        } else {
            $target['zone'] ??= $this->sourceZone($words, $at);
        }

        return ['kind' => 'banish', 'target' => $target];
    }

    /** @param list<string> $words words after "channel" */
    private function parseChannel(array $words): ?array
    {
        if (($words[0] ?? null) !== null && ctype_digit($words[0])) {
            return ['kind' => 'channel', 'amount' => ['kind' => 'constant', 'amount' => (int) $words[0]]];
        }

        return null;
    }

    /** @param list<string> $words words after "spend"/"lose" */
    private function parseSpend(array $words): ?array
    {
        // "my buff" / "a buff" -> SpendBuffCostNode.
        if (in_array('buff', $words, true)) {
            $targetMatch = $this->targetParser->parse($words);

            return [
                'kind' => 'spend_buff',
                'target' => $targetMatch['target'] ?? ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null],
            ];
        }

        // "N XP" -> ResourceCostNode(resource: xp).
        if (($words[0] ?? null) !== null && ctype_digit($words[0]) && ($words[1] ?? null) === 'xp') {
            return ['kind' => 'resource', 'resource' => 'xp', 'amount' => (int) $words[0], 'domain' => null];
        }

        return null;
    }
}
