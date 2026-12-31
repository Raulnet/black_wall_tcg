<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation\PlaybookSeries;

use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\SimulationCampaignStatus;
use App\Plugin\CyberpunkTCG\Simulation\PlaybookSeries\SeriesPass;
use App\Plugin\CyberpunkTCG\Simulation\PlaybookSeries\SeriesPlan;
use App\Tests\Plugin\CyberpunkTCG\Simulation\CampaignProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;

/**
 * What the series of the playbook plays (cyberpunk E17/4.3).
 *
 * @phpstan-import-type Summary from SimulationCampaignRepository
 */
final class SeriesPlanTest extends TestCase
{
    private const array DECKS = ['yyr_river', 'hanako_control_bbg'];

    /** A chain `yyr_river` has access to. */
    private const array PLAY = [
        'cards' => ['river-ward-detective-on-the-hunt', 'zetatech-faceplate'],
        'links' => [['from' => 1, 'to' => 0, 'form' => 'equipped']],
        'intention' => ['categories' => ['chain']],
    ];

    /** A counter of one card of its own. */
    private const array COUNTER = [
        'cards' => ['live-with-the-aftermath'],
        'links' => [],
        'intention' => ['categories' => ['counter'], 'counters' => [['form' => 'attack', 'targets' => ['power']]]],
    ];

    public function test_a_campaign_plays_its_list_against_all_in_the_eight_variants_and_asks_what_the_book_reads(): void
    {
        $campaign = self::plan(3)->campaign('yyr_river', 31);

        self::assertSame([], CampaignProvider::on(new MockHttpClient())->violations($campaign->configuration));
        self::assertSame(3 * 2 * 8, $campaign->games());
        self::assertSame(['deck' => 'mcts', 'opponent' => 'mcts'], $campaign->configuration['behaviours']);
        self::assertSame(['hanako_control_bbg', 'yyr_river'], $campaign->configuration['opponents']['lists']);
        self::assertCount(8, array_unique($campaign->configuration['variants'], \SORT_REGULAR));
        // Its campaigns of seeds 31 and 32 are stored so: one part more, and the series no longer knows them as played.
        self::assertSame(
            ['combos', 'starts', 'counters', 'rival_plays', 'units'],
            $campaign->configuration['synthesis'],
        );
        self::assertArrayNotHasKey('plays', $campaign->configuration);
        self::assertSame('playbook-2-lists', self::plan(3)->scenario());
    }

    public function test_the_second_pass_names_the_plays_asks_the_journeys_and_the_opening_hand_and_plays_other_seeds(): void
    {
        $campaign = self::plan(1)->campaign('yyr_river', SeriesPass::Weighing->seed(), [[self::PLAY], [self::COUNTER]]);

        self::assertSame([], CampaignProvider::on(new MockHttpClient())->violations($campaign->configuration));
        self::assertSame(
            [...SeriesPlan::SYNTHESIS, 'journeys', 'after', 'gains', 'opening_hand'],
            $campaign->configuration['synthesis'],
        );
        self::assertSame([self::PLAY], $campaign->configuration['plays']);
        self::assertSame([self::COUNTER], $campaign->configuration['journeyPlays']);
        self::assertStringContainsString(', 2 play(s)', $campaign->label());
        self::assertNotSame(SeriesPass::Discovery->seed(), $campaign->seed);
    }

    /** A pool is never cut: the first that would go over two hundred lines, and all after it, are read by the journeys alone. */
    public function test_a_book_over_two_hundred_plays_is_one_campaign_whose_first_pools_have_their_line(): void
    {
        $pool = static fn (int $rank, int $plays): array => array_map(
            static fn (int $of): array => ['cards' => ['a', \sprintf('card-%d-%d', $rank, $of)]] + self::PLAY,
            range(1, $plays),
        );
        $pools = [$pool(1, 150), [self::COUNTER], $pool(2, 50), $pool(3, 1), $pool(4, 20)];
        $configuration = self::plan(1)->campaign('yyr_river', 1001, $pools)->configuration;

        self::assertSame([...$pools[0], ...$pools[2]], $configuration['plays']);
        self::assertSame([self::COUNTER, ...$pools[3], ...$pools[4]], $configuration['journeyPlays']);

        $over = [$pool(1, 150), $pool(2, 51), $pool(3, 1)];
        $configuration = self::plan(1)->campaign('yyr_river', 1001, $over)->configuration;
        self::assertSame([150, 52], [\count($configuration['plays']), \count($configuration['journeyPlays'])]);
    }

    public function test_a_stored_campaign_is_the_same_only_under_the_same_configuration_and_the_same_limits(): void
    {
        $plan = self::plan(1);
        $campaign = $plan->campaign('yyr_river', 31);
        $stored = [
            'id' => 1,
            'status' => SimulationCampaignStatus::Finished,
            'seed' => 31,
            'scenario' => $plan->scenario(),
            'games' => 16,
            'progress' => null,
            'progressAt' => null,
            'configuration' => $campaign->configuration,
            'settings' => self::settings(),
            'createdAt' => new \DateTimeImmutable(),
        ];
        self::assertTrue($plan->played($campaign, $stored));

        // The same games, counted otherwise.
        foreach ([
            ['scenario' => null],
            ['settings' => self::settings(limit: 200)],
            ['settings' => self::settings(counters: 50)],
            ['configuration' => self::plan(2)->campaign('yyr_river', 31)->configuration],
            ['configuration' => $plan->campaign('yyr_river', 31, [[self::PLAY]])->configuration],
        ] as $other) {
            /** @var Summary $changed */
            $changed = [...$stored, ...$other];
            self::assertTrue($plan->sameGames($campaign, $changed), (string) json_encode($other));
            self::assertFalse($plan->played($campaign, $changed), (string) json_encode($other));
        }
        // Other games.
        foreach ([
            ['status' => SimulationCampaignStatus::Running],
            ['seed' => 32],
            ['settings' => self::settings(playouts: 1000)],
            ['settings' => null],
            ['configuration' => $plan->campaign('hanako_control_bbg', 31)->configuration],
            ['configuration' => ['behaviours' => ['deck' => 'baseline', 'opponent' => 'mcts']] + $campaign->configuration],
            ['configuration' => ['opponents' => ['lists' => ['ola_rry']]] + $campaign->configuration],
        ] as $other) {
            /** @var Summary $changed */
            $changed = [...$stored, ...$other];
            self::assertFalse($plan->sameGames($campaign, $changed), (string) json_encode($other));
            self::assertFalse($plan->played($campaign, $changed), (string) json_encode($other));
        }
    }

    public function test_without_a_budget_it_is_not_played(): void
    {
        $this->expectExceptionMessage('campaignPlayouts');

        SeriesPlan::of(self::settings(playouts: null), self::DECKS, 1);
    }

    private static function plan(int $seeds): SeriesPlan
    {
        return SeriesPlan::of(self::settings(), self::DECKS, $seeds);
    }

    /** @return array<string, mixed> */
    private static function settings(?int $playouts = 200, int $limit = 100, int $counters = 100): array
    {
        return [
            'search' => ['playouts' => 1000, 'campaignPlayouts' => $playouts, 'exploration' => \M_SQRT2],
            'combos' => ['limit' => $limit, 'countersLimit' => $counters],
        ];
    }
}
