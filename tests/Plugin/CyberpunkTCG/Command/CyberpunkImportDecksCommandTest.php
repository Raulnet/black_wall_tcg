<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\Command\CyberpunkImportDecksCommand;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckLegality;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckCardResolver;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckImporter;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use App\Tests\Plugin\CyberpunkTCG\Deck\TrackedCorpus;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `cyberpunk:decks:import` on the test database (cyberpunk E4/4.1): the lists of a temporary `Resources/Decks/`
 * imported and flushed with the verdict of their checklist, a second pass writing nothing, a refused list reported
 * with its lines while the others are imported and the exit code non-zero, an illegal deck imported as written,
 * `--dry-run` writing nothing and `--file` importing one list — plus the tracked lists of the plugin, every one
 * imported and legal.
 *
 * Isolation: the Cyberpunk corpus is the one `make db-test` loads; the imported decks it already holds are removed
 * inside a transaction `tearDown()` rolls back, so nothing outlives a test.
 */
final class CyberpunkImportDecksCommandTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    private string $project;

    private Game $game;

    /** @var array{insertions: int, updates: int, deletions: int} */
    private array $flushed = ['insertions' => 0, 'updates' => 0, 'deletions' => 0];

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $game = $this->games()->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        $this->entityManager->getConnection()->beginTransaction();
        foreach ($this->decks()->findBy(['game' => $game, 'imported' => true]) as $deck) {
            $this->entityManager->remove($deck);
        }
        $this->entityManager->flush();
        $this->entityManager->getEventManager()->addEventListener(Events::onFlush, $this);
        $this->project = sys_get_temp_dir().'/cyberpunk-decks-'.bin2hex(random_bytes(6));
        mkdir($this->project.CyberpunkImportDecksCommand::DECKS_DIR, 0o775, true);
    }

    protected function tearDown(): void
    {
        if (isset($this->project)) {
            $this->entityManager->getEventManager()->removeEventListener(Events::onFlush, $this);
            if ($this->entityManager->getConnection()->isTransactionActive()) {
                $this->entityManager->getConnection()->rollBack();
            }
            array_map('unlink', glob($this->project.CyberpunkImportDecksCommand::DECKS_DIR.'/*') ?: []);
            $dir = $this->project.CyberpunkImportDecksCommand::DECKS_DIR;
            while ($dir !== $this->project) {
                rmdir($dir);
                $dir = \dirname($dir);
            }
            rmdir($this->project);
        }
        parent::tearDown();
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $unitOfWork = $args->getObjectManager()->getUnitOfWork();
        $this->flushed['insertions'] += \count($unitOfWork->getScheduledEntityInsertions());
        $this->flushed['updates'] += \count($unitOfWork->getScheduledEntityUpdates());
        $this->flushed['deletions'] += \count($unitOfWork->getScheduledEntityDeletions());
    }

    public function testTheReferenceDeckIsImportedWithItsChecklistThenUnchanged(): void
    {
        $this->write('gig_control_ggy.txt', (new TrackedCorpus())->referenceDeck());

        $first = $this->execute([]);

        self::assertSame(Command::SUCCESS, $first->getStatusCode());
        $display = $this->display($first);
        self::assertStringContainsString(
            'gig_control_ggy.txt gig control GGY created 3 40 0 légal (7 lignes)',
            $display,
        );
        self::assertStringContainsString('[pass] 7.3.6 — Format standard', $display);
        self::assertStringContainsString('[pass] 7.3.4 — RAM Limits: Red 0, Green 4, Blue 0, Yellow 2', $display);
        $deck = $this->decks()->findOneBy(['game' => $this->game, 'name' => 'gig control GGY', 'imported' => true]);
        self::assertInstanceOf(Deck::class, $deck);
        self::assertCount(18, $deck->getDeckCards());

        $this->flushed = ['insertions' => 0, 'updates' => 0, 'deletions' => 0];
        $second = $this->execute([]);

        self::assertSame(Command::SUCCESS, $second->getStatusCode());
        self::assertStringContainsString('gig control GGY unchanged', $this->display($second));
        self::assertSame(['insertions' => 0, 'updates' => 0, 'deletions' => 0], $this->flushed);
    }

    public function testARefusedListIsReportedWithItsLinesAndTheOthersAreImported(): void
    {
        $this->write('a_unknown.txt', "# inconnu\n// Units (3)\n3 Corpo Security\n// Gears (1)\n1 Riot Shield: Mark II\n");
        $this->write('b_ok.txt', "# court\n// Units (3)\n3 Corpo Security\n");
        $this->write('c_twice.txt', "# court\n// Units (2)\n2 Riot Shield\n");

        $tester = $this->execute([]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        $display = $this->display($tester);
        self::assertStringContainsString(
            'line 5 (« Riot Shield: Mark II »): no card of the game carries this name',
            $display,
        );
        self::assertStringContainsString('a_unknown.txt inconnu refused', $display);
        self::assertStringContainsString('nom déjà déclaré par b_ok.txt', $display);
        self::assertStringContainsString('c_twice.txt court refused', $display);
        self::assertStringContainsString('2 liste(s) refusée(s) sur 3', $display);
        self::assertNull($this->decks()->findOneBy(['game' => $this->game, 'name' => 'inconnu']));
        $court = $this->decks()->findOneBy(['game' => $this->game, 'name' => 'court', 'imported' => true]);
        self::assertInstanceOf(Deck::class, $court);
        self::assertSame(3, $court->getDeckCards()->first() ? $court->getDeckCards()->first()->getQuantity() : 0);
    }

    public function testAnIllegalDeckIsImportedAndItsChecklistSaysWhy(): void
    {
        $this->write('b_ok.txt', "# court\n// Units (3)\n3 Corpo Security\n");

        $tester = $this->execute([]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        $display = $this->display($tester);
        self::assertStringContainsString('b_ok.txt court created 0 3 0 illégal : 7.3, 7.3.2', $display);
        self::assertStringContainsString('[fail] 7.3.2 — Main deck: 3 cards (40-50)', $display);
    }

    public function testDryRunWritesNothingAndFileImportsOneList(): void
    {
        $this->write('gig_control_ggy.txt', (new TrackedCorpus())->referenceDeck());
        $this->write('b_ok.txt', "# court\n// Units (3)\n3 Corpo Security\n");

        $dry = $this->execute(['--dry-run' => true]);

        self::assertSame(Command::SUCCESS, $dry->getStatusCode());
        self::assertStringContainsString('2 liste(s) lues à blanc', $this->display($dry));
        self::assertSame(['insertions' => 0, 'updates' => 0, 'deletions' => 0], $this->flushed);
        self::assertSame([], $this->decks()->findBy(['game' => $this->game, 'imported' => true]));

        $one = $this->execute(['--file' => $this->project.CyberpunkImportDecksCommand::DECKS_DIR.'/b_ok.txt']);

        self::assertSame(Command::SUCCESS, $one->getStatusCode());
        $imported = $this->decks()->findBy(['game' => $this->game, 'imported' => true]);
        self::assertSame(['court'], array_map(static fn (Deck $deck): ?string => $deck->getName(), $imported));
    }

    /** The community lists are read by `--community` alone, and never take the name of a reference list. */
    public function testTheCommunityListsAreImportedOnlyWhenAsked(): void
    {
        $this->write('b_ok.txt', "# court\n// Units (3)\n3 Corpo Security\n");
        $community = $this->project.CyberpunkImportDecksCommand::COMMUNITY_DIR;
        mkdir($community);
        file_put_contents($community.'/own.txt', "# commun\n// Units (3)\n3 Corpo Security\n");
        file_put_contents($community.'/same.txt', "# court\n// Units (2)\n2 Riot Shield\n");
        try {
            $default = $this->display($this->execute([]));
            $asked = $this->execute(['--community' => true]);
        } finally {
            array_map('unlink', glob($community.'/*') ?: []);
            rmdir($community);
        }

        self::assertStringContainsString('1 liste(s) importées', $default);
        self::assertSame(Command::FAILURE, $asked->getStatusCode());
        self::assertStringContainsString('own.txt commun created', $this->display($asked));
        self::assertStringContainsString('nom déjà déclaré par b_ok.txt', $this->display($asked));
    }

    public function testEveryTrackedListImportsAndIsLegal(): void
    {
        $tester = $this->execute([], \dirname(__DIR__, 4));

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        $display = $this->display($tester);
        self::assertStringNotContainsString('illégal', $display);
        self::assertStringNotContainsString('[fail]', $display);
        self::assertStringNotContainsString('[open]', $display);

        // Every tracked file is a row of its own, imported and legal — the reference deck and the pool of E4/4.3.
        $files = glob(\dirname(__DIR__, 4).CyberpunkImportDecksCommand::DECKS_DIR.'/*.txt') ?: [];
        self::assertGreaterThanOrEqual(8, \count($files));
        self::assertStringContainsString(\sprintf('%d liste(s) importées', \count($files)), $display);
        foreach ($files as $file) {
            self::assertMatchesRegularExpression(
                '/'.preg_quote(basename($file), '/').' .+ created 3 \d+ (0|7) légal \((7|8) lignes\)/',
                $display,
            );
        }
        self::assertSame(8, substr_count($display, '[pass] 1.7.1 — Sideboard: 7 card(s)'));
    }

    /** @param array<string, mixed> $options */
    private function execute(array $options, ?string $project = null): CommandTester
    {
        /** @var DeckRepository $decks */
        $decks = $this->entityManager->getRepository(Deck::class);
        $importer = new CyberpunkDeckImporter(
            $this->entityManager,
            $decks,
            new CyberpunkDeckCardResolver($this->entityManager),
        );
        $legality = static::getContainer()->get(CyberpunkDeckLegality::class);
        \assert($legality instanceof CyberpunkDeckLegality);
        $tester = new CommandTester(new CyberpunkImportDecksCommand(
            $this->games(),
            $this->entityManager,
            new CyberpunkDeckListParser(),
            $importer,
            $legality,
            $project ?? $this->project,
        ));
        $tester->execute($options);

        return $tester;
    }

    /** The display on one line per row, its runs of spaces collapsed, so that a table row reads as one string. */
    private function display(CommandTester $tester): string
    {
        return (string) preg_replace('/[ \t]+/', ' ', $tester->getDisplay());
    }

    private function write(string $file, string $text): void
    {
        file_put_contents($this->project.CyberpunkImportDecksCommand::DECKS_DIR.'/'.$file, $text);
    }

    private function games(): GameRepository
    {
        $games = $this->entityManager->getRepository(Game::class);

        return $games;
    }

    private function decks(): DeckRepository
    {
        $decks = $this->entityManager->getRepository(Deck::class);

        return $decks;
    }
}
