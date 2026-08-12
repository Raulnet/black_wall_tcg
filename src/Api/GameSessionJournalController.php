<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\SessionDecision;
use App\Repository\SessionDecisionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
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
 * **Lecture publique, comme la liste des parties.** Une partie jouée est un résultat de mesure et
 * ce projet publie ses mesures ; un journal réservé au joueur ferait de `/sessions` une vue
 * partielle sans le dire. Rien de secret n'y passe : une décision porte des identifiants de
 * cartes **déjà jouées**, jamais un ordre de deck ni une main en cours.
 *
 * **Ce contrôleur ne nomme aucun jeu et n'interprète rien.** `kind`, `rule`, `actionId` et
 * `decidedBy` sont des identifiants du plugin qu'il recopie — un `117` traduit ici en « Mulligan »
 * remettrait la règle du jeu dans `src/Api/`.
 */
#[Route('/api/sessions/{id}', requirements: ['id' => '\d+'])]
final class GameSessionJournalController extends AbstractController
{
    public function __construct(
        private readonly SessionDecisionRepository $decisions,
    ) {
    }

    #[Route('/journal', name: 'api_session_journal', methods: ['GET'])]
    public function journal(GameSession $session): JsonResponse
    {
        $rows = $this->decisions->journalOf($session);

        return $this->json([
            'success' => true,
            'data' => array_map($this->describe(...), $rows),
            'meta' => [
                'sessionId' => $session->getId(),
                'count' => count($rows),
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
