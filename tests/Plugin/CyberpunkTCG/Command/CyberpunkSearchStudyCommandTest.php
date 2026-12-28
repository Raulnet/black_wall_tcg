<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\Service\SimulationCampaignLauncher;
use App\Core\Simulation\Service\SimulationCampaignService;
use App\Plugin\CyberpunkTCG\Command\CyberpunkSearchStudyCommand;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;
use App\Plugin\CyberpunkTCG\Simulation\SearchStudy\StudyCampaigns;
use App\Repository\GameRepository;
use App\Tests\Plugin\CyberpunkTCG\Simulation\CampaignProvider;
use App\Tests\Plugin\CyberpunkTCG\Support\RequiresTheEngine;
use Doctrine\ORM\EntityManagerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\Service\ResetInterface;

/**
 * `cyberpunk:search:study` on the test database and the real service (cyberpunk E15/5.1). The service plays; only what
 * it says of its settings is written here, one game per pair and three playouts per decision. The pages go to a
 * temporary directory, and `tearDown()` rolls everything back.
 */
final class CyberpunkSearchStudyCommandTest extends KernelTestCase
{
    use RequiresTheEngine;

    private const array PAIR = ['--deck' => 'yyr_river', '--opponent' => 'hanako_control_bbg', '--pause' => '0'];

    private EntityManagerInterface $manager;

    private CommandTester $tester;

    private string $directory;

    private int $gamesPerPair = 1;

