<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\SimulationCampaignStatus;
use App\Plugin\CyberpunkTCG\Command\CyberpunkPlaybookDeriveCommand;
use App\Plugin\CyberpunkTCG\Command\CyberpunkPlaybookShowCommand;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Playbook\BookFiles;
use App\Plugin\CyberpunkTCG\Playbook\BookReader;
use App\Plugin\CyberpunkTCG\Playbook\DiscardedPlaysFile;
use App\Plugin\CyberpunkTCG\Playbook\PlayLibrary;
use App\Plugin\CyberpunkTCG\Playbook\StoredBook;
use App\Plugin\CyberpunkTCG\Playbook\StoredDeckPlaybooks;
use App\Plugin\CyberpunkTCG\Playbook\StoredLibraryCampaigns;
use App\Plugin\CyberpunkTCG\Playbook\WrittenIndex;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboIndex;
use App\Plugin\CyberpunkTCG\Simulation\Combos\DeckAccess;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;
use App\Plugin\CyberpunkTCG\Simulation\PlaybookSeries\BookPlays;
use App\Repository\GameRepository;
use App\Tests\Plugin\CyberpunkTCG\Playbook\ShortCampaign;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

/**
 * `cyberpunk:playbook:derive` on the test database (cyberpunk E17/4.1), then `cyberpunk:playbook:show` on what it
 * wrote. No game is played: the rows hold the tracked short campaign, the book goes to a temporary directory, and
 * `tearDown()` rolls everything back.
 */
final class CyberpunkPlaybookDeriveCommandTest extends KernelTestCase
{
    private const string OTHER = 'yyr';

    private EntityManagerInterface $manager;

    private Game $game;

    private string $root;

    private string $scenario;

    private CommandTester $tester;

