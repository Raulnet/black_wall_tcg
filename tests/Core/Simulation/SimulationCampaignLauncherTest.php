<?php

declare(strict_types=1);

namespace App\Tests\Core\Simulation;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\CampaignProgress;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\Native\NativeGameEngineFailed;
use App\Core\Simulation\PlayedCampaign;
use App\Core\Simulation\Service\SimulationCampaignLauncher;
use App\Core\Simulation\Service\SimulationCampaignService;
use App\Core\Simulation\Service\SimulationCampaignTracker;
use App\Core\Simulation\SimulationCampaignRefused;
use App\Core\Simulation\SimulationCampaignStored;
use App\Core\Simulation\SimulationScenarioRefused;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;

/**
 * Une campagne créée, lancée, rejouée — sans qu'aucun jeu du dépôt soit nommé. Ce qui est écrit se lit en SQL :
 * l'entité dirait ce que le lanceur croit avoir écrit. Chaque test s'annule.
 */
final class SimulationCampaignLauncherTest extends KernelTestCase
{
    private EntityManagerInterface $manager;

    private EventDispatcher $events;

    protected function setUp(): void
    {
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($manager instanceof EntityManagerInterface);
        $this->manager = $manager;
        $this->events = new EventDispatcher();
        $this->manager->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->manager->getConnection()->rollBack();
        parent::tearDown();
    }

    public function test_a_campaign_is_created_then_running_with_its_settings_then_finished_with_its_synthesis(): void
    {
        $during = $asked = null;
        $launcher = $this->launcher(function () use (&$during): void {
            $during = $this->rows()[0];
        }, $asked);

        $campaign = $launcher->create($this->game('un-jeu'), ['part' => 1], 11);
        $created = $this->rows()[0];
        $launcher->run($campaign, 90.0);

        self::assertSame(['created', null, null, null], $created);
        self::assertSame(['running', null, '{"fils":12}', null], $during);
        self::assertSame([['finished', 4, '{"fils":12}', '{"parties":[1,3]}']], $this->rows());
        self::assertSame([['part' => 1], 11, ['fils' => 12], 90.0], $asked);
    }

    public function test_a_refused_configuration_writes_nothing(): void
    {
        $launcher = $this->launcher();
        try {
            $launcher->create($this->game('un-jeu'), ['refusée' => true], 11);
            self::fail('Refusée.');
        } catch (SimulationCampaignRefused $refused) {
            self::assertSame(['$.refusée'], array_column($refused->violations, 'path'));
            self::assertSame('$.refusée : clef inconnue', $refused->getMessage());
        }

        self::assertSame([], $this->rows());
    }

    public function test_a_scenario_is_stored_as_given_and_a_name_that_is_none_writes_nothing(): void
    {
        $launcher = $this->launcher();
        $game = $this->game('un-jeu');
        $name = str_repeat('é', 64);
        $launcher->run($launcher->create($game, [], 11, $name), 1);
        $launcher->create($game, [], 11);
        try {
            $launcher->create($game, [], 11, ' neuf decks');
            self::fail('Refusé.');
        } catch (SimulationScenarioRefused) {
        }

        self::assertSame([$name, null], $this->manager->getConnection()->fetchFirstColumn(
            'SELECT scenario FROM simulation_campaigns WHERE game_id = ? ORDER BY id',
            [$game->getId()],
        ));
    }

    public function test_a_campaign_that_fails_says_so_and_has_no_synthesis(): void
    {
        $launcher = $this->launcher(static fn () => throw new NativeGameEngineFailed('en panne'));
        $campaign = $launcher->create($this->game('un-jeu'), [], 11);
        try {
            $launcher->run($campaign, 1);
            self::fail('En panne.');
        } catch (NativeGameEngineFailed $failed) {
            self::assertSame('en panne', $failed->getMessage());
        }

        self::assertSame([['failed', null, '{"fils":12}', null]], $this->rows());
    }

    /** Écrite pendant la campagne, effacée par sa fin comme par son échec. */
    public function test_a_followed_campaign_writes_its_progress_until_it_ends(): void
    {
        $tracker = new SimulationCampaignTracker($this->manager, 5);
        $during = [];
        foreach ([false, true] as $fails) {
            $launcher = $this->launcher(function (?CampaignProgress $progress) use (&$during, $fails): void {
                self::assertSame(5, $progress?->every);
                foreach ([0, 3] as $done) {
                    ($progress->tell)($done, 4);
                    $during[] = $this->progress();
                }
                !$fails || throw new NativeGameEngineFailed('en panne');
            });
            $campaign = $launcher->create($this->game('un-jeu' . (int) $fails), [], 11);
            try {
                $launcher->run($campaign, 1, $tracker->follow($campaign));
            } catch (NativeGameEngineFailed) {
            }
            $during[] = $this->progress();
        }

        self::assertSame([
            ['running', 4, 0, true], ['running', 4, 3, true], ['finished', 4, null, false],
            ['running', 4, 0, true], ['running', 4, 3, true], ['failed', null, null, false],
        ], $during);
    }

