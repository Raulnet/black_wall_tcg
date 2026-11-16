<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Exception\UnsupportedDeckAnalyseException;
use App\Core\Deck\Service\DeckAnalyseService;
use App\Plugin\Riftbound\Query\RiftboundAnalysisSerializer;
use App\Repository\DeckAnalyseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Les KPI d'un deck — `GET` pour lire le dernier calcul, `POST` pour en demander un.
 *
 * **L'analyse n'est pas dans la réponse d'une mutation, et c'est le point du découpage.**
 * La légalité est un comptage O(n) qu'on peut refaire à chaque clic ; les KPI sont
 * hypergéométriques et coûtent, alors on ne les recalcule qu'une fois la rafale de clics
 * terminée (600 ms côté client). Les mettre dans la réponse de `POST /cards` aurait fait
 * payer ce calcul à **chaque** carte ajoutée.
 *
 * Le `GET` existe pour le chargement de la page : il rend le dernier calcul stocké **sans
 * rien recalculer**, ce qui permet d'afficher des chiffres immédiatement, marqués comme
 * périmés s'ils le sont. Un panneau vide en attendant serait un trou là où il y a une
 * réponse imparfaite mais utile.
 */
#[Route('/api/decks/{id}/analysis', requirements: ['id' => '\d+'])]
final class DeckAnalysisController extends AbstractController
{
    public function __construct(
        private readonly DeckAnalyseService $analyses,
        private readonly DeckAnalyseRepository $repository,
        private readonly RiftboundAnalysisSerializer $serializer,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'api_deck_analysis_show', methods: ['GET'])]
    public function show(Deck $deck): JsonResponse
    {
        if ($this->unreadable($deck)) {
            return $this->unsupported($deck);
        }

        $analysis = $this->repository->findLatestByDeck($deck);
        if ($analysis === null) {
            // Jamais analysé n'est pas une erreur : c'est l'état d'un deck qu'on vient de
            // créer, et le client affiche « pas encore calculé » plutôt qu'un échec.
            return $this->json([
                'success' => true,
                'data' => null,
                'meta' => ['revision' => $deck->getRevision()],
            ]);
        }

        return $this->json([
            'success' => true,
            'data' => $this->serializer->analysis(
                $analysis,
                $deck->getRevision(),
                // Null = calculée avant que les révisions n'existent. On la déclare périmée
                // plutôt que fraîche : c'est l'erreur qui coûte le moins cher des deux.
                $analysis->getDeckRevision() ?? -1,
            ),
            'meta' => ['revision' => $deck->getRevision()],
        ]);
    }

    /**
     * `POST` avec `{revision}` — recalcule, à condition que le client parle bien de l'état
     * courant.
     *
     * Une révision périmée répond `409` **avec la révision réelle** : le client relancera.
     * Renvoyer l'analyse d'un état qui n'existe plus sans le dire est précisément ce que la
     * marque de fraîcheur existe pour empêcher.
     */
    #[Route('', name: 'api_deck_analysis_run', methods: ['POST'])]
    public function run(Deck $deck, Request $request): JsonResponse
    {
        if ($this->unreadable($deck)) {
            return $this->unsupported($deck);
        }

        $payload = json_decode($request->getContent(), true);
        $expected = is_array($payload) && isset($payload['revision']) ? (int) $payload['revision'] : null;

        if ($expected !== null && $expected !== $deck->getRevision()) {
            return $this->json([
                'success' => false,
                'error' => [
                    'code' => 'STALE_REVISION',
                    'message' => sprintf('The deck moved to revision %d.', $deck->getRevision()),
                ],
                'meta' => ['revision' => $deck->getRevision()],
            ], Response::HTTP_CONFLICT);
        }

        try {
            // `replace: true` : le builder recalcule après chaque rafale d'édition, et
            // empiler une version par rafale ferait de l'historique un journal de frappe.
            // Les versions gardent leur sens — comparer deux états d'un deck — quand elles
            // sont créées ailleurs, par `app:deck:analyse`.
            $analysis = $this->analyses->analyse($deck, replace: true);
        } catch (UnsupportedDeckAnalyseException $exception) {
            return $this->json([
                'success' => false,
                'error' => ['code' => 'UNSUPPORTED_GAME', 'message' => $exception->getMessage()],
            ], Response::HTTP_NOT_FOUND);
        }

        $analysis->setDeckRevision($deck->getRevision());
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'data' => $this->serializer->analysis($analysis, $deck->getRevision(), $deck->getRevision()),
            'meta' => ['revision' => $deck->getRevision()],
        ]);
    }

    /**
     * Un jeu qui SAIT analyser un deck sans que cette réponse sache dire son analyse : elle lit les colonnes nommées de
     * Riftbound, et l'analyse de One Piece y serait une liste de KPI à `null`, calculée puis stockée pour rien
     * (one-piece E3/4.1). Un jeu sans analyseur garde ses réponses d'avant — `null` au `GET`, l'erreur au `POST`.
     */
    private function unreadable(Deck $deck): bool
    {
        return $this->analyses->supports($deck) && !$this->serializer->supports($deck->getGame());
    }

    /** La réponse d'un jeu sans analyseur, `UNSUPPORTED_GAME` en `404`, pour celui dont l'analyse ne se dit pas ici. */
    private function unsupported(Deck $deck): JsonResponse
    {
        $slug = $deck->getGame()?->getSlug() ?? 'unknown game';

        return $this->json([
            'success' => false,
            'error' => ['code' => 'UNSUPPORTED_GAME', 'message' => sprintf('No analysis response for "%s" yet.', $slug)],
        ], Response::HTTP_NOT_FOUND);
    }
}
