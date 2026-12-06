<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Build\Analysis;

use App\Core\Deck\Baseline\CorpusBaselineStore;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckAnalyse;
use App\Core\Deck\Service\DeckAnalyseService;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckAnalyse;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckAnalyseRefused;
use App\Repository\DeckAnalyseRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The analysis of a Cyberpunk deck in its builder — cyberpunk E5/4.3 (ADR 0586), through the Core's services as they
 * are, the Core untouched.
 *
 * - **Reading** (`read()`) computes nothing: the last stored analysis (`DeckAnalyseRepository::findLatestByDeck`),
 *   situated in the tracked baseline by {@see CyberpunkBuildAnalysisView}; `null` when the deck has none.
 * - **Re-running** (`run()`) is `DeckAnalyseService::analyse($deck, replace: true)` — the newest row overwritten, not
 *   a new one appended — then the analysed revision noted. **The row is re-read from the database before it is
 *   served**: the `json` column is encoded without `JSON_PRESERVE_ZERO_FRACTION`, a computed `1.0` comes back `1`, and
 *   a re-run answers exactly what a later read will.
 */
final readonly class CyberpunkBuildAnalysis
{
    public function __construct(
        private DeckAnalyseService $analyses,
        private DeckAnalyseRepository $repository,
        private CorpusBaselineStore $baselines,
        private CyberpunkDeckAnalyse $analyser,
        private CyberpunkBuildAnalysisView $view,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function read(Deck $deck): ?array
    {
        $analysis = $this->repository->findLatestByDeck($deck);

        return $analysis === null ? null : $this->serve($deck, $analysis);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws CyberpunkDeckAnalyseRefused when the population refuses the deck; nothing is written then
     */
    public function run(Deck $deck): array
    {
        $analysis = $this->analyses->analyse($deck, replace: true);
        $analysis->setDeckRevision($deck->getRevision());
        $this->entityManager->flush();
        $this->entityManager->refresh($analysis);

        return $this->serve($deck, $analysis);
    }

    /**
     * @return array<string, mixed>
     */
    private function serve(Deck $deck, DeckAnalyse $analysis): array
    {
        return $this->view->view(
            $deck,
            $analysis,
            $this->baselines->load(CyberpunkGame::SLUG),
            $this->analyser->algorithmVersion(),
        );
    }
}
