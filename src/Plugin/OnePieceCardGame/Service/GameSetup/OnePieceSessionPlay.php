<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Contract\GameSessionPlayInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\AdvancedStep;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\OnePieceCardGame\OnePieceGame;

/**
 * Playing a game of One Piece Card Game through the Core's routes — one-piece E5/4.4, the third seat contract
 * (ADR 0364): `/state` and `/action` and `/advance` on a game `POST /api/sessions` opened (`OnePieceSessionSetup`).
 *
 * It routes, nothing more: the projection (`OnePieceProjection`, not masked yet), a human's answer
 * (`OnePieceSessionAnswer`), one step nobody has to ask for (`OnePieceSessionAdvance`). Each request re-reads the
 * state from the last snapshot (`OnePieceSessionState`); nothing of a game is kept between two.
 */
final readonly class OnePieceSessionPlay implements GameSessionPlayInterface
{
    public function __construct(
        private OnePieceProjection $projection,
        private OnePieceSessionAnswer $answers,
        private OnePieceSessionAdvance $steps,
    ) {
    }

    public function supports(Game $game): bool
    {
        return OnePieceGame::SLUG === $game->getSlug();
    }

    public function project(GameSession $session, GameSnapshot $snapshot, ?int $forSeat = null): array
    {
        return $this->projection->project($session, $snapshot, $forSeat);
    }

    public function apply(GameSession $session, string $actionId, int $bySeat): GameSnapshot
    {
        return $this->answers->apply($session, $actionId, $bySeat);
    }

    public function advance(GameSession $session): ?AdvancedStep
    {
        return $this->steps->advance($session);
    }
}
