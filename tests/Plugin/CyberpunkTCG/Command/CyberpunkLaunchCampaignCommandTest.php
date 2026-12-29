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
use PHPUnit\Framework\Attributes\TestWith;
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

    public function test_from_a_created_campaign_it_is_played_on_its_own_row(): void
    {
        $created = $this->store(SimulationCampaignStatus::Created, 'neuf decks');
        self::assertSame(Command::FAILURE, $this->from($created, ['--seed' => '12']));
        self::assertSame(Command::FAILURE, $this->from($created, ['--scenario' => 'autre']));
        self::assertStringContainsString('jamais été lancée', $this->said());
        self::assertSame(Command::SUCCESS, $this->from($created, ['--dry-run' => true]));
        self::assertSame(SimulationCampaignStatus::Created, $this->campaigns()[0]->getStatus());

        self::assertSame(Command::SUCCESS, $this->from($created));

        $this->manager->clear();
        [$played] = $campaigns = $this->campaigns();
        self::assertCount(1, $campaigns);
        self::assertSame($created, $played->getId());
        self::assertSame(SimulationCampaignStatus::Finished, $played->getStatus());
        self::assertSame(4, $played->getGames());
        self::assertSame([11, 'neuf decks'], [$played->getSeed(), $played->getScenario()]);
    }

    #[TestWith([SimulationCampaignStatus::Finished])]
    #[TestWith([SimulationCampaignStatus::Failed])]
    #[TestWith([SimulationCampaignStatus::Running])]
    public function test_from_a_launched_campaign_a_copy_is_played_and_the_row_does_not_change(
        SimulationCampaignStatus $status,
    ): void {
        $origin = $this->store($status, 'neuf decks');
        $row = 'SELECT * FROM simulation_campaigns WHERE id = ?';
        $before = $this->manager->getConnection()->fetchAssociative($row, [$origin]);

        self::assertSame(Command::SUCCESS, $this->from($origin));
        $said = $this->said();
        $running = SimulationCampaignStatus::Running === $status;
        self::assertSame($running, str_contains($said, 'make engine-restart'));
        $changed = ['--seed' => '12', '--scenario' => 'autre'];
        self::assertSame(Command::SUCCESS, $this->from($origin, $changed));
        self::assertSame(Command::SUCCESS, $this->from($origin, ['--dry-run' => true]));

        $this->manager->clear();
        self::assertSame($before, $this->manager->getConnection()->fetchAssociative($row, [$origin]));
        self::assertCount(3, $this->campaigns());
        [$other, $copy] = $this->campaigns();
        self::assertStringContainsString("Repart de la campagne {$origin} (`{$status->value}`), graine 11", $said);
        self::assertStringContainsString("Campagne {$copy->getId()} créée depuis la campagne {$origin}", $said);
        self::assertSame(SimulationCampaignStatus::Finished, $copy->getStatus());
        self::assertSame(self::CONFIGURATION, $copy->getConfiguration());
        self::assertSame([11, 'neuf decks'], [$copy->getSeed(), $copy->getScenario()]);
        self::assertSame([12, 'autre'], [$other->getSeed(), $other->getScenario()]);
    }

    public function test_from_an_unknown_campaign_or_another_game_is_refused(): void
    {
        $other = (new Game())->setName('Autre jeu')->setSlug('un-autre-jeu');
        $this->manager->persist($other);
        $foreign = $this->store(SimulationCampaignStatus::Created, null, $other);

        foreach ([0, $foreign] as $id) {
            self::assertSame(Command::FAILURE, $this->from($id));
            self::assertStringContainsString("Aucune campagne {$id} de Cyberpunk TCG", $this->said());
        }
        self::assertCount(1, $this->campaigns());
    }

    /** `-t` is what `make cyberpunk-campaign-start PARAMS="-t 360"` hands over. */
    public function test_the_timeout_has_a_short_form(): void
    {
        $created = $this->store(SimulationCampaignStatus::Created);

        self::assertSame(Command::INVALID, $this->from($created, ['-t' => '0']));
        self::assertSame(Command::SUCCESS, $this->from($created, ['-t' => '360']));
    }

    public function test_options_that_do_not_go_together_are_told(): void
    {
        self::assertSame(Command::INVALID, $this->tester->execute([]));
        self::assertSame(Command::INVALID, $this->launch(['--replay' => '1']));
        self::assertSame(Command::INVALID, $this->tester->execute(['--replay' => '1', '--seed' => '2']));
        self::assertSame(Command::INVALID, $this->launch(['--seed' => 'abc']));
        self::assertSame(Command::INVALID, $this->launch(['--timeout' => '0']));
        self::assertSame(Command::FAILURE, $this->tester->execute(['--replay' => '0']));
        self::assertSame(Command::INVALID, $this->launch(['--from' => '1']));
        self::assertSame(Command::INVALID, $this->tester->execute(['--from' => '1', '--replay' => '1']));
        self::assertSame(Command::INVALID, $this->tester->execute(['--from' => 'abc']));
    }

    /** @return int the id of a campaign stored in this state, as another process would have left it */
    private function store(SimulationCampaignStatus $status, ?string $scenario = null, ?Game $game = null): int
    {
        $game ??= $this->manager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        \assert(null !== $game);
        $campaign = (new SimulationCampaign($game, self::CONFIGURATION, 11, $scenario))->setStatus($status);
        $this->manager->persist($campaign);
        $this->manager->flush();

        return (int) $campaign->getId();
    }

    /** @param array<string, string|true> $options */
    private function from(int $id, array $options = []): int
    {
        return $this->tester->execute(['--from' => (string) $id, ...$options]);
    }

    /** What it printed, its line breaks undone. */
    private function said(): string
    {
        return (string) preg_replace('/\s+/', ' ', $this->tester->getDisplay());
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
