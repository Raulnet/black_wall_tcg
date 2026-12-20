<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Command;

use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Command\OnePieceCreateGameCommand;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImageDownloader;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImageMirror;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporter;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImportReporter;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardThumbnailer;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCorpusImport;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * `onepiece:game:create` on the test database (one-piece E1/4.2): the `game` row created or found, the six cards of
 * the 1.2 fixture imported, the missing images downloaded unless `--no-images` asks for none (ADR 0881). A {@see MockHttpClient} records every
 * request, a {@see MockClock} sleeps by advancing, and a temporary project directory stands for `public/`. Every test
 * runs inside a transaction `tearDown()` rolls back: `make db-test` loads no One Piece row (⚖️ E1-8).
 */
final class OnePieceCreateGameCommandTest extends KernelTestCase
{
    private const FIXTURE = __DIR__ . '/../Fixtures/cards.normalized.sample.json';
    private const MIRROR = '/public/images/game/one_piece/cards';
    /** Ten printings of six cards: one row per printing (3.1.1). */
    private const CARDS = 10;

    private EntityManagerInterface $entityManager;
    private string $project;

    /** @var list<string> */
    private array $requests = [];

    /** @var array{insertions: int, updates: int} */
    private array $flushed = ['insertions' => 0, 'updates' => 0];

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $this->entityManager->getConnection()->beginTransaction();
        $existing = $this->games()->findOneBy(['slug' => OnePieceGame::SLUG]);
        if ($existing !== null) {
            $existing->setSlug('one_piece_set_aside_by_test');
            $this->entityManager->flush();
        }
        $this->entityManager->getEventManager()->addEventListener(Events::onFlush, $this);
        $this->project = sys_get_temp_dir() . '/onepiece-create-' . bin2hex(random_bytes(6));
        mkdir($this->project, 0o775, true);
    }

    protected function tearDown(): void
    {
        $this->entityManager->getEventManager()->removeEventListener(Events::onFlush, $this);
        $connection = $this->entityManager->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->project, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->project);

        parent::tearDown();
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $unitOfWork = $args->getObjectManager()->getUnitOfWork();
        $this->flushed['insertions'] += \count($unitOfWork->getScheduledEntityInsertions());
        $this->flushed['updates'] += \count($unitOfWork->getScheduledEntityUpdates());
    }

    public function test_it_creates_the_game_and_imports_the_corpus_without_a_single_request(): void
    {
        $tester = $this->create(['--no-images' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        $game = $this->game();
        self::assertSame(OnePieceGame::NAME, $game->getName());
        self::assertCount(self::CARDS, $this->cards($game));
        self::assertSame([], $this->requests(), 'no image requested under --no-images');
        foreach ($this->cards($game) as $card) {
            self::assertStringStartsWith('https://fr.onepiece-cardgame.com/', (string) $card->getImgUrl());
        }
        $display = $tester->getDisplay();
        self::assertStringContainsString('créé, id', $display);
        self::assertMatchesRegularExpression('/622116\s+OP-16\s+10\s+0\s+0\s+0\s+0\s+0\s+0\s+10/u', $display);
        self::assertStringContainsString('0 locale(s) sur 10', $display);
        self::assertStringContainsString('sans --no-images', $display);
    }

    public function test_a_second_run_finds_the_game_and_writes_nothing(): void
    {
        $this->create(['--no-images' => true]);
        $id = $this->game()->getId();
        $this->flushed = ['insertions' => 0, 'updates' => 0];

        $tester = $this->create(['--no-images' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertStringContainsString(\sprintf('retrouvé, id %d', $id), $tester->getDisplay());
        self::assertSame(['insertions' => 0, 'updates' => 0], $this->flushed, 'no row written');
        self::assertSame(1, $this->rowsOfTheGame());
        self::assertSame([], $this->requests());
    }

    public function test_the_game_the_rules_import_created_is_found_not_duplicated(): void
    {
        self::assertSame(Command::SUCCESS, $this->rules()->getStatusCode());
        $id = $this->game()->getId();

        $tester = $this->create(['--no-images' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertSame(1, $this->rowsOfTheGame());
        self::assertSame($id, $this->game()->getId());
        self::assertCount(self::CARDS, $this->cards($this->game()));
    }

    public function test_the_rules_import_finds_the_game_this_command_created(): void
    {
        $this->create(['--no-images' => true]);
        $id = $this->game()->getId();

        $rules = $this->rules();

        self::assertSame(Command::SUCCESS, $rules->getStatusCode());
        self::assertStringNotContainsString('did not exist and was created', $rules->getDisplay());
        self::assertSame(1, $this->rowsOfTheGame());
        self::assertSame([$id, 'fr_FR'], [$this->game()->getId(), $this->game()->getRulesLocale()]);
    }

    public function test_an_image_already_on_disk_gets_its_local_url_back_and_nothing_is_requested(): void
    {
        mkdir($this->project . self::MIRROR, 0o775, true);
        file_put_contents($this->project . self::MIRROR . '/OP16-019.webp', self::webp());

        $tester = $this->create(['--no-images' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        self::assertSame([], $this->requests());
        self::assertSame('/images/game/one_piece/cards/OP16-019.webp', $this->card('OP16-019')->getImgUrl());
        self::assertStringStartsWith('https://', (string) $this->card('OP16-001')->getImgUrl());
        self::assertFileExists($this->project . self::MIRROR . '/thumb/OP16-019.webp');
        self::assertStringContainsString('1 locale(s) sur 10 ; les 9 autre(s)', $tester->getDisplay());
    }

    public function test_the_missing_images_are_downloaded_by_default_and_limit_images_caps_it(): void
    {
        $limited = $this->create(['--limit-images' => '2']);
        self::assertSame(Command::SUCCESS, $limited->getStatusCode(), $limited->getDisplay());
        self::assertCount(2, $this->requests());
        self::assertStringContainsString('Images : 2 à télécharger', $limited->getDisplay());

        $this->requests = [];
        $all = $this->create([]);

        self::assertSame(Command::SUCCESS, $all->getStatusCode());
        self::assertCount(8, $this->requests(), 'the two already mirrored are not requested again');
        foreach ($this->cards($this->game()) as $card) {
            self::assertStringStartsWith('/images/game/one_piece/cards/', (string) $card->getImgUrl());
        }
        self::assertStringContainsString('10 locale(s) sur 10', $all->getDisplay());

        $this->requests = [];
        $again = $this->create([]);
        self::assertSame([], $this->requests(), 'a second run requests nothing');
        self::assertStringNotContainsString('à télécharger', $again->getDisplay());
    }

    public function test_refresh_requests_again_the_images_already_mirrored(): void
    {
        $this->create([]);
        $this->requests = [];

        $tester = $this->create(['--refresh' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        self::assertCount(self::CARDS, $this->requests());
        self::assertStringContainsString('celles du disque sont écrasées', $tester->getDisplay());
    }

    public function test_no_images_refuses_limit_images_and_refresh(): void
    {
        foreach ([['--limit-images' => '5'], ['--refresh' => true]] as $option) {
            $tester = $this->create(['--no-images' => true, ...$option]);

            self::assertSame(Command::FAILURE, $tester->getStatusCode());
            self::assertStringContainsString('--no-images', $tester->getDisplay());
            self::assertSame(0, $this->rowsOfTheGame());
        }
    }

    public function test_dry_run_creates_nothing_writes_nothing_and_requests_nothing(): void
    {
        $tester = $this->create(['--dry-run' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        self::assertStringContainsString('serait créé', $tester->getDisplay());
        self::assertSame(0, $this->rowsOfTheGame());
        self::assertSame(['insertions' => 0, 'updates' => 0], $this->flushed);
        self::assertSame([], $this->requests());
        self::assertDirectoryDoesNotExist($this->project . '/public');
    }

    public function test_a_ban_set_by_hand_survives_a_second_run(): void
    {
        $this->create(['--no-images' => true]);
        $card = $this->card('OP16-034');
        $card->setBanned(true);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $this->create(['--no-images' => true]);

        self::assertTrue($this->card('OP16-034')->isBanned());
    }

    /** @param array<string, mixed> $options */
    private function create(array $options): CommandTester
    {
        $client = new MockHttpClient(function (string $method, string $url): MockResponse {
            $this->requests[] = $url;

            return new MockResponse(self::webp(), ['response_headers' => ['content-type' => 'image/webp']]);
        });
        $importer = static::getContainer()->get(OnePieceCardImporter::class);
        \assert($importer instanceof OnePieceCardImporter);
        $mirror = new OnePieceCardImageMirror(
            new OnePieceCardImageDownloader($client, $this->project),
            new OnePieceCardThumbnailer($this->project),
            $importer,
            $this->entityManager,
            new MockClock('2026-11-15 10:00:00'),
            $this->project,
        );
        $command = new OnePieceCreateGameCommand(
            $this->entityManager,
            $this->games(),
            new OnePieceCorpusImport($this->project, $importer, $mirror, new OnePieceCardImportReporter()),
        );
        $tester = new CommandTester($command);
        $tester->execute(['--corpus' => self::FIXTURE, ...$options]);

        return $tester;
    }

    private function rules(): CommandTester
    {
        $application = new Application(static::$kernel ?? static::bootKernel());
        $tester = new CommandTester($application->find('onepiece:rules:import'));
        $tester->execute([]);
        $this->entityManager->clear();

        return $tester;
    }

    /**
     * Read through a call, not the property: the closure of the HTTP client fills it, which static analysis cannot see.
     *
     * @return list<string>
     */
    private function requests(): array
    {
        return $this->requests;
    }

    private function games(): GameRepository
    {
        $repository = static::getContainer()->get(GameRepository::class);
        \assert($repository instanceof GameRepository);

        return $repository;
    }

    private function game(): Game
    {
        $game = $this->games()->findOneBy(['slug' => OnePieceGame::SLUG]);
        self::assertNotNull($game);

        return $game;
    }

    private function rowsOfTheGame(): int
    {
        return (int) $this->entityManager->getConnection()
            ->fetchOne('SELECT COUNT(*) FROM game WHERE slug = ?', [OnePieceGame::SLUG]);
    }

    /** @return list<CardOnePiece> */
    private function cards(Game $game): array
    {
        return $this->entityManager->getRepository(CardOnePiece::class)->findBy(['game' => $game]);
    }

    /** The row of a printing (3.1.1); a base printing's id is its card's number. */
    private function card(string $printing): CardOnePiece
    {
        $card = $this->entityManager->getRepository(CardOnePiece::class)
            ->findOneBy(['game' => $this->game(), 'originId' => $printing]);
        self::assertNotNull($card, $printing);

        return $card;
    }

    /** A real, decodable WebP: the thumbnailer reads it. */
    private static function webp(): string
    {
        $image = imagecreatetruecolor(60, 84);
        ob_start();
        imagewebp($image);
        imagedestroy($image);

        return (string) ob_get_clean();
    }
}
