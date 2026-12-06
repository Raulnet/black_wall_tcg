<?php

declare(strict_types=1);

namespace App\Api;

use App\Plugin\OnePieceCardGame\Deck\Build\Analysis\OnePieceBuildAnalysis;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDeckAnalyseRefused;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The analysis of a One Piece deck, as its builder shows it — one-piece E2/5.4 (ADR 0565, ADR 0564).
 *
 * The generic `/api/decks/{id}/analysis` answers `UNSUPPORTED_GAME` for this game (it serialises Riftbound's named
 * columns, one-piece E3/4.1) and is not touched: the builder of a game has its own controller, and this one takes the
 * generic one's path through the Core's services — `GET` reads the last stored analysis WITHOUT computing anything,
 * `POST` with `{revision}` re-runs it, `409 STALE_REVISION` when the client speaks of a state that no longer exists.
 *
 * Reading needs no account, as the deck pages; a re-run writes a row, so it needs one (`401` JSON written by hand).
 * A deck the analysis refuses answers `422 ANALYSIS_REFUSED`, its reason in `error.message` and the refused view in
 * `data`; nothing is stored then.
 */
#[Route('/api/onepiece/decks/{id}/analysis', requirements: ['id' => '\d+'])]
final class OnePieceDeckAnalysisController extends AbstractController
{
    public function __construct(
        private readonly OnePieceDeckResponses $responses,
        private readonly OnePieceBuildAnalysis $analysis,
    ) {
    }

    #[Route('', name: 'api_onepiece_deck_analysis_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $deck = $this->responses->deck($id);
        if ($deck === null) {
            return $this->responses->unknownDeck();
        }

        return $this->responses->success($this->analysis->read($deck), ['revision' => $deck->getRevision()]);
    }

    #[Route('', name: 'api_onepiece_deck_analysis_run', methods: ['POST'])]
    public function run(int $id, Request $request): JsonResponse
    {
        $deck = $this->responses->deck($id);
        if ($deck === null) {
            return $this->responses->unknownDeck();
        }
        if ($this->responses->user($this->getUser()) === null) {
            return $this->responses->notAuthenticated();
        }
        $expected = $this->responses->body($request)['revision'] ?? null;
        if (\is_int($expected) && $expected !== $deck->getRevision()) {
            return $this->responses->failure(
                'STALE_REVISION',
                sprintf('The deck moved to revision %d.', $deck->getRevision()),
                Response::HTTP_CONFLICT,
            );
        }
        try {
            $view = $this->analysis->run($deck);
        } catch (OnePieceDeckAnalyseRefused $refused) {
            return $this->responses->failure(
                'ANALYSIS_REFUSED',
                $refused->getMessage(),
                Response::HTTP_UNPROCESSABLE_ENTITY,
                data: $this->analysis->read($deck),
            );
        }

        return $this->responses->success($view, ['revision' => $deck->getRevision()]);
    }
}
