<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Kpi;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckAnalyse;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Deck\Service\DeckAnalyseService;
use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDeckAnalyse;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `OnePieceDeckAnalyse` through the Core, on the test database (one-piece E3/3.1): the tagged analyser is the one
 * `DeckAnalyseService` resolves for a One Piece deck, the `deck_analyse` row it writes carries the twenty-four
 * identifiers in `payloads` and the population's snapshot in `cards`; `app:deck:analyse --game=one_piece` reports a
 * deck the population refuses and still analyses the other.
 *
 * Isolation: `make db-test` loads no One Piece game; the test creates its own (an existing one is set aside under
 * another slug), its cards and its decks inside a transaction `tearDown()` rolls back.
 */
final class OnePieceDeckAnalysePersistenceTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private Game $game;
    private CardSet $set;

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $this->entityManager->getConnection()->beginTransaction();
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);
        $existing = $games->findOneBy(['slug' => OnePieceGame::SLUG]);
        if ($existing !== null) {
            $existing->setSlug('one_piece_set_aside_by_test');
            $this->entityManager->flush();
        }
        $this->game = (new Game())->setName(OnePieceGame::NAME)->setSlug(OnePieceGame::SLUG);
        $this->set = (new CardSet())->setOriginId('622116')->setName('OP-16 (test)')->setGame($this->game);
        $this->entityManager->persist($this->game);
        $this->entityManager->persist($this->set);
    }

    protected function tearDown(): void
    {
        $connection = $this->entityManager->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }

        parent::tearDown();
    }

    public function test_the_core_resolves_the_analyser_and_stores_the_twenty_four_payloads(): void
    {
        $deck = $this->aceDeck('Ace (test)');
        $service = static::getContainer()->get(DeckAnalyseService::class);
        \assert($service instanceof DeckAnalyseService);

        self::assertTrue($service->supports($deck));
        self::assertSame(OnePieceDeckAnalyse::ALGORITHM_VERSION, $service->algorithmVersionFor($deck));
        $analyseId = $service->analyse($deck)->getId();
        $this->entityManager->clear();
        $stored = $this->entityManager->find(DeckAnalyse::class, $analyseId);

        self::assertNotNull($stored);
        self::assertSame([
            'blocker_density', 'composition', 'cost_curve', 'counter_density', 'dead_hand', 'deck_exhaustion',
            'don_by_turn', 'effect_chains', 'effect_defense', 'effect_don_acceleration', 'effect_draw_search',
            'effect_removal', 'effect_search_targets', 'effect_trash_life', 'effect_triggers', 'engine_coverage',
            'leader_conditions', 'legality', 'life_triggers', 'mulligan_gain', 'opening_hand', 'playability',
            'redundancy', 'seen_by_turn',
        ], array_keys($stored->getPayloads()));
        self::assertSame(['onThePlay' => true], $stored->getParameters());
        self::assertSame('1.3', $stored->getAlgorithmVersion());
        self::assertSame(1, $stored->getCards()['leader']['OP16-001'] ?? null);
        self::assertSame(50, array_sum($stored->getCards()['main'] ?? []));
        self::assertSame([], $stored->getRuneEconomy());
    }

    public function test_the_command_reports_a_refused_deck_and_analyses_the_other(): void
    {
        $this->aceDeck('Ace (test)');
        $refused = (new Deck())->setName('Sans Leader (test)')->setGame($this->game);
        $this->entityManager->persist($refused);
        $this->entityManager->flush();

        $kernel = self::$kernel;
        self::assertNotNull($kernel);
        $tester = new CommandTester((new Application($kernel))->find('app:deck:analyse'));
        $tester->execute(['--game' => OnePieceGame::SLUG]);
        $display = $tester->getDisplay();

        self::assertSame(Command::FAILURE, $tester->getStatusCode(), $display);
        self::assertMatchesRegularExpression('/Ace \(test\)\s+1\s+1\.3\s+51/', $display);
        self::assertStringContainsString('Sans Leader (test)', $display);
    }

    private function aceDeck(string $name): Deck
    {
        $deck = (new Deck())->setName($name)->setGame($this->game);
        $leader = $this->card('OP16-001', OnePieceCardCategory::Leader)->setLife(5)->setPower(5000);
        $deck->addDeckCard((new DeckCard())->setCard($leader)->setQuantity(1)->setSection('leader'));
        foreach (OnePieceDemonstrationDeck::ACE_DECK as $number => [$copies, $category, $cost, $counter, $types]) {
            $card = $this->card($number, $category)->setCost($cost)->setCounter($counter)->setTypes($types);
            $deck->addDeckCard((new DeckCard())->setCard($card)->setQuantity($copies)->setSection('main'));
        }
        $this->entityManager->persist($deck);
        foreach ($deck->getDeckCards() as $line) {
            $this->entityManager->persist($line);
        }
        $this->entityManager->flush();

        return $deck;
    }

    private function card(string $number, OnePieceCardCategory $category): CardOnePiece
    {
        $card = (new CardOnePiece())->setCardNumber($number)->setCategory($category)->setColors([OnePieceColor::Red]);
        $card->setName($number)->setOriginId($number)->setGame($this->game)->setCardSet($this->set);
        $this->entityManager->persist($card);

        return $card;
    }
}
