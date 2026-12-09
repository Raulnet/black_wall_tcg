<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;

/**
 * `project()` of a Cyberpunk session — cyberpunk E8/4.2, masked by seat since E8/4.3.
 *
 * <a id="forme"></a>
 * **For a seat** (`masked: true`), `state` is what that seat may read
 * ([`CyberpunkSeatMask`](CyberpunkSeatMask.php#etat): no seed, no draw counter, the cards it does not see named by
 * their place), `awaiting` the request open **whichever seat it asks** — its kind, label, rule and the seat asked,
 * public (ADR 0681: 7.5.2 has the choice told to the Rival, 7.9.2 and 7.9.3.1 have a mulligan declared to it) —,
 * `legalActions` the offer (`Offer::toArray()`) **only to the seat asked**, empty for the other, and `step`, what
 * wrote this rank ([rederived](CyberpunkStepReplay.php#rederive)), masked the same way
 * ([`CyberpunkSeatMask`](CyberpunkSeatMask.php#pas)).
 *
 * **Without a seat** (`forSeat: null` — an internal caller, a test, and the Core's routes for an account that holds
 * no seat or a game without a human), the state whole (`masked: false`), the request open whoever it asks, no offer,
 * the step whole.
 */
final readonly class CyberpunkProjection
{
    public function __construct(private CyberpunkStepReplay $steps, private CyberpunkCards $cards)
    {
    }

    /** @return array<string, mixed> */
    public function project(GameSession $session, GameSnapshot $snapshot, ?int $forSeat): array
    {
        $state = CyberpunkSessionState::read($snapshot);
        $offer = LegalActions::offer($state, $this->cards->reader())?->toArray();
        $asked = null !== $offer && $forSeat === $offer['request']['seat'];

        return [
            'game' => CyberpunkGame::SLUG,
            'masked' => null !== $forSeat,
            'viewer' => $forSeat,
            'sequence' => $snapshot->getSequence(),
            'turn' => $state->turn,
            'phase' => $state->phase?->value,
            'firstPlayer' => $state->firstPlayer,
            'activeSeat' => $state->activeSeat,
            'awaiting' => $offer['request'] ?? null,
            'legalActions' => $asked ? $offer['legalActions'] : [],
            'step' => $this->steps->of($session, $snapshot, $state, $forSeat),
            'state' => null === $forSeat ? $state->toArray() : CyberpunkSeatMask::state($state, $forSeat),
        ];
    }
}
