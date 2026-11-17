<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Turn;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Move\Draw;
use App\Plugin\OnePieceCardGame\Game\Procedure\Procedure;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Phase;

/**
 * 6.3.1 — « Le joueur au tour actif pioche 1 carte de son deck. Notez que le joueur jouant en premier ne pioche pas de
 * carte durant son premier tour. » Then the DON!! phase.
 *
 * <a id="deck-vide"></a>
 * **This phase never meets an empty deck**: an empty deck is a defeat (9.2.1.2, « n'a plus de cartes dans son deck »),
 * which the rule processing (`End/RuleProcessing`) reads before every step (9.1.2) — the game ends the moment the
 * last card is drawn, before any Draw phase could ask for one more. So there is no « draw nothing » branch here: a draw
 * from an empty deck would be the rule processing skipped, and `Move/Draw` throws on it, a defect said.
 */
#[Draft]
final readonly class DrawPhase implements Procedure
{
    public function rule(): string
    {
        return '6.3.1';
    }

    public function next(GameState $state): ?GameState
    {
        $active = $state->activeSeat;
        if (Phase::Draw !== $state->phase || null === $active || null !== $state->pending) {
            return null;
        }
        if (!FirstTurn::ofTheFirstPlayer($state)) {
            $state = $state->withSeat(Draw::cards($state->seat($active), 1));
        }

        return $state->withTurn($state->turn, $active, Phase::Don);
    }
}
