<?php

declare(strict_types=1);

namespace App\Api;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkUnreadableDeck;
use App\Plugin\CyberpunkTCG\Deck\Build\Interaction\CyberpunkBuildInteractions;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The interaction graph of a Cyberpunk deck, as its builder shows it — cyberpunk E5/4.4 (ADR 0595, ADR 0596). The
 * service is the plugin's ({@see CyberpunkBuildInteractions}); this controller resolves the deck.
 *
 * A read, without an account, like the `GET` of the analysis: nothing is stored, the graph is recomputed on the deck's
 * current state, `meta.revision` is the revision it was read at. A deck of another game or no deck answers
 * `404 UNKNOWN_DECK`; a deck the population cannot read (not its 3 Legends, no main deck) `422 INTERACTIONS_REFUSED`
 * with the population's reason, count and rule — an illegal but readable deck is drawn.
 */
#[Route('/api/cyberpunk/decks/{id}/interactions', requirements: ['id' => '\d+'])]
final class CyberpunkDeckInteractionsController extends AbstractController
{
    public function __construct(
        private readonly CyberpunkDeckResponses $responses,
        private readonly CyberpunkBuildInteractions $interactions,
    ) {
    }

    #[Route('', name: 'api_cyberpunk_deck_interactions_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $deck = $this->responses->deck($id);
        if ($deck === null) {
            return $this->responses->unknownDeck();
        }
        try {
            $graph = $this->interactions->of($deck);
        } catch (CyberpunkUnreadableDeck $unreadable) {
            return $this->responses->failure(
                'INTERACTIONS_REFUSED',
                $unreadable->getMessage(),
                Response::HTTP_UNPROCESSABLE_ENTITY,
                ['reason' => $unreadable->reason->value, 'count' => $unreadable->count, 'rule' => '7.3'],
            );
        }

        return $this->responses->success($graph, ['revision' => $deck->getRevision()]);
    }
}
