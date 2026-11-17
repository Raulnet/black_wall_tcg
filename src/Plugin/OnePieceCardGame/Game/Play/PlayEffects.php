<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * The NAMED PLACES where playing a card hands over to its effects — called by `PlayApplier` at the moment the
 * rulebook names, empty today: each returns the state unchanged. No effect is executed in fiche 2.3.
 *
 * <a id="places"></a>
 * - 10.2.6.1 — `played()`: a Character or a Stage has just been PLACED (3.7.3, 3.8.3), « [Jouée] » windows open. The
 *   executor (fiche 3.2) plugs in here: it reads the card's `on_play` effects from its artefact and resolves them.
 * - 2.7.3, 10.2.3.1 — `eventActivated()`: an Event has been paid for and placed in the trash « pour l'activer »; its
 *   `[Principale]` effect resolves. The executor (fiche 3.2) plugs in here, on the card's `main` window.
 */
#[Draft]
final readonly class PlayEffects
{
    /** 10.2.6.1 — `$cardId` was played by `$seat`; its `[Jouée]` effects activate. Fiche 3.2. */
    public function played(GameState $state, int $seat, string $cardId): GameState
    {
        return $state;
    }

    /** 2.7.3, 10.2.3.1 — the Event `$cardId`, now in `$seat`'s trash, activates its `[Principale]` effect (3.2). */
    public function eventActivated(GameState $state, int $seat, string $cardId): GameState
    {
        return $state;
    }
}
