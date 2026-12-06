<?php

declare(strict_types=1);

namespace App\Api;

use App\Plugin\OnePieceCardGame\Deck\Build\Interaction\OnePieceBuildInteractions;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationRefused;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The interaction graph of a One Piece deck, as its builder shows it — one-piece E8/4.1 (ADR 0609, ADR 0617). The
 * service is the plugin's ({@see OnePieceBuildInteractions}); this controller resolves the deck and translates a
 * refusal.
 *
 * A read, without an account, like the `GET` of the analysis: nothing is stored, the graph is recomputed on the deck's
 * current list, `meta.revision` is the revision it was read at. Without the compiler's artifacts the answer is a `200`
 * whose `data.status` is `not_measured` with its reason — never an empty graph. A deck of another game or no deck
 * answers `404 UNKNOWN_DECK`; a deck the population cannot read (no Leader, several Leaders, a Leader without Life)
 * `422 INTERACTIONS_REFUSED`, the population's closed code in `error.reason` and its message in `error.message`.
 */
#[Route('/api/onepiece/decks/{id}/interactions', requirements: ['id' => '\d+'])]
final class OnePieceDeckInteractionsController extends AbstractController
{
    public function __construct(
        private readonly OnePieceDeckResponses $responses,
        private readonly OnePieceBuildInteractions $interactions,
    ) {
    }

    #[Route('', name: 'api_onepiece_deck_interactions_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $deck = $this->responses->deck($id);
        if ($deck === null) {
            return $this->responses->unknownDeck();
        }
        try {
            $graph = $this->interactions->of($deck);
        } catch (OnePiecePopulationRefused $refused) {
            return $this->responses->failure(
                'INTERACTIONS_REFUSED',
                $refused->getMessage(),
                Response::HTTP_UNPROCESSABLE_ENTITY,
                ['reason' => $refused->reason->value],
            );
        }

        return $this->responses->success($graph, ['revision' => $deck->getRevision()]);
    }
}
