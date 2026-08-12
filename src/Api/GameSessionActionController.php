<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Exception\UnsupportedGameSessionException;
use App\Core\Session\Service\GameSessionPlayService;
use App\Repository\GameSnapshotRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Rejouer une action légale — **le premier endroit de ce projet où quelqu'un joue**.
 *
 * Le payload est minimal à dessein : `{seq, actionId}`. Le front ne calcule aucune légalité et
 * n'invente aucun paramètre, il renvoie l'identifiant d'une action que `GET /state` a listée
 * (`docs/getdesign.md` §12.12). Toute autre répartition obligerait à réimplémenter les règles en
 * JavaScript, donc à en maintenir deux versions qui divergeraient.
 *
 * **`seq` n'est pas une politesse, c'est ce qui rend l'action idempotente.** Un numéro périmé
 * renvoie `409` : le double-clic et l'arrivée désordonnée de deux requêtes meurent là, sans une
 * ligne de logique côté navigateur. Le contrôle est ici et non chez le plugin parce que c'est une
 * question de concurrence HTTP, pas une règle du jeu — et la contrainte d'unicité
 * `(session_id, sequence)` reste le filet en dessous.
 *
 * **Le joueur ne s'envoie pas**, même règle que `POST /api/sessions` : le siège est déduit de
 * l'utilisateur authentifié, et un siège qu'un client nommerait serait un siège dont il pourrait
 * mentir. Un `401` est écrit à la main plutôt que délégué à `IsGranted`, pour la raison que
 * `.agent/routing.md` détaille : le point d'entrée du pare-feu `form_login` répondrait par une
 * redirection que `fetch()` suivrait, jusqu'à parser du HTML.
 *
 * **Ce contrôleur ne nomme aucun jeu.** Il lit un JSON, résout un siège, traduit un refus de règle
 * en code de statut, et rend la projection du nouvel état — ce qui évite au front un second aller
 * simple pour afficher ce qu'il vient de provoquer.
 */
#[Route('/api/sessions/{id}', requirements: ['id' => '\d+'])]
final class GameSessionActionController extends AbstractController
{
    public function __construct(
        private readonly GameSessionPlayService $play,
        private readonly GameSnapshotRepository $snapshots,
    ) {
    }

    #[Route('/action', name: 'api_session_action', methods: ['POST'])]
    public function action(GameSession $session, Request $request): JsonResponse
    {
        $user = $this->getUser();
        if ($user === null) {
            return $this->refuse('UNAUTHENTICATED', 'Playing a seat requires an account.', Response::HTTP_UNAUTHORIZED);
        }

        $payload = $this->payload($request);
        if ($payload === null) {
            return $this->refuse('INVALID_PAYLOAD', 'Expected a JSON object with "seq" and "actionId".', Response::HTTP_BAD_REQUEST);
        }

        $seat = $this->seatOf($session, $user);
        if ($seat === null) {
            return $this->refuse('NOT_A_PLAYER', 'You hold no seat in this game.', Response::HTTP_FORBIDDEN);
        }

        $conflict = $this->staleSequence($session, $payload['seq']);
        if ($conflict !== null) {
            return $conflict;
        }

        try {
            $snapshot = $this->play->apply($session, $payload['actionId'], $seat->getPosition());
        } catch (SessionActionRefusedException $e) {
            // **`code` est celui de la règle, pas un `ILLEGAL_ACTION` générique.** Un `422` vient
            // toujours du moteur — il n'y a pas d'autre façon d'en produire un ici — donc la seule
            // information que le code peut porter est *laquelle* des règles a refusé et pourquoi.
            // C'est le vocabulaire fermé du plugin (`RefusalCode`), recopié sans être interprété,
            // comme `rule` juste à côté. Les codes en MAJUSCULES de `refuse()` restent ceux du
            // transport (authentification, payload, concurrence) : décidés par ce contrôleur.
            return $this->json([
                'success' => false,
                'error' => ['code' => $e->refusalCode, 'message' => $e->getMessage(), 'rule' => $e->rule],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (UnsupportedGameSessionException $e) {
            return $this->refuse('UNSUPPORTED_GAME', $e->getMessage(), Response::HTTP_NOT_IMPLEMENTED);
        }

        // **Elle n'enchaîne pas sur ce qui vient après**, et l'appel à `advance()` qui était ici a
        // disparu avec sa boucle : ce qui suit une action humaine — le mulligan de la machine, les
        // tâches du tour — est demandé un pas à la fois par `POST /advance`. Le client rejoue cette
        // boucle, ce qui lui permet de montrer chaque pas au lieu de leur résultat cumulé ;
        // l'enchaîner ici rendrait une réponse qui a sauté trois états sans pouvoir les nommer.
        return $this->json([
            'success' => true,
            'data' => $this->play->project($session, $snapshot, $seat->getPosition()),
            'meta' => ['seat' => $seat->getPosition(), 'lifecycle' => $session->getStatus()->value],
        ]);
    }

    /**
     * `409` quand le client agit depuis un état qui n'est plus le dernier.
     *
     * Le message porte le numéro courant : un front qui reçoit un conflit doit pouvoir se
     * resynchroniser sans redemander l'état pour découvrir de combien il était en retard.
     */
    private function staleSequence(GameSession $session, int $seq): ?JsonResponse
    {
        $latest = $this->snapshots->nextSequenceFor($session) - 1;
        if ($seq === $latest) {
            return null;
        }

        return $this->json([
            'success' => false,
            'error' => [
                'code' => 'STALE_SEQUENCE',
                'message' => sprintf('This game is at sequence %d, not %d.', $latest, $seq),
                'latestSequence' => $latest,
            ],
        ], Response::HTTP_CONFLICT);
    }

    /**
     * @return array{seq: int, actionId: string}|null
     */
    private function payload(Request $request): ?array
    {
        try {
            $decoded = json_decode($request->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        if (!is_array($decoded) || !isset($decoded['seq'], $decoded['actionId'])) {
            return null;
        }

        if (!is_int($decoded['seq']) || !is_string($decoded['actionId']) || $decoded['actionId'] === '') {
            return null;
        }

        return ['seq' => $decoded['seq'], 'actionId' => $decoded['actionId']];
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
