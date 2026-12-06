<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build\Analysis;

use App\Core\Deck\Baseline\CorpusBaselineStore;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Service\DeckAnalyseService;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDeckAnalyse;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDeckAnalyseRefused;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDeckPopulation;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationRefused;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use App\Repository\DeckAnalyseRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The analysis of a One Piece deck in its builder — one-piece E2/5.4, read and re-run on the path the generic
 * `DeckAnalysisController` takes for Riftbound, through the Core's services as they are.
 *
 * - **Reading** (`read()`) computes no KPI: it is the last stored analysis (`DeckAnalyseRepository::findLatestByDeck`),
 *   situated in the tracked baseline. It only asks the population whether the deck is refused NOW — the cheap, pure
 *   split the analysis starts with ({@see OnePieceDeckPopulation}), no probability — so a deck the analysis refuses
 *   shows the refusal and its reason, never numbers.
 * - **Re-running** (`run()`) is `DeckAnalyseService::analyse($deck, replace: true)`, then the analysed revision
 *   noted, exactly as `POST /api/decks/{id}/analysis` does: replaced and not appended, so the history of a deck does
 *   not become a log of every re-run.
 */
final readonly class OnePieceBuildAnalysis
{
    public function __construct(
        private DeckAnalyseService $analyses,
        private DeckAnalyseRepository $repository,
        private OnePieceDeckPopulation $population,
        private CorpusBaselineStore $baselines,
        private OnePieceBuildAnalysisView $view,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function read(Deck $deck): array
    {
        $refusal = null;
        try {
            $this->population->of($deck);
        } catch (OnePiecePopulationRefused $refused) {
            $refusal = ['code' => $refused->reason->value, 'message' => $refused->getMessage()];
        }

        return $this->view->view(
            $deck,
            $refusal === null ? $this->repository->findLatestByDeck($deck) : null,
            $this->baselines->load(OnePieceGame::SLUG),
            OnePieceDeckAnalyse::ALGORITHM_VERSION,
            $refusal,
        );
    }

    /**
     * @return array<string, mixed>
     *
     * @throws OnePieceDeckAnalyseRefused when the analysis refuses the deck; nothing is written then
     */
    public function run(Deck $deck): array
    {
        $analysis = $this->analyses->analyse($deck, replace: true);
        $analysis->setDeckRevision($deck->getRevision());
        $this->entityManager->flush();

        return $this->read($deck);
    }
}
