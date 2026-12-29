<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\Service\SimulationCampaignLauncher;
use App\Core\Simulation\Service\SimulationCampaignService;
use App\Plugin\CyberpunkTCG\Command\CyberpunkPlaybookSeriesCommand;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Simulation\Combos\DeckAccess;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;
use App\Plugin\CyberpunkTCG\Simulation\PlaybookSeries\BookPlays;
use App\Repository\GameRepository;
use App\Tests\Plugin\CyberpunkTCG\Simulation\CampaignProvider;
use App\Tests\Plugin\CyberpunkTCG\Support\RequiresTheEngine;
use Doctrine\ORM\EntityManagerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\Service\ResetInterface;

/**
 * `cyberpunk:playbook:series` on the test database and the real service (cyberpunk E17/4.3). The service plays; only the
 * budget it says is written here, one playout per decision. The library is a file of a temporary directory, and
 * `tearDown()` rolls everything back.
 */
final class CyberpunkPlaybookSeriesCommandTest extends KernelTestCase
{
    use RequiresTheEngine;

    private const array ONE = ['--seeds' => '1', '--limit' => '1', '--pause' => '0'];

    private EntityManagerInterface $manager;

    private CommandTester $tester;

    private string $library;

    protected function setUp(): void
    {
        $manager = $this->service(EntityManagerInterface::class);
        $this->manager = $manager;
        if (null === $manager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG])) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $manager->getConnection()->beginTransaction();
        $root = sys_get_temp_dir().'/playbook-series-'.bin2hex(random_bytes(4));
        mkdir($root.'/src/Plugin/CyberpunkTCG/Resources/Plays', 0o777, true);
        $this->library = $root.'/src/Plugin/CyberpunkTCG/Resources/Plays/library.json';
        $http = self::engine();
        $campaigns = $this->service(SimulationCampaignRepository::class);
        $resetter = static::getContainer()->get('services_resetter');
        \assert($resetter instanceof ResetInterface);
        $this->tester = new CommandTester(new CyberpunkPlaybookSeriesCommand(
            $this->service(GameRepository::class),
            $campaigns,
            new SimulationCampaignLauncher(
                new SimulationCampaignService([CampaignProvider::on($http)], $campaigns),
                $manager,
                $this->service(EventDispatcherInterface::class),
            ),
            $this->service(CyberpunkCampaignLists::class),
            new BookPlays($root, new DeckAccess(new CyberpunkDeckListParser())),
            new NativeEngineClient($http),
            $resetter,
        ));
    }

    protected function tearDown(): void
    {
        if ($this->manager->getConnection()->isTransactionActive()) {
            $this->manager->getConnection()->rollBack();
        }
        if (isset($this->library)) {
            @unlink($this->library);
        }
        parent::tearDown();
    }

    public function test_a_dry_run_names_the_ten_campaigns_and_plays_none(): void
    {
        self::assertSame(Command::SUCCESS, $this->series(['--seeds' => '2', '--dry-run' => true]));

        self::assertStringContainsString(
            '10 campagne(s) à jouer, 1600 parties, scénario playbook-10-lists',
            $this->tester->getDisplay(),
        );
        self::assertSame(10, substr_count($this->tester->getDisplay(), ', graine 31 : 160 parties'));
        self::assertSame([], $this->stored());
    }

    public function test_stopped_it_resumes_without_playing_again_what_is_done(): void
    {
        self::assertSame(Command::SUCCESS, $this->series(self::ONE));
        self::assertSame(['bbg_meta_2026 31'], $this->stored());

        self::assertSame(Command::SUCCESS, $this->series(['--seeds' => '1', '--dry-run' => true]));
        self::assertStringContainsString('9 campagne(s) à jouer', $this->tester->getDisplay());
        self::assertStringNotContainsString('bbg_meta_2026', $this->tester->getDisplay());

        self::assertSame(Command::SUCCESS, $this->series(self::ONE));
        self::assertSame(['bbg_meta_2026 31', 'gig_control_ggy 31'], $this->stored());

        // Another volume on the same seed would play the same games again; on another seed, it is another series.
        self::assertSame(Command::FAILURE, $this->series(['--seeds' => '2', '--dry-run' => true]));
        self::assertStringContainsString('ne s\'additionnent pas', self::flat($this->tester->getDisplay()));
        self::assertSame(Command::SUCCESS, $this->series(['--seeds' => '2', '--seed' => '32', '--dry-run' => true]));
        self::assertStringContainsString('10 campagne(s) à jouer', $this->tester->getDisplay());
    }

    public function test_the_second_pass_waits_for_the_library_then_names_the_plays_of_each_list(): void
    {
        $weighing = ['--pass' => 'weighing', '--deck' => 'yyr_river'];
        self::assertSame(Command::FAILURE, $this->series($weighing + self::ONE));
        self::assertStringContainsString('n\'existe pas encore', self::flat($this->tester->getDisplay()));

        file_put_contents($this->library, json_encode(['plays' => [[
            'cards' => ['river-ward-detective-on-the-hunt', 'zetatech-faceplate'],
            'links' => [['from' => 1, 'to' => 0, 'form' => 'equipped']],
            'lifecycle' => ['state' => 'discovered'],
        ]]], \JSON_THROW_ON_ERROR));
        self::assertSame(Command::SUCCESS, $this->series($weighing + self::ONE));
        self::assertSame(['yyr_river 1001'], $this->stored());
        $campaign = $this->manager->getRepository(SimulationCampaign::class)->findOneBy([]);
        self::assertCount(1, $campaign?->getConfiguration()['plays'] ?? []);

        self::assertSame(Command::SUCCESS, $this->series(['--pass' => 'weighing', '--seeds' => '1', '--dry-run' => true]));
        // Two other lists hold both cards; the seven others are given no campaign.
        self::assertStringContainsString('2 campagne(s) à jouer', $this->tester->getDisplay());
        self::assertStringContainsString('relic_smasher_yyy, graine 1001, 1 play(s)', $this->tester->getDisplay());
        self::assertStringContainsString('yyr, graine 1001, 1 play(s)', $this->tester->getDisplay());
    }

    public function test_what_it_cannot_play_is_told(): void
    {
        self::assertSame(Command::INVALID, $this->series([]));
        self::assertStringContainsString('--seeds', $this->tester->getDisplay());
        self::assertSame(Command::INVALID, $this->series(['--seeds' => '0']));
        self::assertSame(Command::INVALID, $this->series(['--seeds' => '1', '--pass' => 'third']));
        self::assertSame(Command::INVALID, $this->series(['--seeds' => '1', '--limit' => 'trois']));
        self::assertSame(Command::FAILURE, $this->series(['--seeds' => '1', '--deck' => 'nobody']));
        self::assertStringContainsString('nobody', $this->tester->getDisplay());
        self::assertSame([], $this->stored());
    }

    /** @param array<string, string|bool> $options */
    private function series(array $options): int
    {
        return $this->tester->execute($options);
    }

    /** A message as it was written, before the console wrapped it. */
    private static function flat(string $display): string
    {
        return (string) preg_replace('~\s+~', ' ', $display);
    }

    /** @return list<string> the deck and the seed of each campaign stored, the oldest first */
    private function stored(): array
    {
        return array_map(
            static fn (SimulationCampaign $campaign): string
                => $campaign->getConfiguration()['deck'].' '.$campaign->getSeed(),
            $this->manager->getRepository(SimulationCampaign::class)->findBy([], ['id' => 'ASC']),
        );
    }

    /** The real service, its budget replaced by one playout. */
    private static function engine(): MockHttpClient
    {
        $service = HttpClient::create();

        return new MockHttpClient(static function (string $method, string $url, array $options) use ($service): MockResponse {
            $sent = 'GET' === $method ? [] : [
                'body' => $options['body'],
                'headers' => ['Content-Type' => 'application/json'],
            ];
            $answer = $service->request($method, $url, $sent);
            $body = $answer->getContent(false);
            if ('GET' === $method) {
                $health = json_decode($body, true, 512, \JSON_THROW_ON_ERROR);
                $health['settings'][NativeEngineClient::GAME]['search']['campaignPlayouts'] = 1;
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
