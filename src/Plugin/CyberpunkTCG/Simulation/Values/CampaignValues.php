<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisValues;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The values of stored campaigns as the API serves them (cyberpunk E16/4.1, 5.3): what {@see CyberpunkValuesReading}
 * reads, unchanged, with one of its four levels, and the scenario it is read in. It computes nothing.
 *
 * <a id="un-par-un"></a>
 * **A stored synthesis is loaded alone, reduced and let go**: one takes about 40 MB once decoded, and a scenario has
 * no maximum size. Every campaign given here is finished.
 *
 * @phpstan-import-type Summary from SimulationCampaignRepository
 */
final readonly class CampaignValues
{
    /** The keys of `levels` in the reading. */
    public const array LEVELS = ['all', 'byOpponent', 'byPosition', 'byVariant'];

    public function __construct(
        private CyberpunkValuesReading $reading,
        private CampaignScenario $scenarios,
        private SimulationCampaignRepository $campaigns,
        private EntityManagerInterface $manager,
    ) {
    }

    /**
     * The campaign in the pool of its scenario. `reading` is `null` when it did not count its values; `decks` names
     * the pool, whether each of them could be given a mark or not.
     *
     * @param Summary $campaign
     *
     * @return array{scenario: array{name: string|null, decks: list<string>, withoutSynthesis: int},
     *     reading: array<string, mixed>|null}
     */
    public function of(Game $game, array $campaign, string $level): array
    {
        $scenario = $this->scenarios->of($game, $campaign);
        $studied = $scenario['studied'];
        $synthesis = $this->stored($campaign);
        $others = array_map($this->ownTurns(...), $scenario['others']);
        $decks = $studied;
        if (1 === \count($studied)) {
            foreach ([$synthesis, ...$others] as $played) {
                $decks = [...$decks, ...array_merge(...array_column($played['opponents'], 'lists'))];
            }
        }

        return [
            'scenario' => [
                'name' => $scenario['name'],
                'decks' => array_values(array_unique($decks)),
                'withoutSynthesis' => $scenario['withoutSynthesis'],
            ],
            'reading' => $this->at($level, $synthesis, $others, 1 === \count($studied) ? $studied[0] : null),
        ];
    }

    /**
     * The campaigns against their common mean: the pool is their studied decks, and nothing else.
     *
     * @param list<Summary> $campaigns each once
     *
     * @return list<array<string, mixed>|null> in the same order
     */
    public function sideBySide(array $campaigns, string $level): array
    {
        $pool = array_map($this->ownTurns(...), $campaigns);
        $readings = [];
        foreach ($campaigns as $rank => $campaign) {
            $others = array_values(array_diff_key($pool, [$rank => true]));
            $readings[] = $this->at($level, $this->stored($campaign), $others);
        }

        return $readings;
    }

    /**
     * @param array<string, mixed> $synthesis
     * @param list<array<string, mixed>> $others
     *
     * @return array<string, mixed>|null
     */
    private function at(string $level, array $synthesis, array $others, ?string $oneDeck = null): ?array
    {
        $read = $this->reading->read($synthesis, $others, $oneDeck);

        return null === $read ? null : [...$read, 'levels' => [$level => $read['levels'][$level]]];
    }

    /**
     * What a campaign gives the pool of another: the marks of its decks, each at the end of its own turns
     * ({@see ValueReferences}). The other lines, half of them, are dropped.
     *
     * @param Summary $campaign
     *
     * @return array<string, mixed>
     */
    private function ownTurns(array $campaign): array
    {
        $synthesis = $this->stored($campaign);
        foreach ($synthesis['opponents'] as $opponent => $lines) {
            foreach (array_keys($lines['values'] ?? []) as $row) {
                foreach (SynthesisValues::SEATS as $seat) {
                    $synthesis['opponents'][$opponent]['values'][$row][$seat]['rivalTurnEnd'] = [];
                }
            }
        }

        return $synthesis;
    }

    /**
     * @param Summary $campaign
     *
     * @return array<string, mixed> the synthesis, reduced to what the reading takes from it
     */
    private function stored(array $campaign): array
    {
        $stored = $this->campaigns->find($campaign['id']);
        $synthesis = $stored?->getSynthesis();
        if (null === $stored || null === $synthesis) {
            throw new \LogicException(sprintf('La campagne %d n\'a pas de synthèse.', $campaign['id']));
        }
        $this->manager->detach($stored);
        $read = ['signature' => true, 'lists' => true, 'values' => true];

        return ['opponents' => array_map(
            static fn (array $opponent): array => array_intersect_key($opponent, $read),
            $synthesis['opponents'],
        )];
    }
}
