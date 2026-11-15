<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Deck\Entity\Deck;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceBuildCatalog;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceDeckMutationRefused;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceImportReview;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckSection;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * What a One Piece deck is built FROM — the builder's catalogue (3.3) and a pasted list (3.6) — one-piece E2/4.2.
 *
 * Split from {@see OnePieceDeckBuildController} by the size limit of `.agent/conventions.md` (ten public methods),
 * along the line the screen draws: that one writes the deck card by card, this one reads the cards a deck can take and
 * the lists it can become.
 *
 * - The catalogue is the page for THIS deck: the colours of its Leader (the card of its `leader` section) are the
 *   implicit filter of 5.1.2.2, `null` when it has none. The criteria are the query string, read by the catalogue.
 * - The review writes nothing and reads only the corpus, so it needs no account.
 * - Applying a list replaces the composition, all or nothing: applied, it answers with the full state; not
 *   applicable, `422 LIST_NOT_APPLICABLE` with the review in `data` — the precedent of the `409` of
 *   `DeckBuildController`, a refusal that carries what to show.
 */
#[Route('/api/onepiece/decks/{id}', requirements: ['id' => '\d+'])]
final class OnePieceDeckListController extends AbstractController
{
    public function __construct(
        private readonly OnePieceDeckResponses $responses,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/catalog', name: 'api_onepiece_deck_catalog', methods: ['GET'])]
    public function catalog(int $id, Request $request, OnePieceBuildCatalog $catalog): JsonResponse
    {
        $deck = $this->responses->deck($id);
        $game = $deck?->getGame();
        if ($deck === null || $game === null) {
            return $this->responses->unknownDeck();
        }
        $page = $catalog->page($game, $catalog->criteria($request->query->all()), self::leaderColours($deck));

        return $this->responses->success($page->toArray(), ['revision' => $deck->getRevision()]);
    }

    /** `POST /api/onepiece/decks/42/import/review` with `{text}` — the review, nothing written. */
    #[Route('/import/review', name: 'api_onepiece_deck_import_review', methods: ['POST'])]
    public function review(int $id, Request $request, OnePieceImportReview $review): JsonResponse
    {
        $deck = $this->responses->deck($id);
        $game = $deck?->getGame();
        if ($deck === null || $game === null) {
            return $this->responses->unknownDeck();
        }
        $text = $this->text($request);
        if ($text === null) {
            return $this->responses->malformed('Send {"text": "<the list>"}.');
        }

        $result = $review->review($game, $text);

        return $this->responses->success($result->toArray(), ['revision' => $deck->getRevision()]);
    }

    /** `POST /api/onepiece/decks/42/import` with `{text}` — applies the list when its review allows it. */
    #[Route('/import', name: 'api_onepiece_deck_import', methods: ['POST'])]
    public function import(int $id, Request $request, OnePieceImportReview $review): JsonResponse
    {
        $deck = $this->responses->deck($id);
        if ($deck === null) {
            return $this->responses->unknownDeck();
        }
        $user = $this->responses->user($this->getUser());
        if ($user === null) {
            return $this->responses->notAuthenticated();
        }
        $text = $this->text($request);
        if ($text === null) {
            return $this->responses->malformed('Send {"text": "<the list>"}.');
        }
        try {
            $result = $review->apply($deck, $user, $text);
        } catch (OnePieceDeckMutationRefused $refusal) {
            return $this->responses->refused($refusal);
        }
        if (!$result->isApplicable()) {
            return $this->responses->failure(
                'LIST_NOT_APPLICABLE',
                'The list does not apply: its review names what blocks it. Nothing was written.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                [],
                $result->toArray(),
            );
        }
        $this->entityManager->flush();

        return $this->responses->state($deck, $request);
    }

    private function text(Request $request): ?string
    {
        $text = $this->responses->body($request)['text'] ?? null;

        return is_string($text) ? $text : null;
    }

    /**
     * The colours of the card in the deck's `leader` section — the first by row id, as the mutator writes one.
     *
     * @return list<OnePieceColor>|null
     */
    private static function leaderColours(Deck $deck): ?array
    {
        $leaders = [];
        foreach ($deck->getDeckCards() as $line) {
            $card = $line->getCard();
            if ($line->getSection() === OnePieceDeckSection::Leader->value && $card instanceof CardOnePiece) {
                $leaders[(int) $line->getId()] = $card;
            }
        }
        ksort($leaders);

        return $leaders === [] ? null : reset($leaders)->getColors();
    }
}
