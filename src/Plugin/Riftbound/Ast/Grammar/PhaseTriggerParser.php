<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;

/**
 * Parses the "At the start/end of <owner>['s] [first] <Phase>, <effect>"
 * trigger shape - a DIFFERENT grammar from "When <subject> <verb>", which
 * TriggerClauseParser handles. AbilityShapeClassifier already routes BOTH
 * shapes to "Triggered" (since both are triggered abilities from the rules'
 * point of view), but they used to be fed through the SAME TriggerClauseParser,
 * which blindly skipped one leading token and tried to parse the rest as
 * SUBJECT VERB - nonsensical for a phase reference like "your Beginning
 * Phase", which has no verb at all. Found via a live corpus run: 9 of 14
 * "unknown_subject" diagnostics were actually this un-modeled shape, not
 * genuine subject-parsing failures - a bigger, previously-missed gap than the
 * "one or more"/"your" fixes made to TargetPhraseParser in the same session.
 *
 * Confirmed tokenization: the "At the start of"/"At the end of" phrase is
 * ALWAYS one DURATION token (maximal-munch multi-word Lexicon entry), so
 * AstAssembler can dispatch on token[0]'s type alone (Condition 'when' vs
 * Duration 'at the start of'/'at the end of') before choosing which parser to
 * call.
 *
 * Owner phrasing: "your" -> controller; "each player's" -> each_player. Phase
 * phrasing: a PHASE-type token ("Beginning Phase" -> beginning_phase_started,
 * "Draw Phase" -> draw_phase_started, "Awaken Phase" -> awaken_phase_started -
 * all only ever seen with "start", never "end", in the corpus - no *_phase_ended
 * event exists and none was needed) OR the bare word "turn", which combined
 * with an "end" boundary maps to 'ending_step_started' (rule 317.1, the Ending
 * Step) - the only "end of X" case the corpus actually uses. "at the start of
 * your turn" (bare "turn" + start boundary) never appears in the corpus and is
 * NOT mapped; would need its own event if it appears later.
 *
 * The "end of your turn" mapping names rule 317.1 and NOT rule 318's Cleanup,
 * and the distinction is a rule and not a preference: 317.1.a is the Ending
 * Step's single "at the end of the turn Game Effects take place", which happens
 * ONCE per turn, whereas 319 makes a Cleanup become Outstanding after EVERY
 * Move, resolution and transition - dozens of times a turn. Reading these cards
 * as Cleanup listeners would fire "at the end of your turn, ready 2 runes" on
 * every step of the turn. See task-60.
 *
 * A leading ordinal ("each player's FIRST Beginning Phase" - Obelisk of Power,
 * The Arena's Greatest, meaning the very first one of the game) is captured as
 * an UnresolvedConditionNode filter rather than dropped - modeling "the first
 * time this phase type occurs" is a distinct feature not attempted here.
 */
final class PhaseTriggerParser
{
    private const PHASE_EVENT_MAP = [
        'beginning phase' => 'beginning_phase_started',
        'awaken phase' => 'awaken_phase_started',
        'draw phase' => 'draw_phase_started',
        'main phase' => 'main_phase_started',
    ];

    public function __construct(
        private readonly SequenceEffectParser $sequenceParser,
    ) {
    }

    /**
     * @param list<LexicalToken> $tokens the whole ContentAbility group's
     *     tokens, starting with the "At the start/end of" DURATION token
     * @return array a TriggeredAbilityNode-shaped array, or an
     *     UnresolvedAbilityNode-shaped array
     */
    public function parse(array $tokens): array
    {
        $boundaryToken = $tokens[0];
        $boundary = $boundaryToken->canonical === 'at the end of' ? 'end' : 'start';

        $commaIndex = null;
        foreach ($tokens as $i => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                $commaIndex = $i;
                break;
            }
        }
        if ($commaIndex === null) {
            return UnresolvedNodeFactory::fromTokens($tokens, 'phase trigger has no comma separating the phase clause from the effect');
        }

        $clauseTokens = array_values(array_filter(
            array_slice($tokens, 1, $commaIndex - 1),
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));
        $remainderTokens = array_slice($tokens, $commaIndex + 1);

        $pos = 0;
        $count = count($clauseTokens);
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $clauseTokens);

        if (($canon[0] ?? null) === 'your') {
            $reference = ['role' => 'controller'];
            $pos = 1;
        } elseif (($canon[0] ?? null) === 'each' && isset($canon[1]) && rtrim($canon[1], "'s") === 'player') {
            $reference = ['role' => 'each_player'];
            $pos = 2;
        } else {
            return UnresolvedNodeFactory::fromTokens($tokens, 'phase trigger owner was not "your"/"each player\'s"');
        }

        $filters = [];
        if (($canon[$pos] ?? null) === 'next') {
            // "at the start of your NEXT Main Phase" (Iascylla unl-050-219,
            // Blue Sentinel unl-087-219/unl-087a-219) - unlike "first"
            // below (which needs an explicit this_game/ordinal filter to
            // distinguish it from every OTHER occurrence of a PERMANENT
            // standing ability), "next" adds no filter of its own: every
            // corpus use of this parser for a "next"-qualified phase is
            // reached as a NESTED delayed trigger (AstAssembler::
            // buildTriggeredAbility / KeywordAbilityResolver::
            // buildNestedTriggered), already inherently one-shot simply by
            // being a trigger CREATED by an outer trigger's resolution
            // rather than a permanent top-level ability - "next" is just
            // confirming that one-shot reading in the card's own words,
            // not adding new information to represent.
            $pos++;
        } elseif (($canon[$pos] ?? null) === 'first') {
            // "each player's FIRST Beginning Phase" (Obelisk of Power
            // ogn-284-298, The Arena's Greatest ogn-290-298) - the very
            // first such phase in the game, per player. Reuses
            // OrdinalOccurrenceConditionNode (rule 383.1 family) with the
            // game-wide scope; eventId stays null because the counted event
            // is implicit from the enclosing TriggerNode.events.
            $filters[] = [
                'kind' => 'ordinal_occurrence',
                'ordinal' => 1,
                'scope' => 'this_game',
                'eventId' => null,
                'phase' => null,
            ];
            $pos++;
        }

        if ($pos < $count && $clauseTokens[$pos]->type === LexicalTokenType::Phase) {
            $eventId = self::PHASE_EVENT_MAP[$clauseTokens[$pos]->canonical] ?? null;
            $pos++;
        } elseif (($canon[$pos] ?? null) === 'turn' && $boundary === 'end') {
            // Rule 317.1.a, not rule 318 — see the class docblock's "end of turn" paragraph.
            $eventId = 'ending_step_started';
            $pos++;
        } else {
            $eventId = null;
        }

        if ($eventId === null) {
            return UnresolvedNodeFactory::fromTokens($tokens, "phase trigger's phase/turn reference did not resolve to a known event (boundary={$boundary})");
        }

        return [
            'kind' => 'triggered',
            'permissiveKeywordIds' => [],
            'trigger' => [
                'events' => [$eventId],
                'logic' => null,
                'reference' => $reference,
                'subject' => TriggerSubject::any(),
                'filters' => $filters,
            ],
            'condition' => null,
            'effect' => $this->sequenceParser->parse($remainderTokens),
        ];
    }

}
