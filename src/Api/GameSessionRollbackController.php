<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Exception\SessionTransitionRefusedException;
use App\Core\Session\Exception\UnsupportedGameSessionException;
use App\Core\Session\Service\GameSessionPlayService;
use App\Core\Session\Service\GameSessionRollback;
use App\Repository\GameSnapshotRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * **Reprendre la partie depuis un état antérieur** — le retour arrière de la vue de jeu.
 *
 * <a id="pourquoi"></a>
 * **C'est un outil de mise au point, et il est écrit comme tel plutôt que caché.** Mettre au point
 * un déclenchement demande de repasser au même endroit avec la même main ; le déterminisme par
 * opération nommée le permet depuis la task-08 et rien ne l'exploitait
 * (`GameSessionRollback` `#determinisme`). Il ne triche pas pour autant : il ne fabrique aucun
 * état, il en **recopie** un que la partie a réellement traversé.
 *
 * <a id="additif"></a>
 * **Il n'efface rien.** Un retour arrière ajoute un état dont le contenu est la copie de l'état
 * visé, et `game_snapshots.rolled_back_from` en est l'étiquette. L'immuabilité d'un snapshot est
 * absolue (`.agent/database.md`), donc les pas « annulés » restent lisibles par `?sequence=N` — et
 * une route qui les supprimerait rendrait le replay faux, pas plus court.
 *
 * **Deux verbes sur une seule route, et ils répondent à deux questions du même geste** :
 *
 * | | | |
 * |---|---|---|
 * | `GET` | où puis-je revenir ? | un compte, comme toute lecture de partie |
 * | `POST` | reviens là | un compte **et** un siège |
 *
 * Le `GET` n'est pas une commodité : `.agent/routing.md` écrit que « reprendre depuis un état
 * commence par pouvoir en lire un », et un écran qui devinerait les rangs de début de tour
 * réimplémenterait en JavaScript une dérivation que la base fait d'un `GROUP BY`.
 *
 * **Ce contrôleur ne nomme aucun jeu et n'en traverse aucun** — sauf pour la projection qu'il rend
 * en retour, comme `POST /advance`. Recopier un état ne demande aucune règle : c'est la propriété
 * que `.agent/database.md` exige d'un snapshot, éprouvée ici pour la première fois
 * (`GameSessionRollback` `#sans-plugin`).
 *
 * <a id="authentification"></a>
 * **Qui a le droit** : la même règle que `POST /advance`, mot pour mot. Un compte, et un siège —
 * sauf dans une partie qui n'en a aucun d'humain, celle de mesure que personne ne pourrait
 * manipuler autrement, et qui est justement celle qu'on met au point.
 *
 * **Le `GET` demande un compte depuis le 2026-08-16** (décision Raulnet : tout le bloc « session »
 * passe derrière l'authentification, lectures comprises), et il garde ce qui le distinguait du
 * `POST` — **aucun siège n'est exigé**. Les deux verbes ne demandent donc plus la même chose, ce
 * qui est exact : lire où l'on peut revenir n'écrit rien. Le `401` est en JSON et écrit à la main,
 * pour la raison qui vaut pour tout ce bloc — un `IsGranted` déclencherait le point d'entrée du
 * pare-feu, donc une redirection HTML que `fetch()` suivrait (`.agent/routing.md`).
 */
#[Route('/api/sessions/{id}', requirements: ['id' => '\d+'])]
final class GameSessionRollbackController extends AbstractController
{
    public function __construct(
        private readonly GameSessionRollback $rollback,
        private readonly GameSessionPlayService $play,
        private readonly GameSnapshotRepository $snapshots,
    ) {
    }

    /**
     * Les points de reprise — un par tour déjà joué, l'état courant exclu.
     *
     * Un compte, comme `/sessions`, `/state` et `/journal` — et **aucun siège**, contrairement au
     * `POST` juste en dessous (voir « [authentification](#authentification) »). Rien de secret n'y
     * passe : des rangs et des numéros de tour, jamais une carte. Ce qui la ferme n'est donc pas ce
     * qu'elle dit mais l'écran qu'elle sert, dont c'est un bouton.
     */
    #[Route('/rollback', name: 'api_session_rollback_targets', methods: ['GET'])]
    public function targets(GameSession $session): JsonResponse
    {
        if ($this->getUser() === null) {
            return $this->refuse(
                'UNAUTHENTICATED',
                'Reading the rewind points requires an account.',
                Response::HTTP_UNAUTHORIZED,
            );
        }

        return $this->json([
            'success' => true,
            'data' => ['targets' => $this->rollback->targets($session)],
            'meta' => ['latestSequence' => $this->snapshots->nextSequenceFor($session) - 1],
        ]);
    }

    #[Route('/rollback', name: 'api_session_rollback', methods: ['POST'])]
    public function perform(GameSession $session, Request $request): JsonResponse
    {
        $user = $this->getUser();
        if ($user === null) {
            return $this->refuse('UNAUTHENTICATED', 'Rewinding a game requires an account.', Response::HTTP_UNAUTHORIZED);
        }

        $seat = $this->seatOf($session, $user);
        if ($seat === null && $session->hasHumanSeat()) {
            return $this->refuse('NOT_A_PLAYER', 'You hold no seat in this game.', Response::HTTP_FORBIDDEN);
        }

        $payload = $this->payload($request);
        if ($payload === null) {
            return $this->refuse('INVALID_PAYLOAD', 'Expected a JSON object with "seq" and "target".', Response::HTTP_BAD_REQUEST);
        }

        $conflict = $this->staleSequence($session, $payload['seq']);
        if ($conflict !== null) {
            return $conflict;
        }

        $target = $this->snapshots->findOneBySequence($session, $payload['target']);
        if ($target === null) {
            // Le même code et la même phrase que `GET /state?sequence=N` : c'est le même refus —
            // l'état demandé n'existe pas — et lui en donner un second nom obligerait à lire deux
            // tables de traduction pour comprendre une seule chose.
            return $this->refuse(
                'NO_SNAPSHOT',
                sprintf('This session has no snapshot %d.', $payload['target']),
                Response::HTTP_NOT_FOUND,
            );
        }

        if ($target->getSequence() >= $payload['seq']) {
            // Revenir à l'état où l'on est n'ajouterait qu'un jumeau du dernier snapshot : une
            // commande qui n'a aucun effet tout en écrivant quelque chose est pire qu'un refus.
            return $this->refuse(
                'ALREADY_AT_TARGET',
                'A rollback goes backwards: this state is the current one, or later.',
                Response::HTTP_CONFLICT,
            );
        }

        try {
            $done = $this->rollback->rollback($session, $target);
        } catch (SessionTransitionRefusedException $e) {
            // Le workflow a refusé de réaligner le statut sur l'état repris. Ce n'est pas un refus
            // de règle du jeu — donc pas de `422` ni de `RefusalCode` — mais un cycle de vie qui ne
            // sait pas décrire cet état, et l'état recopié est déjà écrit : le dire est la seule
            // conduite honnête, le taire laisserait une partie dont le statut ment.
            return $this->refuse('LIFECYCLE_REFUSED', $e->getMessage(), Response::HTTP_CONFLICT);
        }

        try {
            $projection = $this->play->project($session, $done->snapshot, $seat?->getPosition());
        } catch (UnsupportedGameSessionException $e) {
            return $this->refuse('UNSUPPORTED_GAME', $e->getMessage(), Response::HTTP_NOT_IMPLEMENTED);
        }

        return $this->json([
            'success' => true,
            'data' => [
                // Les deux rangs et le nouveau : ce qu'on quitte, ce qu'on reprend, et où la partie
                // se trouve maintenant. `sequence` n'est ni l'un ni l'autre — un retour ajoute.
                'rollback' => [
                    'from' => $done->from,
                    'to' => $done->to,
                    'sequence' => $done->snapshot->getSequence(),
                    'turn' => $done->snapshot->getTurnNumber(),
                ],
                'projection' => $projection,
            ],
            'meta' => ['seat' => $seat?->getPosition(), 'lifecycle' => $done->status->value],
        ]);
    }

    /**
     * `409` quand le client agit depuis un état qui n'est plus le dernier.
     *
     * Même garde qu'à l'action et à l'avance, et elle compte davantage ici : un retour arrière
     * décidé depuis un écran en retard viserait un tour que le joueur n'a plus sous les yeux.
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
     * @return array{seq: int, target: int}|null
     */
    private function payload(Request $request): ?array
    {
        try {
            $decoded = json_decode($request->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        if (!is_array($decoded) || !is_int($decoded['seq'] ?? null) || !is_int($decoded['target'] ?? null)) {
            return null;
        }

        return $decoded['target'] < 0 ? null : ['seq' => $decoded['seq'], 'target' => $decoded['target']];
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
