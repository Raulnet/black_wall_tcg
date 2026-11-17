<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\Procedure\Procedure;
use App\Plugin\OnePieceCardGame\Game\State\Battle;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 7.1.4 — the Damage step: the powers of the attacking card and of the attacked card are compared (`CurrentPower`).
 *
 * <a id="degats"></a>
 * - **Attacker ≥ attacked** (7.1.4.1), the battle is won:
 *   - on a **Leader** (7.1.4.1.1), one damage is dealt to it (`LeaderDamage`): the top card of its Life goes to its
 *     hand, or — no Life left — the event is kept for the rule processing (9.2.1.1, `End/RuleProcessing`);
 *   - on a **Character** (7.1.4.1.2), it is K.O. (10.2.1.2): placed in its owner's trash by `Move/MoveCard`, whose
 *     DON!! come back to the cost area rested (6.5.5.4).
 * - **Attacker < attacked** (7.1.4.2): nothing happens.
 *
 * Then the battle goes to its End (7.1.5). When the Life card taken poses the `trigger` request, the step stays at
 * Damage until its answer (fiche 3.3) moves the card and hands over to the End.
 */
#[Draft]
final readonly class DamageStep implements Procedure
{
    public function __construct(private CurrentPower $power, private LeaderDamage $damage)
    {
    }

    public function rule(): string
    {
        return '7.1.4';
    }

    public function next(GameState $state): ?GameState
    {
        $battle = BattleSteps::at($state, BattleStep::Damage);
        $active = $state->activeSeat;
        if (null === $battle || null === $active || null === $battle->target) {
            return null;
        }
        $defender = 1 - $active;
        $target = self::card($state, $defender, $battle->target);
        $won = $this->power($state, $active, self::card($state, $active, $battle->attacker))
            >= $this->power($state, $defender, $target);
        if (!$won) {
            return self::end($state, $battle);
        }
        if (in_array($target->id, $state->seat($defender)->zone(ZoneKind::Leader)->ids(), true)) {
            $state = $this->damage->deal($state, $defender);

            return null === $state->pending ? self::end($state, $battle) : $state;
        }
        $knockedOut = MoveCard::inGame($state, $defender, $target->id, ZoneKind::Character, ZoneKind::Trash);

        return self::end($knockedOut, $battle);
    }

    /**
     * A power compared is always known: the provisional restriction of `AttackRights` keeps a card of unknown power
     * (`UnknownPowers`) out of every battle, so an unknown one here is a defect, said as such.
     */
    private function power(GameState $state, int $seat, CardInstance $card): int
    {
        return $this->power->of($state, $seat, $card) ?? throw new \LogicException(sprintf(
            'Card %s (%s) prints no power and is in a battle: the provisional restriction of AttackRights keeps it '
            . 'out (2.6, 7.1.4.1).',
            $card->id,
            $card->cardNumber,
        ));
    }

    private static function card(GameState $state, int $seat, string $cardId): CardInstance
    {
        return $state->seat($seat)->cardsById()[$cardId]
            ?? throw new \LogicException(sprintf('Card %s is not seat %d\'s (7.1.4.1).', $cardId, $seat));
    }

    private static function end(GameState $state, Battle $battle): GameState
    {
        return $state->withBattle($battle->withStep(BattleStep::End));
    }
}
