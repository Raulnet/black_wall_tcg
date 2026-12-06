<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build\Interaction;

use App\Core\Deck\Entity\Deck;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceDeckInteractions;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledKnowledge;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDeckPopulation;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationRefused;

/**
 * The interaction graph of a One Piece deck, ready to serve — one-piece E8/3.1, the service `GET
 * /api/onepiece/decks/{id}/interactions` will answer with (4.1, ADR 0609).
 *
 * Computed on every call from the deck's CURRENT list and the CardAst artifacts on disk, nothing stored, nothing in
 * the baseline (ADR 0617): the deck's population ({@see OnePieceDeckPopulation}, the split the analysis starts with),
 * what the compiler left for it ({@see OnePieceCompiledKnowledge}), its graph ({@see OnePieceDeckInteractions}), then
 * everything the screen shows resolved by the server ({@see OnePieceInteractionsView}).
 *
 * Without the artifacts the graph is `not_measured` with its reason, never an empty graph; a deck the population
 * refuses (no Leader, two Leaders…) is refused with its reason, {@see OnePiecePopulationRefused}.
 */
final readonly class OnePieceBuildInteractions
{
    private OnePieceDeckInteractions $interactions;

    public function __construct(
        private OnePieceDeckPopulation $population,
        private OnePieceCompiledKnowledge $knowledge,
        private OnePieceInteractionsView $view,
        string $projectDir,
    ) {
        $this->interactions = OnePieceDeckInteractions::fromProjectDir($projectDir);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws OnePiecePopulationRefused when the deck cannot be read: its reason in `reason`, its message
     */
    public function of(Deck $deck): array
    {
        $population = $this->population->of($deck);
        $graph = $this->interactions->of($population, $this->knowledge->of($population));

        return [
            'deck' => ['id' => $deck->getId(), 'name' => $deck->getName(), 'revision' => $deck->getRevision()],
        ] + $this->view->view($graph, OnePieceDeckPrintings::of($deck), (int) $deck->getGame()?->getId());
    }
}
