<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Exception\MulliganPolicyViolationException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganDecision;
use App\Plugin\Riftbound\Game\Player;

/**
 * Rule 117 — carrying out one seat's Mulligan, once something has decided it.
 *
 * **The order of the three sub-rules is the whole class**, and it is not the order one would
 * guess. 117.1 sets cards aside, 117.2 draws as many as were set aside, and 117.3 begins with
 * "Finally" — the recycle happens *last*. Recycling first would put the discarded cards under a
 * deck the redraw then draws from, which on a short deck lets a set-aside card come straight
 * back. It cannot happen with 35 cards left, which is exactly why doing it in the wrong order
 * would never have been caught here.
 *
 * `MulliganDecision` deliberately does not check its indices against a hand, because it does not
 * hold one. This class does, and refuses rather than clamping: a policy naming a card that is
 * not there is a bug in the policy, and silently ignoring the index would turn it into a
 * slightly-different-and-still-plausible measurement.
 */
final class PerformMulligan
{
    /** Names the RNG stream 416.5 draws from, so a mulligan's randomness is legible as such. */
    public const REASON = 'mulligan';

    public function __construct(
        private readonly Draw $draw,
        private readonly Recycle $recycle,
    ) {
    }

    public function apply(Boardgame $game, int $seatIndex, MulliganDecision $decision): MulliganOutcome
    {
        $player = $game->player($seatIndex);

        // Before anything is moved, so a seat asked twice is refused rather than half-applied:
        // this throws, and 117.1 has already set nothing aside at that point. It is also why
        // the mark lives here and not in the two callers - `RiftboundGameSetup`'s one-shot path
        // and the seat-by-seat HTTP one both cross this method, and neither can forget.
        $game->markMulliganed($seatIndex);

        // 117.1 — "A player may choose up to two cards in their hand. They set those cards aside."
        $setAside = $this->setAside($player, $decision);

        // 117.2 — "Then, that player draws as many cards as they set aside."
        $drawn = $this->draw->fromMainDeck($game, $player, count($setAside));

        // 117.3 — "**Finally**, that player Recycles the cards that were set aside."
        $this->recycle->toMainDeck($game, $player, $setAside, self::REASON);

        return new MulliganOutcome(
            seatIndex: $seatIndex,
            policyName: $decision->policyName,
            setAsideCardIds: array_map(static fn (CardInstance $c): string => $c->cardId, $setAside),
            drawnCardIds: array_map(static fn (CardInstance $c): string => $c->cardId, $drawn),
        );
    }

    /**
     * Resolved against a snapshot of the hand taken **before** anything is removed, so that the
     * indices a policy returned all mean what they meant when it looked. Removing as we go would
     * make `[0, 1]` take the first card and then whatever slid into second place.
     *
     * @return list<CardInstance>
     */
    private function setAside(Player $player, MulliganDecision $decision): array
    {
        $hand = $player->hand->cards();

        $chosen = [];
        foreach ($decision->handIndices as $index) {
            if (!isset($hand[$index])) {
                throw new MulliganPolicyViolationException(
                    sprintf(
                        'Policy "%s" set aside hand position %d, and the hand holds %d cards.',
                        $decision->policyName,
                        $index,
                        count($hand),
                    ),
                    '117.1',
                    $decision->policyName,
                );
            }

            $chosen[] = $hand[$index];
        }

        foreach ($chosen as $card) {
            $player->hand->remove($card->instanceId);
        }

        return $chosen;
    }
}
