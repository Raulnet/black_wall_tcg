<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Exception\SessionSetupRefusedException;
use App\Core\Session\Exception\UnsupportedGameSessionException;
use App\Core\Session\SeatRequest;
use App\Core\Session\SeedFactory;
use App\Core\Session\Service\GameSessionService;
use App\Core\Session\StartedSession;
use App\Repository\DeckRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * **Démarrer une partie** — la première route de ce projet qui produit un *jeu* plutôt qu'une
 * analyse.
 *
 * Elle ne nomme aucun jeu. Elle résout des identifiants de deck, en déduit le jeu, et demande à
 * `GameSessionService` le plugin qui sait le monter — la même forme que l'analyse de deck, et
 * pour la même raison : ajouter un jeu ne doit toucher aucune ligne d'ici.
 *
 * Ce qu'elle porte en propre est donc uniquement du HTTP : lire un JSON, résoudre des
 * identifiants, traduire un refus de règle en code de statut. La manche elle-même est montée par
 * un service que `riftbound:game:init` appelle aussi — toute la stratégie du projet (analyse →
 * simulation → parties réelles) suppose que ces chemins traversent le **même** service, sans quoi
 * les trois deviennent incomparables.
 *
 * **Elle ne joue jamais le mulligan.** Une session s'arrête au moment où le jeu doit demander
 * quelque chose à quelqu'un : un siège humain doit pouvoir décider lui-même, et une partie qui
 * déciderait à sa place ne serait pas la sienne. Ce que les sièges déclarent ici est *qui*
 * décidera — un humain à qui on demandera, ou un CPU dont le comportement nommé répondra.
 */
#[Route('/api/sessions')]
final class GameSessionController extends AbstractController
{
    public function __construct(
        private readonly DeckRepository $decks,
        private readonly GameSessionService $sessions,
        private readonly SeedFactory $seeds,
    ) {
    }

