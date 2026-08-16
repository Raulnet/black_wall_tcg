<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Session\AdvancedStep;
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
 * Demander à la partie **un** pas — celui que le moteur ferait de lui-même.
 *
 * <a id="rythme"></a>
 * **Le client rythme, le moteur décide.** C'est la route qui rend `docs/getdesign.md` §12.12
 * tenable jusqu'au bout : le navigateur ne calcule aucune légalité et ne choisit rien, il demande
 * « et ensuite ? », reçoit un pas et l'état qu'il a produit, l'anime, et redemande. Ce qui se passe
 * vient du moteur ; quand le montrer vient de l'écran. Une réponse qui enchaînerait tous les pas
 * — ce que `advance()` faisait avant — ne laisserait à animer que leur résultat cumulé.
 *
 * **Un pas est un snapshot**, donc la suite des états d'une partie est déjà le flux que le replay
 * rejouera. C'est ce qui permet de ne pas avoir d'`events[]` à côté, et §12.12 prévient de ce que
 * coûteraient deux structures pour la même chose.
 *
 * **`step: null` n'est pas une erreur, c'est la réponse.** Elle veut dire que le moteur n'a plus
 * rien à faire seul : la partie attend un joueur, ou elle est finie. Le client lit alors
 * `projection.awaiting` pour l'un et `projection.advance` pour savoir s'il doit encore demander.
 *
 * **Pourquoi un `POST` sur ce qui ressemble à une lecture** : un pas écrit un état. Une route qui
 * ferait avancer une partie sur un `GET` rendrait deux ouvertures d'onglet différentes, et un
 * préchargement du navigateur jouerait le tour de quelqu'un.
 *
 * **Qui a le droit.** Tout le bloc « session » demande un compte depuis le 2026-08-16
 * (`.agent/routing.md`), lectures comprises ; ce que cette route exige **en plus** est un siège —
 * sauf dans une partie qui n'en a aucun d'humain, la partie de mesure que `POST /api/sessions`
 * autorise à créer et que personne ne pourrait dérouler autrement. C'est là que passe désormais la
 * frontière entre lire et écrire : plus dans l'authentification, mais dans le siège.
 */
#[Route('/api/sessions/{id}', requirements: ['id' => '\d+'])]
final class GameSessionAdvanceController extends AbstractController
{
    public function __construct(
        private readonly GameSessionPlayService $play,
        private readonly GameSnapshotRepository $snapshots,
    ) {
    }

    #[Route('/advance', name: 'api_session_advance', methods: ['POST'])]
    public function advance(GameSession $session, Request $request): JsonResponse
    {
        $user = $this->getUser();
        if ($user === null) {
            return $this->refuse('UNAUTHENTICATED', 'Advancing a game requires an account.', Response::HTTP_UNAUTHORIZED);
        }

        $seat = $this->seatOf($session, $user);
        if ($seat === null && $this->hasHumanSeat($session)) {
            return $this->refuse('NOT_A_PLAYER', 'You hold no seat in this game.', Response::HTTP_FORBIDDEN);
        }

        $seq = $this->sequence($request);
        if ($seq === null) {
            return $this->refuse('INVALID_PAYLOAD', 'Expected a JSON object with "seq".', Response::HTTP_BAD_REQUEST);
        }

        $conflict = $this->staleSequence($session, $seq);
        if ($conflict !== null) {
            return $conflict;
        }

        try {
            $step = $this->play->advance($session);
        } catch (SessionActionRefusedException $e) {
            // Un pas que le moteur ne peut pas faire — un siège CPU sans comportement, par exemple.
            // C'est un refus de règle et pas une panne : il porte son numéro **et son nom**, comme
            // partout ailleurs. `code` est le vocabulaire fermé du plugin (`RefusalCode`) et non un
            // `CANNOT_ADVANCE` générique : un `422` ne peut venir que du moteur sur cette route, et
            // dire seulement « ça n'a pas avancé » obligerait l'écran à lire la phrase pour savoir
            // s'il doit attendre quelqu'un ou signaler un siège mal monté.
            return $this->json([
                'success' => false,
                'error' => ['code' => $e->refusalCode, 'message' => $e->getMessage(), 'rule' => $e->rule],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (UnsupportedGameSessionException $e) {
            return $this->refuse('UNSUPPORTED_GAME', $e->getMessage(), Response::HTTP_NOT_IMPLEMENTED);
        }

        // Pas de pas ne veut pas dire pas d'état : la partie attend quelqu'un, et l'écran a
        // toujours besoin de la projection du dernier état pour savoir quoi lui montrer.
        $snapshot = $step !== null ? $step->snapshot : $this->snapshots->findLatest($session);
        if ($snapshot === null) {
            return $this->refuse('NO_STATE', 'This session has no state.', Response::HTTP_CONFLICT);
        }

        return $this->json([
            'success' => true,
            'data' => [
                'step' => $step === null ? null : $this->describe($step),
                // La projection du **nouvel** état, dans la même réponse : l'écran doit pouvoir
                // rendre ce qu'il vient d'apprendre sans un aller simple de plus, et c'est elle qui
                // dit s'il faut redemander.
                'projection' => $this->play->project($session, $snapshot, $seat?->getPosition()),
            ],
            'meta' => ['seat' => $seat?->getPosition(), 'lifecycle' => $session->getStatus()->value],
        ]);
    }

    /**
     * Un pas, tel que l'écran le lit.
     *
     * `kind` est du vocabulaire fermé du plugin et un `kind` inconnu doit être une erreur bruyante
     * côté client, jamais un repli silencieux — même contrat qu'`awaiting.kind`. `decidedBy` à
     * `null` est ce qui distingue une tâche imposée par les règles d'une décision : personne n'a
     * répondu, il n'y avait rien à décider.
     *
     * @return array<string, mixed>
     */
    private function describe(AdvancedStep $step): array
    {
        return [
            'actionId' => $step->actionId,
            'kind' => $step->kind,
            'rule' => $step->rule,
            'seat' => $step->seatIndex,
            'decidedBy' => $step->decidedBy,
            'detail' => $step->detail,
            // Le signal d'arrêt de la boucle : le tour a changé de main (317.3), et laisser tourner
            // rejouerait le tour suivant sans que personne ne l'ait demandé.
            'endsTurn' => $step->endsTurn,
            'sequence' => $step->snapshot->getSequence(),
        ];
    }

    /**
     * `409` quand le client demande un pas depuis un état qui n'est plus le dernier.
     *
     * Même garde qu'à l'action, et pour la même raison : deux boucles ouvertes sur deux onglets
     * dérouleraient la partie deux fois plus vite, chacune croyant animer ce qu'elle a demandé.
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

    private function sequence(Request $request): ?int
    {
        try {
            $decoded = json_decode($request->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        return is_array($decoded) && is_int($decoded['seq'] ?? null) ? $decoded['seq'] : null;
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

    private function hasHumanSeat(GameSession $session): bool
    {
        foreach ($session->getSeats() as $seat) {
            if ($seat->isHuman()) {
                return true;
            }
        }

        return false;
    }

    private function refuse(string $code, string $message, int $status): JsonResponse
    {
        return $this->json([
            'success' => false,
            'error' => ['code' => $code, 'message' => $message],
        ], $status);
    }
}