    protected function setUp(): void
    {
        $this->manager = $this->service(EntityManagerInterface::class);
        $game = $this->manager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (null === $game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        $this->manager->getConnection()->beginTransaction();
        $this->root = sys_get_temp_dir().'/playbook-derive-'.bin2hex(random_bytes(4));
        $lists = $this->service(CyberpunkCampaignLists::class);
        $this->scenario = \sprintf('playbook-%d-lists', \count($lists->tracked()));
        mkdir(\dirname($this->path(BookFiles::playbook('community/x'))), 0o777, true);
        mkdir(\dirname($this->path(BookFiles::LIBRARY)), 0o777, true);
        $this->discard([]);
        $files = new BookFiles($this->root);
        $discarded = new DiscardedPlaysFile($this->root, $lists, $this->service(DeckAccess::class));
        $this->tester = new CommandTester(new CyberpunkPlaybookDeriveCommand(
            $this->service(GameRepository::class),
            $this->service(SimulationCampaignRepository::class),
            $lists,
            new StoredBook(
                $this->service(StoredLibraryCampaigns::class),
                $discarded,
                new PlayLibrary(),
                $this->service(StoredDeckPlaybooks::class),
            ),
            new WrittenIndex(new BookReader($files, $lists), $discarded),
            $files,
        ));
    }

    protected function tearDown(): void
    {
        if ($this->manager->getConnection()->isTransactionActive()) {
            $this->manager->getConnection()->rollBack();
        }
        if (isset($this->root)) {
            (new Filesystem())->remove($this->root);
        }
        parent::tearDown();
    }

    public function testItWritesTheBookOnceAndTheSameCampaignsChangeNoFile(): void
    {
        $this->store(ShortCampaign::STUDIED);
        $this->store(self::OTHER, 13);

        $this->derives(Command::FAILURE, ['--check' => true], '4 fichier(s) ne sont pas');
        $this->derives(Command::SUCCESS, ['--dry-run' => true], '4 fichier(s) changeraient');
        self::assertSame([], $this->written());

        $this->derives(Command::SUCCESS, [], '4 fichier(s) changés');
        $book = $this->written();
        self::assertSame(
            [
                BookFiles::playbook(self::OTHER),
                BookFiles::playbook(ShortCampaign::STUDIED),
                BookFiles::LIBRARY,
                BookFiles::INDEX,
            ],
            array_keys($book),
        );
        $this->derives(Command::SUCCESS, [], 'aucun fichier ne change');
        self::assertSame($book, $this->written());
        $this->derives(Command::SUCCESS, ['--check' => true], 'sont ceux que les campagnes en base donnent');

        // The second pass of the series reads what was written.
        self::assertNotSame([], (new BookPlays($this->root, $this->service(DeckAccess::class)))->all());
    }

    public function testCheckFailsOnAFileTouchedByHandAndLeavesItSo(): void
    {
        $this->store(ShortCampaign::STUDIED);
        $this->derives(Command::SUCCESS, []);
        foreach ([BookFiles::LIBRARY, BookFiles::INDEX, BookFiles::playbook(ShortCampaign::STUDIED)] as $file) {
            $text = (string) file_get_contents($this->path($file));
            file_put_contents($this->path($file), $text.' ');

            $this->derives(Command::FAILURE, ['--check' => true], '1 fichier(s) ne sont pas');
            self::assertSame($text.' ', file_get_contents($this->path($file)));
            file_put_contents($this->path($file), $text);
        }
        $this->derives(Command::SUCCESS, ['--check' => true]);
    }

    public function testAPlaybookNoCampaignStudiesAnyMoreIsRemoved(): void
    {
        $this->store(ShortCampaign::STUDIED);
        $gone = [BookFiles::playbook('gone'), BookFiles::playbook('community/gone')];
        foreach ($gone as $file) {
            file_put_contents($this->path($file), "{}\n");
        }

        $this->derives(Command::FAILURE, ['--check' => true], $gone[1].' — en trop');
        self::assertFileExists($this->path($gone[0]));
        $this->derives(Command::SUCCESS, []);
        self::assertFileDoesNotExist($this->path($gone[0]));
        self::assertFileDoesNotExist($this->path($gone[1]));
    }

    public function testOneListDerivesTheLibraryTooAndNamesTheOnesLeftBehind(): void
    {
        $this->store(ShortCampaign::STUDIED);
        $this->store(self::OTHER, 13);
        $this->derives(Command::SUCCESS, []);
        $before = $this->written();
        $this->derives(Command::SUCCESS, ['--deck' => ShortCampaign::STUDIED], 'aucun fichier ne change');
        self::assertStringNotContainsString('ne sortent pas de cette bibliothèque', $this->said());

        $this->discardFirst();
        $this->derives(Command::SUCCESS, ['--deck' => ShortCampaign::STUDIED], 'ne sortent pas de cette bibliothèque');
        self::assertStringContainsString('* '.BookFiles::playbook(self::OTHER), $this->said());
        $after = $this->written();
        self::assertNotSame($before[BookFiles::LIBRARY], $after[BookFiles::LIBRARY]);
        self::assertStringContainsString('"state":"discarded"', $after[BookFiles::LIBRARY]);
        self::assertSame($before[BookFiles::playbook(self::OTHER)], $after[BookFiles::playbook(self::OTHER)]);
        $this->derives(Command::SUCCESS, ['--check' => true, '--deck' => ShortCampaign::STUDIED]);
        $this->derives(Command::FAILURE, ['--check' => true], '1 fichier(s) ne sont pas');

        $this->derives(Command::FAILURE, ['--deck' => 'ola_rrg'], 'Elles étudient : yyr, yyr_river');
    }

    /** Once the campaigns are gone from the database: the same index, from the library on the disk. */
    public function testTheIndexAloneIsWrittenFromTheLibraryWithoutACampaign(): void
    {
        $this->derives(Command::FAILURE, ['--index' => true], 'Aucun livre n\'est écrit');
        $this->store(ShortCampaign::STUDIED);
        $this->derives(Command::SUCCESS, []);
        $book = $this->written();
        $this->manager->getConnection()->executeStatement('DELETE FROM simulation_campaigns');
        $this->derives(Command::FAILURE, [], 'Aucune campagne finie');

        unlink($this->path(BookFiles::INDEX));
        $this->derives(Command::FAILURE, ['--index' => true, '--check' => true], 'ce que la bibliothèque écrite donne');
        $this->derives(Command::SUCCESS, ['--index' => true], '1 fichier(s) changés');
        self::assertSame($book, $this->written());
        $this->derives(Command::SUCCESS, ['--index' => true, '--check' => true]);

        $this->discardFirst();
        $this->derives(Command::FAILURE, ['--index' => true], 'ne porte pas les plays écartés');
        $this->derives(Command::INVALID, ['--index' => true, '--deck' => self::OTHER], 'sans `--deck`');
        self::assertSame($book, $this->written());
    }

    /** What stops it says what to do, and nothing is written. */
    public function testAnErrorSaysWhatToDoAndWritesNothing(): void
    {
        $this->derives(Command::FAILURE, [], 'make cyberpunk-playbook-series');
        $this->store(ShortCampaign::STUDIED, scenario: 'another');
        $this->derives(Command::FAILURE, [], 'Il y en a sous : another (`--scenario=`)');
        $this->derives(Command::SUCCESS, ['--scenario' => 'another', '--dry-run' => true]);

        $this->store(ShortCampaign::STUDIED, indexed: false);
        $this->derives(Command::FAILURE, [], '`make cyberpunk-combos-index`');
        $this->store(self::OTHER, 13, settings: ['behaviours' => ['deck' => 'mcts', 'opponent' => 'baseline']]);
        $this->derives(Command::FAILURE, [], '`mcts` contre `baseline`');
        self::assertStringContainsString('supprimer cette campagne de la base', $this->said());

        unlink($this->path(DiscardedPlaysFile::FILE));
        $this->derives(Command::FAILURE, [], 'Le fichier des plays écartés manque');
        self::assertSame([], $this->written());
    }

    public function testTheBookIsShownFromItsFiles(): void
    {
        $this->store(ShortCampaign::STUDIED);
        $show = new CommandTester(new CyberpunkPlaybookShowCommand(new BookFiles($this->root)));
        self::assertSame(Command::FAILURE, $show->execute(['list' => ShortCampaign::STUDIED]));
        self::assertStringContainsString('make cyberpunk-playbook-derive', $show->getDisplay());
        $this->derives(Command::SUCCESS, []);

        $asked = ['list' => ShortCampaign::STUDIED, '--opponent' => 'bbg', '--position' => 'first'];
        self::assertSame(Command::SUCCESS, $show->execute($asked));
        $shown = $show->getDisplay();
        self::assertStringContainsString('Contre bbg, en jouant premier : 4 parties, 3 victoires', $shown);
        self::assertStringNotContainsString('Contre rrg', $shown);
        self::assertStringNotContainsString('en jouant second', $shown);
        self::assertSame(Command::FAILURE, $show->execute(['--opponent' => 'ggg'] + $asked));
        self::assertStringContainsString('n\'a joué cette liste contre `ggg`', $show->getDisplay());
        self::assertSame(Command::INVALID, $show->execute(['--position' => 'third'] + $asked));
    }

    /**
     * Cyberpunk E18/2.6: the sums are written, held by `--check`, and shown as what a chain brings and costs; a playbook
     * derived without them shows nothing of it.
     */
    public function testWhatAChainBringsInIsWrittenHeldAndShown(): void
    {
        $this->store(ShortCampaign::STUDIED);
        $this->derives(Command::SUCCESS, []);
        $show = new CommandTester(new CyberpunkPlaybookShowCommand(new BookFiles($this->root)));
        $asked = ['list' => ShortCampaign::STUDIED, '--opponent' => 'bbg', '--position' => 'first'];
        self::assertSame(Command::SUCCESS, $show->execute($asked));
        self::assertStringNotContainsString('apporte', $show->getDisplay());

        $this->keep(ShortCampaign::gaining(seed: 13, game: $this->game, scenario: $this->scenario));
        $this->derives(Command::SUCCESS, []);
        $file = BookFiles::playbook(ShortCampaign::STUDIED);
        $text = $this->written()[$file];
        self::assertStringContainsString('"format": "2.3"', $text);
        foreach ($this->written() as $derived) {
            self::assertStringNotContainsString('apporte', $derived);
            self::assertStringNotContainsString('"label"', $derived);
        }
        self::assertSame(Command::SUCCESS, $show->execute($asked));
        $shown = $show->getDisplay();
        self::assertStringContainsString('apporte : gagne des cartes (30), gagne de la Power (20)', $shown);
        self::assertStringContainsString('coûte : laisse l\'adversaire gagner des cartes (35)', $shown);
        self::assertStringContainsString('Sans ces deux listes : 5 play(s) joués', $shown);

        $touched = str_replace('"cardsGained":{"total":6,', '"cardsGained":{"total":7,', $text);
        self::assertNotSame($text, $touched);
        file_put_contents($this->path($file), $touched);
        $this->derives(Command::FAILURE, ['--check' => true], '1 fichier(s) ne sont pas');
        self::assertSame($touched, $this->written()[$file]);
    }

    /**
     * Cyberpunk E18/2.7: `--dry-run` says which campaigns each list is derived from and which are left, `--check` holds the
     * same choice, and a list that was replayed cites its second pass alone.
     */
    public function testAReplayedListIsDerivedFromItsSecondPassAloneAndDryRunSaysSo(): void
    {
        $first = $this->keep(ShortCampaign::played(game: $this->game, scenario: $this->scenario));
        $other = $this->keep(ShortCampaign::faced(game: $this->game, scenario: $this->scenario));
        $this->derives(Command::SUCCESS, ['--dry-run' => true], "yyr_river {$first} {$other} —");
        self::assertStringContainsString("hanako_control_bbg {$other} {$first} —", $this->said());
        self::assertStringContainsString('Dans aucun playbook : —.', $this->said());

        $left = $this->keep(ShortCampaign::played(seed: 13, game: $this->game, scenario: $this->scenario));
        $second = $this->keep(ShortCampaign::replayed(game: $this->game, scenario: $this->scenario));
        $this->derives(Command::SUCCESS, ['--dry-run' => true], "yyr_river {$second}* — {$first}, {$left}");
        self::assertStringContainsString("hanako_control_bbg {$other} {$first} —", $this->said());
        self::assertStringContainsString("Dans aucun playbook : {$left}.", $this->said());
        self::assertSame([], $this->written());
        $this->derives(Command::SUCCESS, ['--dry-run' => true, '--deck' => ShortCampaign::STUDIED], "{$second}*");
        self::assertStringNotContainsString('Dans aucun playbook', $this->said());

        $this->derives(Command::SUCCESS, []);
        self::assertStringNotContainsString('seconde passe', $this->said());
        $this->derives(Command::SUCCESS, ['--check' => true], 'sont ceux que les campagnes en base donnent');
        $written = $this->written();
        $library = json_decode($written[BookFiles::LIBRARY], true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame([12, 12, 13, 1001], array_column($library['campaigns'], 'seed'));
        $river = json_decode($written[BookFiles::playbook(ShortCampaign::STUDIED)], true, 512, \JSON_THROW_ON_ERROR);
        foreach ($river['matchups'] as $matchup) {
            foreach (['first', 'second'] as $position) {
                self::assertSame([$library['campaigns'][3]['id']], array_column($matchup[$position]['campaigns'], 'id'));
            }
        }
    }

    /**
     * Cyberpunk E18/3.1: the plans are written, held by `--check` and shown; `--dry-run` names the campaign whose
     * journeys were read with other names.
     */
    public function testThePlansOfAListAreWrittenHeldAndShown(): void
    {
        $first = $this->keep(ShortCampaign::planning(game: $this->game, scenario: $this->scenario));
        $this->derives(Command::SUCCESS, ['--dry-run' => true], "yyr_river {$first}* — —");
        self::assertStringNotContainsString('Les plans de', $this->said());
        $this->derives(Command::SUCCESS, []);
        $this->derives(Command::SUCCESS, ['--check' => true], 'sont ceux que les campagnes en base donnent');
        $file = BookFiles::playbook(ShortCampaign::STUDIED);
        $text = $this->written()[$file];
        self::assertArrayHasKey('plans', json_decode($text, true, 512, \JSON_THROW_ON_ERROR));

        $show = new CommandTester(new CyberpunkPlaybookShowCommand(new BookFiles($this->root)));
        $asked = ['list' => ShortCampaign::STUDIED, '--opponent' => 'bbg', '--position' => 'first'];
        self::assertSame(Command::SUCCESS, $show->execute($asked));
        $shown = (string) preg_replace('/\s+/', ' ', $show->getDisplay());
        self::assertStringContainsString('Le plan par défaut, tous adversaires confondus, ', $shown);
        self::assertStringContainsString('7 plan(s) écrits, dont 0 joués dans une seule partie', $shown);
        self::assertStringContainsString('tenue 2, DRIFT 0, BREAK 2, fin 0', $shown);
        self::assertStringContainsString('tenue —, DRIFT 0, BREAK 1, fin 1', $shown);

        $touched = str_replace('"startTurn":{"total":', '"startTurn":{"total":1', $text);
        self::assertNotSame($text, $touched);
        file_put_contents($this->path($file), $touched);
        $this->derives(Command::FAILURE, ['--check' => true], '1 fichier(s) ne sont pas');

        $settings = ShortCampaign::planning()->getConfiguration();
        $other = $this->keep(ShortCampaign::planning(null, 6, [
            'behaviours' => $settings['behaviours'],
            'journeyPlays' => \array_slice($settings['journeyPlays'], 1),
        ], $this->game, $this->scenario));
        $this->derives(
            Command::SUCCESS,
            ['--dry-run' => true],
            "Les plans de yyr_river ne lisent pas {$first}* : d'autres plays nommés, ou jouée autrement.",
        );
        self::assertStringContainsString("yyr_river {$first}*, {$other}* — —", $this->said());
    }

    /** Cyberpunk E18/3.2: the weights are written, held by `--check` and shown, against an opponent and all of them. */
    public function testTheOpeningHandOfAListIsWrittenHeldAndShown(): void
    {
        $this->keep(ShortCampaign::dealing(game: $this->game, scenario: $this->scenario));
        $this->derives(Command::SUCCESS, []);
        $this->derives(Command::SUCCESS, ['--check' => true], 'sont ceux que les campagnes en base donnent');
        $file = BookFiles::playbook(ShortCampaign::STUDIED);
        $text = $this->written()[$file];
        $hands = json_decode($text, true, 512, \JSON_THROW_ON_ERROR)['hands'];

        $show = new CommandTester(new CyberpunkPlaybookShowCommand(new BookFiles($this->root)));
        $asked = ['list' => ShortCampaign::STUDIED, '--opponent' => 'bbg', '--position' => 'first'];
        self::assertSame(Command::SUCCESS, $show->execute($asked));
        $shown = (string) preg_replace('/\s+/', ' ', $show->getDisplay());
        $redraw = str_replace(['.', '-'], [',', '−'], \sprintf('%.2f', $hands['matchups'][0]['first']['redraw']));
        self::assertStringContainsString(
            "La main de départ : 31 mains gardées, 32 parties, 9 victoires. Une repioche vaut {$redraw}.",
            $shown,
        );
        self::assertStringContainsString('31 mains gardées, 64 parties, 26 victoires', $shown);
        self::assertStringContainsString('La main ultime du premier plan : ', $shown);

        file_put_contents($this->path($file), preg_replace('/"weight":-?\d/', '"weight":9', $text, 1));
        $this->derives(Command::FAILURE, ['--check' => true], '1 fichier(s) ne sont pas');
    }

    /** @param array<string, mixed> $options */
    private function derives(int $status, array $options, string $saying = ''): void
    {
        self::assertSame($status, $this->tester->execute($options), $this->tester->getDisplay());
        self::assertStringContainsString($saying, $this->said());
    }

    private function said(): string
    {
        return (string) preg_replace('/\s+/', ' ', $this->tester->getDisplay());
    }

    /** @param array<string, mixed> $settings */
    private function store(
        string $deck,
        int $seed = 12,
        ?string $scenario = null,
        bool $indexed = true,
        array $settings = [],
    ): void {
        $this->keep(ShortCampaign::played(
            seed: $seed,
            settings: ['deck' => $deck] + $settings,
            game: $this->game,
            scenario: $scenario ?? $this->scenario,
        ), $indexed);
    }

    /** @return int its number in the database */
    private function keep(SimulationCampaign $campaign, bool $indexed = true): int
    {
        $campaign->setStatus(SimulationCampaignStatus::Finished);
        $this->manager->persist($campaign);
        $this->manager->flush();
        if ($indexed) {
            $index = $this->service(ComboIndex::class);
            $index->write($campaign, $index->derived($campaign));
        }
        $this->manager->clear();
        $this->game = $this->manager->find(Game::class, $this->game->getId()) ?? self::fail('No game.');

        return (int) $campaign->getId();
    }

    /** The first chain of the library, set aside for every deck. */
    private function discardFirst(): void
    {
        $text = (string) file_get_contents($this->path(BookFiles::LIBRARY));
        $play = json_decode($text, true, 512, \JSON_THROW_ON_ERROR)['plays'][0];
        $this->discard([[
            'cards' => $play['cards'],
            'links' => $play['links'],
            'lists' => 'all',
            'reason' => 'Pour le test.',
        ]]);
    }

    /** @param list<array<string, mixed>> $entries */
    private function discard(array $entries): void
    {
        file_put_contents(
            $this->path(DiscardedPlaysFile::FILE),
            json_encode(['format' => '1.0', 'discarded' => $entries], \JSON_THROW_ON_ERROR),
        );
    }

    /** @return array<string, string> the derived files, by path */
    private function written(): array
    {
        $files = new BookFiles($this->root);
        $written = [];
        foreach ([...$files->playbooks(), BookFiles::LIBRARY, BookFiles::INDEX] as $file) {
            $written[$file] = $files->text($file);
        }

        return array_filter($written, static fn (?string $text): bool => null !== $text);
    }

    private function path(string $file): string
    {
        return $this->root.'/'.$file;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $class): object
    {
        $service = self::getContainer()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
