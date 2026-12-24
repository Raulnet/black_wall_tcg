<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeck;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeckReader;
use App\Plugin\CyberpunkTCG\Game\Setup\GameOrigin;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Tests\Api\SessionsPlayedByPhp;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `cyberpunk:game:init` on the test database (cyberpunk E8/4.4): two imported decks give a `GameSession`, its two
 * seats and its snapshot 0, the origin of the two tracked lists; `--dry-run` writes nothing; the same seed gives the
 * same state; an unknown deck, an illegal deck, an unknown behaviour and a malformed seat exit non-zero with their
 * reason.
 *
 * Isolation: every test runs inside a transaction `tearDown()` rolls back — the command's own dry-run transaction
 * nests inside it as a savepoint.
 *
 * `CyberpunkInitGameCommandRustTest` plays every test of this class again on the Rust engine (cyberpunk E12/4.1).
 */
class CyberpunkInitGameCommandTest extends KernelTestCase
{
    use SessionsPlayedByPhp;

    private const string DECKS = __DIR__ . '/../../../../src/Plugin/CyberpunkTCG/Resources/Decks/';
    private const string CORPUS = __DIR__ . '/../../../../src/Plugin/CyberpunkTCG/Cards/cards.json';

    private EntityManagerInterface $entityManager;

    private Game $game;

    private CommandTester $tester;

    /** @var list<string> */
    private array $files = [];

    protected function setUp(): void
    {
        static::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $game = $entityManager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        foreach (['gig control GGY', 'Hanako Control BBG'] as $name) {
            if (null === $entityManager->getRepository(Deck::class)->findOneBy(['name' => $name, 'game' => $game])) {
                self::markTestSkipped(sprintf('The list « %s » is not imported (make db-test).', $name));
            }
        }
        $this->entityManager->getConnection()->beginTransaction();
        $application = new Application(self::$kernel ?? throw new \LogicException('No kernel.'));
        $this->tester = new CommandTester($application->find('cyberpunk:game:init'));
    }

    protected function tearDown(): void
    {
        if (isset($this->entityManager) && $this->entityManager->getConnection()->isTransactionActive()) {
            $this->entityManager->getConnection()->rollBack();
        }
        array_map('unlink', array_filter($this->files, 'is_file'));
        parent::tearDown();
    }

    public function test_two_imported_decks_open_a_session_whose_snapshot_0_is_the_origin(): void
    {
        $before = $this->sessions();

        $exit = $this->tester->execute([
            '--deck1' => 'gig control GGY', '--deck2' => 'Hanako Control BBG', '--seat1' => 'human', '--seed' => '7',
        ]);

        self::assertSame(Command::SUCCESS, $exit, $this->tester->getDisplay());
        self::assertSame($before + 1, $this->sessions());
        $session = $this->entityManager->getRepository(GameSession::class)->findOneBy([], ['id' => 'DESC']);
        self::assertInstanceOf(GameSession::class, $session);
        self::assertStringContainsString(sprintf('Session %d created', (int) $session->getId()), $this->display());
        self::assertSame(7, $session->getRngSeed());
        self::assertSame(
            [[SeatController::Human, null, 'gig control GGY'], [SeatController::Cpu, 'baseline', 'Hanako Control BBG']],
            array_map(
                static fn ($seat): array => [$seat->getController(), $seat->getBehaviour(), $seat->getDeck()?->getName()],
                $session->getSeats()->toArray(),
            ),
        );
        $snapshots = $this->entityManager->getRepository(GameSnapshot::class)->findBy(['session' => $session]);
        self::assertCount(1, $snapshots);
        self::assertSame(0, $snapshots[0]->getSequence());
        self::assertSame(GameStateVersion::CURRENT, $snapshots[0]->getSchemaVersion());
        self::assertSame(json_encode($this->origin(7)), json_encode($snapshots[0]->getState()));
        self::assertStringContainsString('next step 7.5.1', $this->display());
    }

