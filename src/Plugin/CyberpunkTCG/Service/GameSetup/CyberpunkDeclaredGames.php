<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Game\Entity\Game;
use App\Core\Session\Exception\SessionSetupRefusedException;
use App\Core\Session\SeatRequest;
use App\Core\Session\StartedSession;
use App\Plugin\CyberpunkTCG\Entity\CyberpunkDeclarationRow;
use Doctrine\ORM\EntityManagerInterface;

/**
 * THE factory of a declared Cyberpunk game — cyberpunk E8/4.5, ADR 0665: a session WITHOUT a seed (`rng_seed` null,
 * `seed: null` in its snapshot 0) whose draws and seats' answers are those of a `Declaration`, persisted beside it.
 *
 * <a id="test-seul"></a>
 * **Starting one is for the `test` environment only**: the service receives `%kernel.environment%` and `start()`
 * THROWS anywhere else — no route reaches it, and the tool that records the e2e fixtures (`app:e2e:fixture:record`)
 * runs under `APP_ENV=test`. A session started here is then played by the arbiter in any environment
 * ([the branching point](CyberpunkRustDeclarations.php#le-branchement)).
 *
 * The session is the one `CyberpunkSessionSetup` writes, with no seed, its snapshot 0 the origin (ADR 0669); the
 * declaration is judged against that origin, by the engine ([`CyberpunkRustDeclaredGame`](
 * CyberpunkRustDeclaredGame.php)), BEFORE anything is written, and written whole in the same transaction — both or neither.
 */
final readonly class CyberpunkDeclaredGames
{
    public const string ENVIRONMENT = 'test';

    public function __construct(
        private CyberpunkSessionSetup $setup,
        private CyberpunkRustDeclaredGame $games,
        private EntityManagerInterface $entityManager,
        private string $environment,
    ) {
    }

    /**
     * @param array<int, SeatRequest> $seats
     * @param array<mixed>            $declaration as its author wrote it (`document/engine/README.md`, « La partie déclarée »)
     *
     * @throws \LogicException outside the `test` environment
     * @throws SessionSetupRefusedException a declaration refused
     */
    public function start(Game $game, array $seats, array $declaration, string $matchId): StartedSession
    {
        if (self::ENVIRONMENT !== $this->environment) {
            throw new \LogicException(sprintf(
                'A declared Cyberpunk game starts in the `%s` environment only, not in `%s` (ADR 0665).',
                self::ENVIRONMENT,
                $this->environment,
            ));
        }
        $start = $this->games->atOrigin($seats, $declaration);

        return $this->entityManager->wrapInTransaction(function () use ($game, $seats, $start) {
            $started = $this->setup->write($game, $seats, null, $start->origin);
            $this->entityManager->persist(new CyberpunkDeclarationRow($started->session, $start->declaration));
            $this->entityManager->flush();

            return $started;
        });
    }
}
