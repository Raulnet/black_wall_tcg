<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation\SearchStudy;

use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\SimulationCampaignStatus;
use App\Plugin\CyberpunkTCG\Simulation\SearchStudy\StudyPlan;
use App\Plugin\CyberpunkTCG\Simulation\SearchStudy\StudyScenario;
use App\Tests\Plugin\CyberpunkTCG\Simulation\CampaignProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;

/**
 * What the study of the search plays, from the settings of the machine (cyberpunk E15/5.1, ADR 0922).
 *
 * @phpstan-import-type Summary from SimulationCampaignRepository
 */
final class StudyPlanTest extends TestCase
{
    private const array DECKS = ['yyr', 'hanako_control_bbg'];

    /** @return iterable<string, array{int, int, int}> the games per pair, the seeds, the variants */
    public static function volumes(): iterable
    {
        yield 'the default' => [32, 4, 8];
        yield 'one seed' => [8, 1, 8];
        yield 'a trial' => [1, 1, 1];
        yield 'both positions' => [2, 1, 2];
    }

    #[DataProvider('volumes')]
    public function test_a_volume_is_seeds_times_variants(int $games, int $seeds, int $variants): void
    {
        $plan = self::plan($games);

        foreach (StudyScenario::cases() as $scenario) {
            $configuration = $plan->configuration($scenario, 'yyr');
            self::assertSame([], CampaignProvider::on(new MockHttpClient())->violations($configuration));
            self::assertSame($seeds, $configuration['seeds']);
            self::assertCount($variants, array_unique($configuration['variants'], \SORT_REGULAR));
            self::assertSame(['hanako_control_bbg', 'yyr'], $configuration['opponents']['lists']);
        }
        self::assertSame(3 * 4 * $games, $plan->games());
    }

    public function test_the_three_scenarios_differ_by_who_plays_and_nothing_else(): void
    {
        $plan = self::plan(32);
        $behaviours = $rest = [];
        foreach (StudyScenario::cases() as $scenario) {
            $configuration = $plan->configuration($scenario, 'yyr');
            $behaviours[] = implode(' ', $configuration['behaviours']);
            unset($configuration['behaviours']);
            $rest[] = $configuration;
        }

        self::assertSame(['mcts mcts', 'baseline mcts', 'mcts baseline'], $behaviours);
        self::assertCount(1, array_unique($rest, \SORT_REGULAR));
    }

    public function test_a_stored_campaign_is_one_of_the_study_only_at_its_seed_its_volume_and_its_budget(): void
    {
        $plan = self::plan(32);
        $scenario = StudyScenario::BaselineAgainstSearch;
        $campaign = [
            'id' => 1,
            'status' => SimulationCampaignStatus::Finished,
            'seed' => StudyPlan::SEED,
            'scenario' => $scenario->value,
            'games' => 32,
            'progress' => null,
            'progressAt' => null,
            'configuration' => $plan->configuration($scenario, 'yyr', ['yyr']),
            'settings' => self::settings(32),
            'createdAt' => new \DateTimeImmutable(),
        ];

        self::assertSame($scenario, $plan->scenarioOf($campaign));
        foreach ([
            ['seed' => 12],
            ['scenario' => null],
            ['scenario' => StudyScenario::SearchAgainstSearch->value],
            ['settings' => self::settings(32, 1000)],
            ['settings' => null],
            ['configuration' => self::plan(64)->configuration($scenario, 'yyr', ['yyr'])],
            ['configuration' => $plan->configuration($scenario, 'yyr', ['ola_rry'])],
        ] as $other) {
            /** @var Summary $changed */
            $changed = [...$campaign, ...$other];
            self::assertNull($plan->scenarioOf($changed), (string) json_encode($other));
        }
    }

    public function test_a_service_without_the_volume_or_without_a_budget_is_told(): void
    {
        foreach ([
            'gamesPerPair' => ['searchStudy' => null] + self::settings(32),
            'campaignPlayouts' => self::settings(32, null),
        ] as $named => $settings) {
            try {
                StudyPlan::of($settings, self::DECKS);
                self::fail($named);
            } catch (\InvalidArgumentException $refused) {
                self::assertStringContainsString($named, $refused->getMessage());
            }
        }
    }

    private static function plan(int $games): StudyPlan
    {
        return StudyPlan::of(self::settings($games), self::DECKS);
    }

    /** @return array<string, mixed> */
    private static function settings(int $games, ?int $playouts = 200): array
    {
        return [
            'searchStudy' => ['gamesPerPair' => $games],
            'search' => ['playouts' => 1000, 'campaignPlayouts' => $playouts, 'exploration' => \M_SQRT2],
        ];
    }
}
