<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\PaymentBuffer;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * `projection.payment` (one-piece E5/4.11) — the payment in progress, served BESIDE the state to both seats and to the
 * spectator, `null` when none is (ADR 0224, ADR 0363):
 *
 * ```json
 * {"seat": 0, "for": {"kind": "play_card", "card": "s0-c12"}, "due": {"rest": 3},
 *  "engaged": ["s0-d02", "s0-d04"]}
 * ```
 *
 * <a id="la-carte"></a>
 * **The card being paid for is masked as a card of the hand** (ADR 0373): its identity for the seat that pays, its
 * name by place (`s0-hand-03`) for the opponent and the spectator, until the rank of the paid fact. The DON!! engaged
 * and the amount due are public. The DON!! engaged stay `active` in the state: the buffer alone names them.
 */
final class OnePiecePaymentView
{
    /** @return array<string, mixed>|null [above](#la-carte) — null when no payment is in progress */
    public static function of(PaymentBuffer $buffer, GameState $state, ?int $forSeat): ?array
    {
        $for = $buffer->for;
        if (null === $for) {
            return null;
        }

        $card = self::card($for->cards[0] ?? '', $state, $for->seat, $forSeat);

        return [
            'seat' => $for->seat,
            'for' => ['kind' => $for->kind->value, 'card' => $card],
            'due' => ['rest' => $buffer->dueRest],
            'engaged' => $buffer->resting,
        ];
    }

    /**
     * <a id="d-avance"></a>
     * **The DON!! engaged ahead of any card** (ADR 0424, one-piece E5/4.29, `OnePieceDonsAhead`), with no payment
     * open — served to EVERY reader, both seats and the spectator (ADR 0435): the buffer serves the display, never a
     * snapshot nor the journal (ADR 0224, ADR 0363); the state still has them `active` until the fact that pays.
     * Only the DON!! are shown: a card in payment stays hidden from the opponent (ADR 0373, [above](#la-carte)).
     *
     * ```json
     * {"seat": 0, "for": null, "due": null, "engaged": ["s0-d00", "s0-d03"]}
     * ```
     *
     * @return array<string, mixed>|null
     */
    public static function ahead(OnePieceDonsAhead $ahead): ?array
    {
        if ($ahead->isEmpty()) {
            return null;
        }

        return ['seat' => $ahead->seat, 'for' => null, 'due' => null, 'engaged' => $ahead->dons];
    }

    /**
     * [Above](#la-carte) — the name a reader is served the card under; the same masking renames `awaiting.about`.
     *
     * @param list<string> $ids
     *
     * @return list<string>
     */
    public static function names(array $ids, GameState $state, int $payer, ?int $forSeat): array
    {
        return array_map(static fn (string $id): string => self::card($id, $state, $payer, $forSeat), $ids);
    }

    private static function card(string $id, GameState $state, int $payer, ?int $forSeat): string
    {
        return $payer === $forSeat ? $id : OnePieceHiddenCards::for($state, 1 - $payer)->name($id);
    }
}
