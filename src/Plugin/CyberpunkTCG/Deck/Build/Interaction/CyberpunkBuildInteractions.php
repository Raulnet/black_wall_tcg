<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Build\Interaction;

use App\Core\Deck\Entity\Deck;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulationBuilder;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckSections;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkUnreadableDeck;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkDeckInteractions;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkInteractionGraph;

/**
 * The interaction graph of a Cyberpunk deck in its builder — cyberpunk E5/3.2 (ADR 0595, ADR 0596), served by
 * `GET /api/cyberpunk/decks/{id}/interactions`.
 *
 * It lives next to the builder's analysis (`Deck/Build/Analysis/`) and not under `Deck/Interaction/`: what it adds to
 * the pure graph of 2.10 reads the database (the default printings) and the router (the pages of a card and of a
 * rule), which `Deck/Interaction/` never does.
 *
 * The deck's rows are read as the analysis reads them ({@see CyberpunkDeckSections}), its population built by the
 * same builder — so a deck without its 3 Legends or without a main deck is refused with the same reason
 * ({@see CyberpunkUnreadableDeck}), an illegal but readable deck is drawn (ADR 0585), the sideboard is outside
 * (ADR 0592). Nothing is stored: the graph is recomputed on the deck's current state at every call.
 */
final readonly class CyberpunkBuildInteractions
{
    private CyberpunkDeckInteractions $interactions;

    public function __construct(
        private CyberpunkDeckPopulationBuilder $population,
        private CyberpunkDefaultPrintings $printings,
        private CyberpunkInteractionsView $view,
        string $projectDir,
    ) {
        $this->interactions = CyberpunkDeckInteractions::fromProjectDir($projectDir);
    }

    /**
     * @return array<string, mixed> the deck (id, name, revision), then the graph as {@see CyberpunkInteractionsView}
     *                              serves it
     *
     * @throws CyberpunkUnreadableDeck when the population refuses the deck
     */
    public function of(Deck $deck): array
    {
        return $this->read($deck)['served'];
    }

    /**
     * The graph AND what {@see of()} serves of it, from one population — cyberpunk E6/4.1: the drawing of the analysis
     * reads both, the served table and the graph whose unfed keys « What stands out » names.
     *
     * @return array{graph: CyberpunkInteractionGraph, served: array<string, mixed>}
     *
     * @throws CyberpunkUnreadableDeck when the population refuses the deck
     */
    public function read(Deck $deck): array
    {
        $population = $this->population->of(CyberpunkDeckSections::of($deck));
        $graph = $this->interactions->of($population);

        return [
            'graph' => $graph,
            'served' => [
                'deck' => ['id' => $deck->getId(), 'name' => $deck->getName(), 'revision' => $deck->getRevision()],
            ] + $this->view->view($graph, $population, $this->printings->of($deck), (int) $deck->getGame()?->getId()),
        ];
    }
}
