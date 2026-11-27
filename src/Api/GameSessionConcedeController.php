<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Exception\UnsupportedGameSessionException;
use App\Core\Session\Service\GameSessionConcedeService;
use App\Core\Session\Service\GameSessionPlayService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Concéder une partie — **à tout moment**, hors de son tour comme pendant une demande posée à l'autre siège
 * ([ADR 0425](../../docs/adr/0425-la-concession-passe-par-une-route-du-core-utilisable-a-tout-moment.md)).
 *
 * **Aucun payload, aucun `seq`** : une concession ne répond à aucune demande, donc à aucun état en particulier — un
 * client en retard d'un pas concède la même partie, et une seconde concession est refusée par la règle (la partie
 * est finie), pas par un `409`. Le siège se déduit de l'utilisateur authentifié, comme pour `/action`.
 *
 * **Deux refus qui ne disent pas la même chose** (`GameSessionConcedeInterface#deux-reponses`) : un jeu qui ne sait
 * pas concéder répond `422 CONCESSION_UNSUPPORTED`, avant tout état ; un refus de la règle garde le code du plugin
 * et sa règle, recopiés sans être lus. La réponse acceptée est celle de `/action` : la projection du nouvel état
 * pour le siège qui concède.
 */
#[Route('/api/sessions/{id}', requirements: ['id' => '\d+'])]
final class GameSessionConcedeController extends AbstractController
{
    public function __construct(
        private readonly GameSessionConcedeService $concessions,
        private readonly GameSessionPlayService $play,
    ) {
    }

    #[Route('/concede', name: 'api_session_concede', methods: ['POST'])]
    public function concede(GameSession $session): JsonResponse
    {
        $user = $this->getUser();
        if (null === $user) {
            return $this->refuse('UNAUTHENTICATED', 'Conceding a game requires an account.', Response::HTTP_UNAUTHORIZED);
        }
        $seat = $this->seatOf($session, $user);
        if (null === $seat) {
            return $this->refuse('NOT_A_PLAYER', 'You hold no seat in this game.', Response::HTTP_FORBIDDEN);
        }
        $game = $session->getGame();
        if (null === $game || !$this->concessions->supports($game)) {
            return $this->refuse(
                'CONCESSION_UNSUPPORTED',
                sprintf('A game of "%s" cannot be conceded.', (string) $game?->getSlug()),
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        try {
            $snapshot = $this->concessions->concede($session, $seat->getPosition());
            $projection = $this->play->project($session, $snapshot, $seat->getPosition());
        } catch (SessionActionRefusedException $e) {
            return $this->json([
                'success' => false,
                'error' => ['code' => $e->refusalCode, 'message' => $e->getMessage(), 'rule' => $e->rule],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (UnsupportedGameSessionException $e) {
            return $this->refuse('UNSUPPORTED_GAME', $e->getMessage(), Response::HTTP_NOT_IMPLEMENTED);
        }

        return $this->json([
            'success' => true,
            'data' => $projection,
            'meta' => ['seat' => $seat->getPosition(), 'lifecycle' => $session->getStatus()->value],
        ]);
    }

    private function seatOf(GameSession $session, object $user): ?GameSessionSeat
    {
        foreach ($session->getSeats() as $seat) {
            if ($seat->getUser() === $user) {
                return $seat;
            }
        }

        return null;
    }

    private function refuse(string $code, string $message, int $status): JsonResponse
    {
        return $this->json([
            'success' => false,
            'error' => ['code' => $code, 'message' => $message],
        ], $status);
    }
}
