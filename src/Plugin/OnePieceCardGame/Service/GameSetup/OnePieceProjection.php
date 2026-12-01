<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\OnePieceCardGame\Game\End\IdleTurns;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\PaymentBuffer;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\Arrangement;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Game\State\OtherArtefacts;
use App\Plugin\OnePieceCardGame\Game\State\StatePolicy;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalPages;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\OnePieceJournal;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\OnePieceStep;

/**
 * `GameSessionPlayInterface::project()` for One Piece (one-piece E5/4.4, masked by E5/4.5): what ONE seat may read.
 *
 * <a id="masquee"></a>
 * **For a seat** (`masked: true`), the state is `OnePieceSeatMask::of()` — the secret zones it does not see renamed by
 * place, its opponent's request not served, the game's chance and the CPU's taken out
 * ([the table](../../document/engine/state.md#projection)). **Without a seat** (`forSeat: null` — an internal caller,
 * a test, and the Core's routes for a viewer who holds no seat), the state whole as before, `masked: false`, but the
 * counter of the policies (`policyPicks`, ADR 0372), never served. `derived` serves what the snapshot does not store
 * (ADR 0365, `OnePieceDerivedValues`) for the cards the seat sees. `forSeat` names the seat served, null without one.
 *
 * <a id="ce-qu-elle-sert"></a>
 * Beside the state: `awaiting` — the request pending (`seat`, `kind`, `about`, `amount`), null while the game advances
 * or once it is over; `legalActions` and `arrangements` — the offer of that request, served to the seat it waits for
 * only, empty for the other seat and a spectator — and for a seat, `awaiting` itself is null when another is asked,
 * but for a public request (`OnePieceHiddenCards#publique`, the discard of a sixth Character, one-piece E5/4.31);
 * `advance` — whether `POST /advance` has a step to take (an imposed step, or a CPU seat asked); `outcome`;
 * `idleTurns` — the turns passed in a row and the share of each seat, with their limits, the same for every reader
 * (ADR 0463, `End/IdleTurns#servi`); `resumable` — false when the snapshot names other CardAst artefacts than those served (ADR 0366): it is read, never
 * resumed, nothing is offered on it and no value is derived from it; `step` — what wrote this rank and its moves in
 * order, masked like the state (`Step/OnePieceStep`, one-piece E5/4.6), served at every rank, never stored;
 * `journal` — the last lines of the light journal up to this rank, translated, the same for every seat
 * (`Journal/OnePieceJournal`, one-piece E5/4.7), and `journalBefore`, the cursor of the page before those lines, null
 * once they reach the origin — `journalPage`, that page, served only when `/state` asks for it
 * (`Journal/JournalPages`, one-piece E5/4.34, ADR 0426); `payment` — the payment in progress of a human seat, its line
 * re-read at the LAST rank only (`OnePiecePayments`, `OnePiecePaymentView`, one-piece E5/4.11), null otherwise: while it is
 * open, `awaiting` is its `pay` request and `legalActions` its gestures, for the paying seat alone. The DON!! a human
 * seat engaged AHEAD of any card (ADR 0424, one-piece E5/4.29, `OnePieceDonsAhead`) are served to every reader
 * (ADR 0435), `payment.for` null, and its `main` or `counter` offer carries `engage_don` and `disengage_don` beside
 * the engine's, for that seat alone.
 *
 * **Each `declare_attack` of `legalActions` carries `targets`** — the cards that attacker may aim at, a view served
 * to the seat asked alone (one-piece E5/4.13.1, [`OnePieceLegalActions`](OnePieceLegalActions.php#cibles)); an action
 * whose head « si » is false carries `idle: true` ([`OnePieceLegalActions`](OnePieceLegalActions.php#idle)). The
 * request of an effect (`target`, `choice`, `order`) carries in `awaiting` its `source`, `upTo`, `declinable`, `zones`
 * — and `entries` for `order` ([`OnePieceEffectRequest`](OnePieceEffectRequest.php#les-clefs), one-piece E5/4.23);
 * a `target` also carries `next`, the arrangement each enumerated answer leads to
 * ([`OnePieceNextRequest`](OnePieceNextRequest.php#la-suivante), one-piece E5/4.23.2).
 */
