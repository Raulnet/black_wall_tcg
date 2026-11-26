<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\PaymentBuffer;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Phase;

/**
 * The DON!! a human seat engaged AHEAD of any card (ADR 0424, path 1; one-piece E5/4.29) — held in the line of the
 * payment buffer (`OnePiecePayments`), never in a snapshot: an engaged DON!! stays `active` in the state until the
 * fact that pays with it (ADR 0224, ADR 0363).
 *
 * <a id="quand"></a>
 * **When**: the state at rest on the `main` request of the active seat, in its Main phase, no payment open — or on
 * the `counter` request of the attacked seat, at the Counter step (ADR 0427, one-piece E5/4.30), where an Event
 * `[Contre]` is paid as a card is. Then `engage_don:{don}` takes an active DON!! of its cost area not yet engaged,
 * `disengage_don:{don}` gives one back (réponse 4) — gestures, no fact. **One seat at a time**: the line holds the
 * DON!! of one seat, so a seat is offered none while the other seat's are engaged (option A, one-piece E5/4.30).
 *
 * <a id="paie"></a>
 * **What pays** (`OnePieceSessionAnswer`): a `play_card`, or a `counter_event`, opens the buffer of E5/4.11, the
 * DON!! engaged ahead are engaged in it FIRST ENGAGED FIRST (option A) up to the amount due; covered, the payment is
 * made at once (réponse 1), else the buffer is served with them counted (réponse 2), and `decline_play` gives back
 * those still engaged in it — `decline_cost` for an Event `[Contre]`, the gesture the engine offers there. The ones
 * beyond the cost stay engaged (réponse 3).
 *
 * <a id="porte"></a>
 * **Carried across ranks** (`carried()`), by every rank the plugin writes, while the turn and the Main phase of the
 * seat last — for the attacked seat, while the battle stays at its Counter step: a rank of the opponent within the
 * turn keeps them; the end of the Main phase, the end of the Counter step, the end of the turn, a rank the plugin did
 * not write (a rollback) loses them. **An engaged DON!! is not given**: `give_don` is offered
 * up to the DON!! NOT engaged (`allows()`); since the engine gives the first active DON!! in identity order
 * (`GiveDonApplier`), an engaged DON!! it took is re-pointed onto a free active one — DON!! are interchangeable, a
 * payment records a number (3.9.2).
 */
final readonly class OnePieceDonsAhead
{
    /** @param list<string> $dons in the order they were engaged */
    public function __construct(public ?int $seat = null, public array $dons = [])
    {
    }

    public function isEmpty(): bool
    {
        return null === $this->seat || [] === $this->dons;
    }

    /** @return array{seat: int|null, dons: list<string>} */
    public function toArray(): array
    {
        return ['seat' => $this->seat, 'dons' => $this->dons];
    }

    public static function fromArray(mixed $data): self
    {
        if (!is_array($data) || !is_int($data['seat'] ?? null) || !is_array($data['dons'] ?? null)) {
            return new self();
        }

        return new self($data['seat'], array_values(array_map('strval', $data['dons'])));
    }

    /** [Above](#quand) — the seat that may engage ahead, null when none may. */
    public static function seatOf(GameState $state, PaymentBuffer $buffer): ?int
    {
        $pending = $state->pending;
        if (!$buffer->isEmpty() || null !== $state->outcome || null === $pending || Phase::Main !== $state->phase) {
            return null;
        }
        $main = RequestKind::Main === $pending->kind && $pending->seat === $state->activeSeat;
        $counter = RequestKind::Counter === $pending->kind && $pending->seat !== $state->activeSeat
            && BattleStep::Counter === $state->battle?->step;

        return $main || $counter ? $pending->seat : null;
    }

    /**
     * The gestures offered to `$seat` without a payment open: `engage_don` for each free active DON!!,
     * `disengage_don` for each engaged ahead — none when it may not engage ahead.
     *
     * @return list<LegalAction>
     */
    public function gestures(GameState $state, PaymentBuffer $buffer, int $seat): array
    {
        if ($seat !== self::seatOf($state, $buffer) || (!$this->isEmpty() && $seat !== $this->seat)) {
            return [];
        }
        $mine = $this->of($seat);
        $engage = array_map(
            static fn (string $id): LegalAction => new LegalAction(ActionKind::EngageDon, [$id]),
            $mine->free($state, $seat),
        );
        $disengage = array_map(
            static fn (string $id): LegalAction => new LegalAction(ActionKind::DisengageDon, [$id]),
            $mine->dons,
        );

        return [...$engage, ...$disengage];
    }

    /** The gesture `$actionId` answered by `$seat`: the DON!! engaged ahead after it, null when it is not offered. */
    public function answer(GameState $state, PaymentBuffer $buffer, int $seat, string $actionId): ?self
    {
        foreach ($this->gestures($state, $buffer, $seat) as $gesture) {
            if ($gesture->id !== $actionId) {
                continue;
            }
            $don = $gesture->designates[0];
            $mine = $this->of($seat);

            return ActionKind::EngageDon === $gesture->kind
                ? new self($seat, [...$mine->dons, $don])
                : new self($seat, array_values(array_diff($mine->dons, [$don])));
        }

        return null;
    }

    /** [Above](#porte) — false for a `give_don` that would give more DON!! than the ones not engaged. */
    public function allows(GameState $state, LegalAction $action): bool
    {
        if (ActionKind::GiveDon !== $action->kind || $this->isEmpty()) {
            return true;
        }

        return (int) $action->value <= count($this->free($state, (int) $this->seat));
    }

    /** @param list<string> $used these DON!! without them — e.g. those a payment took */
    public function without(array $used): self
    {
        return new self($this->seat, array_values(array_diff($this->dons, $used)));
    }

    /** [Above](#porte) — what is left of them on the rank `$after` written from `$before`. */
    public function carried(GameState $before, GameState $after): self
    {
        if ($this->isEmpty() || $after->turn !== $before->turn || !self::holds($after, (int) $this->seat)) {
            return new self();
        }
        $active = self::active($after, (int) $this->seat);
        $kept = array_values(array_intersect($this->dons, $active));
        $spare = array_values(array_diff($active, $kept));

        return new self($this->seat, [...$kept, ...array_slice($spare, 0, count($this->dons) - count($kept))]);
    }

    /** [Above](#porte) — whether `$seat` may still hold DON!! engaged ahead on `$state`. */
    private static function holds(GameState $state, int $seat): bool
    {
        if (Phase::Main !== $state->phase || null !== $state->outcome) {
            return false;
        }

        return $state->activeSeat === $seat || BattleStep::Counter === $state->battle?->step;
    }

    private function of(int $seat): self
    {
        return $seat === $this->seat ? $this : new self($seat);
    }

    /** @return list<string> the active DON!! of `$seat`'s cost area not engaged ahead, in identity order */
    private function free(GameState $state, int $seat): array
    {
        return array_values(array_diff(self::active($state, $seat), $this->of($seat)->dons));
    }

    /** @return list<string> */
    private static function active(GameState $state, int $seat): array
    {
        $ids = array_map(static fn (DonCard $don): string => $don->id, $state->seat($seat)->donsIn(DonState::Active));
        sort($ids, SORT_STRING);

        return $ids;
    }
}
