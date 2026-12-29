<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Combos;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Plugin\CyberpunkTCG\Entity\CyberpunkComboPerformance;
use App\Plugin\CyberpunkTCG\Repository\CyberpunkComboPerformanceRepository;

/**
 * What cards played one after the other did, matchup by matchup, through every stored campaign (cyberpunk E17/2.6, 2.8,
 * `document/engine/combos.md#lire-l-index`): every chain of these cards, whatever links them, and the combos of the former
 * formats.
 *
 * <a id="une-situation"></a>
 * **Lines are added only within one situation**: what is counted ({@see ComboDefinition}), the links, the signature faced,
 * the position, the conditions ({@see ComboConditions}). Two situations are two performances, side by side.
 *
 * <a id="memes-parties"></a>
 * **The same games are never added twice**: of two lines that share some, the campaign with the most seeds is added, the
 * first stored of two equal ones, and the other is `apart`, whole, with the campaigns it shares them with.
 *
 * **A campaign that wrote no line of the combo is not a zero** (`document/engine/combos.md#additionner`), and is not named
 * here: `campaigns` says which ones the sums are made of.
 *
 * @phpstan-import-type Summary from SimulationCampaignRepository
 * @phpstan-import-type Conditions from ComboConditions
 *
 * @phpstan-type Sums array<string, int|array{total: int, inWins: int}>
 * @phpstan-type Performance array{definition: string, links: string, rivalSignature: string, position: string, conditions: Conditions, sums: Sums,
 *     campaigns: list<int>, apart: list<array{campaign: int, sharesWith: non-empty-list<int>, sums: Sums}>}
 */
final readonly class ComboPerformances
{
    public function __construct(
        private CyberpunkComboPerformanceRepository $performances,
        private SimulationCampaignRepository $campaigns,
    ) {
    }

    /**
     * @param list<string> $cards in the order they are played
     *
     * @return list<Performance> chains first, by links, signature faced, position, then conditions; none when no campaign wrote it
     */
    public function of(Game $game, array $cards): array
    {
        $rows = $this->performances->ofCombo($game, ComboKey::of($cards));
        if ([] === $rows) {
            return [];
        }
        $campaigns = array_column($this->campaigns->summaries($game), null, 'id');
        $situations = [];
        foreach ($rows as $row) {
            $of = [$row->definition, $row->links, $row->rivalSignature, $row->position, $row->conditions];
            $situations[implode(' ', $of)][] = $row;
        }
        ksort($situations);

        return array_map(
            static fn (array $of): array => self::performance($of, $campaigns),
            array_values($situations),
        );
    }

    /**
     * @param non-empty-list<CyberpunkComboPerformance> $rows      of one situation, the first campaign stored first
     * @param array<int, Summary>                       $campaigns
     *
     * @return Performance
     */
    private static function performance(array $rows, array $campaigns): array
    {
        $seeds = static fn (CyberpunkComboPerformance $row): int
            => $campaigns[(int) $row->campaign->getId()]['configuration']['seeds'];
        usort($rows, static fn ($one, $other): int => $seeds($other) <=> $seeds($one));
        $added = [array_shift($rows)];
        $apart = [];
        foreach ($rows as $row) {
            $shares = array_filter($added, static fn ($other): bool => self::share($row, $other, $campaigns));
            if ([] === $shares) {
                $added[] = $row;
            } else {
                $apart[] = [
                    'campaign' => (int) $row->campaign->getId(),
                    'sharesWith' => self::ids($shares),
                    'sums' => self::sums([$row]),
                ];
            }
        }
        $campaign = $campaigns[(int) $added[0]->campaign->getId()];

        return [
            'definition' => $added[0]->definition,
            'links' => $added[0]->links,
            'rivalSignature' => $added[0]->rivalSignature,
            'position' => $added[0]->position,
            'conditions' => ComboConditions::of($campaign['configuration'], $campaign['settings'], $added[0]->seat),
            'sums' => self::sums($added),
            'campaigns' => self::ids($added),
            'apart' => $apart,
        ];
    }

    /**
     * Whether two lines of one situation count some of the same games: the same seat, the same seed, the same studied
     * deck and a common opponent list. With more seeds, a campaign plays the games of the shorter one, then others.
     *
     * @param array<int, Summary> $campaigns
     */
    private static function share(
        CyberpunkComboPerformance $one,
        CyberpunkComboPerformance $other,
        array $campaigns,
    ): bool {
        $first = $campaigns[(int) $one->campaign->getId()];
        $second = $campaigns[(int) $other->campaign->getId()];

        return $one->seat === $other->seat
            && $first['seed'] === $second['seed']
            && $first['configuration']['deck'] === $second['configuration']['deck']
            && [] !== array_intersect(explode(' ', $one->lists), explode(' ', $other->lists));
    }

    /**
     * @param non-empty-array<CyberpunkComboPerformance> $rows
     *
     * @return non-empty-list<int> each campaign once, the first stored first
     */
    private static function ids(array $rows): array
    {
        $ids = array_unique(array_map(
            static fn (CyberpunkComboPerformance $row): int => (int) $row->campaign->getId(),
            $rows,
        ));
        sort($ids);

        return $ids;
    }

    /**
     * @param non-empty-list<CyberpunkComboPerformance> $rows
     *
     * @return Sums `games`, `wins`, then each sum of a line
     */
    private static function sums(array $rows): array
    {
        $sums = ['games' => 0, 'wins' => 0];
        foreach ($rows as $row) {
            $sums['games'] += $row->games;
            $sums['wins'] += $row->wins;
        }
        foreach (array_keys(CyberpunkComboPerformance::SUMS) as $name) {
            $sums[$name] = ['total' => 0, 'inWins' => 0];
            foreach ($rows as $row) {
                $sums[$name]['total'] += $row->{$name}->total;
                $sums[$name]['inWins'] += $row->{$name}->inWins;
            }
        }

        return $sums;
    }
}
