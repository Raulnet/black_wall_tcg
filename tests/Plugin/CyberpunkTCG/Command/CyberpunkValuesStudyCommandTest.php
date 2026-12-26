<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\SimulationCampaignStatus;
use App\Plugin\CyberpunkTCG\Command\CyberpunkValuesStudyCommand;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Simulation\Values\CampaignValues;
use App\Plugin\CyberpunkTCG\Simulation\Values\CyberpunkValuesReading;
use App\Plugin\CyberpunkTCG\Simulation\Values\DeclaredValues;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\DeckCurvesPage;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\StudyCampaigns;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `cyberpunk:values:study` on the test database (cyberpunk E16/5.2). No game is played: the nine rows it finds hold a
 * tracked synthesis of 36 games, its pages go to a temporary directory, and `tearDown()` rolls everything back.
 */
final class CyberpunkValuesStudyCommandTest extends KernelTestCase
{
    private const string PLAYED = __DIR__.'/../../../../native/cyberpunk/tests/campaign-values-vector.json';

    private EntityManagerInterface $manager;

    private Game $game;

    private CommandTester $tester;

    private string $directory;

    protected function setUp(): void
    {
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($manager instanceof EntityManagerInterface);
        $this->manager = $manager;
        $game = $manager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (null === $game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        $manager->getConnection()->beginTransaction();
        $root = sys_get_temp_dir().'/values-study-'.bin2hex(random_bytes(4));
        $this->directory = $root.'/src/Plugin/CyberpunkTCG/document/study/values/';
        mkdir($this->directory, 0o777, true);
        $games = static::getContainer()->get(GameRepository::class);
        $campaigns = static::getContainer()->get(StudyCampaigns::class);
        \assert($games instanceof GameRepository && $campaigns instanceof StudyCampaigns);
        $reading = new CyberpunkValuesReading(new DeclaredValues());
        $this->tester = new CommandTester(new CyberpunkValuesStudyCommand($root, $games, $campaigns, $reading));
    }

    protected function tearDown(): void
    {
        if ($this->manager->getConnection()->isTransactionActive()) {
            $this->manager->getConnection()->rollBack();
        }
        if (isset($this->directory)) {
            array_map(unlink(...), glob($this->directory.'*.md') ?: []);
        }
        parent::tearDown();
    }

    public function test_it_names_the_campaigns_the_database_lacks_and_writes_nothing(): void
    {
        $this->store(['yyr']);

        self::assertSame(Command::FAILURE, $this->tester->execute([]));
        self::assertStringContainsString('gig_control_ggy', $this->tester->getDisplay());
        self::assertStringNotContainsString('yyr,', $this->tester->getDisplay());
        self::assertSame([], glob($this->directory.'*.md'));
    }

    public function test_it_writes_one_page_per_list_then_checks_them(): void
    {
        $decks = array_keys(StudyCampaigns::configurations());
        $this->store($decks);

        self::assertSame(Command::FAILURE, $this->tester->execute(['--check' => true]));
        self::assertSame([], glob($this->directory.'*.md'));
        self::assertSame(Command::SUCCESS, $this->tester->execute([]));
        self::assertCount(\count($decks) + 1, glob($this->directory.'*.md') ?: []);
        self::assertSame(Command::SUCCESS, $this->tester->execute(['--check' => true]));

        file_put_contents($this->directory.'yyr.md', 'retouchée', \FILE_APPEND);

        self::assertSame(Command::FAILURE, $this->tester->execute(['--check' => true]));
        self::assertStringContainsString('yyr.md', $this->tester->getDisplay());
        self::assertStringEndsWith('retouchée', (string) file_get_contents($this->directory.'yyr.md'));
    }

    /**
     * The pool of the study is its nine campaigns, whether they carry its scenario or not: the pages are the same
     * bytes, with the campaigns of others beside them, and the route serves each campaign of the scenario what they print.
     */
    public function test_the_scenario_of_the_study_changes_no_page(): void
    {
        $decks = array_keys(StudyCampaigns::configurations());
        $this->store($decks);
        $this->tester->execute([]);
        $alone = $this->written();
        $this->manager->getConnection()->executeStatement('DELETE FROM simulation_campaigns');

        $this->store($decks, 'nine-lists-values');
        $this->store(['yyr'], 'another', 12);
        $this->store(['yyr'], null, 12);
        self::assertSame(Command::SUCCESS, $this->tester->execute(['--check' => true]));
        self::assertSame($alone, $this->written());

        $values = static::getContainer()->get(CampaignValues::class);
        $campaigns = static::getContainer()->get(SimulationCampaignRepository::class);
        \assert($values instanceof CampaignValues && $campaigns instanceof SimulationCampaignRepository);
        $game = $this->manager->find(Game::class, $this->game->getId());
        \assert($game instanceof Game);
        $studied = array_filter(
            $campaigns->summaries($game),
            static fn (array $campaign): bool => 'nine-lists-values' === $campaign['scenario'],
        );
        self::assertCount(9, $studied);
        foreach ($studied as $campaign) {
            $deck = $campaign['configuration']['deck'];
            $served = ['levels' => []];
            foreach (CampaignValues::LEVELS as $level) {
                $answer = $values->of($game, $campaign, $level);
                self::assertNotNull($answer['reading']);
                self::assertSame(9, $answer['reading']['pool']['members']);
                self::assertEqualsCanonicalizing($decks, $answer['scenario']['decks']);
                $served = [...$answer['reading'], 'levels' => $served['levels'] + $answer['reading']['levels']];
            }
            self::assertSame($alone[$deck.'.md'], DeckCurvesPage::of($deck, $served));
        }
    }

    /** @return array<string, string> the pages, by name */
    private function written(): array
    {
        $pages = [];
        foreach (glob($this->directory.'*.md') ?: [] as $file) {
            $pages[basename($file)] = (string) file_get_contents($file);
        }

        return $pages;
    }

    /**
     * Each list with a Power of its own: nine times the same synthesis would hide a pool that is not the right one.
     *
     * @param list<string> $decks
     */
    private function store(array $decks, ?string $scenario = null, int $seed = StudyCampaigns::SEED): void
    {
        $vector = json_decode((string) file_get_contents(self::PLAYED), true, 512, \JSON_THROW_ON_ERROR);
        foreach ($decks as $rank => $deck) {
            $synthesis = $vector['synthesis'];
            foreach ($synthesis['opponents'] as &$opponent) {
                foreach ($opponent['values'] as &$row) {
                    foreach ($row['deck']['ownTurnEnd'] as &$line) {
                        $line['attackPower']['sum'] *= $rank + 1;
                        $line['attackPower']['squares'] *= ($rank + 1) ** 2;
                    }
                }
            }
            unset($opponent, $row, $line);
            $configuration = StudyCampaigns::configurations()[$deck];
            $campaign = (new SimulationCampaign($this->game, $configuration, $seed, $scenario))
                ->setSynthesis($synthesis)
                ->setStatus(SimulationCampaignStatus::Finished);
            $this->manager->persist($campaign);
        }
        $this->manager->flush();
        $this->manager->clear();
        $this->game = $this->manager->find(Game::class, $this->game->getId()) ?? self::fail('No game.');
    }
}