    public function test_a_campaign_is_launched_once_and_played_again_without_a_trace(): void
    {
        $launcher = $this->launcher();
        $campaign = $launcher->create($this->game('un-jeu'), [], 11);
        $launcher->run($campaign, 1);
        $stored = $this->rows();

        self::assertTrue($launcher->play($campaign, 1)->gives($campaign->getSynthesis() ?? []));
        $this->manager->flush();
        self::assertSame($stored, $this->rows());

        $this->expectException(\LogicException::class);
        $launcher->run($campaign, 1);
    }

    /** Un réglage changé depuis ne change pas une campagne rejouée ; une qui n'a jamais été lancée prend ceux du moment. */
    public function test_a_campaign_is_played_again_under_the_settings_it_copied(): void
    {
        $launcher = $this->launcher(null, $asked);
        $campaign = $launcher->create($this->game('un-jeu'), [], 11);
        $launcher->play($campaign, 1);
        self::assertSame(['fils' => 12], $asked[2] ?? null);

        $campaign->setSettings(['fils' => 3]);
        $launcher->play($campaign, 1);
        self::assertSame(['fils' => 3], $asked[2]);
    }

    /** Ce qu'un plugin en dérive vient après elle : l'écouteur la lit déjà finie, en base. */
    public function test_a_campaign_is_announced_once_it_is_stored_and_never_when_it_failed(): void
    {
        $announced = [];
        $this->events->addListener(
            SimulationCampaignStored::class,
            function (SimulationCampaignStored $stored) use (&$announced): void {
                $announced[] = [$stored->campaign->getSeed(), $this->rows()[0][0]];
            },
        );
        $launcher = $this->launcher();
        $launcher->run($launcher->create($this->game('un-jeu'), [], 11), 1.0);
        $launcher->play($launcher->create($this->game('un-jeu0'), [], 12), 1.0);
        $failing = $this->launcher(static fn () => throw new NativeGameEngineFailed('en panne'));
        try {
            $failing->run($failing->create($this->game('un-jeu1'), [], 13), 1.0);
            self::fail('Elle devait échouer.');
        } catch (NativeGameEngineFailed) {
        }
        self::assertSame([[11, 'finished']], $announced);
    }

    public function test_a_game_without_campaigns_is_told_so(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('« un-autre » n\'a pas de campagnes');

        $this->launcher()->create($this->game('un-autre'), [], 11);
    }

    public function test_two_syntheses_are_the_same_to_the_byte_or_not_the_same(): void
    {
        $played = new PlayedCampaign(1, ['a' => 1, 'b' => ['c' => 2.0]]);

        self::assertTrue($played->gives(['a' => 1, 'b' => ['c' => 2.0]]));
        self::assertFalse($played->gives(['b' => ['c' => 2.0], 'a' => 1]));
        self::assertFalse($played->gives(['a' => 1, 'b' => ['c' => 2]]));
        self::assertFalse($played->gives(['a' => 1]));
    }

    /**
     * @param (\Closure(?CampaignProgress): mixed)|null $during ce qui se passe pendant la campagne
     * @param array{array<string, mixed>, int, array<string, mixed>, float}|null $asked ce que le plugin a reçu
     */
    private function launcher(?\Closure $during = null, ?array &$asked = null): SimulationCampaignLauncher
    {
        $play = static function (
            array $configuration,
            int $seed,
            array $settings,
            float $wait,
            ?CampaignProgress $progress,
        ) use ($during, &$asked): PlayedCampaign {
            $asked = [$configuration, $seed, $settings, $wait];
            null === $during || $during($progress);

            return new PlayedCampaign(4, ['parties' => [1, 3]]);
        };

        return new SimulationCampaignLauncher(
            new SimulationCampaignService(
                array_map(
                    static fn (string $slug) => new CampaignsOfOneGame($slug, $play),
                    ['un-jeu', 'un-jeu0', 'un-jeu1'],
                ),
                $this->manager->getRepository(SimulationCampaign::class),
            ),
            $this->manager,
            $this->events,
        );
    }

    /** @return list<list<mixed>> l'état, les parties, les réglages, la synthèse */
    private function rows(): array
    {
        return $this->manager->getConnection()->fetchAllNumeric(
            'SELECT c.status, c.games, c.settings, c.synthesis FROM simulation_campaigns c'
            . ' JOIN game g ON g.id = c.game_id WHERE g.slug LIKE \'un-%\' ORDER BY c.id',
        );
    }

    /** @return list<mixed> l'état, le total, les parties finies, et si leur date est écrite, de la dernière campagne */
    private function progress(): array
    {
        return $this->manager->getConnection()->fetchNumeric(
            'SELECT status, games, progress, progress_at IS NOT NULL FROM simulation_campaigns '
            . 'ORDER BY id DESC LIMIT 1',
        ) ?: [];
    }

    private function game(string $slug): Game
    {
        $game = (new Game())->setName($slug)->setSlug($slug);
        $this->manager->persist($game);
        $this->manager->flush();

        return $game;
    }
}
