<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Deck\Entity\Deck;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkBuildCatalog;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkImportMode;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkImportReview;
use App\User\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * What a Cyberpunk deck is built FROM — the builder's catalogue (E4/3.3) and a pasted list (E4/3.6) — cyberpunk
 * E4/4.2. Split from {@see CyberpunkDeckBuildController} along the line the screen draws: that one writes the deck
 * card by card, this one reads the cards a deck can take and the lists it can become.
 *
 * - The catalogue is the page for THIS deck: the RAM Limits of its Legends say which cards the main deck refuses. The
 *   criteria are the query string, read by the catalogue as `/cards` reads them.
 * - The import has the form of `POST /api/decks/{id}/import`: `dryRun` is the default and writes nothing (no account
 *   needed, it reads only the corpus); `dryRun: false` applies the list in the `mode` named — `replace` or `merge`,
 *   never a mode by default — all or nothing, through {@see CyberpunkDeckWrites} (`If-Match`, `Idempotency-Key`).
 *   Not applicable, it answers `422 LIST_NOT_APPLICABLE` with the review in `data`.
 */
#[Route('/api/cyberpunk/decks/{id}', requirements: ['id' => '\d+'])]
final class CyberpunkDeckListController extends AbstractController
{
    public function __construct(
        private readonly CyberpunkDeckResponses $responses,
        private readonly CyberpunkDeckWrites $writes,
    ) {
    }

    #[Route('/catalog', name: 'api_cyberpunk_deck_catalog', methods: ['GET'])]
    public function catalog(int $id, Request $request, CyberpunkBuildCatalog $catalog): JsonResponse
    {
        $deck = $this->responses->deck($id);
        if ($deck === null) {
            return $this->responses->unknownDeck();
        }
        try {
            $page = $catalog->forDeck($deck, $request->query->all());
        } catch (\InvalidArgumentException $invalid) {
            return $this->responses->failure('INVALID_CRITERIA', $invalid->getMessage(), Response::HTTP_BAD_REQUEST);
        }

        return $this->responses->success($page->toArray(), ['revision' => $deck->getRevision()]);
    }

    /** `POST /api/cyberpunk/decks/42/import` with `{text, dryRun?, mode?}`. */
    #[Route('/import', name: 'api_cyberpunk_deck_import', methods: ['POST'])]
    public function import(int $id, Request $request, CyberpunkImportReview $review): JsonResponse
    {
        $body = $this->responses->body($request);
        $text = $body['text'] ?? null;
        $mode = $body['mode'] ?? null;
        $mode = is_string($mode) ? CyberpunkImportMode::tryFrom($mode) : null;
        if (!is_string($text)) {
            return $this->responses->deck($id) === null
                ? $this->responses->unknownDeck()
                : $this->responses->malformed('Send {"text": "<the list>"}.');
        }
        if (($body['dryRun'] ?? true) !== false) {
            return $this->review($id, $text, $mode, $review);
        }

        return $this->writes->run($id, $request, $this->getUser(), function (Deck $deck, User $user) use (
            $text,
            $mode,
            $review,
        ): ?JsonResponse {
            if ($mode === null) {
                return $this->responses->failure(
                    'UNKNOWN_MODE',
                    'Applying a list names its mode: "replace" or "merge".',
                    Response::HTTP_BAD_REQUEST,
                );
            }
            $result = $review->apply($deck, $user, $text, $mode);

            return $result->isApplicable() ? null : $this->responses->failure(
                'LIST_NOT_APPLICABLE',
                'The list does not apply: its review names what blocks it. Nothing was written.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                [],
                ['review' => $result->toArray(), 'mode' => $mode->value, 'applied' => false],
            );
        });
    }

    private function review(
        int $id,
        string $text,
        ?CyberpunkImportMode $mode,
        CyberpunkImportReview $review,
    ): JsonResponse {
        $deck = $this->responses->deck($id);
        $game = $deck?->getGame();
        if ($deck === null || $game === null) {
            return $this->responses->unknownDeck();
        }

        return $this->responses->success(
            ['review' => $review->review($game, $text)->toArray(), 'mode' => $mode?->value, 'applied' => false],
            ['revision' => $deck->getRevision()],
        );
    }
}
