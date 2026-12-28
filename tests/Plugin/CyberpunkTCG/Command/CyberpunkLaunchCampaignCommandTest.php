<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\SimulationCampaignStatus;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Tests\Plugin\CyberpunkTCG\Support\RequiresTheEngine;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\HttpClient;

/**
 * `cyberpunk:campaign:launch` on the test database and the real service (cyberpunk E14/3.3): four games a campaign, on
 * one thread. Every test runs inside a transaction `tearDown()` rolls back.
 */
final class CyberpunkLaunchCampaignCommandTest extends KernelTestCase
{
    use RequiresTheEngine;

    private const array CONFIGURATION = [
        'format' => '1.0',
        'deck' => 'yyr_river',
        'opponents' => ['lists' => ['hanako_control_bbg']],
        'behaviours' => ['deck' => 'baseline', 'opponent' => 'baseline'],
        'seeds' => 2,
        'variants' => [
            ['deckHand' => 'keep', 'opponentHand' => null, 'first' => 'deck'],
            ['deckHand' => 'mulligan', 'opponentHand' => null, 'first' => 'opponent'],
        ],
        'synthesis' => ['actions', 'measures', 'opening_hand', 'variants', 'values'],
        'threads' => 1,
    ];

    private EntityManagerInterface $manager;

    private CommandTester $tester;

    private string $file;

