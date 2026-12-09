<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Contract\E2eFixtureGameInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Fixture\E2eFixtureCopy;
use App\Core\Session\StartedSession;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The Cyberpunk fixture games of the e2e — `E2eFixtureGameInterface`, cyberpunk E8/4.5, ADR 0665. Nothing of another
 * plugin is used (ADR 0064): the Core's contract and its two commands are what is shared.
 *
 * `start()` is the factory of a declared game ([`CyberpunkDeclaredGames`](CyberpunkDeclaredGames.php#test-seul), the
 * `test` environment only), the fixture's declaration read by `Declaration::fromArray()`.
 *
 * <a id="porte-de-copie"></a>
 * `copy()` is THE COPY DOOR: a named point of a recorded fixture game written as a new game of the current database,
 * nothing played ([la reprise au point](CyberpunkPointCopy.php#reprise-au-point)). **It is reserved to the e2e
 * database**, which runs in `dev` like the development server (Makefile, `db-e2e`): what tells it apart is its NAME,
 * `black_wall_tcg_e2e` (`E2E_DB`). Any database whose name does not end with `_e2e` is refused — the development one,
 * the tests' (`_test`).
 */
final readonly class CyberpunkE2eFixtures implements E2eFixtureGameInterface
{
    public const string DATABASE_SUFFIX = '_e2e';

    public function __construct(
        private CyberpunkDeclaredGames $declaredGames,
        private CyberpunkPointCopy $points,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function supports(Game $game): bool
    {
        return CyberpunkGame::SLUG === $game->getSlug();
    }

    public function start(Game $game, array $seats, array $declaration, string $matchId): StartedSession
    {
        return $this->declaredGames->start($game, $seats, Declaration::fromArray($declaration), $matchId);
    }

    public function copy(Game $game, array $seats, E2eFixtureCopy $copy): GameSession
    {
        $database = (string) $this->entityManager->getConnection()->getDatabase();
        if (!str_ends_with($database, self::DATABASE_SUFFIX)) {
            throw new \LogicException(sprintf(
                'A Cyberpunk fixture game is copied into the e2e database only (`*%s`), not into `%s` (ADR 0665).',
                self::DATABASE_SUFFIX,
                $database,
            ));
        }

        return $this->points->write($game, $seats, $copy);
    }
}
