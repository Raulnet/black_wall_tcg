<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\StandsOut;

use App\Core\Deck\Baseline\CorpusBaselineStore;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckAnalyse;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckAnalyse;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulationBuilder;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationAsts;
use App\Plugin\CyberpunkTCG\Deck\Analysis\StandsOut\CyberpunkStandOutLine;
use App\Plugin\CyberpunkTCG\Deck\Analysis\StandsOut\CyberpunkStandsOut;
use App\Plugin\CyberpunkTCG\Deck\Build\Analysis\CyberpunkBuildAnalysisView;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckLegality;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkDeckInteractions;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionIndex;
use App\Repository\DeckCardRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * « What stands out » on the eight reference lists — cyberpunk E6/2.1: each imported deck of the test database
 * analysed in memory (never stored), situated in the tracked baseline by the builder's view, its graph and its
 * checklist read as the builder reads them, and its lines rendered once. What they say is published in the task's
 * « Livrée »; this test holds what any deck's lines must be: in the closed order, each sort once at most where the
 * list says so, a fact and never a judging word.
 */
final class CyberpunkStandsOutOnTheListsTest extends KernelTestCase
{
    private const array ORDER = ['top' => 0, 'low' => 1, 'gap' => 2, 'ram' => 3, 'fail' => 4, 'open' => 4, 'text' => 5];

    public function testTheEightReferenceListsGiveLinesInTheClosedOrder(): void
    {
        $rendered = $this->rendered();
        self::assertCount(8, $rendered);
        foreach ($rendered as $name => $lines) {
            $ranks = array_map(self::rank(...), $lines);
            $sorted = $ranks;
            sort($sorted);
            self::assertSame($sorted, $ranks, $name);
            foreach (['top', 'low', 'ram', 'text'] as $once) {
                self::assertLessThanOrEqual(1, \count(array_keys(array_map(self::sort(...), $lines), $once)), $name);
            }
            foreach ($lines as $line) {
                self::assertNotSame('', $line->title, $name);
                self::assertDoesNotMatchRegularExpression('/\b(unlikely|likely|weak|strong|good|bad)\b/i', $line->title
                    .' '.$line->subtitle, $name);
            }
        }
    }

    /** @return array<string, list<CyberpunkStandOutLine>> deck name => its lines */
    private function rendered(): array
    {
        $container = static::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $game = $entityManager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        $decks = $game instanceof Game
            ? $entityManager->getRepository(Deck::class)
                ->findBy(['game' => $game, 'imported' => true], ['name' => 'ASC'])
            : [];
        if ([] === $decks) {
            self::markTestSkipped('make db-test : les listes Cyberpunk ne sont pas importées.');
        }
        $rendered = [];
        foreach ($decks as $deck) {
            $rendered[(string) $deck->getName()] = $this->linesOf($deck);
        }

        return $rendered;
    }

    /** @return list<CyberpunkStandOutLine> */
    private function linesOf(Deck $deck): array
    {
        $container = static::getContainer();
        $analyser = $container->get(CyberpunkDeckAnalyse::class);
        $view = $container->get(CyberpunkBuildAnalysisView::class);
        $legality = $container->get(CyberpunkDeckLegality::class);
        $cards = $container->get(DeckCardRepository::class);
        $baselines = $container->get(CorpusBaselineStore::class);
        \assert($analyser instanceof CyberpunkDeckAnalyse && $view instanceof CyberpunkBuildAnalysisView);
        \assert($legality instanceof CyberpunkDeckLegality);
        \assert($cards instanceof DeckCardRepository && $baselines instanceof CorpusBaselineStore);

        $result = $analyser->analyse($deck);
        $analysis = (new DeckAnalyse())->setVersion(1)->setAlgorithmVersion($analyser->algorithmVersion())
            ->setCards($result->cards)->setParameters($result->parameters)->setPayloads($result->payloads);
        $served = $view->view($deck, $analysis, $baselines->load(CyberpunkGame::SLUG), $analyser->algorithmVersion());
        $sections = $cards->findByDeckGroupedBySection($deck);
        $root = $container->getParameter('kernel.project_dir');
        \assert(\is_string($root));
        $builder = new CyberpunkDeckPopulationBuilder(new CyberpunkPopulationAsts($root));
        $interactions = new CyberpunkDeckInteractions(CyberpunkInteractionIndex::fromProjectDir($root));
        /** @var list<array<string, mixed>> $kpis */
        $kpis = $served['kpis'];

        return (new CyberpunkStandsOut())->lines(
            $kpis,
            $interactions->of($builder->of($sections)),
            $legality->checks($deck, $sections),
        );
    }

    /** The sort a line stands for in the closed list: a `note` is the RAM or the text, by its family. */
    private static function sort(CyberpunkStandOutLine $line): string
    {
        if ('note' !== $line->kind->value) {
            return $line->kind->value;
        }

        return 'legends' === $line->family->value ? 'ram' : 'text';
    }

    private static function rank(CyberpunkStandOutLine $line): int
    {
        return self::ORDER[self::sort($line)];
    }
}
