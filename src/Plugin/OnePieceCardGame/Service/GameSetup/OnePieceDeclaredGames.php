<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\SeatRequest;
use App\Core\Session\StartedSession;
use App\Plugin\OnePieceCardGame\Entity\OnePieceDeclarationRow;
use App\Plugin\OnePieceCardGame\Game\Declared\Declaration;
use App\Plugin\OnePieceCardGame\Game\Declared\DeclaredDraws;
use App\Plugin\OnePieceCardGame\Game\Policy\DeclaredAnswers;
use App\Plugin\OnePieceCardGame\Repository\OnePieceDeclarationRowRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * THE factory of a declared One Piece game (one-piece E5/5.4, ADR 0493, ADR 0495): a session WITHOUT a seed
 * (`rng_seed` null, `seed: null` in its state, contract 1.2) whose draws and CPU answers are those of a `Declaration`.
 *
 * <a id="test-seul"></a>
 * **Starting one is for the `test` environment only** (ADR 0495, point 3, amended by ADR 0498): it receives
 * `%kernel.environment%` and `start()` THROWS `OnePieceDeclaredOutsideTests` anywhere else — the service exists in
 * every container, it starts nothing there. It is the only file of `src/` that builds `DeclaredDraws` or
 * `DeclaredAnswers` (`OnePieceDeclaredGamesTest`). The tool that records the fixtures of the e2e (task 242) reaches it
 * by running under `APP_ENV=test`.
 *
 * <a id="a-cote"></a>
 * **The declaration is persisted BESIDE the session, and read back in any environment** (one-piece E5/5.6,
 * ADR 0498): `start()` writes it with the session, in one transaction, into the plugin's table `one_piece_declaration`
 * (`Entity/OnePieceDeclarationRow`) — never into the state (a key more would be a version more). `of()` reads it for
 * whichever process plays the session — the server of the e2e in `dev` included — and `OnePieceEngine` asks it for the
 * referee and the CPU policy of the session. Only a session without a seed is looked for; one without a seed and
 * without a line plays nothing declared, and its first draw or CPU answer THROWS `Undeclared` (point 2: declared for
 * ever, no fallback on chance). What is read is kept for the process, a line never being rewritten.
 */
final class OnePieceDeclaredGames
{
    /** @var array<int, OnePieceDeclaredGame> by session id, as read from its line */
    private array $games = [];

    public function __construct(
        private readonly OnePieceSessionSetup $setup,
        private readonly EntityManagerInterface $entityManager,
        private readonly OnePieceDeclarationRowRepository $rows,
        private readonly string $environment,
    ) {
    }

    /**
     * `OnePieceSessionSetup::start()` with no seed, and the declaration written beside the session — both or neither.
     *
     * @param array<int, SeatRequest> $seats
     *
     * @throws OnePieceDeclaredOutsideTests outside the `test` environment
     */
    public function start(Game $game, array $seats, Declaration $declaration, string $matchId): StartedSession
    {
        if ('test' !== $this->environment) {
            throw new OnePieceDeclaredOutsideTests($this->environment);
        }

        return $this->entityManager->wrapInTransaction(function () use ($game, $seats, $declaration, $matchId) {
            $started = $this->setup->start($game, $seats, null, $matchId);
            $this->entityManager->persist(new OnePieceDeclarationRow($started->session, $declaration->toArray()));
            $this->entityManager->flush();

            return $started;
        });
    }

    /**
     * The same start, the declaration in the form a row stores (`Declaration::toArray()`) — the one an e2e fixture file
     * carries (`OnePieceE2eFixtures`, task 242); read by `Declaration::fromArray()`, which refuses a malformed one.
     *
     * @param list<SeatRequest>    $seats
     * @param array<string, mixed> $declaration
     */
    public function startStored(Game $game, array $seats, array $declaration, string $matchId): StartedSession
    {
        return $this->start($game, $seats, Declaration::fromArray($declaration), $matchId);
    }

    /** What the session plays instead of chance, or null: it has a seed, or no declaration was persisted for it. */
    public function of(GameSession $session): ?OnePieceDeclaredGame
    {
        $id = $session->getId();
        if (null === $id || null !== $session->getRngSeed()) {
            return null;
        }
        if (!isset($this->games[$id])) {
            $row = $this->rows->findOfSession($session);
            if (null === $row) {
                return null;
            }
            $declaration = Declaration::fromArray($row->getDeclaration());
            $this->games[$id] = new OnePieceDeclaredGame(new DeclaredDraws($declaration->draws), [
                new DeclaredAnswers(0, $declaration->answers[0]),
                new DeclaredAnswers(1, $declaration->answers[1]),
            ]);
        }

        return $this->games[$id];
    }
}
