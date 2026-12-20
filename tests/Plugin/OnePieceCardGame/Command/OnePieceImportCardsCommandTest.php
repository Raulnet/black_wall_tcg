<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Command;

use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Command\OnePieceImportCardsCommand;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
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
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * `onepiece:cards:import` on the test database (one-piece E1/4.4, 3.1.1): the six cards of the 1.3 fixture, ten
 * printings, one row and one image each, their texts, characteristics and images. No network — a {@see MockHttpClient} serving real WebP bytes —, a {@see MockClock}
 * that sleeps by advancing, and a temporary project directory in place of `public/`, so no image lands in the
 * repository. Every test runs inside a transaction `tearDown()` rolls back.
 */
final class OnePieceImportCardsCommandTest extends KernelTestCase
{
    private const FIXTURE = __DIR__ . '/../Fixtures/cards.normalized.sample.json';
    private const ALL = [
        'OP16-001', 'OP16-001_p1', 'OP16-019', 'OP16-021', 'OP16-021_p1',
        'OP16-022', 'OP16-022_p1', 'OP16-034', 'OP16-034_p1', 'OP16-051',
    ];
    private const MIRROR = '/public/images/game/one_piece/cards';

    private EntityManagerInterface $entityManager;
    private Game $game;
    private string $project;
    private MockClock $clock;

    /** @var list<array{url: string, at: float}> */
    private array $requests = [];

    /** @var array{insertions: int, updates: int} */
    private array $flushed = ['insertions' => 0, 'updates' => 0];

    /** @var callable(string): MockResponse */
    private $respond;

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $this->entityManager->getConnection()->beginTransaction();
        $this->game = $this->games()->findOneBy(['slug' => OnePieceGame::SLUG])
            ?? (new Game())->setName(OnePieceGame::NAME)->setSlug(OnePieceGame::SLUG);
        $this->entityManager->persist($this->game);
        $this->entityManager->flush();
        $this->entityManager->getEventManager()->addEventListener(Events::onFlush, $this);

        $this->project = sys_get_temp_dir() . '/onepiece-import-' . bin2hex(random_bytes(6));
        mkdir($this->project, 0o775, true);
        $this->clock = new MockClock('2026-11-15 10:00:00');
        $this->respond = fn (string $url): MockResponse => new MockResponse(
            self::webp(),
            ['http_code' => 200, 'response_headers' => ['content-type' => 'image/webp']],
        );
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

