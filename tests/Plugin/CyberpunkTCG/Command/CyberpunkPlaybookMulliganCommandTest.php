<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\SimulationCampaignStatus;
use App\Plugin\CyberpunkTCG\Command\CyberpunkPlaybookMulliganCommand;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Playbook\BookFiles;
use App\Plugin\CyberpunkTCG\Playbook\BookReader;
use App\Plugin\CyberpunkTCG\Playbook\DiscardedPlays;
use App\Plugin\CyberpunkTCG\Playbook\PlayLibrary;
use App\Plugin\CyberpunkTCG\Playbook\StoredLibraryCampaigns;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;
use App\Repository\GameRepository;
use App\Tests\Plugin\CyberpunkTCG\Playbook\ShortCampaign;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

/**
 * `cyberpunk:playbook:mulligan` on the test database (cyberpunk E18/3.3): the tracked short campaign, and a book of
 * it in a temporary directory. `tearDown()` rolls everything back.
 */
final class CyberpunkPlaybookMulliganCommandTest extends KernelTestCase
{
    private const string SCENARIO = 'playbook-mulligan-test';

    private EntityManagerInterface $manager;

    private Game $game;

    private string $root;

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
        $this->root = sys_get_temp_dir().'/playbook-mulligan-'.bin2hex(random_bytes(4));
        $this->tester = new CommandTester(new CyberpunkPlaybookMulliganCommand(
            $this->service(GameRepository::class),
            $this->service(StoredLibraryCampaigns::class),
            new BookReader(new BookFiles($this->root), $this->service(CyberpunkCampaignLists::class)),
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

    public function testItConfrontsAListHandByHandAndWritesNothing(): void
    {
        $this->book(true);
        $written = $this->files();
        $once = $this->runs(Command::SUCCESS, ['list' => ShortCampaign::STUDIED]);
        self::assertStringContainsString('tous, premier du livre 31 128 0 11 20 15 (75 %) 11 (55 %) 2 3', $once);
        self::assertStringContainsString('Main par main, tous adversaires, premier', $once);
        self::assertStringContainsString('. DÉSACCORD : dit ', $once);
        self::assertSame($once, $this->runs(Command::SUCCESS, ['list' => ShortCampaign::STUDIED]));

        $against = $this->runs(Command::SUCCESS, ['list' => ShortCampaign::STUDIED, '--opponent' => 'bbg']);
        self::assertStringContainsString('Main par main, bbg, second', $against);
        self::assertStringNotContainsString('rrg, premier', $against);

        // Without a list, the counts alone.
        $all = $this->runs(Command::SUCCESS, []);
        self::assertStringContainsString('Le mulligan de yyr_river, calculé et mesuré', $all);
        self::assertStringNotContainsString('Main par main', $all);
        self::assertSame($written, $this->files());
    }

    public function testWhatItCannotReadIsSaid(): void
    {
        $this->book(false);
        $list = ['list' => ShortCampaign::STUDIED];
        self::assertStringContainsString('ne sont pas en base', $this->runs(Command::FAILURE, $list));
        self::assertStringContainsString(
            'contre `yyy`. Elle a joué contre : bbg, rrg.',
            $this->runs(Command::FAILURE, $list + ['--opponent' => 'yyy']),
        );
        $this->runs(Command::INVALID, ['--opponent' => 'bbg']);
        $this->runs(Command::FAILURE, ['list' => 'not-a-list']);
    }

    public function testABookWithoutAHandIsSaid(): void
    {
        $campaign = ShortCampaign::played();
        $this->write($campaign);
        self::assertStringContainsString('Aucune main de départ', $this->runs(Command::FAILURE, []));
    }

    /** @param bool $stored whether the campaign it cites is in the database */
    private function book(bool $stored): void
    {
        $campaign = ShortCampaign::dealing(game: $this->game, scenario: self::SCENARIO);
        $this->write($campaign);
        if ($stored) {
            $campaign->setStatus(SimulationCampaignStatus::Finished);
            $this->manager->persist($campaign);
            $this->manager->flush();
        }
    }

    private function write(SimulationCampaign $campaign): void
    {
        $book = [
            BookFiles::playbook(ShortCampaign::STUDIED) => ShortCampaign::playbook([$campaign]),
            BookFiles::LIBRARY => (new PlayLibrary())->of([$campaign], DiscardedPlays::none()),
        ];
        foreach ($book as $file => $of) {
            (new Filesystem())->dumpFile($this->root.'/'.$file, json_encode($of, \JSON_THROW_ON_ERROR));
        }
    }

    /** @return array<string, string|null> */
    private function files(): array
    {
        $files = new BookFiles($this->root);
        $text = [];
        foreach ([...$files->playbooks(), BookFiles::LIBRARY, BookFiles::INDEX] as $file) {
            $text[$file] = $files->text($file);
        }

        return $text;
    }

    /** @param array<string, mixed> $input */
    private function runs(int $status, array $input): string
    {
        self::assertSame($status, $this->tester->execute($input), $this->tester->getDisplay());

        return (string) preg_replace('/\s+/', ' ', $this->tester->getDisplay());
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
