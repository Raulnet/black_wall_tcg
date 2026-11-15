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
 * The Core side owns the dispatch and the versioning, nothing else — so these tests check
 * that it picks the analyser of the deck's game, that a second run **appends** a version
 * rather than overwriting one (and that `--replace` does the opposite), that the algorithm
 * version and the composition snapshot are carried through, and that a game without an
 * analyser fails loudly rather than storing an empty analysis.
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
        self::assertSame(1, $analyse->getVersion(), 'A deck with no history starts at 1.');
    }

    /**
     * The algorithm version is read off the analyser, not off the result: it describes the
     * code that ran, not one of its outputs, and a plugin that had to pass it on every call
     * could forget to.
     */
    public function test_it_stamps_the_analyser_algorithm_version_and_card_snapshot(): void
    {
        $deck = $this->deck('riftbound');
        $service = $this->service(
            [$this->analyser('riftbound', 'from-riftbound')],
            $this->entityManagerWriting(),
        );

        $analyse = $service->analyse($deck);

        self::assertSame('9.9-from-riftbound', $analyse->getAlgorithmVersion());
        self::assertSame(['main' => ['card-1' => 3]], $analyse->getCards());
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

    /**
     * Un résultat de la forme de Riftbound — ses champs nommés, rien dans `payloads` — s'écrit comme avant : la
     * colonne `payloads` reste vide et les champs nommés sont ceux du résultat (ADR 0205).
     */
    public function test_a_result_with_named_fields_only_leaves_payloads_empty(): void
    {
        $deck = $this->deck('riftbound');
        $service = $this->service(
            [$this->analyser('riftbound', 'from-riftbound')],
            $this->entityManagerWriting(),
        );

        $analyse = $service->analyse($deck);

        self::assertSame([], $analyse->getPayloads());
        self::assertSame(['source' => 'from-riftbound'], $analyse->getOpeningHandProbabilities());
    }

    /**
     * The default is a log, not an upsert: an existing analysis is left exactly as it was and
     * a new row is written beside it. This is the behaviour that makes a game 1 and a
     * post-sideboard analysis of the same deck coexist.
     */
    public function test_it_appends_a_version_instead_of_overwriting_the_previous_one(): void
    {
        $deck = $this->deck('riftbound');
        $existing = (new DeckAnalyse())->setVersion(3)->setOpeningHandProbabilities(['stale' => true]);
        $deck->addAnalyse($existing);

        $service = $this->service(
            [$this->analyser('riftbound', 'recomputed')],
            $this->entityManagerWriting(),
            nextVersion: 4,
        );
        $analyse = $service->analyse($deck);

        self::assertNotSame($existing, $analyse);
        self::assertSame(4, $analyse->getVersion());
        self::assertSame(['source' => 'recomputed'], $analyse->getOpeningHandProbabilities());
        self::assertSame(['stale' => true], $existing->getOpeningHandProbabilities(), 'v3 is untouched.');
        self::assertCount(2, $deck->getAnalyses());
    }

    /**
     * `--replace` is the explicit opposite: the newest version is rewritten in place, its
     * number kept, and no row is added.
     */
    public function test_it_rewrites_the_newest_version_when_asked_to_replace(): void
    {
        $deck = $this->deck('riftbound');
        $existing = (new DeckAnalyse())->setVersion(3)->setOpeningHandProbabilities(['stale' => true]);
        $deck->addAnalyse($existing);

        $service = $this->service(
            [$this->analyser('riftbound', 'recomputed')],
            $this->entityManagerWriting(),
        );
        $analyse = $service->analyse($deck, null, replace: true);

        self::assertSame($existing, $analyse);
        self::assertSame(3, $analyse->getVersion(), 'Replacing keeps the number it replaces.');
        self::assertSame(['source' => 'recomputed'], $analyse->getOpeningHandProbabilities());
        self::assertCount(1, $deck->getAnalyses());
    }

    /**
     * Replacing a deck that has no history is not an error and not a no-op: there is simply
     * nothing to replace, so the run starts the history at 1.
     */
    public function test_replacing_a_deck_without_history_writes_the_first_version(): void
    {
        $deck = $this->deck('riftbound');
        $service = $this->service(
            [$this->analyser('riftbound', 'first')],
            $this->entityManagerWriting(),
        );

        self::assertSame(1, $service->analyse($deck, null, replace: true)->getVersion());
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
    private function service(
        array $analysers,
        EntityManagerInterface $entityManager,
        int $nextVersion = 1,
    ): DeckAnalyseService {
        $repository = $this->createMock(DeckAnalyseRepository::class);

        // A deck that was never persisted has no row to look up — the in-memory collection
        // answers both the latest-version lookup and the numbering.
        $repository->expects(self::never())->method('findLatestByDeck');
        $repository->method('nextVersionFor')->willReturn($nextVersion);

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
        return new class ($gameSlug, $marker) implements DeckAnalyseInterface {
            public function __construct(
                private readonly string $gameSlug,
                private readonly string $marker,
            ) {
            }

            public function supports(Game $game): bool
            {
                return $game->getSlug() === $this->gameSlug;
            }

            public function algorithmVersion(): string
            {
                return '9.9-' . $this->marker;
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
                    removalDensity: [],
                    tokenPressure: [],
                    legality: [],
                    pointScoring: [],
                    runePotential: [],
                    maxUses: [],
                    cards: ['main' => ['card-1' => 3]],
                    parameters: $parameters,
                );
            }
        };
    }
}
