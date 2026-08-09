<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\SeatRequest;
use App\Plugin\Riftbound\Exception\GameSetupFailedException;
use App\Plugin\Riftbound\Exception\MulliganPolicyViolationException;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicyCatalog;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundStartedSession;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundStartGameSession;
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
 * Elle ne fait rien que `riftbound:game:init` ne faisait déjà : elle appelle
 * `RiftboundStartGameSession`, exactement le même objet, avec exactement les mêmes arguments.
 * C'est le point de l'affaire et non un détail d'implémentation — la stratégie du projet est de
 * confronter les analyses à des simulations puis à des parties réelles, ce qui n'a de sens que si
 * les trois chemins traversent le **même** service. Le simulateur émule cet appel HTTP ; s'il
 * existait ici une seconde façon de monter une manche, il émulerait une partie qui ne se joue
 * nulle part.
 *
 * Ce que le contrôleur porte en propre est donc uniquement ce qui est du HTTP : lire un JSON,
 * résoudre deux identifiants de deck, traduire un refus de règle en code de statut. Aucune règle
 * du jeu n'est écrite ici, et `stoppedBeforeRule` est recopié depuis le résultat plutôt que
 * décidé.
 *
 * **Elle ne joue jamais la règle 117.** Une session s'arrête à la 116 quel que soit le contenu des
 * sièges : le mulligan est une décision de joueur, et un siège humain doit pouvoir la prendre. Ce
 * que les sièges déclarent ici est *qui* décidera — un humain à qui on demandera, ou un CPU dont
 * le comportement nommé répondra à l'étape de décision.
 */
#[Route('/api/sessions')]
final class GameSessionController extends AbstractController
{
    public function __construct(
        private readonly DeckRepository $decks,
        private readonly MulliganPolicyCatalog $policies,
        private readonly RiftboundStartGameSession $startGame,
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
     * dans l'état de la partie, celle que la règle 115 tire et que tout snapshot indexe. La porter
     * par l'ordre plutôt que par une clef évite qu'un client puisse envoyer deux sièges 0.
     */
    #[Route('', name: 'api_session_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload) || !is_array($payload['seats'] ?? null)) {
            return $this->error('INVALID_PAYLOAD', 'A JSON object with a "seats" array is required.', Response::HTTP_BAD_REQUEST);
        }

        try {
            $seats = $this->resolveSeats(array_values($payload['seats']));
        } catch (\InvalidArgumentException $e) {
            return $this->error('INVALID_SEAT', $e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (MulliganPolicyViolationException $e) {
            return $this->error('UNKNOWN_BEHAVIOUR', $e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY, ['rule' => $e->rule]);
        }

        $game = $seats[0]->deck?->getGame();
        foreach ($seats as $seat) {
            // Deux decks de jeux différents ne sont pas une partie : la règle qui les monterait
            // n'existe pas, et `game_id` ne saurait pas quoi porter. Le refus vient d'ici parce
            // que c'est une question d'appariement des arguments, pas une règle de Riftbound.
            if ($seat->deck?->getGame()?->getId() !== $game?->getId()) {
                return $this->error('MIXED_GAMES', 'Every seat must play a deck of the same game.', Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        if ($game === null || $game->getSlug() !== 'riftbound') {
            return $this->error('UNSUPPORTED_GAME', 'Only Riftbound can start a game today.', Response::HTTP_NOT_FOUND);
        }

        try {
            $seed = $this->startGame->resolveSeed(isset($payload['seed']) ? (int) $payload['seed'] : null);
            $matchId = $this->startGame->resolveMatchId(isset($payload['matchId']) ? (string) $payload['matchId'] : null);
            $started = $this->startGame->start($game, $seats, $seed, $matchId);
        } catch (\InvalidArgumentException $e) {
            return $this->error('INVALID_SEED', $e->getMessage(), Response::HTTP_BAD_REQUEST);
        } catch (GameSetupFailedException $e) {
            // Le numéro de règle voyage dans `meta` : un refus de setup est toujours le refus
            // d'une règle nommée, et une réponse qui ne la nomme pas oblige le client à deviner.
            return $this->error('SETUP_REFUSED', $e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY, ['rule' => $e->rule]);
        }

        return $this->json($this->describe($started), Response::HTTP_CREATED);
    }

    /**
     * **Le comportement d'un siège CPU est résolu ici même si rien ne le joue encore**, et c'est
     * volontaire : `cpu` avec un nom inconnu doit échouer pendant que le client est encore devant
     * son formulaire, pas à l'étape de décision. Le catalogue est le seul endroit qui décide de ce
     * qu'un nom de comportement veut dire.
     *
     * @param list<mixed> $rows
     *
     * @return array<int, SeatRequest>
     *
     * @throws MulliganPolicyViolationException
     */
    private function resolveSeats(array $rows): array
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
            if ($controller === SeatController::Human) {
                $seats[$position] = SeatRequest::human($position, $deck, $name);
                continue;
            }

            $behaviour = trim((string) ($row['behaviour'] ?? ''));
            if ($behaviour === '') {
                throw new \InvalidArgumentException(sprintf('The CPU at seat %d has no named behaviour.', $position));
            }

            $this->policies->fromSpec($behaviour, $position);
            $seats[$position] = SeatRequest::cpu($position, $behaviour, $deck, $name);
        }

        return $seats;
    }

    private function findDeck(mixed $id): ?Deck
    {
        return is_numeric($id) ? $this->decks->find((int) $id) : null;
    }

    /**
     * L'état complet est dans la réponse, et pas seulement l'identifiant de session.
     *
     * C'est ce que le snapshot 0 contient de toute façon, et l'appelant l'aurait redemandé
     * immédiatement. Le rendre ici évite surtout qu'un client re-sérialise un `Boardgame` de son
     * côté : la seule sérialisation qui fasse foi est celle qui a été écrite en base.
     *
     * @return array<string, mixed>
     */
    private function describe(RiftboundStartedSession $started): array
    {
        $result = $started->result;

        return [
            'success' => true,
            'data' => [
                'sessionId' => $started->session->getId(),
                'status' => $started->session->getStatus()->value,
                'seed' => $started->session->getRngSeed(),
                'firstPlayerIndex' => $result->firstPlayerIndex,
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
                // La règle devant laquelle le setup s'est arrêté : 117 si personne n'a été
                // consulté, 118 sinon. C'est la seule chose que le statut `setup` ne dit pas.
                'stoppedBeforeRule' => $result->stoppedBeforeRule(),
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