    public function test_a_dry_run_writes_nothing_and_renders_the_origin(): void
    {
        $before = [$this->sessions(), $this->rows(GameSnapshot::class)];

        $exit = $this->tester->execute([
            '--deck1' => 'gig control GGY', '--deck2' => 'Hanako Control BBG', '--seed' => '7', '--dry-run' => true,
        ]);

        self::assertSame(Command::SUCCESS, $exit, $this->tester->getDisplay());
        self::assertSame($before, [$this->sessions(), $this->rows(GameSnapshot::class)]);
        self::assertStringContainsString('none (dry run)', $this->display());
        $display = $this->tester->getDisplay();
        $state = json_decode(substr($display, 0, (int) strrpos($display, '}') + 1), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(json_encode($this->origin(7)), json_encode($state));
    }

    public function test_the_same_seed_gives_the_same_state_and_another_seed_another(): void
    {
        $states = array_map(fn (int $seed): string => $this->stateOf($seed), [42, 42, 43]);

        self::assertSame($states[0], $states[1]);
        self::assertNotSame($states[0], $states[2]);
    }

    public function test_an_unknown_deck_exits_non_zero_with_the_imported_names(): void
    {
        $exit = $this->tester->execute(['--deck1' => 'gig control GGY', '--deck2' => 'No such deck']);

        self::assertSame(Command::FAILURE, $exit);
        self::assertStringContainsString('No Cyberpunk TCG deck named "No such deck"', $this->display());
        self::assertStringContainsString('"Hanako Control BBG"', $this->display());
    }

    /** 7.3.3 — a fourth `Corpo Security`: refused by the plugin, with its rule and its line. */
    public function test_an_illegal_deck_exits_non_zero_with_its_rule_and_line(): void
    {
        $before = $this->sessions();
        $this->illegalCopy('E8 4.4 illegal');

        $exit = $this->tester->execute(['--deck1' => 'E8 4.4 illegal', '--deck2' => 'Hanako Control BBG']);

        self::assertSame(Command::FAILURE, $exit);
        self::assertStringContainsString('rule 7.3.3', $this->display());
        self::assertStringContainsString('`4 Corpo Security`', $this->display());
        self::assertSame($before, $this->sessions());
    }

    public function test_a_behaviour_outside_the_list_and_a_malformed_seat_exit_non_zero(): void
    {
        $decks = ['--deck1' => 'gig control GGY', '--deck2' => 'Hanako Control BBG'];

        self::assertSame(Command::FAILURE, $this->tester->execute([...$decks, '--seat2' => 'cpu:go_second_always']));
        self::assertStringContainsString('"go_second_always"', $this->display());
        self::assertStringContainsString('offers baseline', $this->display());

        self::assertSame(Command::FAILURE, $this->tester->execute([...$decks, '--seat1' => 'robot']));
        self::assertStringContainsString('--seat1 must be', $this->display());

        self::assertSame(Command::FAILURE, $this->tester->execute([
            ...$decks, '--seat1' => 'human', '--seat2' => 'human',
        ]));
        self::assertStringContainsString('Only one seat can be human', $this->display());
    }

    private function stateOf(int $seed): string
    {
        $file = sys_get_temp_dir() . '/cyberpunk-init-' . bin2hex(random_bytes(6)) . '.json';
        $this->files[] = $file;
        $exit = $this->tester->execute([
            '--deck1' => 'gig control GGY', '--deck2' => 'Hanako Control BBG',
            '--seed' => (string) $seed, '--output' => $file,
        ]);
        self::assertSame(Command::SUCCESS, $exit, $this->tester->getDisplay());

        return (string) file_get_contents($file);
    }

    /** @return array<string, mixed> the origin the engine builds from the two tracked lists, read without the base */
    private function origin(int $seed): array
    {
        $reader = new GameDeckReader(TrackedPrintedCorpus::fromFile(self::CORPUS));
        $decks = array_map(
            static fn (string $file): GameDeck => $reader->read((string) file_get_contents(self::DECKS . $file)),
            ['gig_control_ggy.txt', 'hanako_control_bbg.txt'],
        );

        return GameOrigin::of($decks[0], $decks[1], $seed)->toArray();
    }

    /** A copy of `gig control GGY`, its rows in order, with four `Corpo Security`. */
    private function illegalCopy(string $name): void
    {
        $reference = $this->entityManager->getRepository(Deck::class)
            ->findOneBy(['name' => 'gig control GGY', 'game' => $this->game]);
        \assert($reference instanceof Deck);
        $rows = $reference->getDeckCards()->toArray();
        usort($rows, static fn (DeckCard $a, DeckCard $b): int => ($a->getId() ?? 0) <=> ($b->getId() ?? 0));
        $copy = (new Deck())->setName($name)->setGame($this->game);
        foreach ($rows as $row) {
            $quantity = 'Corpo Security' === $row->getCard()?->getName() ? 4 : $row->getQuantity();
            $copy->addDeckCard((new DeckCard())->setCard($row->getCard())->setQuantity($quantity)
                ->setSection((string) $row->getSection()));
        }
        $this->entityManager->persist($copy);
        $this->entityManager->flush();
    }

    private function sessions(): int
    {
        return $this->rows(GameSession::class);
    }

    /** @param class-string $class */
    private function rows(string $class): int
    {
        return $this->entityManager->getRepository($class)->count([]);
    }

    /** The display on one line: SymfonyStyle wraps a long error over several. */
    private function display(): string
    {
        return (string) preg_replace('/\s+/', ' ', str_replace([' ! ', '//'], ' ', $this->tester->getDisplay()));
    }
}
