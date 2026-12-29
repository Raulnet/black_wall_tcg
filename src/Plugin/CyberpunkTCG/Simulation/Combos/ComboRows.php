<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Combos;

use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\Entity\CyberpunkComboPerformance;
use App\Plugin\CyberpunkTCG\Repository\CyberpunkComboPerformanceRepository;
use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisCombos;

/**
 * The lines of the index a stored campaign gives (cyberpunk E17/2.6, 2.8, `document/engine/combos.md#index`): its chains,
 * or the combos of a former format, {@see ComboCut cut} the same way whatever it is, told from the side that plays them. A play the campaign was named
 * and nobody played has its line, at zero (E17/2.4). It writes nothing.
 *
 * **The signature of the studied deck is read from its list**, the only thing its synthesis does not say.
 *
 * @phpstan-import-type Row from CyberpunkComboPerformanceRepository
 */
final readonly class ComboRows
{
    public function __construct(private CyberpunkCampaignLists $lists)
    {
    }

    /**
     * @return list<Row> none when it has no synthesis, or did not count its combos
     *
     * @throws \InvalidArgumentException the list it studied is no longer there, or has no signature
     */
    public function of(SimulationCampaign $campaign): array
    {
        $synthesis = $campaign->getSynthesis();
        $configuration = $campaign->getConfiguration();
        if (null === $synthesis || !SynthesisCombos::isAsked($configuration)) {
            return [];
        }
        $studied = $this->lists->deck($configuration)['signature'];
        $rows = [];
        foreach (SynthesisCombos::SEATS as $seat) {
            $conditions = ComboConditions::of($configuration, $campaign->getSettings(), $seat);
            foreach ($synthesis['opponents'] as $opponent) {
                $signatures = ['deck' => $studied, 'opponent' => $opponent['signature']];
                foreach (CampaignCombos::POSITIONS as $rank => $position) {
                    // A named play is written at a position no game was played at: its zero would say nobody plays it there.
                    if (0 === $opponent[$position]['games']) {
                        continue;
                    }
                    $combos = $opponent[$position]['combos'];
                    $definition = ComboDefinition::of($combos[$seat]);
                    $of = [
                        'definition' => $definition->value,
                        'seat' => $seat,
                        'signature' => $signatures[$seat],
                        'rival_signature' => $signatures['deck' === $seat ? 'opponent' : 'deck'],
                        'position' => 'deck' === $seat ? $position : CampaignCombos::POSITIONS[1 - $rank],
                        'lists' => implode(' ', $opponent['lists']),
                        'conditions' => ComboConditions::id($conditions, $combos['points']),
                    ];
                    foreach (ComboCut::of($combos[$seat][$definition->key()]['suites'], $combos['limit']) as $suite) {
                        $rows[] = [
                            'combo' => ComboKey::of($suite['cards']),
                            'links' => ComboLinks::of($suite['links'] ?? []),
                        ] + $of + self::numbers($suite);
                    }
                }
            }
        }

        return $rows;
    }

    /**
     * @param array<string, mixed> $suite
     *
     * @return array<string, int>
     */
    private static function numbers(array $suite): array
    {
        $numbers = ['games' => $suite['games'], 'wins' => $suite['wins']];
        foreach (CyberpunkComboPerformance::SUMS as $sum => $column) {
            $numbers[$column.'_total'] = $suite[$sum]['total'];
            $numbers[$column.'_in_wins'] = $suite[$sum]['inWins'];
        }

        return $numbers;
    }
}
