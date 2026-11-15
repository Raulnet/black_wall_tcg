<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Command;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Command\OnePieceImportDecksCommand;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckCardResolver;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckImporter;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckListParser;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `onepiece:decks:import` on the test database (one-piece E2/4.1): every `.txt` of a temporary `Resources/Decks/`
 * imported and flushed, a second pass writing nothing, a list refused whole on a parser refusal, an unknown number or
 * a name already taken — the others still imported and the exit code non-zero —, a `merged` line only warned about,
 * `--dry-run` writing nothing and `--file` importing one list.
 *
 * Isolation: `make db-test` loads no One Piece game; the test creates its own (an existing one is set aside under
 * another slug) and its cards inside a transaction `tearDown()` rolls back.
 */
final class OnePieceImportDecksCommandTest extends KernelTestCase
{
    private const CARDS = [
        'OP16-001' => OnePieceCardCategory::Leader,
        'OP16-019' => OnePieceCardCategory::Character,
        'OP16-021' => OnePieceCardCategory::Event,
        'OP16-034' => OnePieceCardCategory::Stage,
    ];

    private EntityManagerInterface $entityManager;
    private string $project;

    /** @var array{insertions: int, updates: int, deletions: int} */
    private array $flushed = ['insertions' => 0, 'updates' => 0, 'deletions' => 0];

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $this->entityManager->getConnection()->beginTransaction();
        $existing = $this->games()->findOneBy(['slug' => OnePieceGame::SLUG]);
        if (null !== $existing) {
            $existing->setSlug('one_piece_set_aside_by_test');
            $this->entityManager->flush();
        }
        $this->entityManager->getEventManager()->addEventListener(Events::onFlush, $this);
        $this->project = sys_get_temp_dir() . '/onepiece-decks-' . bin2hex(random_bytes(6));
        mkdir($this->project . OnePieceImportDecksCommand::DECKS_DIR, 0o775, true);
    }

    protected function tearDown(): void
    {
        $this->entityManager->getEventManager()->removeEventListener(Events::onFlush, $this);
        $connection = $this->entityManager->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }
        array_map('unlink', glob($this->project . OnePieceImportDecksCommand::DECKS_DIR . '/*') ?: []);
        $dir = $this->project . OnePieceImportDecksCommand::DECKS_DIR;
        while ($dir !== $this->project) {
            rmdir($dir);
            $dir = \dirname($dir);
        }
        rmdir($this->project);

        parent::tearDown();
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $unitOfWork = $args->getObjectManager()->getUnitOfWork();
        $this->flushed['insertions'] += \count($unitOfWork->getScheduledEntityInsertions());
        $this->flushed['updates'] += \count($unitOfWork->getScheduledEntityUpdates());
        $this->flushed['deletions'] += \count($unitOfWork->getScheduledEntityDeletions());
    }

    public function test_every_list_is_imported_then_a_second_pass_writes_nothing(): void
    {
        $this->game();
        $this->list('a.txt', "// démonstration\n# Rouge\n1xOP16-001\n4xOP16-019\n4 OP16-021");
        $this->list('b.txt', "# Lieu\n1xOP16-001\n2xOP16-034");

        $first = $this->runCommand([]);

        self::assertSame(Command::SUCCESS, $first->getStatusCode(), $first->getDisplay());
        self::assertMatchesRegularExpression('/a\.txt\s+Rouge\s+created\s+1\s+8\s+3/', $first->getDisplay());
        self::assertMatchesRegularExpression('/b\.txt\s+Lieu\s+created\s+1\s+2\s+2/', $first->getDisplay());
        self::assertSame(['Lieu' => 3, 'Rouge' => 9], $this->decks());

        $this->entityManager->clear();
        $this->flushed = ['insertions' => 0, 'updates' => 0, 'deletions' => 0];
        $second = $this->runCommand([]);

        self::assertSame(Command::SUCCESS, $second->getStatusCode(), $second->getDisplay());
        self::assertSame(2, substr_count($second->getDisplay(), 'unchanged'));
        self::assertSame(['insertions' => 0, 'updates' => 0, 'deletions' => 0], $this->flushed);
    }

    public function test_a_list_the_parser_refuses_is_not_imported_and_the_next_one_is(): void
    {
        $this->game();
        $this->list('a.txt', "# Illisible\n1xOP16-001\n4xOP16-019_p1\n0xOP16-021\nquatre Luffy");
        $this->list('b.txt', "# Lisible\n1xOP16-001");

        $tester = $this->runCommand([]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        $display = $tester->getDisplay();
        self::assertStringContainsString('a.txt refusée', $display);
        self::assertStringContainsString('ligne 3 (printing_id) : 4xOP16-019_p1', $display);
        self::assertStringContainsString('ligne 4 (non_positive_quantity) : 0xOP16-021', $display);
        self::assertStringContainsString('ligne 5 (unreadable) : quatre Luffy', $display);
        self::assertSame(['Lisible' => 1], $this->decks());
    }

    public function test_an_unknown_number_a_missing_name_and_a_taken_name_refuse_their_list(): void
    {
        $this->game();
        $this->list('a.txt', "# Inconnue\n1xOP16-001\n4xOP99-001");
        $this->list('b.txt', "1xOP16-001\n");
        $this->list('c.txt', "# Doublon\n1xOP16-001");
        $this->list('d.txt', "# Doublon\n1xOP16-001\n4xOP16-019");

        $tester = $this->runCommand([]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        $display = $tester->getDisplay();
        self::assertStringContainsString('ligne 3 : OP99-001 ne nomme aucune carte du jeu', $display);
        self::assertStringContainsString('b.txt refusée', $display);
        self::assertStringContainsString('nom déjà déclaré par c.txt', $display);
        self::assertStringContainsString('3 liste(s) refusée(s) sur 4', $display);
        self::assertSame(['Doublon' => 1], $this->decks());
    }

    public function test_a_merged_line_is_a_warning_and_the_list_is_imported(): void
    {
        $this->game();
        $this->list('a.txt', "# Additionnée\n1xOP16-001\n2xOP16-019\n2 OP16-019");

        $tester = $this->runCommand([]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        self::assertStringContainsString('a.txt, ligne 4 : additionnée (2 OP16-019)', $tester->getDisplay());
        self::assertSame(['Additionnée' => 5], $this->decks());
    }

    public function test_dry_run_writes_nothing_and_file_imports_one_list(): void
    {
        $this->game();
        $this->list('a.txt', "# Rouge\n1xOP16-001\n4xOP16-019");
        $this->list('b.txt', "# Lieu\n1xOP16-001\n2xOP16-034");

        $dry = $this->runCommand(['--dry-run' => true]);

        self::assertSame(Command::SUCCESS, $dry->getStatusCode(), $dry->getDisplay());
        self::assertSame(2, substr_count($dry->getDisplay(), 'created'));
        self::assertSame(['insertions' => 0, 'updates' => 0, 'deletions' => 0], $this->flushed);
        self::assertSame([], $this->decks());

        $one = $this->runCommand(['--file' => $this->project . OnePieceImportDecksCommand::DECKS_DIR . '/b.txt']);

        self::assertSame(Command::SUCCESS, $one->getStatusCode(), $one->getDisplay());
        self::assertSame(['Lieu' => 3], $this->decks());
    }

    public function test_without_the_game_the_command_refuses_and_says_what_to_run(): void
    {
        $this->list('a.txt', "# Rouge\n1xOP16-001");

        $tester = $this->runCommand([]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('onepiece:game:create', $tester->getDisplay());
    }

    /**
     * @param array<string, mixed> $options
     */
    private function runCommand(array $options): CommandTester
    {
        /** @var DeckRepository $decks */
        $decks = $this->entityManager->getRepository(Deck::class);
        $importer = new OnePieceDeckImporter(
            $this->entityManager,
            $decks,
            new OnePieceDeckCardResolver($this->entityManager),
        );
        $command = new OnePieceImportDecksCommand(
            $this->games(),
            $this->entityManager,
            new OnePieceDeckListParser(),
            $importer,
            $this->project,
        );
        $tester = new CommandTester($command);
        $tester->execute($options);

        return $tester;
    }

    private function game(): void
    {
        $game = (new Game())->setName(OnePieceGame::NAME)->setSlug(OnePieceGame::SLUG);
        $set = (new CardSet())->setOriginId('622116')->setName('OP-16 (test)')->setGame($game);
        $this->entityManager->persist($game);
        $this->entityManager->persist($set);
        foreach (self::CARDS as $number => $category) {
            $card = (new CardOnePiece())->setCardNumber($number)->setCategory($category);
            $card->setName($number)->setOriginId($number)->setGame($game)->setCardSet($set);
            $this->entityManager->persist($card);
        }
        $this->entityManager->flush();
        $this->flushed = ['insertions' => 0, 'updates' => 0, 'deletions' => 0];
    }

    private function list(string $file, string $text): void
    {
        file_put_contents($this->project . OnePieceImportDecksCommand::DECKS_DIR . '/' . $file, $text);
    }

    /**
     * @return array<string, int> deck name => copies, the imported decks of the One Piece game, read from the database
     */
    private function decks(): array
    {
        /** @var list<array{name: string, copies: int|string|null}> $rows */
        $rows = $this->entityManager->getConnection()->fetchAllAssociative(
            'SELECT d.name, SUM(dc.quantity) AS copies FROM deck d JOIN game g ON g.id = d.game_id'
            . ' LEFT JOIN deck_card dc ON dc.deck_id = d.id WHERE g.slug = :slug AND d.imported'
            . ' GROUP BY d.name ORDER BY d.name',
            ['slug' => OnePieceGame::SLUG],
        );
        $decks = [];
        foreach ($rows as $row) {
            $decks[$row['name']] = (int) $row['copies'];
        }

        return $decks;
    }

    private function games(): GameRepository
    {
        $repository = static::getContainer()->get(GameRepository::class);
        \assert($repository instanceof GameRepository);

        return $repository;
    }
}
