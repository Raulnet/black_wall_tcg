<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Math\Hypergeometric;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\SeatRequest;
use App\Core\Session\Service\GameSessionPlayService;
use App\Plugin\Riftbound\Game\Decision\Belief\BeliefService;
use App\Plugin\Riftbound\Game\Decision\Belief\DrawProbabilityCalculator;
use App\Plugin\Riftbound\Game\Decision\Belief\OwnOutOfDeck;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFactsReader;
use App\Plugin\Riftbound\Game\Decision\Belief\SeenCardsCounter;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckImporter;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\GameSetup\PlayGameContextFactory;
use App\Plugin\Riftbound\Service\GameSetup\PublicHistoryFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundStartGameSession;
use App\Plugin\Riftbound\Service\GameSetup\SeatOfflineReadings;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Une partie CPU contre CPU **persistée** — `Lux Proving Grounds` contre `Garen Proving Grounds`, graine 38,
 * `deck_plan` des deux côtés, montée par `RiftboundStartGameSession` et avancée par `GameSessionPlayService` comme
 * `PlaysEverythingTest` —, pour les tests de la fabrique du contexte (3.1, 3.9) et de son appelant (3.2) : depuis la
 * 3.9 la fabrique lit l'historique public du siège en base (`PublicHistoryFactory`, 3.7), donc un snapshot de
 * fixture non persisté ne lui suffit plus. Tout est écrit dans une transaction que `tearDown()` annule.
 *
 * Le trait suppose un `KernelTestCase`.
 */
trait PlayedSessionFixture
{
    protected function setUp(): void
    {
        self::bootKernel();
        $this->fixtureEntityManager()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $entityManager = $this->fixtureEntityManager();
        if ($entityManager->getConnection()->isTransactionActive()) {
            $entityManager->rollback();
        }
        $entityManager->clear();

        parent::tearDown();
    }

    /** La partie, avancée de `$steps` pas au plus (moins si elle se conclut avant). */
    /**
     * @param array{0: string, 1: string} $slugs les deux listes de `Resources/Decks/`, Lux / Garen par défaut ; un
     *                                           autre couple pour un deck qui a un Playbook et un index (3.2)
     */
    private function playedSession(
        int $steps,
        array $slugs = ['lux_proving_grounds', 'garen_proving_grounds'],
    ): GameSession {
        $start = static::getContainer()->get(RiftboundStartGameSession::class);
        \assert($start instanceof RiftboundStartGameSession);
        $play = static::getContainer()->get(GameSessionPlayService::class);
        \assert($play instanceof GameSessionPlayService);

        $game = $this->riftboundGame();
        [$zero, $one] = $this->importedDecks($game, $slugs);
        $seats = [
            0 => new SeatRequest(0, SeatController::Cpu, $zero, 'deck_plan'),
            1 => new SeatRequest(1, SeatController::Cpu, $one, 'deck_plan'),
        ];
        $session = $start->start($game, $seats, 38, sprintf('m-context-3-9:%s', uniqid()))->session;
        for ($i = 0; $i < $steps && $play->advance($session) !== null; ++$i) {
        }

        return $session;
    }

    private function snapshotAt(GameSession $session, int $sequence): GameSnapshot
    {
        foreach ($session->getSnapshots() as $snapshot) {
            if ($snapshot->getSequence() === $sequence) {
                return $snapshot;
            }
        }

        self::fail(sprintf('No snapshot %d in the played session.', $sequence));
    }

    /**
     * La fabrique, montée sur la `PublicHistoryFactory` et les `SeatOfflineReadings` du conteneur (3.2) et un
     * `BeliefService` construit ici.
     */
    private function contextFactory(): PlayGameContextFactory
    {
        $histories = static::getContainer()->get(PublicHistoryFactory::class);
        \assert($histories instanceof PublicHistoryFactory);
        $offline = static::getContainer()->get(SeatOfflineReadings::class);
        \assert($offline instanceof SeatOfflineReadings);

        return new PlayGameContextFactory(
            new RiftboundDeckCompositionBuilder(),
            $histories,
            $this->beliefService(),
            $offline,
        );
    }

    private function beliefService(): BeliefService
    {
        $counter = new SeenCardsCounter();

        return new BeliefService(
            $counter,
            new DrawProbabilityCalculator(new Hypergeometric()),
            new PublicFactsReader(),
            new OwnOutOfDeck($counter),
        );
    }

    private function riftboundGame(): Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        return $games->findOneBy(['slug' => 'riftbound'])
            ?? self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
    }

    /**
     * @param array{0: string, 1: string} $slugs
     *
     * @return array{0: Deck, 1: Deck}
     */
    private function importedDecks(
        Game $game,
        array $slugs = ['lux_proving_grounds', 'garen_proving_grounds'],
    ): array {
        $projectDir = static::getContainer()->getParameter('kernel.project_dir');
        \assert(\is_string($projectDir));
        $root = $projectDir . '/src/Plugin/Riftbound/Resources/Decks/';
        $importer = static::getContainer()->get(RiftboundDeckImporter::class);
        \assert($importer instanceof RiftboundDeckImporter);
        $report = $importer->import([$root . $slugs[0] . '.txt', $root . $slugs[1] . '.txt'], $game);
        self::assertSame([], $report->failures);
        $this->fixtureEntityManager()->flush();

        $decks = [];
        foreach ($slugs as $slug) {
            $deck = $this->fixtureEntityManager()->getRepository(Deck::class)->findOneBy([
                'game' => $game,
                'name' => (new RiftboundDeckListParser())->deckNameFromPath($slug . '.txt'),
            ]);
            self::assertInstanceOf(Deck::class, $deck, $slug);
            $decks[] = $deck;
        }

        return [$decks[0], $decks[1]];
    }

    private function fixtureEntityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
