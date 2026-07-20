<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;

/**
 * Parses "The <ordinal> time <subject> <verb>[ each turn/in a turn], <effect>."
 * - a THIRD trigger-clause grammar alongside "When <subject> <verb>"
 * (TriggerClauseParser) and "At the start/end of <owner>'s <phase>"
 * (PhaseTriggerParser). AbilityShapeClassifier never recognized this as
 * Triggered at all (no leading "when"/DURATION token), so it fell to Static
 * by default and failed there for lack of a subject - found via corpus
 * validation, 6 cards (Draven Audacious, Lucian Merciless, Miss Fortune
 * Captain, Shard of Undoing, Wraith of Echoes, Yasuo Windrider).
 *
 * Reuses TriggerSubjectParser + TriggerVerbMap for the subject+verb portion -
 * the SAME grammar as "When X", just reached with a different leading prefix
 * ("The Nth time" instead of "When").
 *
 * The ordinal ("first"/"third") and the per-turn scope ("each turn"/"in a
 * turn") are captured as an OrdinalOccurrenceConditionNode filter (rule
 * 383.1) - this AST node only DESCRIBES which occurrence qualifies;
 * EVALUATING it (tracking how many times the event already fired this turn)
 * is a Layer 3/runtime concern the LayersResolver/EffectExecutor don't have
 * a counter for yet, same offline/online split ExistenceConditionNode
 * already draws elsewhere. A trailer OTHER than exactly "each turn"/"in a
 * turn" (Shard of Undoing's extra "during your Beginning Phase" phase-scope
 * clause) still falls back to UnresolvedConditionNode rather than silently
 * dropped, same treatment as PhaseTriggerParser's "first" phase-occurrence
 * qualifier.
 */
final class FirstTimeTriggerParser
{
    private const ORDINALS = ['first' => 1, 'second' => 2, 'third' => 3, 'fourth' => 4, 'fifth' => 5];

    public function __construct(
        private readonly TriggerSubjectParser $subjectParser,
        private readonly TriggerVerbMap $verbMap,
        private readonly SequenceEffectParser $sequenceParser,
    ) {
    }

    /**
     * @param list<LexicalToken> $tokens the whole ContentAbility group's
     *     tokens, starting with "The" ("the first time...")
     * @return array a TriggeredAbilityNode-shaped array, or an
     *     UnresolvedAbilityNode-shaped array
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
        if ($commaIndex === null) {
            return $this->unresolved($tokens, 'first-time trigger has no comma separating the clause from the effect');
        }

        $clauseTokens = array_values(array_filter(
            array_slice($tokens, 0, $commaIndex),
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));
        $remainderTokens = array_slice($tokens, $commaIndex + 1);

        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $clauseTokens);
        $raw = array_map(static fn (LexicalToken $t): string => $t->raw, $clauseTokens);

        if (($canon[0] ?? null) !== 'the' || !isset(self::ORDINALS[$canon[1] ?? '']) || ($canon[2] ?? null) !== 'time') {
            return $this->unresolved($tokens, 'first-time trigger did not start with "the <ordinal> time"');
        }
        $ordinal = self::ORDINALS[$canon[1]];

        $subjectClauseCanon = array_slice($canon, 3);
        $subjectClauseRaw = array_slice($raw, 3);
        $subject = $this->subjectParser->parse($subjectClauseCanon, $subjectClauseRaw);
        if ($subject === null) {
            return $this->unresolved($tokens, 'first-time trigger subject unresolved');
        }

        $pos = $subject['consumed'];
        $verbMatch = $this->verbMap->match($subjectClauseCanon, $pos);
        if ($verbMatch === null) {
            return $this->unresolved($tokens, 'first-time trigger verb unresolved');
        }
        [$eventIds, $verbConsumed] = $verbMatch;
        $pos += $verbConsumed;

        // "...each turn," / "...in a turn," (Draven Audacious, Lucian
        // Merciless, Miss Fortune Captain, Wraith of Echoes, Yasuo
        // Windrider) - the common trailer shape, matched EXACTLY (nothing
        // else remaining) so it doesn't silently swallow Shard of Undoing's
        // extra "during your Beginning Phase" phase-scope clause (a real,
        // distinct constraint this doesn't attempt to model - falls through
        // to the unresolved filter below instead of dropping it).
        $trailer = array_slice($subjectClauseCanon, $pos);
        $scope = null;
        if ($trailer === ['each', 'turn'] || $trailer === ['in', 'a', 'turn']) {
            $scope = 'this_turn';
        }

        $filter = $scope !== null
            // eventId left null here: this filter always sits inside
            // TriggerNode.filters, where the counted event is already
            // implicit from the enclosing TriggerNode.events - see
            // OrdinalOccurrenceConditionNode's own schema comment for the
            // ONE case (a standalone Static condition, not attached to any
            // trigger) that actually needs it set.
            ? ['kind' => 'ordinal_occurrence', 'ordinal' => $ordinal, 'scope' => $scope, 'eventId' => null]
            : [
                'kind' => 'unresolved',
                'rawText' => "ordinal={$ordinal} " . implode(' ', array_slice($subjectClauseRaw, $pos)),
                'reason' => 'ordinal per-turn occurrence limiter ("the Nth time... each turn") not modeled - needs a runtime occurrence counter this schema does not have yet',
            ];

        return [
            'kind' => 'triggered',
            'permissiveKeywordIds' => [],
            'trigger' => [
                'events' => $eventIds,
                'logic' => count($eventIds) > 1 ? 'or' : null,
                'reference' => $subject['value'],
                'filters' => [$filter],
            ],
            'condition' => null,
            'effect' => $this->sequenceParser->parse($remainderTokens),
        ];
    }

    /**
     * @param list<LexicalToken> $tokens
     */
    private function unresolved(array $tokens, string $reason): array
    {
        return [
            'kind' => 'unresolved',
            'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $tokens)),
            'reason' => $reason,
        ];
    }
}