final readonly class OnePieceProjection
{
    public function __construct(
        private OnePieceEngine $engine,
        private OnePieceStep $step,
        private OnePieceJournal $journal,
        private OnePiecePayments $payments,
        private JournalPages $pages,
    ) {
    }

    /** @return array<string, mixed> */
    public function project(GameSession $session, GameSnapshot $snapshot, ?int $forSeat): array
    {
        $resumable = true;
        try {
            $state = GameStateVersion::resume($snapshot->getSchemaVersion(), $snapshot->getState());
        } catch (OtherArtefacts) {
            $state = GameStateVersion::read($snapshot->getSchemaVersion(), $snapshot->getState());
            $resumable = false;
        }
        $referee = $this->engine->referee($session);
        $atRest = !$resumable || null === $referee->step($state);
        [$buffer, $ahead] = $resumable
            ? $this->payments->forSnapshot($session, $snapshot)
            : [new PaymentBuffer(), new OnePieceDonsAhead()];
        $offer = $atRest && $resumable && null === $state->outcome
            ? $referee->offer(new LiveGame($state, $buffer))
            : null;
        $asked = null !== $offer && $offer->request->seat === $forSeat;
        $masked = null !== $forSeat;
        $journal = $this->journal->reading($session, $snapshot, $state);

        return [
            'masked' => $masked,
            'forSeat' => $forSeat,
            'lifecycle' => $session->getStatus()->value,
            'sequence' => $snapshot->getSequence(),
            'resumable' => $resumable,
            'state' => null === $forSeat ? StatePolicy::engine($state) : OnePieceSeatMask::of($state, $forSeat),
            'derived' => $resumable ? (new OnePieceDerivedValues($this->engine->readers(), $this->engine->texts()))
                ->of($state, $forSeat) : [],
            'awaiting' => $masked && !$asked && !OnePieceHiddenCards::publicRequest($state)
                ? null
                : $this->awaiting($referee, $offer, $buffer, $state, $forSeat),
            'legalActions' => $asked ? OnePieceLegalActions::of(
                $offer,
                $state,
                $this->engine->attackRights(),
                self::cpuAsked($session, $offer) ? [] : $ahead->gestures($state, $buffer, $offer->request->seat),
                $ahead,
            ) : [],
            'arrangements' => $asked ? self::arrangements($offer) : [],
            'advance' => $resumable && (!$atRest || self::cpuAsked($session, $offer)),
            'outcome' => $state->outcome?->toArray(),
            'idleTurns' => IdleTurns::served($state),
            'step' => $this->step->of($session, $snapshot, $state, $forSeat),
            'journal' => $this->journal->served($session, $journal),
            'journalBefore' => $journal->before?->toArray(),
            'payment' => OnePiecePaymentView::of($buffer, $state, $forSeat)
                ?? OnePiecePaymentView::ahead($ahead),
        ] + $this->pages->of($session, $snapshot);
    }

    /**
     * The request pending as served; during a payment, the card it is about named as `payment.for.card` is — by its
     * place for whoever does not pay (ADR 0373). The request of an effect also says which effect asks and how
     * ([`OnePieceEffectRequest`](OnePieceEffectRequest.php#les-clefs), one-piece E5/4.23).
     *
     * @return array<string, mixed>|null
     */
    private function awaiting(
        Referee $referee,
        ?Offer $offer,
        PaymentBuffer $buffer,
        GameState $state,
        ?int $forSeat,
    ): ?array {
        $awaiting = $offer?->request->toArray();
        $payer = $buffer->for?->seat;
        if (null === $offer || null === $awaiting) {
            return null;
        }
        if (null === $payer) {
            $request = new OnePieceEffectRequest($this->engine->texts());
            $served = $request->served($awaiting, $offer, $state, $forSeat);

            return RequestKind::Target !== $offer->request->kind ? $served : [
                ...$served,
                'next' => (new OnePieceNextRequest($referee, $request))
                    ->of($served, $offer, $state, $forSeat),
            ];
        }
        $awaiting['about'] = OnePiecePaymentView::names($offer->request->about, $state, $payer, $forSeat);

        return $awaiting;
    }

    /** @return list<array<string, mixed>> */
    private static function arrangements(Offer $offer): array
    {
        return array_map(static fn (Arrangement $one): array => $one->toArray(), $offer->arrangements);
    }

    private static function cpuAsked(GameSession $session, ?Offer $offer): bool
    {
        foreach ($session->getSeats() as $seat) {
            if (null !== $offer && $seat->getPosition() === $offer->request->seat) {
                return !$seat->isHuman();
            }
        }

        return false;
    }
}
