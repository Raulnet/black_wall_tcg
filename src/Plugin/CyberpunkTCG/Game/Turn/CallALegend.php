<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Board;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * The consequence of `call_legend` — 11.14, 8.12, cyberpunk E8/2.7, kit B4: 1 €$ paid ([`Pay`](Pay.php#payer)), then
 * the face-down Legend flipped face up in the orientation it has AFTER the payment (11.14.1.3): the Legend called may
 * pay for its own call, and is then flipped spent (ADR 0695). `calledThisTurn` keeps it (8.12.1, 11.14.2). The Main
 * Phase request stays open.
 *
 * Its {CALL} effect (11.14.1.4, 11.22.1) does not resolve at the palier B: it is a
 * [skipped effect](SkippedEffect.php#effet-saute), named when the Legend prints one (`Characteristics::$call`).
 *
 * The call as a reaction (`react_call_legend`, 11.14.2.2) is fiche 2.9's: it can cross this same consequence.
 */
final readonly class CallALegend
{
    public function __construct(
        private Pay $pay,
        private CharacteristicsReader $cards,
    ) {
    }

    public function consequence(GameState $state, int $seat, string $legendId): Played
    {
        $legend = Board::card($state->seat($seat), ZoneKind::Legends, $legendId) ?? throw new \LogicException(sprintf(
            '%s is not in the Legends area of seat %d: the offer of a call names one.',
            $legendId,
            $seat,
        ));
        [$owner, $paid] = $this->pay->spend($state->seat($seat), 1);
        $owner = $owner->withCards(ZoneKind::Legends, array_map(
            static fn (CardInstance $card): CardInstance => $card->id === $legendId ? $card->withFaceUp(true) : $card,
            $owner->cards(ZoneKind::Legends),
        ))->withTurnActions($owner->soldThisTurn, $legendId);
        $skipped = $this->cards->characteristics($legend->card)->call
            ? [new SkippedEffect($legendId, $legend->card, SkippedGenre::Call)]
            : [];

        return new Played($state->withSeat($owner), $paid, $skipped);
    }
}
