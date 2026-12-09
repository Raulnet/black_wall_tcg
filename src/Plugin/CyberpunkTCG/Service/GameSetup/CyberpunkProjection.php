<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;

/**
 * `project()` of a Cyberpunk session — cyberpunk E8/4.2, **without masking**: the fiche 4.3 writes what a seat may
 * see.
 *
 * <a id="forme"></a>
 * `masked: false` says it in the payload itself: `state` is the whole state of the rank read (`GameState::toArray()`,
 * both hands and both decks in order). Beside it: `awaiting` — the request open, its seat, its label and its rule
 * (7.5.2, 7.9.2), `null` when nobody is asked —, `legalActions` — the offer (`Offer::toArray()`) for the seat
 * asked, empty for any other reader —, and `step`, what wrote this rank
 * ([rederived](CyberpunkStepReplay.php#rederive)).
 */
final readonly class CyberpunkProjection
{
    public function __construct(private CyberpunkStepReplay $steps)
    {
    }

    /** @return array<string, mixed> */
    public function project(GameSession $session, GameSnapshot $snapshot, ?int $forSeat): array
    {
        $state = CyberpunkSessionState::read($snapshot);
        $offer = LegalActions::offer($state)?->toArray();

        return [
            'game' => CyberpunkGame::SLUG,
            'masked' => false,
            'viewer' => $forSeat,
            'sequence' => $snapshot->getSequence(),
            'turn' => $state->turn,
            'phase' => $state->phase?->value,
            'firstPlayer' => $state->firstPlayer,
            'activeSeat' => $state->activeSeat,
            'awaiting' => $offer['request'] ?? null,
            'legalActions' => null !== $offer && $forSeat === $offer['request']['seat'] ? $offer['legalActions'] : [],
            'step' => $this->steps->of($session, $snapshot, $state),
            'state' => $state->toArray(),
        ];
    }
}
