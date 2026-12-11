<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Effect\Event\Occurrence;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="bloquer"></a>
 * The consequence of `block` — cyberpunk E8/2.22, 9.9, 11.28, kit B7: the offer judged it first
 * ([`BlockRules`](../Request/Turn/BlockRules.php#bloquer)).
 *
 * 1. The Unit is spent (11.28.1: « spend this Unit ») — a `spend` event (« When this Unit or Legend is spent »).
 * 2. It becomes the target of the attack, fully replacing the previous one (9.9.1, 11.28.3): a Unit or the Gig area —
 *    the attack goes on to the Fight Step against it once the React Step ends (9.14).
 * 3. It « uses {Blocker} » — a `use` event (« When this Unit uses {Blocker} », « When a friendly Unit uses
 *    {Blocker} »);
 *    what the two events make pending resolves before the defending player reacts again (9.11, FAQ A152: before the
 *    fight), the `react` request closed and opened again by `resume_react_step`; nothing pending, it stays open (9.7).
 */
final readonly class Block
{
    public function __construct(private Triggering $triggering)
    {
    }

    public function consequence(GameState $state, int $seat, string $unit): Played
    {
        $owner = $state->seat($seat);
        $owner = $owner->withCards(ZoneKind::Field, array_map(
            static fn (CardInstance $card): CardInstance => $card->id === $unit
                ? $card->withReadiness(Readiness::Spent)
                : $card,
            $owner->cards(ZoneKind::Field),
        ));
        $attack = AttackReading::of($state)->withTarget($unit);
        $blocked = $state->withSeat($owner)->withAttack($attack);
        $reached = (new Reached($blocked, 0, []))->then($this->triggering->spent($blocked, [$unit]));
        $seen = $this->triggering->seen($reached->state, $unit);
        if (null !== $seen) {
            $uses = new Occurrence('use', $seat, $seen, keyword: 'blocker');
            $reached = $reached->then($this->triggering->heard($reached->state, $uses));
        }

        return new Played($reached->closed(), [], $reached->skipped);
    }
}
