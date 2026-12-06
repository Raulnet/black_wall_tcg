<?php

declare(strict_types=1);

namespace App\Api;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckAnalyseRefused;
use App\Plugin\CyberpunkTCG\Deck\Build\Analysis\CyberpunkBuildAnalysis;
use App\User\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The analysis of a Cyberpunk deck, as its builder shows it — cyberpunk E5/4.3 (ADR 0586, ADR 0564). The service is
 * the plugin's ({@see CyberpunkBuildAnalysis}); this controller resolves the deck, the account and the revision.
 *
 * - `GET` reads the last stored analysis WITHOUT computing anything — `data: null` when the deck has none — with its
 *   freshness against the deck's revision and the analyser's version;
 * - `POST` with `{revision}` re-runs it and stores it through the Core's `DeckAnalyseService`: `409 STALE_REVISION`
 *   when the deck moved past that revision, `422 ANALYSIS_REFUSED` with the population's reason when the deck cannot
 *   be read (not its 3 Legends, no main deck — an illegal but readable deck IS analysed), nothing stored then.
 *
 * The access rules of the builder's other routes: reading needs no account, a re-run writes a row so it needs one
 * (`401` JSON); a deck of another game or no deck answers `404 UNKNOWN_DECK`. An imported deck is re-run as any
 * other: the analysis writes no line of the deck, so the builder's « imported, duplicate it » refusal does not apply.
 */
#[Route('/api/cyberpunk/decks/{id}/analysis', requirements: ['id' => '\d+'])]
final class CyberpunkDeckAnalysisController extends AbstractController
{
    public function __construct(
        private readonly CyberpunkDeckResponses $responses,
        private readonly CyberpunkBuildAnalysis $analysis,
    ) {
    }

    #[Route('', name: 'api_cyberpunk_deck_analysis_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $deck = $this->responses->deck($id);
        if ($deck === null) {
            return $this->responses->unknownDeck();
        }

        return new JsonResponse([
            'success' => true,
            'data' => $this->analysis->read($deck),
            'meta' => ['revision' => $deck->getRevision()],
        ]);
    }

    #[Route('', name: 'api_cyberpunk_deck_analysis_run', methods: ['POST'])]
    public function run(int $id, Request $request): JsonResponse
    {
        $deck = $this->responses->deck($id);
        if ($deck === null) {
            return $this->responses->unknownDeck();
        }
        if (!$this->getUser() instanceof User) {
            return $this->responses->notAuthenticated();
        }
        $expected = $this->responses->body($request)['revision'] ?? null;
        if (!\is_int($expected)) {
            return $this->responses->malformed('Send {"revision": <the revision of the deck you analyse>}.');
        }
        if ($expected !== $deck->getRevision()) {
            return $this->responses->failure(
                'STALE_REVISION',
                sprintf('The deck moved to revision %d: read its state and replay.', $deck->getRevision()),
                Response::HTTP_CONFLICT,
                ['revision' => $deck->getRevision()],
            );
        }
        try {
            $view = $this->analysis->run($deck);
        } catch (CyberpunkDeckAnalyseRefused $refused) {
            $unreadable = $refused->unreadableDeck();

            return $this->responses->failure(
                'ANALYSIS_REFUSED',
                $refused->getMessage(),
                Response::HTTP_UNPROCESSABLE_ENTITY,
                ['reason' => $unreadable?->reason->value, 'count' => $unreadable?->count, 'rule' => '7.3'],
            );
        }

        return $this->responses->success($view, ['revision' => $deck->getRevision()]);
    }
}
