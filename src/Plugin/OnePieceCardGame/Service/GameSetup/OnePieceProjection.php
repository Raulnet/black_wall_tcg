<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\Arrangement;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Game\State\OtherArtefacts;

/**
 * `GameSessionPlayInterface::project()` for One Piece (one-piece E5/4.4) — **NOT MASKED YET**, and it says so.
 *
 * <a id="non-masquee"></a>
 * **The state is served whole** (`masked: false`): both hands, the order of both decks, the Life. The projection per
 * seat — what a player at the table may see — is the next task; until then the field `masked` is `false` on every
 * projection, so that no reader takes this one for it.
 *
 * <a id="ce-qu-elle-sert"></a>
 * Beside the state: `awaiting` — the request pending (`seat`, `kind`, `about`, `amount`), null while the game advances
 * or once it is over; `legalActions` and `arrangements` — the offer of that request, served to the seat it waits for
 * only, empty for the other seat and a spectator; `advance` — whether `POST /advance` has a step to take (an imposed
 * step, or a CPU seat asked); `outcome`; `resumable` — false when the snapshot names other CardAst artefacts than those
 * served (ADR 0366): it is read, never resumed, and nothing is offered on it.
 */
final readonly class OnePieceProjection
{
    public function __construct(private OnePieceEngine $engine)
    {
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
        $referee = $this->engine->referee();
        $atRest = !$resumable || null === $referee->step($state);
        $offer = $atRest && $resumable && null === $state->outcome ? $referee->offer(new LiveGame($state)) : null;
        $asked = null !== $offer && $offer->request->seat === $forSeat;

        return [
            'masked' => false,
            'lifecycle' => $session->getStatus()->value,
            'sequence' => $snapshot->getSequence(),
            'resumable' => $resumable,
            'state' => $state->toArray(),
            'awaiting' => $offer?->request->toArray(),
            'legalActions' => $asked ? self::actions($offer) : [],
            'arrangements' => $asked ? self::arrangements($offer) : [],
            'advance' => $resumable && (!$atRest || self::cpuAsked($session, $offer)),
            'outcome' => $state->outcome?->toArray(),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function actions(Offer $offer): array
    {
        return array_map(static fn (LegalAction $action): array => $action->toArray(), $offer->actions);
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
