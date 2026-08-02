<?php

declare(strict_types=1);

namespace App\Tests\Core\Deck\Service;

use App\Core\Contract\DeckAnalyseInterface;
use App\Core\Deck\Analysis\DeckAnalyseResult;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckAnalyse;
use App\Core\Deck\Exception\UnsupportedDeckAnalyseException;
use App\Core\Deck\Service\DeckAnalyseService;
use App\Core\Game\Entity\Game;
use App\Repository\DeckAnalyseRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * The Core side owns the dispatch and the upsert, nothing else — so these tests check
 * that it picks the analyser of the deck's game, that a second run rewrites the same row
 * instead of creating a new one, and that a game without an analyser fails loudly rather
 * than storing an empty analysis.
 */
final class DeckAnalyseServiceTest extends TestCase
{
    public function test_it_dispatches_to_the_analyser_supporting_the_game(): void
    {
        $deck = $this->deck('riftbound');
        $service = $this->service([
            $this->analyser('magic', 'from-magic'),
            $this->analyser('riftbound', 'from-riftbound'),
        ], $this->entityManagerWriting());

        $analyse = $service->analyse($deck);

        self::assertSame(['source' => 'from-riftbound'], $analyse->getOpeningHandProbabilities());
        self::assertSame($deck, $analyse->getDeck());
        self::assertNotNull($analyse->getComputedAt());
    }

    public function test_it_passes_the_caller_parameters_to_the_analyser(): void
    {
        $deck = $this->deck('riftbound');
        $service = $this->service(
            [$this->analyser('riftbound', 'from-riftbound')],
            $this->entityManagerWriting(),
        );

        $analyse = $service->analyse($deck, ['openingHandSize' => 7]);

        self::assertSame(['openingHandSize' => 7], $analyse->getParameters());
    }

    public function test_it_updates_the_analysis_already_attached_to_the_deck(): void
    {
        $deck = $this->deck('riftbound');
        $existing = (new DeckAnalyse())->setDeck($deck)->setOpeningHandProbabilities(['stale' => true]);
        $deck->setAnalyse($existing);

        $service = $this->service(
            [$this->analyser('riftbound', 'recomputed')],
            $this->entityManagerWriting(),
        );
        $analyse = $service->analyse($deck);

        self::assertSame($existing, $analyse);
        self::assertSame(['source' => 'recomputed'], $analyse->getOpeningHandProbabilities());
    }

    public function test_it_fails_when_no_analyser_supports_the_game(): void
    {
        $deck = $this->deck('cyberpunk');

        // Nothing at all is written when the game is unknown.
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');

        $service = $this->service([$this->analyser('riftbound', 'from-riftbound')], $entityManager);

        $this->expectException(UnsupportedDeckAnalyseException::class);
        $this->expectExceptionMessage('cyberpunk');

        $service->analyse($deck);
    }

    /**
     * @param list<DeckAnalyseInterface> $analysers
     */
    private function service(array $analysers, EntityManagerInterface $entityManager): DeckAnalyseService
    {
        $repository = $this->createMock(DeckAnalyseRepository::class);

        // A deck that was never persisted has no row to look up.
        $repository->expects(self::never())->method('findOneByDeck');

        return new DeckAnalyseService($entityManager, $repository, $analysers);
    }

    /** Expects the single upsert the service is supposed to perform. */
    private function entityManagerWriting(): EntityManagerInterface
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist')->with(self::isInstanceOf(DeckAnalyse::class));
        $entityManager->expects(self::once())->method('flush');

        return $entityManager;
    }

    private function deck(string $gameSlug): Deck
    {
        return (new Deck())->setName('Test deck')->setGame((new Game())->setSlug($gameSlug));
    }

    /** A stub analyser that stamps its own marker so the dispatch can be observed. */
    private function analyser(string $gameSlug, string $marker): DeckAnalyseInterface
    {
        return new class($gameSlug, $marker) implements DeckAnalyseInterface {
            public function __construct(
                private readonly string $gameSlug,
                private readonly string $marker,
            ) {
            }

            public function supports(Game $game): bool
            {
                return $game->getSlug() === $this->gameSlug;
            }

            public function analyse(Deck $deck, array $parameters = []): DeckAnalyseResult
            {
                return new DeckAnalyseResult(
                    openingHandProbabilities: ['source' => $this->marker],
                    cumulativeDrawProbabilityByTurn: [],
                    mulliganGain: [],
                    runeConsistencyByTurn: [],
                    redundancyThresholds: [],
                    comboProbabilities: [],
                    floodRisk: [],
                    screwRisk: [],
                    roleDensity: [],
                    playability: [],
                    openingHandKeep: [],
                    deckExhaustion: [],
                    drawPotential: [],
                    costCurve: [],
                    domainBalance: [],
                    runeEconomy: [],
                    powerBalance: [],
                    boardPressure: [],
                    interactionSpeed: [],
                    combatModifiers: [],
                    legendProfile: [],
                    battlefieldSelection: [],
                    maxUses: [],
                    parameters: $parameters,
                );
            }
        };
    }
}
