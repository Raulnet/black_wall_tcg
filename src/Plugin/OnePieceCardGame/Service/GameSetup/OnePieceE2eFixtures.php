<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Contract\E2eFixtureGameInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionStatus;
use App\Core\Session\Fixture\E2eFixtureCopy;
use App\Core\Session\StartedSession;
use App\Plugin\OnePieceCardGame\Entity\OnePieceDeclarationRow;
use App\Plugin\OnePieceCardGame\Game\Declared\Declaration;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Les parties de fixture One Piece des scénarios e2e (task 242, ADR 0492, 0494, 0505) — `E2eFixtureGameInterface`.
 *
 * `start()` n'écrit rien de neuf : c'est la fabrique de la E5/5.4 (`OnePieceDeclaredGames::start()`, réservée à
 * `test`, ADR 0495), la déclaration relue par `Declaration::fromArray()` et persistée comme la E5/5.6 la persiste.
 *
 * <a id="porte-de-copie"></a>
 * `copy()` est LA PORTE DE COPIE de l'ADR 0505, et la seule ligne que la task 242 ajoute au plugin : elle écrit une
 * point nommé d'une partie de fixture enregistrée comme une partie neuve — la session (graine `null`, le mode du
 * plugin, le statut que l'état du point dit), ses sièges, le point en rang 0 (`E2eFixtureCopy#un-point-une-session`)
 * et la ligne de sa déclaration (`one_piece_declaration`), que `draws` et `policyPicks` de l'état reprennent au point.
 * Rien n'est joué : aucun tirage, aucune réponse, aucune vérification de règle.
 *
 * <a id="reservee-a-l-e2e"></a>
 * **Réservée à l'e2e, et ce qui la distingue** : l'e2e tourne en `dev` comme le serveur de développement (le stockage
 * de session `mock_file` de `when@test` ferait perdre sa connexion au navigateur, Makefile `db-e2e`) ; la seule chose
 * qui le distingue aujourd'hui est SA BASE, `black_wall_tcg_e2e` (`E2E_DB`, que `make db-e2e` refuse de pointer sur
 * celle de développement). La porte refuse donc toute base dont le nom ne finit pas par `_e2e` — celle de
 * développement, celle des tests (`_test`). C'est une lecture, l'autre étant un environnement `e2e` à part entière
 * (fiche de la task 242, questions).
 */
final readonly class OnePieceE2eFixtures implements E2eFixtureGameInterface
{
    public const string DATABASE_SUFFIX = '_e2e';

    public function __construct(
        private OnePieceDeclaredGames $declaredGames,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function supports(Game $game): bool
    {
        return OnePieceGame::SLUG === $game->getSlug();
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
                'A fixture game is copied into the e2e database only (`*%s`), not into `%s` (ADR 0505).',
                self::DATABASE_SUFFIX,
                $database,
            ));
        }
        $declaration = Declaration::fromArray($copy->declaration)->toArray();

        return $this->entityManager->wrapInTransaction(function () use ($game, $seats, $copy, $declaration) {
            $point = $copy->point;
            $session = (new GameSession())
                ->setGame($game)
                ->setMode(OnePieceSessionSetup::MODE)
                ->setRngSeed(null)
                ->setStatus(self::status($point['state']));
            foreach ($seats as $seat) {
                $session->addSeat((new GameSessionSeat())
                    ->setPosition($seat->position)
                    ->setController($seat->controller)
                    ->setBehaviour($seat->behaviour)
                    ->setDisplayName($seat->displayName)
                    ->setDeck($seat->deck)
                    ->setUser($seat->user));
            }
            $this->entityManager->persist($session);
            foreach ($session->getSeats() as $seat) {
                $this->entityManager->persist($seat);
            }
            $snapshot = (new GameSnapshot())
                ->setSequence(0)
                ->setState($point['state'])
                ->setSchemaVersion($point['schemaVersion'])
                ->setTurnNumber($point['turnNumber'])
                ->setPhase($point['phase'] ?? OnePieceSessionSetup::BEFORE_THE_FIRST_TURN);
            $session->addSnapshot($snapshot);
            $this->entityManager->persist($snapshot);
            $this->entityManager->persist(new OnePieceDeclarationRow($session, $declaration));
            $this->entityManager->flush();

            return $session;
        });
    }

    /**
     * The status the point's state is in — the questions `OnePieceSessionLifecycle` asks, read on the state alone: a
     * game over is finished, a state before the first turn is in setup.
     *
     * @param array<string, mixed> $state
     */
    private static function status(array $state): SessionStatus
    {
        return match (true) {
            null !== ($state['outcome'] ?? null) => SessionStatus::Finished,
            0 === ($state['turn'] ?? 0) => SessionStatus::Setup,
            default => SessionStatus::InProgress,
        };
    }
}
