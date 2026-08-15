<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Service\GameSessionPlayService;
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
        private readonly GameSessionPlayService $play,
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

    /**
     * Le siège de l'utilisateur connecté dans cette partie, ou `null` s'il n'y en a pas.
     *
     * **C'est la seule chose qui décide de ce que la réponse montre**, et elle est lue côté
     * serveur : un champ que le client remplirait serait un champ qu'il pourrait mentir. Un
     * anonyme, un spectateur et une partie CPU contre CPU passent tous par `null`, et voient
     * la même chose — des comptes, jamais une main.
     */
    private function viewerSeat(GameSession $session): ?int
    {
        $user = $this->getUser();
        if ($user === null) {
            return null;
        }

        foreach ($session->getSeats() as $seat) {
            if ($seat->getUser() === $user) {
                return $seat->getPosition();
            }
        }

        return null;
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
            // La provenance de cet état, quand il en recopie un autre — sinon `null`. Un écran qui
            // ne le dirait pas laisserait un retour arrière invisible, et le rang « 28 » se lirait
            // comme un 28e pas joué alors que c'est le 4e, repris (`GameSnapshot` `#rollback`).
            'rolledBackFrom' => $snapshot->getRolledBackFrom(),
            'turn' => $snapshot->getTurnNumber(),
            'phase' => $snapshot->getPhase(),
            'schemaVersion' => $snapshot->getSchemaVersion(),
            'state' => $snapshot->getState(),
            // Ce que l'écran lit réellement : `awaiting` dit quoi demander, `legalActions` ce
            // qu'il a le droit de rejouer. Le plugin le calcule ; ce contrôleur ne fait que
            // transporter. `state` reste à côté, brut, parce que le replay en a besoin — la
            // projection masque, un replay ne doit rien masquer.
            'projection' => $this->projection($session, $snapshot),
        ];
    }

    /**
     * @return array<string, mixed>|null `null` quand aucun plugin ne sait jouer ce jeu, ce qui
     *                                   n'est pas une erreur : deux des trois jeux chargés n'ont
     *                                   qu'un règlement, et leurs parties n'existent pas
     */
    private function projection(GameSession $session, GameSnapshot $snapshot): ?array
    {
        $game = $session->getGame();
        if ($game === null || !$this->play->supports($game)) {
            return null;
        }

        return $this->play->project($session, $snapshot, $this->viewerSeat($session));
    }
}
