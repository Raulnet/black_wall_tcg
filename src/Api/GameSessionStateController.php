<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Repository\GameSnapshotRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * L'état d'une partie — **le premier appel que fait la vue de jeu**, et le seul chemin par lequel
 * un plateau atteint l'écran.
 *
 * Il rend un snapshot tel qu'il a été écrit. Il n'en calcule aucun, n'en dérive aucun, et surtout
 * ne l'interprète pas : `state` est un payload que le plugin possède et que le Core recopie. Un
 * contrôleur qui déciderait ici de ce qu'est « la main du joueur 0 » remettrait la règle du jeu
 * dans `src/Api/`, où `.agent/routing.md` interdit qu'elle vive.
 *
 * **`?sequence=N` rend un état antérieur**, ce qui n'est pas une commodité de mise au point : une
 * partie se reprend depuis un état, et « reprendre » commence par pouvoir en lire un. Sans
 * paramètre, c'est le dernier — ce que veut une vue qui s'ouvre.
 *
 * Ce que la réponse ajoute au payload est ce que le Core sait sans le lire : les sièges et qui
 * les contrôle, le rang du snapshot, et combien il y en a. Le dernier chiffre est ce qui permet
 * à un écran de savoir qu'il regarde le passé.
 */
#[Route('/api/sessions/{id}', requirements: ['id' => '\d+'])]
final class GameSessionStateController extends AbstractController
{
    public function __construct(
        private readonly GameSnapshotRepository $snapshots,
    ) {
    }

    #[Route('/state', name: 'api_session_state', methods: ['GET'])]
    public function state(GameSession $session, Request $request): JsonResponse
    {
        $requested = $request->query->get('sequence');
        $snapshot = $requested === null
            ? $this->snapshots->findLatest($session)
            : $this->snapshots->findOneBySequence($session, (int) $requested);

        if ($snapshot === null) {
            // Une session sans snapshot ne devrait pas exister — le montage en écrit un avant de
            // valider. Le dire plutôt que de rendre un plateau vide : un écran vide se lit comme
            // une partie qui n'a rien fait, ce qui est faux.
            return $this->json([
                'success' => false,
                'error' => [
                    'code' => 'NO_SNAPSHOT',
                    'message' => $requested === null
                        ? 'This session has no snapshot at all.'
                        : sprintf('This session has no snapshot %d.', (int) $requested),
                ],
            ], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'success' => true,
            'data' => $this->describe($session, $snapshot),
            'meta' => [
                'latestSequence' => $this->snapshots->nextSequenceFor($session) - 1,
                'snapshotCount' => $session->getSnapshots()->count(),
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function describe(GameSession $session, GameSnapshot $snapshot): array
    {
        return [
            'sessionId' => $session->getId(),
            'status' => $session->getStatus()->value,
            'seed' => $session->getRngSeed(),
            'mode' => $session->getMode(),
            'seats' => array_map(
                static fn ($seat) => [
                    'position' => $seat->getPosition(),
                    'controller' => $seat->getController()->value,
                    'behaviour' => $seat->getBehaviour(),
                    'deck' => $seat->getDeck()?->getName(),
                    'name' => $seat->getDisplayName(),
                ],
                $session->getSeats()->toArray(),
            ),
            'sequence' => $snapshot->getSequence(),
            'turn' => $snapshot->getTurnNumber(),
            'phase' => $snapshot->getPhase(),
            'schemaVersion' => $snapshot->getSchemaVersion(),
            'state' => $snapshot->getState(),
        ];
    }
}
