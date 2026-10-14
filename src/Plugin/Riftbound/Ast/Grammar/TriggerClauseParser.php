<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\EventParameterIndex;
use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;

/**
 * Stage 3b of the CardAst generation pipeline: parses the INSIDE of a
 * Triggered-shape ContentAbility group (see AbilityShapeClassifier) into a
 * TriggerNode-shaped array (CardAst.schema.json), plus the remaining tokens
 * (the intervening condition and/or effect, e.g. "you may kill a gear. If you
 * do, buff me.") left for a later stage - this class does not parse effects or
 * conditions, only the trigger clause itself.
 *
 * A trigger clause is: "When"/"Whenever" <SUBJECT> <VERB>[ or <VERB>]* <extra
 * context>, <rest of the ability>. This class:
 *
 *   1. Finds the first top-level comma, splitting trigger-clause tokens from
 *      the remainder.
 *   2. Resolves the subject via TriggerSubjectParser (a ReferenceNode role, or
 *      a filtered TargetNode - see that class's docblock for why both exist).
 *   3. Resolves the verb(s) via TriggerVerbMap, composing with "or" when
 *      present (e.g. "When I attack or defend...").
 *   4. Whatever trigger-clause words remain unconsumed after subject+verb(s)
 *      (e.g. "here", "with a spell", "a battlefield you control") is returned
 *      as unparsed extra context, not yet turned into TriggerNode.filters -
 *      that requires a ConditionNode-building pass this stage does not attempt.
 *
 * Validated against all 401 Triggered-shape groups derived from the 952-card
 * corpus (389 once duplicate reprints are collapsed): 378/389 (97.2%) resolve
 * both subject and verb. The remaining 11 are documented, known limitations,
 * not silently dropped:
 *
 *   - Passive voice ("When this is played, discarded, or killed...", "When a
 *     unit here is returned to a player's hand...", "When a buffed unit you
 *     control would die... instead...") - this parser only recognizes active
 *     voice (SUBJECT VERB), not copula + past participle constructions.
 *   - An abstract event noun as subject ("When a showdown begins here...") -
 *     structurally different again: the "object" here is not a game object
 *     with a cardTypeId filter, it is the event's own name. Not yet modeled.
 *   - A compound negated tag filter ("another non-Recruit unit you control") -
 *     TriggerSubjectParser's object-filter recognizes cardTypeIds/controller/
 *     namedConditions/excludes, not an arbitrary negated tag.
 *   - One case of unusually complex phrasing (Nocturne, Horrifying: "When you
 *     look at cards from the top of your deck (and don't draw them) and see
 *     me...") that is a one-off rather than a pattern worth generalizing from.
 *
 * As with every prior stage, PHP was not available to execute in the authoring
 * environment; the algorithm was validated in Python against the full corpus
 * and transcribed carefully.
 */
final class TriggerClauseParser
{
    /** Same phase->start-event pairing as PhaseTriggerParser::PHASE_EVENT_MAP, duplicated (that map is private and this class must not depend on it). */
    private const PHASE_START_EVENTS = [
        'beginning phase' => 'beginning_phase_started',
        'awaken phase' => 'awaken_phase_started',
        'draw phase' => 'draw_phase_started',
        'main phase' => 'main_phase_started',
    ];

    public function __construct(
        private readonly TriggerSubjectParser $subjectParser,
        private readonly TriggerVerbMap $verbMap,
        /**
         * Reads `TriggerNode.subject` (schema 2.150) - what the event happened to, and
         * where. Not optional: an absent subject is exactly the state this field exists to
         * make impossible, so a parser built without one would emit the silent node again.
         */
        private readonly TriggerSubjectClassifier $subjectClassifier,
        /**
         * Surfaced on the parse result (not on the emitted node) so `AstAssembler` can point
         * a bare "it" at the object the trigger just happened to, without taking a
         * seventeenth constructor dependency of its own.
         */
        private readonly ?EventParameterIndex $eventParameters = null,
    ) {
    }

    /**
     * @param list<LexicalToken> $tokens the ContentAbility group's full token
     *     stream, starting with the "When"/"Whenever" CONDITION token
     * @return array{triggerNode: array, remainderTokens: list<LexicalToken>}|array{failureReason: string, words: list<string>}
     */
    public function parse(array $tokens): array
    {
        $seenWhileLooking = $this->tryParseSeenWhileLookingTrigger($tokens);
        if ($seenWhileLooking !== null) {
            return $seenWhileLooking;
        }

        $revealedFromDeck = $this->tryParseRevealedFromDeckTrigger($tokens);
        if ($revealedFromDeck !== null) {
            return $revealedFromDeck;
        }

        $asYouPlayThis = $this->tryParseAsYouPlayThisTrigger($tokens);
        if ($asYouPlayThis !== null) {
            return $asYouPlayThis;
        }

        $showdownBegins = $this->tryParseShowdownBeginsTrigger($tokens);
        if ($showdownBegins !== null) {
            return $showdownBegins;
        }

        $combatEnds = $this->tryParseCombatIWasInEndsTrigger($tokens);
        if ($combatEnds !== null) {
            return $combatEnds;
        }

        $mightThreshold = $this->tryParseOwnMightThresholdTrigger($tokens);
        if ($mightThreshold !== null) {
            return $mightThreshold;
        }

        $combatStarts = $this->tryParseCombatStartsHereTrigger($tokens);
        if ($combatStarts !== null) {
            return $combatStarts;
        }

        $expensivePlay = $this->tryParseExpensiveCardOrAbilityTrigger($tokens);
        if ($expensivePlay !== null) {
            return $expensivePlay;
        }

        $passiveMultiVerb = $this->tryParsePassiveMultiVerb($tokens);
        if ($passiveMultiVerb !== null) {
            return $passiveMultiVerb;
        }

        $commaIndex = null;
        foreach ($tokens as $i => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                $commaIndex = $i;
                break;
            }
        }

        // Skip the leading "When"/"Whenever" token (index 0).
        $clauseTokens = array_slice($tokens, 1, $commaIndex !== null ? $commaIndex - 1 : null);
        $clauseTokens = array_values(array_filter(
            $clauseTokens,
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));
        $remainderTokens = $commaIndex !== null ? array_slice($tokens, $commaIndex + 1) : [];