    public function test_one_card_enters_with_its_text_its_characteristics_and_its_image(): void
    {
        $tester = $this->import(['--card' => 'OP16-034']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        self::assertSame(['OP16-034', 'OP16-034_p1'], $this->numbers());
        $this->entityManager->clear();
        $card = $this->card('OP16-034');
        $expected = self::fixtureCard('OP16-034');
        self::assertSame($expected['name'], $card->getName());
        self::assertSame($expected['text'], $card->getText());
        self::assertSame(OnePieceCardCategory::Character, $card->getCategory());
        self::assertSame(['don_x', 'your_turn', 'on_play'], $card->getKeywords());
        self::assertSame('R', $card->getRarity());
        self::assertSame('/images/game/one_piece/cards/OP16-034.webp', $card->getImgUrl());
        self::assertFileExists($this->project . self::MIRROR . '/OP16-034.webp');
        self::assertFileExists($this->project . self::MIRROR . '/thumb/OP16-034.webp');
        self::assertSame('/images/game/one_piece/cards/OP16-034_p1.webp', $this->card('OP16-034_p1')->getImgUrl());
        self::assertSame('OP16-034', $this->card('OP16-034_p1')->getCardNumber());
        self::assertCount(2, $this->requests, 'One image per printing.');
        self::assertFalse($card->isBanned());
    }

    public function test_the_whole_fixture_then_a_second_run_writes_nothing_and_requests_nothing(): void
    {
        $first = $this->import([]);
        self::assertSame(Command::SUCCESS, $first->getStatusCode(), $first->getDisplay());
        self::assertSame(self::ALL, $this->numbers());
        self::assertCount(10, $this->requests());
        self::assertMatchesRegularExpression('/622116\s+OP-16\s+10\s+0\s+0\s+10\s+0\s+0\s+0\s+0/u', $first->getDisplay());
        foreach (self::ALL as $number) {
            self::assertSame("/images/game/one_piece/cards/{$number}.webp", $this->card($number)->getImgUrl());
        }

        $this->requests = [];
        $this->flushed = ['insertions' => 0, 'updates' => 0];
        $second = $this->import([]);

        self::assertSame(Command::SUCCESS, $second->getStatusCode());
        self::assertSame([], $this->requests, 'no image requested again');
        self::assertSame(['insertions' => 0, 'updates' => 0], $this->flushed, 'no row written');
        self::assertMatchesRegularExpression('/622116\s+OP-16\s+0\s+0\s+10\s+0\s+10\s+0\s+0\s+0/u', $second->getDisplay());
    }

    public function test_a_set_by_code_or_by_series_and_an_unknown_set_is_refused(): void
    {
        self::assertSame(Command::SUCCESS, $this->import(['--set' => 'OP-16', '--no-images' => true])->getStatusCode());
        self::assertSame(self::ALL, $this->numbers());
        self::assertSame(Command::SUCCESS, $this->import(['--set' => '622116', '--no-images' => true])->getStatusCode());

        $unknown = $this->import(['--set' => 'OP-99']);
        self::assertSame(Command::FAILURE, $unknown->getStatusCode());
        self::assertStringContainsString('OP-99', $unknown->getDisplay());
    }

    public function test_dry_run_writes_nothing_and_downloads_nothing_but_says_what_would_be(): void
    {
        $tester = $this->import(['--dry-run' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        self::assertSame([], $this->numbers());
        self::assertSame([], $this->requests);
        self::assertSame(['insertions' => 0, 'updates' => 0], $this->flushed);
        self::assertDirectoryDoesNotExist($this->project . '/public');
        self::assertMatchesRegularExpression('/622116\s+OP-16\s+10\s+0\s+0\s+10\s+0/u', $tester->getDisplay());
        self::assertStringContainsString('qui seraient envoyées : 10', $tester->getDisplay());
    }

    public function test_no_images_keeps_the_remote_url(): void
    {
        $tester = $this->import(['--no-images' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertSame([], $this->requests);
        self::assertSame(
            'https://fr.onepiece-cardgame.com/images/cardlist/card/OP16-001.webp?261016',
            $this->card('OP16-001')->getImgUrl(),
        );
    }

    public function test_refresh_requests_again_the_images_already_mirrored(): void
    {
        $this->import([]);
        $this->requests = [];

        $tester = $this->import(['--refresh' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertCount(10, $this->requests());
    }

    public function test_an_image_failure_stops_nothing_and_exits_zero(): void
    {
        $this->respond = fn (string $url): MockResponse => str_contains($url, 'OP16-021')
            ? new MockResponse('', ['http_code' => 503])
            : new MockResponse(self::webp(), ['response_headers' => ['content-type' => 'image/webp']]);

        $tester = $this->import([]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        self::assertCount(10, $this->requests());
        self::assertSame(self::ALL, $this->numbers());
        self::assertStringStartsWith('https://', (string) $this->card('OP16-021')->getImgUrl());
        self::assertStringStartsWith('https://', (string) $this->card('OP16-021_p1')->getImgUrl());
        self::assertSame('/images/game/one_piece/cards/OP16-022.webp', $this->card('OP16-022')->getImgUrl());
        self::assertStringContainsString('statut HTTP 503', $tester->getDisplay());
        self::assertMatchesRegularExpression('/622116\s+OP-16\s+10\s+0\s+0\s+8\s+0\s+2\s+0\s+0/u', $tester->getDisplay());
    }

    public function test_limit_images_caps_the_requests_and_defers_the_rest(): void
    {
        $tester = $this->import(['--limit-images' => '2']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertCount(2, $this->requests);
        self::assertMatchesRegularExpression('/622116\s+OP-16\s+10\s+0\s+0\s+2\s+0\s+0\s+0\s+8/u', $tester->getDisplay());

        $this->requests = [];
        $this->import(['--limit-images' => '10']);
        self::assertCount(8, $this->requests(), 'the next run takes the deferred ones');
    }

    public function test_the_pause_separates_two_real_downloads_and_none_for_an_image_already_there(): void
    {
        mkdir($this->project . self::MIRROR, 0o775, true);
        file_put_contents($this->project . self::MIRROR . '/OP16-019.webp', self::webp());
        $start = $this->clock->now()->format('U.u');

        $this->import(['--delay' => '2']);

        self::assertCount(9, $this->requests);
        foreach (\array_slice($this->requests, 1) as $rank => $request) {
            self::assertEqualsWithDelta(2.0, $request['at'] - $this->requests[$rank]['at'], 0.001);
        }
        self::assertEqualsWithDelta(16.0, (float) $this->clock->now()->format('U.u') - (float) $start, 0.001);
        self::assertSame(Command::FAILURE, $this->import(['--delay' => '0.2'])->getStatusCode());
    }

    public function test_a_corpus_of_another_version_is_refused_before_anything_is_written(): void
    {
        $document = json_decode((string) file_get_contents(self::FIXTURE), true, flags: \JSON_THROW_ON_ERROR);
        $document['version'] = '1.2';
        $file = $this->project . '/cards.normalized.json';
        file_put_contents($file, json_encode($document, \JSON_THROW_ON_ERROR));

        $tester = $this->import(['--corpus' => $file]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertSame([], $this->numbers());
        self::assertSame([], $this->requests);
    }

    public function test_without_the_game_the_command_says_to_create_it_first(): void
    {
        $this->game->setSlug('one_piece_renamed_by_test');
        $this->entityManager->flush();

        $tester = $this->import([]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('onepiece:game:create', $tester->getDisplay());
    }

    /** @param array<string, mixed> $options */
    private function import(array $options): CommandTester
    {
        $client = new MockHttpClient(function (string $method, string $url): MockResponse {
            $this->requests[] = ['url' => $url, 'at' => (float) $this->clock->now()->format('U.u')];

            return ($this->respond)($url);
        });
        $importer = static::getContainer()->get(OnePieceCardImporter::class);
        \assert($importer instanceof OnePieceCardImporter);
        $mirror = new OnePieceCardImageMirror(
            new OnePieceCardImageDownloader($client, $this->project),
            new OnePieceCardThumbnailer($this->project),
            $importer,
            $this->entityManager,
            $this->clock,
            $this->project,
        );
        $command = new OnePieceImportCardsCommand(
            $this->games(),
            new OnePieceCorpusImport($this->project, $importer, $mirror, new OnePieceCardImportReporter()),
        );
        $tester = new CommandTester($command);
        $tester->execute(['--corpus' => self::FIXTURE, ...$options]);

        return $tester;
    }

    /**
     * Read through a call, not the property: the closure of the HTTP client fills it, which static analysis cannot see.
     *
     * @return list<array{url: string, at: float}>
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

    /** @return list<string> the printing ids (`Card::$originId`) of the game in the database, sorted — one row each */
    private function numbers(): array
    {
        $numbers = array_map(
            static fn (CardOnePiece $card): string => (string) $card->getOriginId(),
            $this->entityManager->getRepository(CardOnePiece::class)->findBy(['game' => $this->game]),
        );
        sort($numbers);

        return $numbers;
    }

    /** The row of a printing (3.1.1); a base printing's id is its card's number. */
    private function card(string $printing): CardOnePiece
    {
        $card = $this->entityManager->getRepository(CardOnePiece::class)
            ->findOneBy(['game' => $this->game, 'originId' => $printing]);
        self::assertNotNull($card, $printing);

        return $card;
    }

    /** @return array<string, mixed> */
    private static function fixtureCard(string $number): array
    {
        $document = json_decode((string) file_get_contents(self::FIXTURE), true, flags: \JSON_THROW_ON_ERROR);
        foreach ($document['cards'] as $card) {
            if ($card['number'] === $number) {
                return $card;
            }
        }
        self::fail($number);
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
