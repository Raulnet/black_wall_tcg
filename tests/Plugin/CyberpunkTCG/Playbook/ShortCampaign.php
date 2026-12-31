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

    private const string GAINS = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/document/engine/gains-example.json';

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
     * The same campaign, had it asked `gains` (cyberpunk E18/2.6): sums that give each value back, made up here, and beside
     * them, first against `bbg`, the chain of {@see gained()} with the sums of its two real games.
     *
     * @param (\Closure(array<string, mixed>): array<string, mixed>)|null $change of its synthesis, afterwards
     */
    public static function gaining(
        ?\Closure $change = null,
        int $seed = 12,
        ?Game $game = null,
        ?string $scenario = null,
    ): SimulationCampaign {
        return self::played(static function (array $synthesis) use ($change): array {
            $synthesis['format'] = '3.8';
            foreach ($synthesis['opponents'] as $rank => $opponent) {
                foreach (['first', 'second'] as $position) {
                    foreach (['deck', 'opponent'] as $seat) {
                        $suites = &$synthesis['opponents'][$rank][$position]['combos'][$seat]['chains']['suites'];
                        $suites = array_map(self::summed(...), $suites);
                        unset($suites);
                    }
                }
            }
            $suites = &$synthesis['opponents'][0]['first']['combos']['deck']['chains']['suites'];
            $suites[] = self::gained()['row'] + $suites[0];
            unset($suites);

            return null === $change ? $synthesis : $change($synthesis);
        }, $seed, ['synthesis' => ['combos', 'starts', 'counters', 'rival_plays', 'units', 'gains']], 5, $game, $scenario);
    }

    /** @return array<string, mixed> *River Ward* then *Zetatech*, of `gains-example.json`: its `row` and its `label` */
    public static function gained(): array
    {
        $example = json_decode((string) file_get_contents(self::GAINS), true, 512, \JSON_THROW_ON_ERROR);
        foreach ($example['chains']['deck'] as $chain) {
            if (['river-ward-detective-on-the-hunt', 'zetatech-faceplate'] === $chain['row']['cards']) {
                return $chain;
            }
        }
        throw new \LogicException('The example has not this chain.');
    }

    /**
     * @param array<string, mixed> $row of a chain
     *
     * @return array<string, mixed> with, a game, two cards against one, a Gig against one lost, an €$ of the rival, and
     *     the Power that makes the value
     */
    private static function summed(array $row): array
    {
        $of = static fn (int $a, int $power): array => ['total' => $a * $row['games'] + $power * $row['value']['total'],
            'inWins' => $a * $row['wins'] + $power * $row['value']['inWins']];

        return $row + [
            'eddiesGained' => $of(0, 0), 'rivalEddiesGained' => $of(1, 0),
            'cardsGained' => $of(2, 0), 'rivalCardsGained' => $of(1, 0),
            'gigsGained' => $of(1, 0), 'rivalGigsGained' => $of(-1, 0),
            'powerGained' => $of(-10, 1), 'rivalPowerGained' => $of(0, 0),
        ];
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