    /**
     * `POST /api/sessions` avec `{seats: [{deck, controller?, behaviour?, name?}, …], seed?, matchId?}`.
     *
     * Les decks sont donnés par **identifiant** et non par nom, contrairement à la commande : une
     * ligne de commande est tapée par un humain qui connaît le nom de sa liste, un client HTTP
     * vient d'une page qui a déjà l'identifiant sous la main.
     *
     * `seats` est un tableau **ordonné** : sa position dans le tableau est la position du siège
     * dans l'état de la partie, celle que tout snapshot indexe. La porter par l'ordre plutôt que
     * par une clef évite qu'un client puisse envoyer deux sièges 0.
     */
    #[Route('', name: 'api_session_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload) || !is_array($payload['seats'] ?? null)) {
            return $this->error('INVALID_PAYLOAD', 'A JSON object with a "seats" array is required.', Response::HTTP_BAD_REQUEST);
        }

        try {
            $seats = $this->readSeats(array_values($payload['seats']));
            $game = $this->requireOneGame($seats);
            $this->assertBehavioursExist($game, $seats);

            $started = $this->sessions->start(
                $game,
                $seats,
                $this->seeds->resolve(isset($payload['seed']) ? (int) $payload['seed'] : null),
                $this->seeds->matchId(isset($payload['matchId']) ? (string) $payload['matchId'] : null),
            );
        } catch (\InvalidArgumentException $e) {
            return $this->error('INVALID_SEAT', $e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (UnsupportedGameSessionException $e) {
            return $this->error('UNSUPPORTED_GAME', $e->getMessage(), Response::HTTP_NOT_FOUND);
        } catch (SessionSetupRefusedException $e) {
            // Le refus porte toujours la règle qui l'a produit, recopiée dans `meta` sans être
            // lue : une réponse qui ne la nomme pas oblige le client à deviner.
            return $this->error('SETUP_REFUSED', $e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY, ['rule' => $e->rule]);
        }

        return $this->json($this->describe($started), Response::HTTP_CREATED);
    }

    /**
     * @param list<mixed> $rows
     *
     * @return array<int, SeatRequest>
     */
    private function readSeats(array $rows): array
    {
        if (count($rows) !== 2) {
            throw new \InvalidArgumentException(sprintf('A duel needs exactly 2 seats, got %d.', count($rows)));
        }

        $seats = [];
        foreach ($rows as $position => $row) {
            if (!is_array($row)) {
                throw new \InvalidArgumentException(sprintf('Seat %d is not an object.', $position));
            }

            $deck = $this->findDeck($row['deck'] ?? null);
            if ($deck === null) {
                throw new \InvalidArgumentException(sprintf('Seat %d names no existing deck.', $position));
            }

            $controller = SeatController::tryFrom((string) ($row['controller'] ?? SeatController::Human->value));
            if ($controller === null) {
                throw new \InvalidArgumentException(sprintf('Seat %d has an unknown controller.', $position));
            }

            $name = trim((string) ($row['name'] ?? '')) ?: null;
            $behaviour = trim((string) ($row['behaviour'] ?? '')) ?: null;

            if ($controller === SeatController::Cpu && $behaviour === null) {
                throw new \InvalidArgumentException(sprintf('The CPU at seat %d has no named behaviour.', $position));
            }

            $seats[$position] = new SeatRequest($position, $controller, $deck, $behaviour, $name);
        }

        return $seats;
    }

    /**
     * Le jeu de la partie, qui est celui de tous ses decks.
     *
     * Deux decks de jeux différents ne sont pas une partie : la règle qui les monterait n'existe
     * pas, et `game_id` ne saurait pas quoi porter. Le refus est ici parce que c'est une question
     * d'appariement des arguments, pas une règle d'un jeu donné.
     *
     * @param array<int, SeatRequest> $seats
     */
    private function requireOneGame(array $seats): Game
    {
        $game = $seats[0]->deck?->getGame();
        if ($game === null) {
            throw new \InvalidArgumentException('Seat 0 plays a deck attached to no game.');
        }

        foreach ($seats as $seat) {
            if ($seat->deck?->getGame()?->getId() !== $game->getId()) {
                throw new \InvalidArgumentException('Every seat must play a deck of the same game.');
            }
        }

        return $game;
    }

    /**
     * **Un comportement inconnu échoue à la création**, pendant que le client est encore devant
     * son formulaire — pas à l'étape de décision, trois écrans plus loin.
     *
     * La vérification est générique alors que la liste ne l'est pas : le Core ne sait pas ce que
     * `unplayable_first_turn` veut dire, il sait seulement que le plugin ne propose qu'une liste
     * fermée d'identifiants, et qu'un identifiant absent est refusé.
     *
     * @param array<int, SeatRequest> $seats
     */
    private function assertBehavioursExist(Game $game, array $seats): void
    {
        $known = array_map(
            static fn ($behaviour) => $behaviour->id,
            $this->sessions->seatBehaviours($game),
        );

        foreach ($seats as $seat) {
            if ($seat->behaviour !== null && !in_array($seat->behaviour, $known, true)) {
                throw new \InvalidArgumentException(sprintf(
                    'Seat %d asks for behaviour "%s"; %s offers %s.',
                    $seat->position,
                    $seat->behaviour,
                    (string) $game->getName(),
                    implode(', ', $known),
                ));
            }
        }
    }

    private function findDeck(mixed $id): ?Deck
    {
        return is_numeric($id) ? $this->decks->find((int) $id) : null;
    }

    /**
     * L'état complet est dans la réponse, et pas seulement l'identifiant de session.
     *
     * C'est ce que le snapshot d'ouverture contient de toute façon, et l'appelant l'aurait
     * redemandé immédiatement. Le rendre ici évite surtout qu'un client re-sérialise un état de
     * son côté : la seule sérialisation qui fasse foi est celle qui a été écrite en base.
     *
     * @return array<string, mixed>
     */
    private function describe(StartedSession $started): array
    {
        return [
            'success' => true,
            'data' => [
                'sessionId' => $started->session->getId(),
                'status' => $started->session->getStatus()->value,
                'seed' => $started->session->getRngSeed(),
                'seats' => array_map(
                    static fn ($seat) => [
                        'position' => $seat->getPosition(),
                        'controller' => $seat->getController()->value,
                        'behaviour' => $seat->getBehaviour(),
                        'deck' => $seat->getDeck()?->getName(),
                        'name' => $seat->getDisplayName(),
                    ],
                    $started->session->getSeats()->toArray(),
                ),
                'state' => $started->snapshot->getState(),
            ],
            'meta' => [
                'snapshotSequence' => $started->snapshot->getSequence(),
                'turn' => $started->snapshot->getTurnNumber(),
                'phase' => $started->snapshot->getPhase(),
                // Ce que le plugin a tenu à dire de son montage, recopié sans être lu.
                'setup' => $started->summary,
            ],
        ];
    }

    /** @param array<string, mixed> $meta */
    private function error(string $code, string $message, int $status, array $meta = []): JsonResponse
    {
        $body = ['success' => false, 'error' => ['code' => $code, 'message' => $message]];
        if ($meta !== []) {
            $body['meta'] = $meta;
        }

        return $this->json($body, $status);
    }
}
