<?php

declare(strict_types=1);

namespace App\Api;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkUnreadableDeck;
use App\Plugin\CyberpunkTCG\Deck\Build\Analysis\CyberpunkAnalysisDrawingContext;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The analysis of a Cyberpunk deck DRAWN, as the builder's drawer inserts it — cyberpunk E6/4.1 (ADR 0633). The
 * assembly is the plugin's ({@see CyberpunkAnalysisDrawingContext}, which the deck sheet reads too); this controller
 * resolves the deck and renders `templates/deck/cyberpunk_tcg/analysis/_drawing.html.twig` with the drawer's settings
 * (prefix `dw-`, layout `tab`).
 *
 * A read without an account, like the `GET` of the analysis: nothing is computed of the analysis, its absence and its
 * staleness are states of the fragment (`data-cp-state`), not refusals. The success is `text/html`; a refusal stays
 * the JSON envelope of the other routes — `404 UNKNOWN_DECK` for a deck of another game or no deck, `422
 * ANALYSIS_REFUSED` with the population's reason, count and rule for a deck it cannot read (its graph, drawn beside
 * the analysis, cannot be built).
 */
#[Route('/api/cyberpunk/decks/{id}/analysis/drawing', requirements: ['id' => '\d+'])]
final class CyberpunkDeckAnalysisDrawingController extends AbstractController
{
    /** The drawer's anchors, distinct from the sheet's when both are on one page. */
    public const string PREFIX = 'dw-';

    public function __construct(
        private readonly CyberpunkDeckResponses $responses,
        private readonly CyberpunkAnalysisDrawingContext $context,
    ) {
    }

    #[Route('', name: 'api_cyberpunk_deck_analysis_drawing', methods: ['GET'])]
    public function show(int $id): Response
    {
        $deck = $this->responses->deck($id);
        if ($deck === null) {
            return $this->responses->unknownDeck();
        }
        try {
            $context = $this->context->context($deck, self::PREFIX, CyberpunkAnalysisDrawingContext::TAB);
        } catch (CyberpunkUnreadableDeck $unreadable) {
            return $this->responses->failure(
                'ANALYSIS_REFUSED',
                $unreadable->getMessage(),
                Response::HTTP_UNPROCESSABLE_ENTITY,
                ['reason' => $unreadable->reason->value, 'count' => $unreadable->count, 'rule' => '7.3'],
            );
        }

        return new Response(
            $this->renderView('deck/cyberpunk_tcg/analysis/_drawing.html.twig', $context),
            Response::HTTP_OK,
            ['Content-Type' => 'text/html; charset=UTF-8'],
        );
    }
}
