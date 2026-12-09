<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Game\Entity\Game;
use App\Core\Session\SeatRequest;
use App\Core\Session\StartedSession;
use App\Plugin\CyberpunkTCG\Entity\CyberpunkDeclarationRow;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredGame;
use Doctrine\ORM\EntityManagerInterface;

/**
 * THE factory of a declared Cyberpunk game — cyberpunk E8/4.5, ADR 0665: a session WITHOUT a seed (`rng_seed` null,
 * `seed: null` in its snapshot 0) whose draws and seats' answers are those of a `Declaration`, persisted beside it.
 *
 * <a id="test-seul"></a>
 * **Starting one is for the `test` environment only**: the service receives `%kernel.environment%` and `start()`
 * THROWS anywhere else — no route reaches it, and the tool that records the e2e fixtures (`app:e2e:fixture:record`)
 * runs under `APP_ENV=test`. A session started here is then played by the arbiter in any environment
 * ([the branching point](CyberpunkSessionDeclarations.php#le-branchement)).
 *
 * The session is `CyberpunkSessionSetup::start()` with no seed, its snapshot 0 the origin (ADR 0669); the declaration
 * is judged against that origin (`DeclaredGame::of()`) BEFORE anything is written, and written whole
 * (`Declaration::toArray()`), in the same transaction — both or neither.
 */
final readonly class CyberpunkDeclaredGames
{
    public const string ENVIRONMENT = 'test';

    public function __construct(
        private CyberpunkSessionSetup $setup,
        private EntityManagerInterface $entityManager,
        private string $environment,
    ) {
    }

    /**
     * @param array<int, SeatRequest> $seats
     *
     * @throws \LogicException                                            outside the `test` environment
     * @throws \App\Plugin\CyberpunkTCG\Game\Declared\DeclarationRefused when its decks do not hold the declaration
     */
    public function start(Game $game, array $seats, Declaration $declaration, string $matchId): StartedSession
    {
        if (self::ENVIRONMENT !== $this->environment) {
            throw new \LogicException(sprintf(
                'A declared Cyberpunk game starts in the `%s` environment only, not in `%s` (ADR 0665).',
                self::ENVIRONMENT,
                $this->environment,
            ));
        }
        DeclaredGame::of($this->setup->origin($seats, null), $declaration);

        return $this->entityManager->wrapInTransaction(function () use ($game, $seats, $declaration, $matchId) {
            $started = $this->setup->start($game, $seats, null, $matchId);
            $this->entityManager->persist(new CyberpunkDeclarationRow($started->session, $declaration->toArray()));
            $this->entityManager->flush();

            return $started;
        });
    }
}