        $canonicalWords = array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
            $clauseTokens,
        );
        $rawWords = array_map(static fn (LexicalToken $t): string => $t->raw, $clauseTokens);

        $subject = $this->subjectParser->parse($canonicalWords, $rawWords);
        if ($subject === null) {
            return ['failureReason' => 'unknown_subject', 'words' => $rawWords];
        }

        $pos = $subject['consumed'];
        $verbMatch = $this->verbMap->match($canonicalWords, $pos);
        if ($verbMatch === null) {
            return ['failureReason' => 'unknown_verb', 'words' => $rawWords];
        }
        [$eventIds, $verbConsumed] = $verbMatch;
        $pos += $verbConsumed;

        while ($pos < count($canonicalWords) && $canonicalWords[$pos] === 'or') {
            $nextVerb = $this->verbMap->match($canonicalWords, $pos + 1);
            if ($nextVerb === null) {
                break;
            }
            [$moreEventIds, $moreConsumed] = $nextVerb;
            $eventIds = [...$eventIds, ...$moreEventIds];
            $pos += 1 + $moreConsumed;
        }

        // "When you play this OR AT THE START OF YOUR BEGINNING PHASE, [Burn
        // 1]." (Forgotten Relic ven-108-166, Sprite Queen unl-084-219) - a
        // second alternative that is a PHASE clause, not a verb, so the
        // verb-only loop above cannot reach it: the verb's own object ("this"
        // / "me") sits between the verb and the "or", which stops that loop
        // on its first iteration. Both cards were left reading "only when you
        // play me", silently, with zero diagnostics. Scanned for separately
        // over whatever the verb left behind, and the matched words are
        // removed from the unparsed context so nothing is reported twice.
        $unparsedFrom = $pos;
        $skipSpan = null;
        for ($i = $pos; $i + 3 < count($canonicalWords); $i++) {
            if ($canonicalWords[$i] === 'or' && $canonicalWords[$i + 1] === 'at the start of'
                && in_array($canonicalWords[$i + 2], ['your', 'their', 'the'], true)
                && isset(self::PHASE_START_EVENTS[$canonicalWords[$i + 3]])
            ) {
                $eventIds[] = self::PHASE_START_EVENTS[$canonicalWords[$i + 3]];
                $skipSpan = [$i, $i + 4];
                break;
            }
        }
        $unparsedWords = array_slice($rawWords, $unparsedFrom);
        if ($skipSpan !== null) {
            $unparsedWords = [
                ...array_slice($rawWords, $unparsedFrom, $skipSpan[0] - $unparsedFrom),
                ...array_slice($rawWords, $skipSpan[1]),
            ];
        }

        // The same span `_unparsedContext` carries, read for WHAT the event happened to
        // and WHERE (schema 2.150). Both questions are answered from the leftover AND the
        // clause subject, because an empty leftover does not mean an unrestricted trigger -
        // see TriggerSubjectClassifier, which is where the corpus census lives.
        $unparsedCanonical = $skipSpan !== null
            ? [
                ...array_slice($canonicalWords, $unparsedFrom, $skipSpan[0] - $unparsedFrom),
                ...array_slice($canonicalWords, $skipSpan[1]),
            ]
            : array_slice($canonicalWords, $unparsedFrom);

        // 383.2.a / 383.3.a.3 - ONE Condition, several clauses. See `splitAlternatives()`.
        [$unparsedCanonical, $unparsedWords, $alternatives] = $this->splitAlternatives(
            $unparsedCanonical,
            $unparsedWords,
            $eventIds,
            $subject,
        );

        // "When you draw 1 OR MORE CARDS with 9 or more OTHER cards in your hand" (Zero Point Inflection
        // rad-069-167, task-218) - see `drawAct()`.
        $act = $alternatives === [] && $eventIds === ['draw'] ? self::drawAct($unparsedCanonical) : null;
        if ($act !== null) {
            [$unparsedCanonical, $unparsedWords] = [[], []];
        }

        // "when you exhaust THREE OR MORE friendly units AT THE SAME TIME" (Seraphine, Inspiring rad-065-167, task-232) - see
        // `exhaustAct()`. The object between the threshold and "at the same time" stays in the leftover the classifier reads.
        $exhaustAct = $alternatives === [] && $eventIds === ['unit_exhausted'] ? self::exhaustAct($unparsedCanonical) : null;
        if ($exhaustAct !== null) {
            $act = ['restriction' => $exhaustAct, 'filters' => []];
            $unparsedCanonical = array_slice($unparsedCanonical, 3, -4);
            $unparsedWords = array_slice($unparsedWords, 3, -4);
        }

        // "When you reduce the Might of an enemy unit here BY 1 OR MORE" (Ahri, Confident rad-038-167, task-223) - see
        // `reducedBy()`.
        $reducedBy = $alternatives === [] && $eventIds === ['might_reduced'] ? self::reducedBy($unparsedCanonical) : null;
        if ($reducedBy !== null) {
            $unparsedCanonical = array_slice($unparsedCanonical, 0, -4);
            $unparsedWords = array_slice($unparsedWords, 0, -4);
        }

        $classified = $this->subjectClassifier->classify(
            $subject,
            $unparsedCanonical,
            $unparsedWords,
            $act === null ? ($reducedBy === null ? [] : [$reducedBy]) : [$act['restriction']],
        );

        // `exhaustAct()` - "THREE OR MORE friendly units": the plural reads `each`, the threshold is a quantity, the
        // schema 2.189 form of "one or more X" (`at_least`), its amount the act's own minimum.
        if ($exhaustAct !== null && is_array($classified['filter'] ?? null)) {
            $classified['filter']['determiner'] = 'at_least';
            $classified['filter']['quantity'] = ['kind' => 'constant', 'amount' => $exhaustAct['atLeast']];
        }

        $triggerNode = [
            'events' => $eventIds,
            'logic' => count($eventIds) > 1 ? 'or' : null,
            'reference' => $subject['value'],
            'subject' => $classified,
            'filters' => [],
            // Extra context words not yet consumed (e.g. "here", "with a spell")
            // are intentionally NOT discarded - surfaced for the next stage
            // (ConditionNode-building) to turn into TriggerNode.filters.
            '_unparsedContext' => $unparsedWords,
        ];

        // Emitted ONLY when the clause carries a second condition, on the model of
        // `useRestriction`/`replacesPrevious`: the key is ABSENT on every other trigger node, so
        // the ~400 triggers of the corpus that state one condition stay byte-for-byte unchanged.
        if ($alternatives !== []) {
            $triggerNode['alternatives'] = $alternatives;
        }

        // `drawAct()` — the conditional statement read with the clause, handed to the assembler under its own key: the
        // assembler rebuilds `filters` from what it derives itself and does not read this node's `filters`.
        if ($act !== null && $act['filters'] !== []) {
            $triggerNode['_actFilters'] = $act['filters'];
        }

        return [
            'triggerNode' => $triggerNode,
            'remainderTokens' => $remainderTokens,
            'eventObjectParam' => $this->eventParameters?->sharedObjectParameter($eventIds),
            'eventActorParam' => $this->eventParameters?->sharedActorParameter($eventIds),
            'eventLocationParam' => $this->eventParameters?->sharedLocationParameter($eventIds),
        ];
    }

    /**
     * **479.4 - "by N or more"** closing "you reduce the Might of <object>" (Ahri, Confident, task-223).
     *
     * The size of the reduction is the event's own number - an arithmetic decrease is applied for an AMOUNT (479.4.a,
     * 479.4.e.2) - so the clause restricts which occurrence counts, the role TriggerSubjectNode.restrictions has: the
     * restriction `reduced_by` with its minimum (schema 2.187). Null when the leftover does not END in exactly
     * "by N or more", and nothing is consumed then.
     *
     * @param list<string> $words the canonical leftover after the verb
     *
     * @return array{kind: string, atLeast: int}|null
     */
    private static function reducedBy(array $words): ?array
    {
        $tail = array_slice($words, -4);

        if (count($tail) !== 4 || $tail[0] !== 'by' || !ctype_digit($tail[1]) || (int) $tail[1] < 1
            || array_slice($tail, 2) !== ['or', 'more']
        ) {
            return null;
        }

        return ['kind' => 'reduced_by', 'atLeast' => (int) $tail[1]];
    }

    /** Rule 144.3 / 370.1.a.2 - the number words a threshold of units is printed with ("THREE or more"). */
    private const ACT_NUMBER_WORDS = ['two' => 2, 'three' => 3, 'four' => 4, 'five' => 5];

    /**
     * **144.3.c / 370.1.a.2 - "N or more <objects> at the same time"** after "you exhaust" (Seraphine, Inspiring, task-232).
     *
     * 370.1.a.2: "An event can occur simultaneously with other events only when those events are all the result of the
     * same Game Action" - the units of a simultaneous Standard Move (144.3) are exhausted together, their Costs paid
     * simultaneously (144.3.c). "AT THE SAME TIME" therefore counts the ACT, exactly as "1 or more cards" does for a
     * draw (`drawAct()`): the same restriction `act` with its minimum (schema 2.194 widens it to `unit_exhausted`).
     * Null unless the leftover is exactly "<N|number word> or more <object> at the same time"; the caller keeps the
     * object for the classifier and drops the threshold and the closing four words.
     *
     * @param list<string> $words the canonical leftover after the verb
     *
     * @return array{kind: string, atLeast: int}|null
     */
    private static function exhaustAct(array $words): ?array
    {
        $amount = ctype_digit($words[0] ?? '') ? (int) $words[0] : (self::ACT_NUMBER_WORDS[$words[0] ?? ''] ?? null);

        if ($amount === null || $amount < 1 || count($words) < 8 || array_slice($words, 1, 2) !== ['or', 'more']
            || array_slice($words, -4) !== ['at', 'the', 'same', 'time']
        ) {
            return null;
        }

        return ['kind' => 'act', 'atLeast' => $amount];
    }

    /**
     * **414.1 / 383.2.a.1 - "1 or more cards [with N or more other cards in your hand]"** after "you draw" (task-218).
     *
     * Rule 414.1 makes a draw "a single card", so "draw 2" is two draws and the event is cried per card; "When you
     * draw 1 OR MORE cards" counts the ACT instead - it fires once however many cards that act took. Recorded as the
     * restriction `act` (with its minimum, "1 or more"), the eighth kind of TriggerSubjectNode.restrictions. What
     * follows ("with 9 or more OTHER cards in your hand") is the conditional statement 383.2.a.1 makes part of the
     * Trigger Condition, so it goes in TriggerNode.filters - a hand-size comparison that does not count the cards
     * of the act itself (`excludes: event_cards`, StatRefValueNode, schema 2.185).
     *
     * @param list<string> $words the canonical leftover after the verb
     *
     * @return array{restriction: array<string, mixed>, filters: list<array<string, mixed>>}|null
     */
    private static function drawAct(array $words): ?array
    {
        if (!ctype_digit($words[0]) || array_slice($words, 1, 3) !== ['or', 'more', 'card']) {
            return null;
        }

        $restriction = ['kind' => 'act', 'atLeast' => (int) $words[0]];
        $rest = array_slice($words, 4);

        if ($rest === []) {
            return ['restriction' => $restriction, 'filters' => []];
        }

        if ($rest[0] !== 'with' || !ctype_digit($rest[1] ?? '')
            || array_slice($rest, 2) !== ['or', 'more', 'other', 'card', 'in', 'your', 'hand']
        ) {
            return null;
        }

        return ['restriction' => $restriction, 'filters' => [[
            'kind' => 'comparison',
            'operator' => 'greater_than_or_equal',
            'left' => [
                'kind' => 'stat_ref', 'stat' => 'hand_size',
                'of' => TargetNodeFactory::forReference(['role' => 'controller']),
                'aggregation' => null,
                'excludes' => 'event_cards',
            ],
            'right' => ['kind' => 'constant', 'amount' => (int) $rest[1]],
        ]]];
    }

    /**
     * Same grammar as parse(), for a token stream that has ALREADY had its
     * punctuation stripped by the caller (no comma survives to mark the
     * trigger-clause/effect boundary) - needed for a granted ability quoted
     * mid-EFFECT ("SUBJECT has "When I conquer, you may move me..."",
     * EffectWrapperParser::tryParseGrantedTriggeredAbility): by the time
     * that sentence reaches EffectWrapperParser, SequenceEffectParser's own
     * pronoun-subject stripping (parseWithPossiblePronounSubject) has
     * already filtered ALL punctuation out, unlike parse()'s normal
     * top-level caller (AstAssembler), which always hands over the intact,
     * still-punctuated ContentAbility group. The boundary is instead
     * exactly where subject+verb(s) parsing stops consuming - there is
     * nothing else in the vocabulary a comma would have disambiguated once
     * punctuation is already gone.
     *
     * @param list<LexicalToken> $words tokens starting with "When"/
     *     "Whenever", punctuation already removed
     * @return array{triggerNode: array, remainderTokens: list<LexicalToken>}|array{failureReason: string, words: list<string>}
     */
    public function parseInline(array $words): array
    {
        $clauseTokens = array_slice($words, 1);
        $canonicalWords = array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
            $clauseTokens,
        );
        $rawWords = array_map(static fn (LexicalToken $t): string => $t->raw, $clauseTokens);

        $subject = $this->subjectParser->parse($canonicalWords, $rawWords);
        if ($subject === null) {
            return ['failureReason' => 'unknown_subject', 'words' => $rawWords];
        }

        $pos = $subject['consumed'];
        $verbMatch = $this->verbMap->match($canonicalWords, $pos);
        if ($verbMatch === null) {
            return ['failureReason' => 'unknown_verb', 'words' => $rawWords];
        }
        [$eventIds, $verbConsumed] = $verbMatch;
        $pos += $verbConsumed;

        while ($pos < count($canonicalWords) && $canonicalWords[$pos] === 'or') {
            $nextVerb = $this->verbMap->match($canonicalWords, $pos + 1);
            if ($nextVerb === null) {
                break;
            }
            [$moreEventIds, $moreConsumed] = $nextVerb;
            $eventIds = [...$eventIds, ...$moreEventIds];
            $pos += 1 + $moreConsumed;
        }

        $triggerNode = [
            'events' => $eventIds,
            'logic' => count($eventIds) > 1 ? 'or' : null,
            'reference' => $subject['value'],
            // Classified from the clause SUBJECT alone, with an empty leftover on purpose.
            // This path has no comma to mark where the clause ends (the caller stripped all
            // punctuation - see this method's docblock), so everything past the verb is
            // handed on as the effect and there is no span that is known to be the verb's
            // object. Reading the effect's opening words as one would invent a restriction
            // rather than record it. Every corpus card reaching here is a granted ability
            // whose subject already carries the answer ("SUBJECT has "When I conquer, ..."").
            'subject' => $this->subjectClassifier->classify($subject, [], []),
            'filters' => [],
            '_unparsedContext' => [],
        ];

        return [
            'triggerNode' => $triggerNode,
            'remainderTokens' => array_slice($clauseTokens, $pos),
            'eventObjectParam' => $this->eventParameters?->sharedObjectParameter($eventIds),
            'eventActorParam' => $this->eventParameters?->sharedActorParameter($eventIds),
            'eventLocationParam' => $this->eventParameters?->sharedLocationParameter($eventIds),
        ];
    }

    /**
     * "When you look at cards from the top of your deck (and don't draw
     * them) and see me, you may play me for Rainbow." (Nocturne,
     * Horrifying, schema 2.54's 'card_seen_while_looking' - see that
     * EventId's own $comment) - the exact one-off this class's docblock
     * already flagged as "unusually complex phrasing... not worth
     * generalizing from": a compound verb phrase ("look... and see") with
     * an embedded parenthetical and a trailing object ("me") that doesn't
     * fit the normal subject-then-verb(s) grammar at all. Matches the
     * EXACT canonical word sequence rather than attempting a general
     * "look...and see X" grammar with no second corpus example to confirm
     * it against - genuinely narrower than every other trigger shape this
     * class handles, by design.
     *
     * @param list<LexicalToken> $tokens
     * @return array{triggerNode: array, remainderTokens: list<LexicalToken>}|null
     */
    private function tryParseSeenWhileLookingTrigger(array $tokens): ?array
    {
        if ($tokens === [] || mb_strtolower($tokens[0]->canonical ?? $tokens[0]->raw) !== 'when') {
            return null;
        }

        $expected = ['you', 'predict', 'at', 'card', 'from', 'the', 'top', 'of', 'your', 'main deck', 'and', "don't", 'draw', 'them', 'and', 'see', 'me'];
        $wordIndex = 0;
        $matchedTokenIndex = null;
        foreach ($tokens as $i => $token) {
            if ($i === 0 || $token->type === LexicalTokenType::Punctuation) {
                continue;
            }
            if ($wordIndex >= count($expected) || mb_strtolower($token->canonical ?? $token->raw) !== $expected[$wordIndex]) {
                return null;
            }
            $wordIndex++;
            if ($wordIndex === count($expected)) {
                $matchedTokenIndex = $i;
                break;
            }
        }
        if ($matchedTokenIndex === null) {
            return null;
        }

        $commaIndex = null;
        for ($i = $matchedTokenIndex + 1, $count = count($tokens); $i < $count; $i++) {
            if ($tokens[$i]->type === LexicalTokenType::Punctuation && $tokens[$i]->raw === ',') {
                $commaIndex = $i;
                break;
            }
        }

        return [
            'triggerNode' => [
                'events' => ['card_seen_while_looking'],
                'logic' => null,
                'reference' => ['role' => 'self'],
                'subject' => TriggerSubject::self(),
                'filters' => [],
                '_unparsedContext' => [],
            ],
            'remainderTokens' => $commaIndex !== null ? array_slice($tokens, $commaIndex + 1) : [],
        ];
    }

    /**
     * "As I'm revealed from your deck, [Add] Energy2." (Undertitan,
     * sfd-175-221, the only corpus card with this shape) - AbilityShapeClassifier
     * routes this exact literal skeleton to Triggered rather than Static (see
     * its own docblock), so this parser must recognize the leading "As"
     * (every other trigger clause this class handles starts "When"/
     * "Whenever") rather than assuming index 0 is always skippable as such.
     * events=['reveal'] (rule 425.1.a.1's "the act of being Revealed" is
     * itself referenceable), reference=self. "from your deck" is a location
     * qualifier consumed without its own TriggerNode field, the same
     * skip-without-representing convention already used for "here"/"at a
     * battlefield" in TargetPhraseParser.
     *
     * @param list<LexicalToken> $tokens
     * @return array{triggerNode: array, remainderTokens: list<LexicalToken>}|null
     */
    private function tryParseRevealedFromDeckTrigger(array $tokens): ?array
    {
        if ($tokens === [] || mb_strtolower($tokens[0]->canonical ?? $tokens[0]->raw) !== 'as') {
            return null;
        }

        $expected = ["i'm", 'reveal', 'from', 'your', 'main deck'];
        $wordIndex = 0;
        $matchedTokenIndex = null;
        foreach ($tokens as $i => $token) {
            if ($i === 0 || $token->type === LexicalTokenType::Punctuation) {
                continue;
            }
            if ($wordIndex >= count($expected) || mb_strtolower($token->canonical ?? $token->raw) !== $expected[$wordIndex]) {
                return null;
            }
            $wordIndex++;
            if ($wordIndex === count($expected)) {
                $matchedTokenIndex = $i;
                break;
            }
        }
        if ($matchedTokenIndex === null) {
            return null;
        }

        $commaIndex = null;
        for ($i = $matchedTokenIndex + 1, $count = count($tokens); $i < $count; $i++) {
            if ($tokens[$i]->type === LexicalTokenType::Punctuation && $tokens[$i]->raw === ',') {
                $commaIndex = $i;
                break;
            }
        }

        return [
            'triggerNode' => [
                'events' => ['reveal'],
                'logic' => null,
                'reference' => ['role' => 'self'],
                'subject' => TriggerSubject::self(),
                'filters' => [],
                '_unparsedContext' => [],
            ],
            'remainderTokens' => $commaIndex !== null ? array_slice($tokens, $commaIndex + 1) : [],
        ];
    }

    /**
     * "As you play this, name a tag." (The List, unl-138-219, the only
     * corpus card with this shape) - AbilityShapeClassifier already routes
     * this exact literal skeleton to Triggered (see its own docblock);
     * events=['card_played'] (the same EventId "When you play me,"
     * ordinarily uses), reference=self - "As" here is a synonym for "When"
     * for this ONE-TIME discrete action, not the general Static
     * conditional-passive "As X," reading.
     *
     * @param list<LexicalToken> $tokens
     * @return array{triggerNode: array, remainderTokens: list<LexicalToken>}|null
     */
    private function tryParseAsYouPlayThisTrigger(array $tokens): ?array
    {
        if ($tokens === [] || mb_strtolower($tokens[0]->canonical ?? $tokens[0]->raw) !== 'as') {
            return null;
        }

        $expected = ['you', 'play', 'this'];
        $wordIndex = 0;
        $matchedTokenIndex = null;
        foreach ($tokens as $i => $token) {
            if ($i === 0 || $token->type === LexicalTokenType::Punctuation) {
                continue;
            }
            if ($wordIndex >= count($expected) || mb_strtolower($token->canonical ?? $token->raw) !== $expected[$wordIndex]) {
                return null;
            }
            $wordIndex++;
            if ($wordIndex === count($expected)) {
                $matchedTokenIndex = $i;
                break;
            }
        }
        if ($matchedTokenIndex === null) {
            return null;
        }

        $commaIndex = null;
        for ($i = $matchedTokenIndex + 1, $count = count($tokens); $i < $count; $i++) {
            if ($tokens[$i]->type === LexicalTokenType::Punctuation && $tokens[$i]->raw === ',') {
                $commaIndex = $i;
                break;
            }
        }

        return [
            'triggerNode' => [
                'events' => ['card_played'],
                'logic' => null,
                'reference' => ['role' => 'self'],
                'subject' => TriggerSubject::self(),
                'filters' => [],
                '_unparsedContext' => [],
            ],
            'remainderTokens' => $commaIndex !== null ? array_slice($tokens, $commaIndex + 1) : [],
        ];
    }

    /**
     * "When a showdown begins here, ..." (Diana, Lunari - unl-079-219/
     * unl-079a-219, the only corpus card with this shape) - this class's own
     * docblock flags "an abstract event noun as subject" as unmodeled: "a
     * showdown" is not a game OBJECT with a cardTypeId filter
     * TriggerSubjectParser can resolve, it names the EVENT itself. Matched
     * as its own exact skeleton rather than teaching TriggerSubjectParser a
     * new "abstract noun" reading on a single example. reference=self (the
     * card cares whether a Showdown begins AT ITS OWN battlefield - "here"
     * dropped without its own TriggerNode field, the same skip-without-
     * representing convention as "here"/"at a battlefield" elsewhere).
     *
     * @param list<LexicalToken> $tokens
     * @return array{triggerNode: array, remainderTokens: list<LexicalToken>}|null
     */
    /**
     * "When a combat that I was in ends, ..." (Affectionate Poro ven-024-166
     * and Mournful Witness ven-028-166, the only corpus cards with this
     * shape) - the same "abstract event noun as subject" gap this class's
     * docblock flags and tryParseShowdownBeginsTrigger above already handles
     * for Showdowns: "a combat" names the EVENT, and the relative clause
     * "that I was in" qualifies the event rather than the subject, so
     * TriggerSubjectParser has nothing to bind (it reported unknown_subject).
     *
     * Rule 468.7 names the event outright ("1. Combat ends.") and 468.7.b
     * confirms it is the moment abilities key off ("At the end of Combat or
     * Combat ends effects take place") - hence the new EventId
     * 'combat_ended' (schema 2.130), the natural sibling of the already
     * present 'combat_opened'/'combat_won'/'combat_lost'.
     *
     * "a combat THAT I WAS IN" becomes reference=self with no extra filter,
     * exactly as the existing 'combat_won'/'combat_lost' verbs already
     * encode "When I win/lose a combat": the participation clause is what
     * ties the event to this card, which is precisely what a self reference
     * means on those siblings. Adding an is_in_combat filter on top would
     * also be wrong at this instant - rule 468.7.a strips the attacker and
     * defender designations as the combat ends, so the predicate rule 741.3
     * defines is already false by then.
     *
     * @param list<LexicalToken> $tokens
     * @return array{triggerNode: array, remainderTokens: list<LexicalToken>}|null
     */
    /**
     * "When MY MIGHT BECOMES 10 OR MORE, empower me." (Renekton, Brute
     * ven-092-166/ven-092a-166, the only corpus card with this shape).
     *
     * The subject is a STAT of the source, not an object or a player, so
     * TriggerSubjectParser reported unknown_subject. Built as the new
     * 'might_changed' EventId (schema 2.130) plus the threshold as a
     * ComparisonConditionNode in TriggerNode.filters - the same decomposition
     * rule 709 gives for the fixed-threshold 'became_mighty' ("at the moment
     * its Might changes from being less than 5 to being 5 or greater"). The
     * threshold stays data because, unlike Mighty, no rule names "Might 10".
     *
     * @param list<LexicalToken> $tokens
     * @return array{triggerNode: array, remainderTokens: list<LexicalToken>}|null
     */
    private function tryParseOwnMightThresholdTrigger(array $tokens): ?array
    {
        if ($tokens === [] || mb_strtolower($tokens[0]->canonical ?? $tokens[0]->raw) !== 'when') {
            return null;
        }

        $words = [];
        $indexes = [];
        foreach ($tokens as $i => $token) {
            if ($i === 0 || $token->type === LexicalTokenType::Punctuation) {
                continue;
            }
            $words[] = $token;
            $indexes[] = $i;
        }
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (array_slice($canon, 0, 3) !== ['my', 'might', 'become']
            || ($words[3] ?? null)?->type !== LexicalTokenType::Number
            || array_slice($canon, 4, 2) !== ['or', 'more']
        ) {
            return null;
        }

        $commaIndex = null;
        for ($i = $indexes[5] + 1, $count = count($tokens); $i < $count; $i++) {
            if ($tokens[$i]->type === LexicalTokenType::Punctuation && $tokens[$i]->raw === ',') {
                $commaIndex = $i;
                break;
            }
        }

        return [
            'triggerNode' => [
                'events' => ['might_changed'],
                'logic' => null,
                'reference' => ['role' => 'self'],
                'subject' => TriggerSubject::self(),
                'filters' => [[
                    'kind' => 'comparison',
                    'operator' => 'greater_than_or_equal',
                    'left' => [
                        'kind' => 'stat_ref', 'stat' => 'might',
                        'of' => TargetNodeFactory::forReference(['role' => 'self']),
                        'aggregation' => null,
                    ],
                    'right' => ['kind' => 'constant', 'amount' => (int) $words[3]->raw],
                ]],
                '_unparsedContext' => [],
            ],
            'remainderTokens' => $commaIndex !== null ? array_slice($tokens, $commaIndex + 1) : [],
        ];
    }

    private function tryParseCombatIWasInEndsTrigger(array $tokens): ?array
    {
        if ($tokens === [] || mb_strtolower($tokens[0]->canonical ?? $tokens[0]->raw) !== 'when') {
            return null;
        }

        $nonPunctWords = [];
        $nonPunctIndexes = [];
        foreach ($tokens as $i => $token) {
            if ($i === 0 || $token->type === LexicalTokenType::Punctuation) {
                continue;
            }
            $nonPunctWords[] = mb_strtolower($token->canonical ?? $token->raw);
            $nonPunctIndexes[] = $i;
        }

        if (array_slice($nonPunctWords, 0, 7) !== ['a', 'combat', 'that', 'i', 'was', 'in', 'ends']) {
            return null;
        }

        $commaIndex = null;
        for ($i = $nonPunctIndexes[6] + 1, $count = count($tokens); $i < $count; $i++) {
            if ($tokens[$i]->type === LexicalTokenType::Punctuation && $tokens[$i]->raw === ',') {
                $commaIndex = $i;
                break;
            }
        }

        return [
            'triggerNode' => [
                'events' => ['combat_ended'],
                'logic' => null,
                'reference' => ['role' => 'self'],
                'subject' => TriggerSubject::self(),
                'filters' => [],
                '_unparsedContext' => [],
            ],
            'remainderTokens' => $commaIndex !== null ? array_slice($tokens, $commaIndex + 1) : [],
        ];
    }

    /**
     * "When COMBAT STARTS HERE, the attacker and defender each [Add] [E]1."
     * (Threshold of the Gray ven-166-166, the only corpus card with this
     * shape) - the same "abstract event noun as subject" family as
     * tryParseShowdownBeginsTrigger just below, on the already-existing
     * 'combat_opened' EventId. "here" is dropped without a field of its own,
     * the same convention that method uses: the source IS the battlefield.
     *
     * @param list<LexicalToken> $tokens
     * @return array{triggerNode: array, remainderTokens: list<LexicalToken>}|null
     */
    /**
     * "When you play A UNIT, GEAR, OR ACTIVATED ABILITY WITH ENERGY COST
     * [E]7 OR MORE, you may exhaust me to ready up to 2 runes." (Curator of
     * the Sands ven-145-166/ven-192-166).
     *
     * Rule 206 / 206.1 (task-205): the object list names TWO natures, and each is measured by a
     * different cost. A unit or gear is a CARD - "use its printed or copied cost" (206) - and an
     * activated ability is not one - "use its base cost" (206.1, whose worked example is this very
     * card). "Playing" an activated ability is loose printed wording for using one
     * (377.2: "Card text will refer to activating Activated Abilities with the word use or play"),
     * which is a different event: two Conditions of one ability (383.2.a), written as the head
     * clause (`card_played`, a filtered unit or gear) and one `alternatives` clause
     * (`ability_activated`, a filtered ability with no card type). Both filters say the same
     * threshold; WHICH cost it reads is the event's to say, never the total paid (356.4: a
     * discount alters what is paid, not the printed or base cost).
     *
     * Before task-205 the clause was a single `filtered` subject whose restriction sat in a
     * `matches_filter` the assembler never carried over, so the artifact said "any card or
     * ability at any cost" - the object was lost without a diagnostic.
     *
     * @param list<LexicalToken> $tokens
     * @return array{triggerNode: array, remainderTokens: list<LexicalToken>}|null
     */
    private function tryParseExpensiveCardOrAbilityTrigger(array $tokens): ?array
    {
        if ($tokens === [] || mb_strtolower($tokens[0]->canonical ?? $tokens[0]->raw) !== 'when') {
            return null;
        }

        $words = [];
        foreach ($tokens as $i => $token) {
            if ($i === 0 || $token->type === LexicalTokenType::Punctuation) {
                continue;
            }
            $words[] = $token;
        }
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (array_slice($canon, 0, 11) !== [
            'you', 'play', 'a', 'unit', 'gear', 'or', 'activate', 'ability',
            'with', 'energy', 'cost',
        ] || ($words[11] ?? null)?->type !== LexicalTokenType::Symbol
            || array_slice($canon, 12, 2) !== ['or', 'more']
        ) {
            return null;
        }

        $threshold = (int) (preg_replace('/\D/', '', $words[11]->raw) ?: '0');

        // The trigger clause runs to the comma AFTER "or more", not the first
        // comma in the sentence: the object list has its own commas.
        $commaIndex = null;
        $seen = 0;
        foreach ($tokens as $i => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                $seen++;
                if ($seen === 3) {
                    $commaIndex = $i;
                    break;
                }
            }
        }

        return [
            'triggerNode' => [
                'events' => ['card_played'],
                'logic' => null,
                'reference' => ['role' => 'controller'],
                'subject' => TriggerSubject::filtered(self::costAtLeast(['unit', 'gear'], $threshold)),
                'filters' => [],
                'alternatives' => [[
                    'events' => ['ability_activated'],
                    'logic' => null,
                    'reference' => ['role' => 'controller'],
                    'subject' => TriggerSubject::filtered(self::costAtLeast([], $threshold)),
                ]],
                '_unparsedContext' => [],
            ],
            'remainderTokens' => $commaIndex !== null ? array_slice($tokens, $commaIndex + 1) : [],
        ];
    }

    /**
     * "a <types> with Energy cost [N] or more" as a TargetNode - the shape every other cost-bounded
     * trigger subject of the corpus writes (Lux, Illuminated ogs-006-024).
     *
     * @param list<string> $cardTypeIds
     *
     * @return array<string, mixed>
     */
    private static function costAtLeast(array $cardTypeIds, int $threshold): array
    {
        return [
            'bindingId' => null, 'determiner' => 'a', 'quantity' => null,
            'filter' => [
                'cardTypeIds' => $cardTypeIds, 'tags' => [], 'lacksTags' => [], 'controller' => null,
                'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null,
                'statComparisons' => [[
                    'kind' => 'comparison',
                    'operator' => 'greater_than_or_equal',
                    'left' => [
                        'kind' => 'stat_ref', 'stat' => 'energy_cost',
                        'of' => TargetNodeFactory::forReference(['role' => 'filtered_object']),
                        'aggregation' => null,
                    ],
                    'right' => ['kind' => 'constant', 'amount' => $threshold],
                ]],
                'hasNamedTag' => null,
            ],
            'zone' => null, 'reference' => null,
        ];
    }

    private function tryParseCombatStartsHereTrigger(array $tokens): ?array
    {
        if ($tokens === [] || mb_strtolower($tokens[0]->canonical ?? $tokens[0]->raw) !== 'when') {
            return null;
        }

        $indexes = [];
        $canon = [];
        foreach ($tokens as $i => $token) {
            if ($i === 0 || $token->type === LexicalTokenType::Punctuation) {
                continue;
            }
            $canon[] = mb_strtolower($token->canonical ?? $token->raw);
            $indexes[] = $i;
        }
        if (array_slice($canon, 0, 3) !== ['combat', 'starts', 'here']) {
            return null;
        }

        $commaIndex = null;
        for ($i = $indexes[2] + 1, $count = count($tokens); $i < $count; $i++) {
            if ($tokens[$i]->type === LexicalTokenType::Punctuation && $tokens[$i]->raw === ',') {
                $commaIndex = $i;
                break;
            }
        }

        return [
            'triggerNode' => [
                'events' => ['combat_opened'],
                'logic' => null,
                'reference' => ['role' => 'self'],
                'subject' => TriggerSubject::any(TriggerSubject::LOCATION_HERE),
                'filters' => [],
                '_unparsedContext' => [],
            ],
            'remainderTokens' => $commaIndex !== null ? array_slice($tokens, $commaIndex + 1) : [],
        ];
    }

    private function tryParseShowdownBeginsTrigger(array $tokens): ?array
    {
        if ($tokens === [] || mb_strtolower($tokens[0]->canonical ?? $tokens[0]->raw) !== 'when') {
            return null;
        }

        $nonPunctWords = [];
        $nonPunctIndexes = [];
        foreach ($tokens as $i => $token) {
            if ($i === 0 || $token->type === LexicalTokenType::Punctuation) {
                continue;
            }
            $nonPunctWords[] = mb_strtolower($token->canonical ?? $token->raw);
            $nonPunctIndexes[] = $i;
        }

        if (array_slice($nonPunctWords, 0, 3) !== ['a', 'showdown', 'begins']) {
            return null;
        }

        $matchedTokenIndex = $nonPunctIndexes[2];
        $isHere = ($nonPunctWords[3] ?? null) === 'here';
        if ($isHere) {
            $matchedTokenIndex = $nonPunctIndexes[3];
        }

        $commaIndex = null;
        for ($i = $matchedTokenIndex + 1, $count = count($tokens); $i < $count; $i++) {
            if ($tokens[$i]->type === LexicalTokenType::Punctuation && $tokens[$i]->raw === ',') {
                $commaIndex = $i;
                break;
            }
        }

        return [
            'triggerNode' => [
                'events' => ['showdown_started'],
                'logic' => null,
                'reference' => ['role' => 'self'],
                // A Showdown is an event, not a game object, so nothing restricts WHAT it
                // happened to; "here" (359.3.f.1) is the whole restriction, and until now
                // this method dropped it - its own docblock said so ("here" dropped without
                // its own TriggerNode field).
                'subject' => TriggerSubject::any($isHere
                    ? TriggerSubject::LOCATION_HERE
                    : TriggerSubject::LOCATION_ANY),
                'filters' => [],
                '_unparsedContext' => [],
            ],
            'remainderTokens' => $commaIndex !== null ? array_slice($tokens, $commaIndex + 1) : [],
        ];
    }

    /**
     * "When this is played, discarded, or killed, draw 1." (Scrapheap) - a
     * passive-voice, comma-joined VERB LIST where none of those internal
     * commas are the clause/effect separator, unlike parse()'s normal
     * assumption that the FIRST comma splits clause from effect. Found via
     * corpus validation: the naive first-comma split cut this clause after
     * "played" instead of after "killed", swallowing "discarded, or killed,
     * draw 1" as if it were all trigger-clause content.
     *
     * Only handles the "SUBJECT is/are VERB(, VERB)*(, or VERB)?" shape
     * specifically (verbs are all single-word past participles here, unlike
     * the 2-3 word phrase verbs SINGLE_VERBS/PHRASES also support elsewhere -
     * not attempted for phrase verbs, no corpus evidence they combine with
     * this passive-list construction).
     *
     * @param list<LexicalToken> $tokens the whole ContentAbility group's
     *     tokens, starting with "When"
     * @return array{triggerNode: array, remainderTokens: list<LexicalToken>}|null
     */
    private function tryParsePassiveMultiVerb(array $tokens): ?array
    {
        $rest = array_slice($tokens, 1); // skip "When"
        $words = array_values(array_filter($rest, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canonicalWords = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        $rawWords = array_map(static fn (LexicalToken $t): string => $t->raw, $words);

        // For each word index, the index (within $rest) of the comma that
        // immediately follows it, if any - lost by the punctuation-filtering
        // above, needed to tell "played, discarded" (comma = list separator,
        // more verbs follow) apart from "played here, draw 1" (comma = the
        // real clause/effect boundary). Built in the SAME pass as $words so
        // the two can never fall out of sync.
        $commaTokenIndexAfterWord = [];
        $wordIndex = -1;
        foreach ($rest as $tokenIndex => $token) {
            if ($token->type === LexicalTokenType::Punctuation) {
                if ($token->raw === ',' && $wordIndex >= 0 && !isset($commaTokenIndexAfterWord[$wordIndex])) {
                    $commaTokenIndexAfterWord[$wordIndex] = $tokenIndex;
                }
                continue;
            }
            $wordIndex++;
        }

        $subject = $this->subjectParser->parse($canonicalWords, $rawWords);
        if ($subject === null) {
            return null;
        }
        $pos = $subject['consumed'];
        if (!in_array($canonicalWords[$pos] ?? null, ['is', 'are'], true)) {
            return null;
        }
        $pos++;

        $eventIds = [];
        while (true) {
            $verbMatch = $this->verbMap->match($canonicalWords, $pos);
            if ($verbMatch === null) {
                return null;
            }
            [$ids, $consumed] = $verbMatch;
            $eventIds = [...$eventIds, ...$ids];
            $pos += $consumed;

            $hadComma = isset($commaTokenIndexAfterWord[$pos - 1]);
            $continuePos = $pos;
            if (($canonicalWords[$continuePos] ?? null) === 'or') {
                $continuePos++;
            } elseif (!$hadComma) {
                break; // no comma, no "or" right after this verb - list ends here
            }

            // Peek: does the next position actually start a KNOWN verb? If
            // not, the comma/or just tentatively consumed was NOT part of the
            // verb list after all - it is the real clause/effect separator.
            // "draw" is ALSO a registered trigger verb (for "When you draw a
            // card..." elsewhere), a genuine false positive here: "played,
            // discarded, or killed, draw 1" has "draw" right after the REAL
            // clause/effect comma, not as a 4th list item. A NUMBER
            // immediately after the peeked verb is a strong signal it's
            // "draw N" the EFFECT, not a bare trigger verb (trigger verbs in
            // this passive-list shape never take a following amount) -
            // found only by executing this exact sentence and seeing
            // "discarded" silently drop out, not by re-reading the loop.
            $peekMatch = $this->verbMap->match($canonicalWords, $continuePos);
            $peekFollowedByNumber = $peekMatch !== null
                && isset($words[$continuePos + $peekMatch[1]])
                && $words[$continuePos + $peekMatch[1]]->type === LexicalTokenType::Number;
            if ($peekMatch === null || $peekFollowedByNumber) {
                break;
            }
            $pos = $continuePos;
        }

        // Where the verb list actually stopped, kept before the block below moves $pos past
        // the clause/effect comma: everything between the two is the trailing context, which
        // is what TriggerNode.subject must be read from.
        $verbEnd = $pos;

        if (!isset($commaTokenIndexAfterWord[$pos - 1])) {
            // No comma immediately after the last matched verb - there may
            // still be trailing context before the real separator ("is
            // returned TO A PLAYER'S HAND, that player may...", Ripper's Bay:
            // a single verb, not a list, with a prepositional phrase before
            // the comma). Find the NEXT comma at or after this position
            // rather than requiring an exact match, treating everything in
            // between as unparsed trailing context (same treatment the
            // normal parse() path already gives "here"/"with a spell" - see
            // its own _unparsedContext comment).
            $nextCommaWordIndex = null;
            foreach ($commaTokenIndexAfterWord as $wordIdx => $tokenIdx) {
                if ($wordIdx >= $pos - 1) {
                    $nextCommaWordIndex = $wordIdx;
                    break;
                }
            }
            if ($nextCommaWordIndex === null) {
                return null;
            }
            $pos = $nextCommaWordIndex + 1;
        }

        return [
            'triggerNode' => [
                'events' => $eventIds,
                'logic' => count($eventIds) > 1 ? 'or' : null,
                'reference' => $subject['value'],
                // PASSIVE VOICE puts the event's object in the subject position - "When
                // THIS is played, discarded, or killed" is the same Play Effect (383.4.a)
                // as "When you play this", said the other way round. So the subject alone
                // answers, and the trailing context this branch may have skipped over
                // ("is returned TO A PLAYER'S HAND") is reported as an unread location.
                'subject' => $this->subjectClassifier->classify(
                    $subject,
                    array_slice($canonicalWords, $verbEnd, max(0, $pos - 1 - $verbEnd)),
                    array_slice($rawWords, $verbEnd, max(0, $pos - 1 - $verbEnd)),
                ),
                'filters' => [],
                '_unparsedContext' => [],
            ],
            'remainderTokens' => array_slice($rest, $commaTokenIndexAfterWord[$pos - 1] + 1),
        ];
    }

    /**
     * <a id="une-condition-plusieurs-clauses"></a>
     * **383.2.a / 383.3.a.3 - une Condition, PLUSIEURS clauses.**
     *
     * ```
     * 383.2.    Triggered Abilities have a Condition and an Effect.
     * 383.2.a.  The Condition is the clause with When, At, or the Nth Time.
     * 383.3.a.3 ... Ornn, Blacksmith reads "When you play me or when I hold, look at the top 4
     *           cards of your Main Deck..." ...
     * ```
     *
     * La 383.3.a.3 cite Ornn mot pour mot comme **UNE** capacite dont la Condition tient deux
     * clauses. Elle ne dit pas comment les separer, et c'est le vide de regle que cette grammaire
     * heritait : la boucle « *or VERBE* » ci-dessus ne compose que des EVENEMENTS sous un seul
     * sujet, donc « *or when **I** hold* » - un second sujet - tombait dans le leftover et
     * disparaissait **en silence**, sur 20 cartes et 8 phrasings.
     *
     * ## Une liste d'alternatives, et non deux capacites (schema 2.159, ⚖️ n°1)
     *
     * Scinder en deux `triggered` de meme effet aurait deplace le RANG de toutes les capacites
     * suivantes de la carte, et un rang de capacite est une **adresse** que les snapshots portent
     * (`sourceAbilityIndex` 1.22, `delayedAbilityIndex` 1.39). La 383.3.a.3 lit d'ailleurs Ornn
     * comme une capacite ; le schema doit pouvoir dire « une capacite, N conditions ».
     *
     * ## LE SPLIT NE S'ESSAIE QUE SI LE SPAN ENTIER NE SE LIT PAS
     *
     * C'est la garde qui borne ce changement, et elle n'est pas une precaution : « *a unit or
     * gear* » est UN objet dont le milieu est un « or », et le couper en deux alternatives
     * reecrirait des artefacts que rien ne demandait de toucher - le « gros diff pour zero gain »
     * du § 2 de docs/CARDAST.md. Le span est donc d'abord soumis a
     * `TriggerSubjectClassifier::classifyStrict()` (`#strict`), et le split ne s'essaie que sur ce
     * que la grammaire journalisait deja.
     *
     * ## QUATRE FORMES, ET UN ORDRE
     *
     * | Ce que l'alternative ecrit | Carte |
     * |---|---|
     * | « *or **when** I hold* » | Ivern unl-051-219, Ornn sfd-058-221, Illaoi ven-109-166 |
     * | « ***and** when I conquer* » | Sett ogn-164-298 |
     * | « *or **I** attack* », « *or I'm played from [Hidden]* » | Kennen ven-135-166, Teemo ogn-121-298 |
     * | « *or **the first time** you play a non-token gear each turn* » | Jayce ven-068-166 |
     * | « *or another Dragon* » - un OBJET, sur l'evenement de tete (⚖️ n°2) | Gentle Gemdragon unl-104-219 |
     *
     * **Le connecteur imprime ne decide de rien.** Sett ecrit « and », Ornn « or », et la 383.1
     * fait partir la capacite « *once for each time its condition is met* » : ce sont deux
     * conditions dont chacune suffit, donc le mot n'est pas stocke. L'enregistrer ferait croire a
     * une conjonction que la regle ne demande nulle part.
     *
     * **Un seul niveau, et c'est mesure** : aucune carte du corpus n'ecrit trois clauses, donc le
     * balayage s'arrete au premier split. Le champ est une LISTE parce que la regle n'en borne pas
     * le nombre, pas parce qu'une carte en demande deux.
     *
     * @param list<string> $canon la queue de clause, canonique
     * @param list<string> $raw   la meme, en surface
     * @param list<string> $headEvents les evenements de la clause de tete - ce qu'une alternative
     *        qui n'ecrit qu'un OBJET reprend (⚖️ n°2)
     * @param array{kind: string, value: array<string, mixed>, consumed: int} $headSubject
     * @return array{0: list<string>, 1: list<string>, 2: list<array<string, mixed>>}
     */
    private function splitAlternatives(array $canon, array $raw, array $headEvents, array $headSubject): array
    {
        if ($this->subjectClassifier->classifyStrict($headSubject, $canon, $raw) !== null) {
            return [$canon, $raw, []];
        }

        foreach ($canon as $i => $word) {
            if ($word !== 'or' && $word !== 'and') {
                continue;
            }

            $alternative = $this->parseAlternative(
                array_slice($canon, $i + 1),
                array_slice($raw, $i + 1),
                $headEvents,
                $headSubject,
            );

            if ($alternative !== null) {
                return [array_slice($canon, 0, $i), array_slice($raw, 0, $i), [$alternative]];
            }
        }

        return [$canon, $raw, []];
    }

    /**
     * Une alternative, ou `null` quand ces mots n'en forment pas une que cette grammaire lise.
     *
     * **Elle porte SON sujet, SA reference et SES restrictions**, ce qui est toute la raison du
     * champ : le « *from [Hidden]* » de Teemo (ogn-121-298) etait recolle en `restrictions[]` sur
     * la PREMIERE condition, ce qui disait « je defends **et** je viens de [Hidden] » la ou la
     * carte dit « ou ». Une condition perdue et une condition durcie sont le meme defaut lu par
     * ses deux bouts.
     *
     * @param list<string> $canon
     * @param list<string> $raw
     * @param list<string> $headEvents
     * @param array{kind: string, value: array<string, mixed>, consumed: int} $headSubject
     * @return array<string, mixed>|null
     */
    private function parseAlternative(array $canon, array $raw, array $headEvents, array $headSubject): ?array
    {
        if ($canon === []) {
            return null;
        }

        if ($canon[0] === 'when') {
            $canon = array_slice($canon, 1);
            $raw = array_slice($raw, 1);
        }

        // 383.1 - « *THE FIRST TIME you play a non-token gear each turn* » (Jayce ven-068-166).
        // Le nombre PRECEDE le sujet ici, la ou `TriggerSubjectClassifier::stripRestrictions()` ne
        // le lit qu'a l'interieur du groupe nominal : il est donc lu ici et passe en restriction
        // deja formee, avec la meme table d'ordinaux que la ou l'autre forme se lit.
        $ordinal = null;
        if (count($canon) >= 3 && $canon[0] === 'the' && $canon[2] === 'time'
            && isset(TriggerSubjectClassifier::ORDINAL_WORDS[$canon[1]])
        ) {
            $ordinal = TriggerSubjectClassifier::ORDINAL_WORDS[$canon[1]];
            $canon = array_slice($canon, 3);
            $raw = array_slice($raw, 3);
        }

        $alternative = $this->alternativeWithItsOwnVerb($canon, $raw, $ordinal);
        if ($alternative !== null) {
            return $alternative;
        }

        // ⚖️ n°2 - « *When you play **me or another Dragon*** » (unl-104-219) : un VERBE, deux
        // objets. Deux alternatives sur le MEME evenement, la 383.1 faisant partir la capacite une
        // fois par condition remplie - jouer Gemdragon ne remplit que la premiere. Une cinquieme
        // valeur d'`object` (`self_or_filtered`) aurait fait comparer deux choses sous un mot, et
        // ce schema en a deja ecrit puis retire une (`TriggerSubjectNode.object`).
        if ($ordinal !== null) {
            return null;
        }

        $subject = $this->subjectClassifier->classifyStrict($headSubject, $canon, $raw);

        return $subject === null ? null : [
            'events' => $headEvents,
            'logic' => count($headEvents) > 1 ? 'or' : null,
            'reference' => $headSubject['value'],
            'subject' => $subject,
        ];
    }

    /**
     * L'alternative qui ecrit son propre SUJET et son propre VERBE - les quatre premieres formes
     * du tableau de `splitAlternatives()`.
     *
     * @param list<string> $canon
     * @param list<string> $raw
     * @return array<string, mixed>|null
     */
    private function alternativeWithItsOwnVerb(array $canon, array $raw, ?int $ordinal): ?array
    {
        $subject = $this->subjectParser->parse($canon, $raw);
        if ($subject === null) {
            return null;
        }

        $verbMatch = $this->verbMap->match($canon, $subject['consumed']);
        if ($verbMatch === null) {
            return null;
        }

        [$eventIds, $verbConsumed] = $verbMatch;
        $pos = $subject['consumed'] + $verbConsumed;

        // La meme composition « *or VERBE* » que la clause de tete, pour la meme raison : deux
        // evenements sous un seul sujet ne sont pas deux conditions.
        while ($pos < count($canon) && $canon[$pos] === 'or') {
            $next = $this->verbMap->match($canon, $pos + 1);
            if ($next === null) {
                break;
            }
            [$moreEventIds, $moreConsumed] = $next;
            $eventIds = [...$eventIds, ...$moreEventIds];
            $pos += 1 + $moreConsumed;
        }

        $tailCanon = array_slice($canon, $pos);
        $tailRaw = array_slice($raw, $pos);
        $restrictions = [];

        if ($ordinal !== null) {
            $stripped = $this->stripOrdinalScope($tailCanon, $tailRaw);
            if ($stripped === null) {
                return null;
            }
            [$tailCanon, $tailRaw] = $stripped;
            $restrictions[] = ['kind' => 'ordinal', 'n' => $ordinal, 'scope' => 'turn'];
        }

        $subjectNode = $this->subjectClassifier->classifyStrict($subject, $tailCanon, $tailRaw, $restrictions);

        return $subjectNode === null ? null : [
            'events' => $eventIds,
            'logic' => count($eventIds) > 1 ? 'or' : null,
            'reference' => $subject['value'],
            'subject' => $subjectNode,
        ];
    }

    /**
     * La portee « *each turn* » qui suit une alternative dont l'ordinal PRECEDE le sujet.
     *
     * Elle est obligatoire : un rang sans periode ne dit rien (« la premiere fois » de quoi ?),
     * et c'est la raison pour laquelle un echec ici annule l'alternative entiere plutot que de
     * livrer la moitie lisible - le « consommer sans representer » du § 2.
     *
     * @param list<string> $canon
     * @param list<string> $raw
     * @return array{0: list<string>, 1: list<string>}|null
     */
    private function stripOrdinalScope(array $canon, array $raw): ?array
    {
        foreach (TriggerSubjectClassifier::ORDINAL_SCOPES as $scope) {
            $at = count($canon) - count($scope);
            if ($at >= 0 && array_slice($canon, $at) === $scope) {
                return [array_slice($canon, 0, $at), array_slice($raw, 0, $at)];
            }
        }

        return null;
    }
}
