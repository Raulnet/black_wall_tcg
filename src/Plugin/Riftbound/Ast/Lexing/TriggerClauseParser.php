<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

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
    public function __construct(
        private readonly TriggerSubjectParser $subjectParser,
        private readonly TriggerVerbMap $verbMap,
    ) {
    }

    /**
     * @param list<LexicalToken> $tokens the ContentAbility group's full token
     *     stream, starting with the "When"/"Whenever" CONDITION token
     * @return array{triggerNode: array, remainderTokens: list<LexicalToken>}|array{failureReason: string, words: list<string>}
     */
    public function parse(array $tokens): array
    {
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

        $triggerNode = [
            'events' => $eventIds,
            'logic' => count($eventIds) > 1 ? 'or' : null,
            'reference' => $subject['value'],
            'filters' => [],
            // Extra context words not yet consumed (e.g. "here", "with a spell")
            // are intentionally NOT discarded - surfaced for the next stage
            // (ConditionNode-building) to turn into TriggerNode.filters.
            '_unparsedContext' => array_slice($rawWords, $pos),
        ];

        return ['triggerNode' => $triggerNode, 'remainderTokens' => $remainderTokens];
    }
}
