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
 * already draws elsewhere. "...during your Beginning Phase each turn,"
 * (Shard of Undoing, unl-174-219) narrows the "each turn" scope to a
 * specific phase window via the same 'phase' field/vocabulary
 * EventOccurredConditionNode already uses (schema 2.118). Any OTHER trailer
 * still falls back to UnresolvedConditionNode rather than silently dropped,
 * same treatment as PhaseTriggerParser's "first" phase-occurrence
 * qualifier.
 */
final class FirstTimeTriggerParser
{
    private const ORDINALS = ['first' => 1, 'second' => 2, 'third' => 3, 'fourth' => 4, 'fifth' => 5];

    /** Same closed 3-phase vocabulary as PhaseTriggerParser::PHASE_EVENT_MAP/InEffectConditionParser::PHASE_WORDS, duplicated rather than shared (see those classes' own notes on why). */
    private const PHASE_WORDS = ['beginning phase' => 'beginning', 'awaken phase' => 'awaken', 'draw phase' => 'draw'];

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

        // "a non-token unit HERE each turn," (Star Spring, unl-215-219, the
        // only corpus card combining this class's ordinal per-turn limiter
        // with an OBJECT-type filter + "here" location qualifier on the
        // counted event's own subject) - TriggerVerbMap::match only ever
        // consumes the bare verb ("plays"), leaving its object phrase
        // entirely unconsumed; AstAssembler::buildTriggeredAbility's own
        // eventParamFilter mechanism handles a bare "a SPELL"/"a UNIT"
        // object after card_played for the ORDINARY "When..." trigger shape,
        // but this is a separate ability-shape entry point with no
        // equivalent, and neither mechanism has ever needed to also strip a
        // trailing "here" before. Reuses TargetPhraseParser's own established
        // 'non-token'/object-type-word/is_at_my_battlefield vocabulary by
        // hand (narrow, single-card skeleton) rather than injecting a full
        // TargetPhraseParser dependency into this class for one card.
        $objectWords = array_slice($subjectClauseCanon, $pos);
        $objIdx = 0;
        if (in_array($objectWords[$objIdx] ?? null, ['a', 'an'], true)) {
            $objIdx++;
        }
        $objectLacksNamedConditions = [];
        if (($objectWords[$objIdx] ?? null) === 'non' && ($objectWords[$objIdx + 1] ?? null) === 'token') {
            $objectLacksNamedConditions[] = 'is_token';
            $objIdx += 2;
        }
        $objectFilter = null;
        $objectTypeWords = ['unit', 'gear', 'spell', 'rune', 'battlefield', 'legend'];
        $bareType = rtrim($objectWords[$objIdx] ?? '', 's');
        if (in_array($bareType, $objectTypeWords, true)) {
            $objIdx++;
            $objectNamedConditions = [];
            if (($objectWords[$objIdx] ?? null) === 'here') {
                $objectNamedConditions[] = 'is_at_my_battlefield';
                $objIdx++;
            }
            $objectFilter = [
                'kind' => 'matches_filter',
                'of' => ['role' => 'event_param', 'eventParam' => 'card'],
                'filter' => [
                    'cardTypeIds' => [$bareType], 'tags' => [], 'lacksTags' => [],
                    'controller' => null, 'namedConditions' => $objectNamedConditions,
                    'lacksNamedConditions' => $objectLacksNamedConditions,
                    'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => [], 'hasNamedTag' => null,
                ],
            ];
            $pos += $objIdx;
        }

        // "...each turn," / "...in a turn," (Draven Audacious, Lucian
        // Merciless, Miss Fortune Captain, Wraith of Echoes, Yasuo
        // Windrider) - the common trailer shape, matched EXACTLY (nothing
        // else remaining).
        $trailer = array_slice($subjectClauseCanon, $pos);
        $scope = null;
        $phase = null;
        if ($trailer === ['each', 'turn'] || $trailer === ['in', 'a', 'turn']) {
            $scope = 'this_turn';
        } elseif (($trailer[0] ?? null) === 'during' && ($trailer[1] ?? null) === 'your'
            && isset(self::PHASE_WORDS[$trailer[2] ?? '']) && array_slice($trailer, 3) === ['each', 'turn']
        ) {
            // "...during your Beginning Phase each turn," (Shard of Undoing,
            // unl-174-219, the only corpus card with this shape) - narrows
            // the "each turn" scope to a specific phase window, the SAME
            // 'phase' field/vocabulary EventOccurredConditionNode already
            // uses for the identical "died DURING X Phase" narrowing
            // (schema 2.93), now also wired onto OrdinalOccurrenceConditionNode
            // (schema 2.118) - the exact gap this class's own docblock
            // flagged since it was first built.
            $scope = 'this_turn';
            $phase = self::PHASE_WORDS[$trailer[2]];
        }

        $filter = $scope !== null
            // eventId left null here: this filter always sits inside
            // TriggerNode.filters, where the counted event is already
            // implicit from the enclosing TriggerNode.events - see
            // OrdinalOccurrenceConditionNode's own schema comment for the
            // ONE case (a standalone Static condition, not attached to any
            // trigger) that actually needs it set.
            ? ['kind' => 'ordinal_occurrence', 'ordinal' => $ordinal, 'scope' => $scope, 'eventId' => null, 'phase' => $phase]
            : [
                'kind' => 'unresolved',
                'rawText' => "ordinal={$ordinal} " . implode(' ', array_slice($subjectClauseRaw, $pos)),
                'reason' => 'ordinal per-turn occurrence limiter ("the Nth time... each turn") not modeled - needs a runtime occurrence counter this schema does not have yet',
            ];

        $effect = $this->sequenceParser->parse($remainderTokens);
        if ($subject['kind'] === 'role' && ($effect['kind'] ?? null) !== 'sequence') {
            // "...they may move another unit THEY CONTROL here to its
            // base." (Star Spring, unl-215-219) - the SAME fixed-role
            // trigger-subject pronoun fill AstAssembler::buildTriggeredAbility
            // applies for the ordinary "When X" shape (see that method's own
            // call site for the full reasoning); this class builds its
            // TriggeredAbilityNode directly rather than going through that
            // method, so it needs its own copy of the same fill.
            $effect = $this->sequenceParser->fillDanglingReferencesWithFixedRole($effect, $subject['value']['role']);
        }

        return [
            'kind' => 'triggered',
            'permissiveKeywordIds' => [],
            'trigger' => [
                'events' => $eventIds,
                'logic' => count($eventIds) > 1 ? 'or' : null,
                'reference' => $subject['value'],
                'filters' => $objectFilter !== null ? [$objectFilter, $filter] : [$filter],
            ],
            'condition' => null,
            'effect' => $effect,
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
