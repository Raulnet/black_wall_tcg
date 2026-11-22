<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 7.1.2 — the `block` fact: the attacked seat activates the [Bloqueur] of one of its cards, or none.
 *
 * <a id="bloquer"></a>
 * - **One card** (10.1.4.1): it must be one `DefenderChoices::blockers()` allows. It is RESTED — « en épuisant cette
 *   carte » — and « prend la place de la carte attaquée »: it becomes the target of the attack. Then the effects « when
 *   you block » activate (7.1.2.2, `BattleEffects::whenBlocking()`); when one opens, the step stays at Block, the
 *   battle `blocked` (`State/Battle#bloque`), and `BlockStep` hands over once they are resolved.
 * - **No card**: « Ne pas bloquer », nothing moves.
 *
 * Either way the Block step ends and hands over to the Counter step through `BattleSteps::after()`, which reads the
 * guard of a changed zone (7.1.2.3): the request is never posed twice in a battle, so the [Bloqueur] is activated « une
 * seule fois […] durant ce combat » (7.1.2.1) by construction. It refuses (`\DomainException`, with the rule) a seat
 * that is not asked, a step that is not Block, a card that may not block.
 */
#[Draft]
final readonly class BlockApplier implements FactApplier
{
    public function __construct(private DefenderChoices $choices, private BattleEffects $effects)
    {
    }

    public function kinds(): array
    {
        return [FactKind::Block];
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        $pending = $state->pending;
        $battle = $state->battle;
        if (null === $pending || RequestKind::Block !== $pending->kind || $pending->seat !== $fact->seat
            || null === $battle || BattleStep::Block !== $battle->step) {
            throw new \DomainException(sprintf('Seat %d is not asked to block (7.1.2.1).', $fact->seat));
        }
        if ([] === $fact->cards) {
            return BattleSteps::after($state->withPending(null), $battle, BattleStep::Counter);
        }
        $blocker = $fact->cards[0];
        if (1 !== count($fact->cards) || !in_array($blocker, $this->choices->blockers($state), true)) {
            throw new \DomainException(sprintf(
                '"%s" cannot block this attack (10.1.4.1, 7.1.2.1).',
                implode(',', $fact->cards),
            ));
        }
        $side = $state->seat($fact->seat);
        $zone = in_array($blocker, $side->zone(ZoneKind::Leader)->ids(), true) ? ZoneKind::Leader : ZoneKind::Character;
        $blocked = $battle->withTarget($blocker);
        $state = $this->effects->whenBlocking(
            $state->withSeat(BattleSteps::rest($side, $zone, $blocker))->withBattle($blocked)->withPending(null),
        );
        if (!$state->resolution->isIdle()) { // 7.1.2.2: the Block step waits for them, `BlockStep` hands over
            return $state->withBattle($blocked->withBlocked());
        }

        return BattleSteps::after($state, $blocked, BattleStep::Counter);
    }
}
