<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Contract\GameSessionPlayInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\AdvancedStep;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\CyberpunkTCG\CyberpunkGame;

/**
 * Playing a game of Cyberpunk TCG through the Core's session routes — cyberpunk E8/4.2 (ADR 0662): the arbiter of
 * ADR 0065, which hands a seat's gesture to the Rust engine and stores what it answers, deciding nothing itself.
 *
 * - `advance()` — [one step per call](CyberpunkRustAdvance.php#un-pas): an imposed step, or a CPU seat's answer;
 * - `apply()` — [a human seat's answer](CyberpunkRustAnswer.php#une-reponse), accepted or refused with its line;
 * - `project()` — [what a seat reads](CyberpunkRustProjection.php#forme) of a state, the request open and its offer.
 */
final readonly class CyberpunkSessionPlay implements GameSessionPlayInterface
{
    public function __construct(
        private CyberpunkRustProjection $projection,
        private CyberpunkRustAnswer $answers,
        private CyberpunkRustAdvance $steps,
    ) {
    }

    public function supports(Game $game): bool
    {
        return CyberpunkGame::SLUG === $game->getSlug();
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
