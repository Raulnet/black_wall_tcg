<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Contract\GameSessionPlayInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\AdvancedStep;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Playing a game of Cyberpunk TCG through the Core's session routes — cyberpunk E8/4.2 (ADR 0662): the arbiter of
 * ADR 0065, which asks the seat's policy and hands its answer to the pure engine, deciding nothing itself.
 *
 * - `advance()` — [one step per call](CyberpunkSessionAdvance.php#un-pas): an imposed step, or a CPU seat's answer;
 * - `apply()` — [a human seat's answer](CyberpunkSessionAnswer.php#une-reponse), accepted or refused with its line;
 * - `project()` — [the state without masking](CyberpunkProjection.php#forme), the request open and its offer.
 *
 * <a id="deux-moteurs"></a>
 * **Two engines play while both exist** ([the setting](CyberpunkSessionMotor.php#le-reglage), E12/4.1): under `rust`, a
 * session with a seed advances, answers and is read through the service ([`CyberpunkRustAdvance`](CyberpunkRustAdvance.php),
 * [`CyberpunkRustAnswer`](CyberpunkRustAnswer.php), [`CyberpunkRustProjection`](CyberpunkRustProjection.php), E12/4.2).
 */
final readonly class CyberpunkSessionPlay implements GameSessionPlayInterface
{
    public function __construct(
        private CyberpunkProjection $projection,
        private CyberpunkSessionAnswer $answers,
        private CyberpunkSessionAdvance $steps,
        private CyberpunkRustAnswer $rustAnswers,
        private CyberpunkRustAdvance $rustSteps,
        private CyberpunkRustProjection $rustProjection,
        #[Autowire(env: 'enum:' . CyberpunkSessionMotor::class . ':CYBERPUNK_SESSION_ENGINE')]
        private CyberpunkSessionMotor $motor,
    ) {
    }

    public function supports(Game $game): bool
    {
        return CyberpunkGame::SLUG === $game->getSlug();
    }

    public function project(GameSession $session, GameSnapshot $snapshot, ?int $forSeat = null): array
    {
        return $this->motor->isRustFor($session->getRngSeed())
            ? $this->rustProjection->project($session, $snapshot, $forSeat)
            : $this->projection->project($session, $snapshot, $forSeat);
    }

    public function apply(GameSession $session, string $actionId, int $bySeat): GameSnapshot
    {
        return $this->motor->isRustFor($session->getRngSeed())
            ? $this->rustAnswers->apply($session, $actionId, $bySeat)
            : $this->answers->apply($session, $actionId, $bySeat);
    }

    public function advance(GameSession $session): ?AdvancedStep
    {
        return $this->motor->isRustFor($session->getRngSeed())
            ? $this->rustSteps->advance($session)
            : $this->steps->advance($session);
    }
}
