<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook\Trial;

use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\Playbook\LibraryCampaign;
use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;

/**
 * What became of every exact opening hand of a list, in the campaigns its playbook weighs its cards from (cyberpunk
 * E18/3.3, `document/playbook/README.md#confronter`): kept, changed, or brought by a mulligan. The book writes the kept
 * ones only, and by card: the others are read from the syntheses again.
 *
 * @phpstan-type Fate array{games: int, wins: int}
 * @phpstan-type Dealt array{hand: list<string>, kept: Fate, mulliganed: Fate, received: Fate}
 */
final readonly class DealtHands
{
    private const array FATES = ['kept', 'mulliganed', 'received'];

    /** @param array<string, array<string, list<Dealt>>> $dealt by signature, by position, as the campaigns give them */
    public function __construct(private array $dealt)
    {
    }

    /**
     * @param array<string, mixed>         $playbook  one that has `hands`
     * @param iterable<SimulationCampaign> $campaigns finished ones, those the playbook does not cite included
     *
     * @throws \InvalidArgumentException a campaign it cites is not given, or the kept hands are not those it wrote
     */
    public static function of(array $playbook, iterable $campaigns): self
    {
        $list = $playbook['deck']['list'];
        $cited = [];
        foreach ($playbook['hands']['matchups'] as $row) {
            foreach (CampaignCombos::POSITIONS as $position) {
                foreach ($row[$position]['campaigns'] ?? [] as $id) {
                    $cited[$id][$row['signature']][$position] = true;
                }
            }
        }
        /** @var array<string, array<string, list<Dealt>>> $dealt */
        $dealt = [];
        $read = [];
        foreach ($campaigns as $campaign) {
            $id = $list === $campaign->getConfiguration()['deck'] ? LibraryCampaign::cited($campaign)['id'] : null;
            // The same `id` is the same games: they count once.
            if (null === $id || !isset($cited[$id]) || isset($read[$id])) {
                continue;
            }
            $read[$id] = true;
            foreach ($campaign->getSynthesis()['opponents'] ?? [] as $opponent) {
                foreach (array_keys($cited[$id][$opponent['signature']] ?? []) as $position) {
                    foreach ($opponent[$position]['openingHand']['hands'] ?? [] as $hand) {
                        $dealt[$opponent['signature']][$position][] = $hand;
                    }
                }
            }
        }
        if ([] !== array_diff_key($cited, $read)) {
            throw new \InvalidArgumentException(\sprintf(
                'Le playbook de `%s` pèse ses mains de campagnes qui ne sont pas en base : `%s`.',
                $list,
                implode('`, `', array_keys(array_diff_key($cited, $read))),
            ));
        }
        $hands = new self($dealt);
        $hands->hold($playbook);

        return $hands;
    }

    /**
     * @param string|null $signature `null` for all of them
     *
     * @return list<Dealt> one by exact hand, in byte order
     */
    public function at(?string $signature, string $position): array
    {
        $hands = [];
        foreach (null === $signature ? $this->dealt : [$this->dealt[$signature] ?? []] as $of) {
            foreach ($of[$position] ?? [] as $row) {
                $name = implode(' ', $row['hand']);
                $hands[$name] ??= ['hand' => $row['hand']] + array_fill_keys(self::FATES, ['games' => 0, 'wins' => 0]);
                foreach (self::FATES as $fate) {
                    $hands[$name][$fate]['games'] += $row[$fate]['games'];
                    $hands[$name][$fate]['wins'] += $row[$fate]['wins'];
                }
            }
        }
        ksort($hands, \SORT_STRING);

        return array_values($hands);
    }

    /**
     * @param list<Dealt>                   $hands
     * @param 'kept'|'mulliganed'|'received' $fate
     *
     * @return Fate
     */
    public static function sum(array $hands, string $fate): array
    {
        $of = array_column($hands, $fate);

        return ['games' => array_sum(array_column($of, 'games')), 'wins' => array_sum(array_column($of, 'wins'))];
    }

    /**
     * @param array<string, mixed> $playbook
     *
     * @throws \InvalidArgumentException
     */
    private function hold(array $playbook): void
    {
        foreach ([...$playbook['hands']['matchups'], $playbook['hands']['generalist']] as $row) {
            foreach (CampaignCombos::POSITIONS as $position) {
                $kept = array_filter(
                    $this->at($row['signature'] ?? null, $position),
                    static fn (array $hand): bool => 0 !== $hand['kept']['games'],
                );
                $found = ['hands' => \count($kept)] + self::sum(array_values($kept), 'kept');
                if (($row[$position]['kept'] ?? ['hands' => 0, 'games' => 0, 'wins' => 0]) !== $found) {
                    throw new \InvalidArgumentException(\sprintf(
                        'Les campagnes en base ne donnent pas les mains gardées que le playbook de `%s` écrit '
                        .'(%s, %s) : `make cyberpunk-playbook-derive` le redérive.',
                        $playbook['deck']['list'],
                        $row['signature'] ?? 'tous adversaires',
                        $position,
                    ));
                }
            }
        }
    }
}
