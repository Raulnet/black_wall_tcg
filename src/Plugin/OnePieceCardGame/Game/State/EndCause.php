<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * Why a game ended (1.2).
 *
 * The two defeat conditions read at rule processing (9.2.1.1, 9.2.1.2), conceding (1.2.3), a card effect that makes a
 * player win or lose (1.2.5), and the draw of an infinite loop nobody can stop (11.1.1.1) — the only end without a
 * winner the rulebook names.
 *
 * <a id="regle-de-la-plateforme"></a>
 * **One cause is the platform's, not the rulebook's**: `idle_turns`, the draw of six turns passed in a row, three by
 * each player (ADR 0462, ADR 0463, `End/IdleTurns`). No number of the Règles complètes founds it and none is lent to
 * it: its `rule()` names the decision that does, `ADR 0462` — never a dotted number —, and `fromRulebook()` says so,
 * so that `RuleCitationTest` looks for that decision instead of a rule.
 */
#[Draft]
enum EndCause: string implements CitesRule
{
    case LeaderDamagedWithoutLife = 'no_life';
    case EmptyDeck = 'deck_out';
    case Concession = 'concession';
    case CardEffect = 'card_effect';
    case UnstoppableLoop = 'loop';
    case IdleTurns = 'idle_turns';

    /** The decision that founds the one cause no rule of the rulebook does ([above](#regle-de-la-plateforme)). */
    public const string PLATFORM_RULE = 'ADR 0462';

    public function rule(): string
    {
        return match ($this) {
            self::LeaderDamagedWithoutLife => '9.2.1.1',
            self::EmptyDeck => '9.2.1.2',
            self::Concession => '1.2.3',
            self::CardEffect => '1.2.5',
            self::UnstoppableLoop => '11.1.1.1',
            self::IdleTurns => self::PLATFORM_RULE,
        };
    }

    /** Whether the rulebook founds this cause — false for the platform's own ([above](#regle-de-la-plateforme)). */
    public function fromRulebook(): bool
    {
        return self::IdleTurns !== $this;
    }

    /** Whether this cause ends a game without a winner, both seats carrying it: a draw (`GameOutcome::draw()`). */
    public function draws(): bool
    {
        return self::UnstoppableLoop === $this || self::IdleTurns === $this;
    }
}
