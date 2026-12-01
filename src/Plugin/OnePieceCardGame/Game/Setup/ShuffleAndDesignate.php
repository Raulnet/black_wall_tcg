<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Setup;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Draws;
use App\Plugin\OnePieceCardGame\Game\Procedure\Procedure;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\SeededDraws;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 5.2.1.2 → 5.2.1.4, the first imposed steps of the setup, from the origin of the game (the two decks in list order).
 *
 * - **5.2.1.2** — « Chaque joueur mélange soigneusement son deck » : seat 0's deck, then seat 1's, one `Chance`
 *   shuffle each, on the game's `Draws` (its seed, or a declaration — ADR 0495). The deck is already face down in
 *   its zone (`NewGameState`).
 * - **5.2.1.3** — « sa carte Leader face visible dans sa zone du Leader » : the origin already holds it there, and the
 *   Leader area is an open zone (3.6.2), so nothing moves; this step only states it.
 * - **5.2.1.4** — « Pierre-feuille-ciseaux ou tout autre moyen » : the other means is a `Chance` draw between the two
 *   seats; 5.2.1.4.1 (no interference) holds because the seed alone decides.
 *
 * Then it ASKS the seat drawn the `first_or_second` request (5.2.1.5).
 *
 * It starts from a state of turn 0 with no first player and nothing pending — only the origin is one.
 */
#[Draft]
final readonly class ShuffleAndDesignate implements Procedure
{
    /** @param Draws $draws where the shuffles and the pick draw: the seed, or a declaration (ADR 0495) */
    public function __construct(private Draws $draws = new SeededDraws())
    {
    }

    public function rule(): string
    {
        return '5.2.1.2';
    }

    public function next(GameState $state): ?GameState
    {
        if (0 !== $state->turn || null !== $state->firstPlayer || null !== $state->pending) {
            return null;
        }
        foreach ([0, 1] as $index) {
            $seat = $state->seat($index);
            [$state, $deck] = $this->draws->shuffle($state, $seat->zone(ZoneKind::Deck)->cards);
            $state = $state->withSeat($seat->withZone(new CardZone(ZoneKind::Deck, $deck)));
        }
        [$state, $chooser] = $this->draws->between($state, 0, 1);

        return $state->withPending(new PendingRequest($chooser, RequestKind::FirstOrSecond));
    }
}
