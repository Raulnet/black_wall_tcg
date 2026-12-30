<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Playbook\DeckPlaybook;
use App\Plugin\CyberpunkTCG\Playbook\DiscardedPlays;
use App\Plugin\CyberpunkTCG\Playbook\IndexedCampaign;
use App\Plugin\CyberpunkTCG\Playbook\PlayLibrary;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkListDomains;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkPrintedCards;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboRows;
use App\Plugin\CyberpunkTCG\Simulation\Combos\DeckAccess;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkDeckSignature;

/**
 * A real short campaign, and the playbooks derived from it (cyberpunk E17/3.2): *yyr_river* against *hanako_control_bbg*
 * and *ola_rrg*, twelve games at seed 12, `mcts` on both sides at 5 playouts, six chains and six counters kept by seat.
 *
 * `short-campaign.json` is what the engine returned, without what a playbook does not read: the actions, the measures, the
 * opening hands, the search, and the `ways` and `examples` of a row.
 */
final class ShortCampaign
{
    public const string STUDIED = 'yyr_river';

    /**
     * @param (\Closure(array<string, mixed>): array<string, mixed>)|null $change   of its synthesis
     * @param array<string, mixed>                                        $settings of its configuration
     */
    public static function played(
        ?\Closure $change = null,
        int $seed = 12,
        array $settings = [],
        int $playouts = 5,
        ?Game $game = null,
        ?string $scenario = null,
    ): SimulationCampaign {
        /** @var array{configuration: array<string, mixed>, settings: array<string, array<string, int>>, synthesis: array<string, mixed>} $of */
        $of = json_decode((string) file_get_contents(__DIR__.'/short-campaign.json'), true, 512, \JSON_THROW_ON_ERROR);
        $of['settings']['search']['campaignPlayouts'] = $playouts;

        return (new SimulationCampaign($game ?? new Game(), $settings + $of['configuration'], $seed, $scenario))
            ->setSettings($of['settings'])
            ->setSynthesis(null === $change ? $of['synthesis'] : $change($of['synthesis']));
    }

    /**
     * @param list<SimulationCampaign>                                                                               $campaigns
     * @param list<array{cards: list<string>, links: list<array{from: int, to: int, form: string}>, reason: string}> $discarded
     *
     * @return array<string, mixed> with the library of these same campaigns
     */
    public static function playbook(array $campaigns, string $list = self::STUDIED, array $discarded = []): array
    {
        return self::derive($campaigns, (new PlayLibrary())->of($campaigns, DiscardedPlays::none()), $list, $discarded);
    }

    /**
     * @param list<SimulationCampaign>                                                                               $campaigns
     * @param array<string, mixed>                                                                                   $library
     * @param list<array{cards: list<string>, links: list<array{from: int, to: int, form: string}>, reason: string}> $discarded
     *
     * @return array<string, mixed>
     */
    public static function derive(
        array $campaigns,
        array $library,
        string $list = self::STUDIED,
        array $discarded = [],
    ): array {
        $parser = new CyberpunkDeckListParser();
        $domains = new CyberpunkListDomains(new CyberpunkPrintedCards(\dirname(__DIR__, 4)));
        $lists = new CyberpunkCampaignLists(new CyberpunkDeckSignature($parser, $domains));
        $rows = new ComboRows($lists);

        return (new DeckPlaybook($lists, new DeckAccess($parser)))->of($list, $library, array_map(
            static fn (SimulationCampaign $campaign): IndexedCampaign => new IndexedCampaign($campaign, $rows->of($campaign)),
            $campaigns,
        ), $discarded);
    }

    /**
     * What a playbook answers about a play or a start, named by its cards, then by its links when several have them.
     *
     * @param array<string, mixed> $playbook
     *
     * @return array<string, mixed>|null `null` when it has it not
     */
    public static function answer(
        array $playbook,
        string $key,
        string $cards,
        string $signature,
        string $position,
        ?string $links = null,
    ): ?array {
        foreach ($playbook[$key] as $row) {
            if (explode(' ', $cards) === $row['cards'] && (null === $links || LibrarySyntheses::links($links) === $row['links'])) {
                return array_column($row['matchups'], null, 'signature')[$signature][$position];
            }
        }

        return null;
    }
}