    protected function setUp(): void
    {
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($manager instanceof EntityManagerInterface);
        $this->manager = $manager;
        if (null === $manager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG])) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $manager->getConnection()->beginTransaction();
        $application = new Application(self::$kernel ?? throw new \LogicException('No kernel.'));
        $this->tester = new CommandTester($application->find('cyberpunk:campaign:launch'));
        $this->file = (string) tempnam(sys_get_temp_dir(), 'campaign');
        $this->write(self::CONFIGURATION);
    }

    protected function tearDown(): void
    {
        if ($this->manager->getConnection()->isTransactionActive()) {
            $this->manager->getConnection()->rollBack();
        }
        if (isset($this->file)) {
            unlink($this->file);
        }
        parent::tearDown();
    }

    public function test_the_same_file_and_the_same_seed_store_the_same_synthesis_which_replays(): void
    {
        self::assertSame(Command::SUCCESS, $this->launch(['--seed' => '11']));
        self::assertSame(Command::SUCCESS, $this->launch(['--seed' => '11']));
        self::assertSame(Command::SUCCESS, $this->launch(['--seed' => '12', '--scenario' => 'neuf decks']));

        // As the database holds them, never as the command believes it wrote them.
        [$other, $same, $one] = $this->manager->getConnection()->fetchFirstColumn(
            'SELECT synthesis FROM simulation_campaigns ORDER BY id DESC LIMIT 3',
        );
        self::assertSame($one, $same);
        self::assertNotSame($one, $other);

        $this->manager->clear();
        $campaign = $this->campaigns()[2];
        self::assertSame(SimulationCampaignStatus::Finished, $campaign->getStatus());
        self::assertSame(self::CONFIGURATION, $campaign->getConfiguration());
        self::assertSame(11, $campaign->getSeed());
        self::assertSame(['neuf decks', null, null], array_map(
            static fn (SimulationCampaign $of): ?string => $of->getScenario(),
            $this->campaigns(),
        ));
        self::assertSame(4, $campaign->getGames());
        self::assertSame(
            ['serviceThreads', 'budgetMeasure', 'combos', 'maxThreads', 'search', 'searchStudy'],
            array_keys($campaign->getSettings() ?? []),
        );

        self::assertSame(Command::SUCCESS, $this->replay($campaign));
        self::assertStringContainsString('se rejoue à l\'octet', $this->tester->getDisplay());
        self::assertCount(3, $this->campaigns());
    }

    /** What {@see \App\Core\Simulation\PlayedCampaign::gives()} compares is what the service wrote, not a lookalike. */
    public function test_the_stored_synthesis_is_the_one_the_service_writes_to_the_byte(): void
    {
        $this->launch(['--seed' => '11']);
        $list = static fn (string $name): array => [
            'name' => $name,
            'list' => file_get_contents(__DIR__ . "/../../../../src/Plugin/CyberpunkTCG/Resources/Decks/{$name}.txt"),
            'signature' => substr($name, -3),
        ];
        $reply = (new NativeEngineClient(HttpClient::create()))->post('campaign', json_encode([
            'contract' => NativeEngineClient::CONTRACT,
            'content' => NativeEngineClient::CONTENT,
            'configuration' => self::CONFIGURATION,
            'seed' => 11,
            'deck' => [...$list('yyr_river'), 'signature' => 'yyr'],
            'opponents' => [$list('hanako_control_bbg')],
        ], \JSON_THROW_ON_ERROR));

        $stored = $this->manager->getConnection()->fetchOne(
            'SELECT synthesis FROM simulation_campaigns ORDER BY id DESC LIMIT 1',
        );
        self::assertStringEndsWith(',"result":' . $stored . '}', $reply->body);
        self::assertStringNotContainsString('peakMemory', (string) $stored);
    }

    public function test_a_replay_that_differs_says_so_and_changes_nothing(): void
    {
        $this->launch(['--seed' => '11']);
        $campaign = $this->campaigns()[0];
        $synthesis = $campaign->getSynthesis() ?? [];
        ++$synthesis['games'];
        $campaign->setSynthesis($synthesis);
        $this->manager->flush();

        self::assertSame(Command::FAILURE, $this->replay($campaign));
        self::assertStringContainsString('rend une autre synthèse', $this->tester->getDisplay());
        $this->manager->clear();
        self::assertSame(5, $this->campaigns()[0]->getSynthesis()['games'] ?? null);
    }

    /** Cyberpunk E17/2.5 — a campaign stored before the engine changed its format is not said to have changed its games. */
    public function test_a_replay_of_a_format_no_longer_written_names_the_two_formats(): void
    {
        $this->launch(['--seed' => '11']);
        $campaign = $this->campaigns()[0];
        $synthesis = $campaign->getSynthesis() ?? [];
        $written = $synthesis['format'];
        $campaign->setSynthesis(['format' => '1.3'] + $synthesis);
        $this->manager->flush();

        self::assertSame(Command::FAILURE, $this->replay($campaign));
        $said = (string) preg_replace('/\s+/', ' ', $this->tester->getDisplay());
        self::assertStringContainsString('stockée au format 1.3', $said);
        self::assertStringContainsString('le format ' . $written, $said);
        self::assertStringNotContainsString('rend une autre synthèse', $said);
    }

    /** Cyberpunk E17/2.6 — played for real, a campaign fills the index with what rebuilding it gives. */
    public function test_a_campaign_that_counts_its_combos_fills_their_index(): void
    {
        $this->write(['synthesis' => ['combos']] + self::CONFIGURATION);
        self::assertSame(Command::SUCCESS, $this->launch(['--seed' => '11']));

        $lines = 'SELECT count(*) FROM cyberpunk_combo_performances WHERE campaign_id = ?';
        self::assertGreaterThan(0, $this->manager->getConnection()->fetchOne($lines, [$this->campaigns()[0]->getId()]));
        $application = new Application(self::$kernel ?? throw new \LogicException('No kernel.'));
        $index = new CommandTester($application->find('cyberpunk:combos:index'));
        self::assertSame(Command::SUCCESS, $index->execute(['--check' => true]));
    }

    public function test_a_dry_run_plays_and_writes_nothing(): void
    {
        self::assertSame(Command::SUCCESS, $this->launch(['--dry-run' => true]));

        self::assertStringContainsString('4 parties jouées', $this->tester->getDisplay());
        self::assertSame([], $this->campaigns());
    }

    public function test_a_refused_configuration_exits_with_its_lines_and_writes_nothing(): void
    {
        $this->write([...self::CONFIGURATION, 'seeds' => 0, 'threads' => 0]);

        self::assertSame(Command::FAILURE, $this->launch([]));
        self::assertStringContainsString('$.seeds : ', $this->tester->getDisplay());
        self::assertStringContainsString('$.threads : ', $this->tester->getDisplay());

        $this->write([...self::CONFIGURATION, 'deck' => 'nobody']);

        self::assertSame(Command::FAILURE, $this->launch(['--dry-run' => true]));
        self::assertStringContainsString('$.deck : la liste « nobody »', $this->tester->getDisplay());

        file_put_contents($this->file, '{');

        self::assertSame(Command::FAILURE, $this->launch([]));
        self::assertStringContainsString('n\'est pas du JSON', $this->tester->getDisplay());
        self::assertSame([], $this->campaigns());
    }

    public function test_a_campaign_that_outlasts_its_patience_is_failed(): void
    {
        $this->write([...self::CONFIGURATION, 'seeds' => 32]);

        self::assertSame(Command::FAILURE, $this->launch(['--timeout' => '0.02']));
        self::assertMatchesRegularExpression('/pas\s+répondu\s+en\s+0\.02\s+s/', $this->tester->getDisplay());
        $campaign = $this->campaigns()[0];
        self::assertSame(SimulationCampaignStatus::Failed, $campaign->getStatus());
        self::assertNull($campaign->getSynthesis());

        self::assertSame(Command::FAILURE, $this->replay($campaign));
        self::assertStringContainsString('pas de synthèse à comparer', $this->tester->getDisplay());
    }

    /** Under `-v` alone, the engine really asked for it, and in a file never a control character. */
    public function test_the_progress_is_shown_under_v_only_and_changes_nothing_stored(): void
    {
        self::assertSame(Command::SUCCESS, $this->launch(['--seed' => '11']));
        self::assertStringNotContainsString('parties [', $this->tester->getDisplay());
        $verbose = ['verbosity' => OutputInterface::VERBOSITY_VERBOSE];
        $asked = ['configuration' => $this->file, '--seed' => '11'];
        self::assertSame(Command::SUCCESS, $this->tester->execute($asked, $verbose));

        [$told, $silent] = $this->campaigns();
        self::assertSame($silent->getSynthesis(), $told->getSynthesis());
        self::assertNull($told->getProgress());
        $total = $told->getGames();
        foreach ([[], ['--replay' => (string) $told->getId()]] as $replay) {
            [] === $replay || self::assertSame(Command::SUCCESS, $this->tester->execute($replay, $verbose));
            $display = $this->tester->getDisplay(true);
            self::assertMatchesRegularExpression("~ 0/{$total} parties \\[░+] +0% .* écoulé, reste inconnu\n~u", $display);
            self::assertMatchesRegularExpression("~ {$total}/{$total} parties \\[▓+] 100% ~u", $display);
            self::assertDoesNotMatchRegularExpression('/[\x00-\x09\x0b-\x1f]/', $display);
        }
    }

    /** Cyberpunk E17/2.7 — with or without `-v`, stored, dry or replayed, and never in what is stored. */
    public function test_what_a_campaign_took_is_printed_and_never_stored(): void
    {
        $cost = '/^Mémoire au plus haut : moteur \d+,\d Mio, PHP \d+,\d Mio\nDurée : (< 1|\d+) s$/mu';
        self::assertSame(Command::SUCCESS, $this->launch(['--seed' => '11']));
        self::assertMatchesRegularExpression($cost, $this->tester->getDisplay(true));
        $campaign = $this->campaigns()[0];
        self::assertStringNotContainsString('emory', (string) json_encode([
            $campaign->getSynthesis(),
            $campaign->getSettings(),
        ]));

        self::assertSame(Command::SUCCESS, $this->replay($campaign));
        self::assertMatchesRegularExpression($cost, $this->tester->getDisplay(true));
        $verbose = ['verbosity' => OutputInterface::VERBOSITY_VERBOSE];
        self::assertSame(Command::SUCCESS, $this->tester->execute(
            ['configuration' => $this->file, '--dry-run' => true],
            $verbose,
        ));
        self::assertMatchesRegularExpression($cost, $this->tester->getDisplay(true));
    }

    public function test_options_that_do_not_go_together_are_told(): void
    {
        self::assertSame(Command::INVALID, $this->tester->execute([]));
        self::assertSame(Command::INVALID, $this->launch(['--replay' => '1']));
        self::assertSame(Command::INVALID, $this->tester->execute(['--replay' => '1', '--seed' => '2']));
        self::assertSame(Command::INVALID, $this->launch(['--seed' => 'abc']));
        self::assertSame(Command::INVALID, $this->launch(['--timeout' => '0']));
        self::assertSame(Command::FAILURE, $this->tester->execute(['--replay' => '0']));
    }

    /** @param array<string, string|true> $options */
    private function launch(array $options): int
    {
        return $this->tester->execute(['configuration' => $this->file, ...$options]);
    }

    private function replay(SimulationCampaign $campaign): int
    {
        return $this->tester->execute(['--replay' => (string) $campaign->getId()]);
    }

    /** @param array<string, mixed> $configuration */
    private function write(array $configuration): void
    {
        file_put_contents($this->file, json_encode($configuration, \JSON_THROW_ON_ERROR));
    }

    /** @return list<SimulationCampaign> the latest first */
    private function campaigns(): array
    {
        return $this->manager->getRepository(SimulationCampaign::class)->findBy([], ['id' => 'DESC']);
    }
}
