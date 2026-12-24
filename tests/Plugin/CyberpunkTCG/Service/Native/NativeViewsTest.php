<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\Native;

use App\Api\GameSessionJournalController;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Fixture\E2eFixtureFile;
use App\Core\Session\Fixture\E2eFixtureGames;
use App\Core\Session\Service\GameSessionPlayService;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeckReader;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredGame;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkJournal;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkProjection;
use App\Plugin\CyberpunkTCG\Service\Native\NativeFacts;
use App\Plugin\CyberpunkTCG\Service\Native\NativeViews;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;
use App\Tests\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkJournalGames;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The corpus of the views (cyberpunk E12/1.3) — written twice to the same bytes, and THE ONE THE SCREEN READS: a
 * fixture game played in the test database by the services of the sessions gives, rank by rank and seat by seat, what
 * the corpus writes from memory. The database is rolled back after each test.
 */
final class NativeViewsTest extends KernelTestCase
{
    private const string PLUGIN = __DIR__ . '/../../../../../src/Plugin/CyberpunkTCG';

    private ?Connection $connection = null;
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/cyberpunk-views-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        if (null !== $this->connection && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }
        self::remove($this->dir);
        parent::tearDown();
    }

    public function test_the_views_are_those_of_a_session_of_the_database(): void
    {
        $file = self::fixture('cyberpunk-turn');
        $this->export($file);
        self::bootKernel();
        $this->connection = $this->service(EntityManagerInterface::class)->getConnection();
        $this->connection->beginTransaction();
        $session = (new CyberpunkJournalGames(
            $this->service(E2eFixtureGames::class),
            $this->service(GameSessionPlayService::class),
        ))->played($file);
        $points = array_column($file->record()['points'], 'rank');
        $last = (int) end($points);

        foreach (['seat0' => 0, 'seat1' => 1, 'whole' => null] as $reader => $seat) {
            $views = $this->lines("views/fixtures/cyberpunk-turn.$reader.jsonl");
            self::assertCount(\count($points), $views);
            foreach ($points as $index => $rank) {
                $view = $this->projected($session, (int) $rank, $seat);
                $told = $view['journalSteps'];
                unset($view['journalSteps']);
                self::assertSame(json_encode($view), $views[$index], "rank $rank, $reader");
                self::assertSame(
                    json_encode($told),
                    '[' . implode(',', $this->told((int) $rank)) . ']',
                    "the imposed steps up to rank $rank",
                );
            }
        }
        $this->assertJournal($session, $last);
    }

    public function test_two_exports_give_the_same_bytes_and_each_seat_its_own(): void
    {
        $file = self::fixture('cyberpunk-setup');
        $this->export($file);
        $first = $this->bytes();
        $this->export($file);

        self::assertSame($first, $this->bytes());
        self::assertSame([
            'journals/fixtures/cyberpunk-setup.rows.jsonl',
            'journals/fixtures/cyberpunk-setup.seat0.jsonl',
            'journals/fixtures/cyberpunk-setup.seat1.jsonl',
            'journals/fixtures/cyberpunk-setup.steps.jsonl',
            'journals/fixtures/cyberpunk-setup.whole.jsonl',
            'views.json',
            'views/fixtures/cyberpunk-setup.ranks.jsonl',
            'views/fixtures/cyberpunk-setup.seat0.jsonl',
            'views/fixtures/cyberpunk-setup.seat1.jsonl',
            'views/fixtures/cyberpunk-setup.steps.jsonl',
            'views/fixtures/cyberpunk-setup.whole.jsonl',
        ], array_keys($first));
        self::assertNotSame(
            $first['views/fixtures/cyberpunk-setup.seat0.jsonl'],
            $first['views/fixtures/cyberpunk-setup.seat1.jsonl'],
        );
        $manifest = json_decode($first['views.json'], true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame(6, $manifest['views']);
        self::assertSame(3, $manifest['whole']);
        self::assertSame(6, array_sum($manifest['byStep']));
        foreach ($manifest['files'][0]['sha256'] as $path => $sum) {
            self::assertSame(hash('sha256', $first[$path]), $sum, $path);
        }
    }

    public function test_a_game_that_is_not_the_one_of_the_states_stops_the_export(): void
    {
        [$log, $game] = self::game(self::fixture('cyberpunk-setup'));

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('games/other, rank 0: not the state of the corpus.');
        (new NativeViews($this->dir))->game('games/other', $game->referee, $log, ['{}']);
    }

    private function export(E2eFixtureFile $file): void
    {
        [$log, $game] = self::game($file);
        $views = new NativeViews($this->dir);
        $views->fixture('fixtures/' . $file->slug, $file->data, $game, $log);
        $views->finish();
    }

    /** The lines stored up to the last rank of the corpus, but for their hour, and what each seat is served of them. */
    private function assertJournal(GameSession $session, int $last): void
    {
        $describe = new \ReflectionMethod(GameSessionJournalController::class, 'describe');
        $controller = (new \ReflectionClass(GameSessionJournalController::class))->newInstanceWithoutConstructor();
        $rows = [];
        foreach ($this->service(SessionDecisionRepository::class)->journalOf($session) as $line) {
            $row = $describe->invoke($controller, $line);
            unset($row['at']);
            if ($line->getSequence() <= $last) {
                $rows[] = $row;
            }
        }
        $name = 'journals/fixtures/cyberpunk-turn';
        self::assertNotEmpty($rows);
        self::assertSame(array_map(json_encode(...), $rows), $this->lines($name . '.rows.jsonl'));
        foreach (['seat0' => 0, 'seat1' => 1, 'whole' => null] as $reader => $seat) {
            $served = $this->service(CyberpunkJournal::class)->serve($session, $rows, $seat);
            self::assertSame(array_map(json_encode(...), $served), $this->lines("$name.$reader.jsonl"));
        }
    }

    /** @return array<string, mixed> */
    private function projected(GameSession $session, int $rank, ?int $seat): array
    {
        $snapshot = $this->service(GameSnapshotRepository::class)->findOneBySequence($session, $rank);
        self::assertNotNull($snapshot);

        return $this->service(CyberpunkProjection::class)->project($session, $snapshot, $seat);
    }

    /** @return list<string> the lines of the imposed steps the projection of this rank serves */
    private function told(int $rank): array
    {
        return array_values(array_filter(
            $this->lines('journals/fixtures/cyberpunk-turn.steps.jsonl'),
            static fn (string $line): bool => json_decode($line, true, 512, \JSON_THROW_ON_ERROR)['sequence'] <= $rank,
        ));
    }

    /** @return array{0: FactLog, 1: DeclaredGame} */
    private static function game(E2eFixtureFile $file): array
    {
        $cards = AbilityCharacteristics::inPlugin(self::PLUGIN, SetupCampaign::CORPUS);
        $reader = new GameDeckReader($cards->corpus());
        $decks = [];
        foreach (glob(self::PLUGIN . '/' . SetupCampaign::DECKS . '/*.txt') ?: [] as $list) {
            $text = (string) file_get_contents($list);
            $decks[trim(substr(strtok($text, "\n") ?: '', 1))] = $reader->read($text);
        }

        return NativeFacts::fixture($file->data, $decks, $cards);
    }

    private static function fixture(string $slug): E2eFixtureFile
    {
        foreach (CyberpunkJournalGames::fixtures() as $file) {
            if ($slug === $file->slug) {
                return $file;
            }
        }

        self::fail('No fixture ' . $slug);
    }

    /** @return list<string> */
    private function lines(string $path): array
    {
        return explode("\n", rtrim((string) file_get_contents($this->dir . '/' . $path), "\n"));
    }

    /** @return array<string, string> the bytes of every file written, by path */
    private function bytes(): array
    {
        $bytes = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(
            $this->dir,
            \FilesystemIterator::SKIP_DOTS,
        ));
        foreach ($files as $file) {
            \assert($file instanceof \SplFileInfo);
            $path = substr($file->getPathname(), \strlen($this->dir) + 1);
            $bytes[$path] = (string) file_get_contents($file->getPathname());
        }
        ksort($bytes);

        return $bytes;
    }

    private static function remove(string $path): void
    {
        foreach (is_dir($path) ? new \FilesystemIterator($path) : [] as $entry) {
            \assert($entry instanceof \SplFileInfo);
            self::remove($entry->getPathname());
        }
        is_dir($path) ? rmdir($path) : unlink($path);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private function service(string $id): object
    {
        $service = self::getContainer()->get($id);
        self::assertInstanceOf($id, $service);

        return $service;
    }
}