    protected function setUp(): void
    {
        $manager = $this->service(EntityManagerInterface::class);
        $this->manager = $manager;
        if (null === $manager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG])) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $manager->getConnection()->beginTransaction();
        $root = sys_get_temp_dir().'/search-study-'.bin2hex(random_bytes(4));
        $this->directory = $root.'/src/Plugin/CyberpunkTCG/document/study/search/';
        mkdir($this->directory, 0o777, true);
        $http = $this->engine();
        $campaigns = $this->service(SimulationCampaignRepository::class);
        $resetter = static::getContainer()->get('services_resetter');
        \assert($resetter instanceof ResetInterface);
        $this->tester = new CommandTester(new CyberpunkSearchStudyCommand(
            $root,
            $this->service(GameRepository::class),
            $campaigns,
            $this->service(StudyCampaigns::class),
            new SimulationCampaignLauncher(
                new SimulationCampaignService([CampaignProvider::on($http)], $campaigns),
                $manager,
                $this->service(EventDispatcherInterface::class),
            ),
            $this->service(CyberpunkCampaignLists::class),
            new NativeEngineClient($http),
            $resetter,
        ));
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

    public function test_the_three_scenarios_are_played_once_replayed_and_tabulated(): void
    {
        self::assertSame(Command::SUCCESS, $this->study('play', ['--limit' => '1'] + self::PAIR));
        self::assertSame(['ten-lists-mcts-mcts'], $this->scenarios());

        // Stopped after one: the two others are what is left.
        self::assertSame(Command::SUCCESS, $this->study('play', self::PAIR));
        self::assertStringContainsString('2 campagne(s) à jouer', $this->tester->getDisplay());
        self::assertSame(
            ['ten-lists-mcts-mcts', 'ten-lists-baseline-mcts', 'ten-lists-mcts-baseline'],
            $this->scenarios(),
        );
        self::assertSame(Command::SUCCESS, $this->study('play', self::PAIR));
        self::assertStringContainsString('0 campagne(s) à jouer', $this->tester->getDisplay());

        self::assertSame(Command::SUCCESS, $this->study('replay', self::PAIR));
        self::assertSame(3, substr_count($this->tester->getDisplay(), 'rejouée à l\'octet'));

        self::assertSame(Command::FAILURE, $this->study('tables', ['--check' => true]));
        self::assertSame([], glob($this->directory.'*.md'));
        self::assertSame(Command::SUCCESS, $this->study('tables'));
        self::assertCount(11, glob($this->directory.'*.md') ?: []);
        self::assertSame(Command::SUCCESS, $this->study('tables', ['--check' => true]));
        self::assertStringContainsString(
            'Étude incomplète : 3 parties jouées sur 300',
            (string) file_get_contents($this->directory.'tables.md'),
        );

        file_put_contents($this->directory.'yyr_river.md', 'retouchée', \FILE_APPEND);
        self::assertSame(Command::FAILURE, $this->study('tables', ['--check' => true]));
        self::assertStringContainsString('yyr_river.md', $this->tester->getDisplay());
    }

    public function test_another_volume_is_another_study(): void
    {
        self::assertSame(Command::SUCCESS, $this->study('play', ['--limit' => '1'] + self::PAIR));
        $this->gamesPerPair = 32;

        self::assertSame(Command::SUCCESS, $this->study('play', ['--dry-run' => true]));
        self::assertStringContainsString('30 campagne(s) à jouer, 32 partie(s) par paire', $this->tester->getDisplay());
        self::assertSame(30, substr_count($this->tester->getDisplay(), ': 320 parties'));
        self::assertCount(1, $this->scenarios());
        self::assertSame(Command::FAILURE, $this->study('tables'));
        self::assertStringContainsString('Aucune campagne', $this->tester->getDisplay());
        self::assertSame(Command::FAILURE, $this->study('replay'));
    }

    public function test_under_v_it_says_which_campaign_of_how_many_and_how_far_it_is(): void
    {
        self::assertSame(Command::SUCCESS, $this->study('play', ['--limit' => '1'] + self::PAIR));
        self::assertStringNotContainsString('Campagne 1 sur 1', $this->tester->getDisplay());

        self::assertSame(Command::SUCCESS, $this->tester->execute(
            ['action' => 'replay'] + self::PAIR,
            ['verbosity' => OutputInterface::VERBOSITY_VERBOSE],
        ));
        self::assertMatchesRegularExpression('~Campagne 1 sur 1 : \S+, .+\n~', $this->tester->getDisplay(true));
        self::assertMatchesRegularExpression('~ (\d+)/\1 parties \[▓+] 100% ~u', $this->tester->getDisplay());
    }

    public function test_what_it_cannot_play_is_told(): void
    {
        self::assertSame(Command::INVALID, $this->study('launch'));
        self::assertSame(Command::INVALID, $this->study('play', ['--limit' => 'trois']));
        self::assertSame(Command::FAILURE, $this->study('play', ['--deck' => 'nobody']));
        self::assertStringContainsString('nobody', $this->tester->getDisplay());
        self::assertSame([], $this->scenarios());
    }

    /** @param array<string, string|bool> $options */
    private function study(string $action, array $options = []): int
    {
        return $this->tester->execute(['action' => $action] + $options);
    }

    /** @return list<string|null> the scenarios stored, the oldest campaign first */
    private function scenarios(): array
    {
        return array_map(
            static fn (SimulationCampaign $campaign): ?string => $campaign->getScenario(),
            $this->manager->getRepository(SimulationCampaign::class)->findBy([], ['id' => 'ASC']),
        );
    }

    /** The real service, its settings replaced by the ones of a small study. */
    private function engine(): MockHttpClient
    {
        $service = HttpClient::create();

        return new MockHttpClient(function (string $method, string $url, array $options) use ($service): MockResponse {
            $sent = 'GET' === $method ? [] : [
                'body' => $options['body'],
                'headers' => ['Content-Type' => 'application/json'],
            ];
            $answer = $service->request($method, $url, $sent);
            $body = $answer->getContent(false);
            if ('GET' === $method) {
                $health = json_decode($body, true, 512, \JSON_THROW_ON_ERROR);
                $settings = &$health['settings'][NativeEngineClient::GAME];
                $settings['search']['campaignPlayouts'] = 3;
                $settings['searchStudy']['gamesPerPair'] = $this->gamesPerPair;
                $body = json_encode($health, \JSON_THROW_ON_ERROR | \JSON_PRESERVE_ZERO_FRACTION);
            }

            return new MockResponse($body, ['http_code' => $answer->getStatusCode()]);
        });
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
        $service = static::getContainer()->get($class);
        \assert($service instanceof $class);

        return $service;
    }
}
