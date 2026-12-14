<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\Service\GameSessionJournalService;
use App\Core\Session\ViewerSeat;
use App\Repository\SessionDecisionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Le journal d'une partie — **ce que le tiroir de la vue de jeu affiche**, et le seul endroit où
 * l'on puisse voir après coup ce qui a décidé.
 *
 * Il répond à une question que ni l'état ni les sièges ne savent poser : `game_session_seats`
 * dit ce qu'on a *demandé* à un siège CPU (`deck_plan`), le snapshot dit *qu'*un siège a accompli
 * sa 117, et aucun des deux ne dit **ce qui a répondu**. Tant qu'aucun deck ne déclare de
 * playbook, `deck_plan` se replie sur une politique nommée : `decidedBy` est ce qui rend ce repli
 * visible plutôt que supposé.
 *
 * <a id="authentification"></a>
 * **Elle demande un compte depuis le 2026-08-16**, comme toute le bloc « session » (décision
 * Raulnet). Elle était publique « comme la liste des parties », et c'est cet appui qui a cédé : la
 * liste s'est fermée. Ce journal est le tiroir d'un écran de jeu, il s'ouvre depuis lui et n'a
 * jamais eu d'autre lecteur — il suit la porte de l'écran qui le montre.
 *
 * <a id="par-siege"></a>
 * **Un jeu peut servir son journal par siège** : les lignes décrites ici passent alors par le fournisseur de
 * `GameSessionJournalInterface` du jeu, avec le siège de l'utilisateur ({@see ViewerSeat}), et ce qu'il rend est
 * recopié sans être lu
 * ([ADR 0819](../../docs/adr/0819-le-journal-d-une-partie-traverse-le-plugin-par-un-contrat-optionnel-du-core.md)).
 * Un jeu sans fournisseur sert son journal tel que ce contrôleur le décrit, entier, à tout compte connecté ; un compte
 * qui n'est aucun siège reçoit `null` pour siège, et le fournisseur lui sert le journal entier. Le `401` reste une
 * porte ; le masque, quand il existe, est celui du plugin.
 *
 * **Le `401` est écrit à la main et non délégué à `IsGranted`** : le point d'entrée du pare-feu
 * `form_login` répondrait par une redirection que `fetch()` suivrait (`.agent/routing.md`).
 *
 * **Ce contrôleur ne nomme aucun jeu et n'interprète rien.** `kind`, `rule`, `actionId` et
 * `decidedBy` sont des identifiants du plugin qu'il recopie, comme les lignes qu'un fournisseur lui
 * rend — un `117` traduit ici en « Mulligan » remettrait la règle du jeu dans `src/Api/`.
 */
#[Route('/api/sessions/{id}', requirements: ['id' => '\d+'])]
final class GameSessionJournalController extends AbstractController
{
    public function __construct(
        private readonly SessionDecisionRepository $decisions,
        private readonly GameSessionJournalService $journals,
    ) {
    }

    #[Route('/journal', name: 'api_session_journal', methods: ['GET'])]
    public function journal(GameSession $session): JsonResponse
    {
        if ($this->getUser() === null) {
            // Voir « [authentification](#authentification) » : un `401` en JSON, jamais la
            // redirection qu'un `IsGranted` déclencherait.
            return $this->json([
                'success' => false,
                'error' => ['code' => 'UNAUTHENTICATED', 'message' => 'Reading a game journal requires an account.'],
            ], Response::HTTP_UNAUTHORIZED);
        }

        $rows = $this->decisions->journalOf($session);
        $data = array_map($this->describe(...), $rows);
        $game = $session->getGame();
        if (null !== $game && $this->journals->supports($game)) {
            // Voir « [par siège](#par-siege) » : le fournisseur du jeu sert les lignes à ce siège, recopiées.
            $data = $this->journals->serve($session, $data, ViewerSeat::of($session, $this->getUser()));
        }

        return $this->json([
            'success' => true,
            'data' => $data,
            'meta' => [
                'sessionId' => $session->getId(),
                // Les lignes servies : un fournisseur peut en retirer une qu'un siège ne doit pas lire.
                'count' => count($data),
                'lifecycle' => $session->getStatus()->value,
                // Ce que le journal ne porte PAS, dit plutôt que laissé à deviner : le flux fin
                // des événements de §12.12 (« cette carte passe de la main au fond du deck ») n'a
                // pas de producteur. Une décision est ce qu'un siège a choisi ; l'événement est ce
                // qui en découle, et confondre les deux produirait les deux structures que le
                // contrat d'état interdit.
                'events' => null,
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function describe(SessionDecision $decision): array
    {
        return [
            'sequence' => $decision->getSequence(),
            'seat' => $decision->getSeatIndex(),
            'controller' => $decision->getController()->value,
            'kind' => $decision->getKind(),
            'rule' => $decision->getRule(),
            'actionId' => $decision->getActionId(),
            // `null` pour un humain : l'absence de stratégie n'est pas une stratégie manquante,
            // c'est quelqu'un qui a décidé lui-même.
            'decidedBy' => $decision->getDecidedBy(),
            'alternatives' => $decision->getAlternatives(),
            'detail' => $decision->getDetail(),
            // Appliquée, ou refusée par une règle. Un refus est un fait de la partie : « le joueur
            // a gardé sa main » et « il a tenté ce que la 117.1 interdit » se lisent tous les deux
            // ici, et le second ne laissait aucune trace tant que seul un `422` le portait.
            'outcome' => $decision->getOutcome()->value,
            'refusedReason' => $decision->getRefusedReason(),
            // Le même refus, nommé : la phrase se lit, le code se compte. C'est le vocabulaire
            // fermé du plugin (`RefusalCode`), recopié tel quel — le traduire ici remettrait la
            // règle du jeu dans `src/Api/`.
            'refusedCode' => $decision->getRefusedCode(),
            'at' => $decision->getCreatedAt()->format(\DATE_ATOM),
        ];
    }
}
