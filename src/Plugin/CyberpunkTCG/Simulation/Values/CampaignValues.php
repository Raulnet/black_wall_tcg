<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The values of stored campaigns as the API serves them (cyberpunk E16/4.1): what {@see CyberpunkValuesReading}
 * reads, unchanged, with one of its four levels. It computes nothing.
 *
 * <a id="un-par-un"></a>
 * **A stored synthesis is loaded alone, reduced and let go**: one takes about 40 MB once decoded, and a class has no
 * maximum size. Every campaign given here is finished.
 *
 * @phpstan-import-type Summary from SimulationCampaignRepository
 */
final readonly class CampaignValues
{
    /** The keys of `levels` in the reading. */
    public const array LEVELS = ['all', 'byOpponent', 'byPosition', 'byVariant'];

    /** All the reading looks at in a campaign that did not count its values: that they are not there. */
    private const array WITHOUT_VALUES = ['opponents' => [[]]];

    private const array NO_LINES = ['ownTurnEnd' => [], 'rivalTurnEnd' => []];

    public function __construct(
        private CyberpunkValuesReading $reading,
        private CampaignClass $class,
        private SimulationCampaignRepository $campaigns,
        private EntityManagerInterface $manager,
    ) {
    }

    /**
     * @param Summary $campaign
     *
     * @return array<string, mixed>|null `null` when the campaign did not count its values
     */
    public function of(Game $game, array $campaign, string $level): ?array
    {
        if (!self::counted($campaign)) {
            return null;
        }
        $others = array_map($this->classmate(...), $this->class->others($game, $campaign['id']));

        return $this->at($level, $campaign, $others);
    }

    /**
     * The campaigns against their common mean: the class is these campaigns, and nothing else.
     *
     * @param list<Summary> $campaigns each once
     *
     * @return list<array<string, mixed>|null> in the same order
     */
    public function sideBySide(array $campaigns, string $level): array
    {
        $class = array_map($this->classmate(...), $campaigns);
        $readings = [];
        foreach ($campaigns as $rank => $campaign) {
            $readings[] = $this->at($level, $campaign, array_values(array_diff_key($class, [$rank => true])));
        }

        return $readings;
    }

    /**
     * @param Summary $campaign
     * @param list<array<string, mixed>> $others
     *
     * @return array<string, mixed>|null
     */
    private function at(string $level, array $campaign, array $others): ?array
    {
        $read = $this->reading->read($this->stored($campaign), $others);

        return null === $read ? null : [...$read, 'levels' => [$level => $read['levels'][$level]]];
    }

    /**
     * What a campaign gives the class: the marks of its studied deck at the end of its own turns
     * ({@see ValueReferences}). The other lines, three quarters of them, are dropped.
     *
     * @param Summary $campaign
     *
     * @return array<string, mixed>
     */
    private function classmate(array $campaign): array
    {
        $synthesis = $this->stored($campaign);
        foreach ($synthesis['opponents'] as $opponent => $lines) {
            foreach ($lines['values'] ?? [] as $row => ['deck' => $deck]) {
                $synthesis['opponents'][$opponent]['values'][$row]['deck'] = ['rivalTurnEnd' => []] + $deck;
                $synthesis['opponents'][$opponent]['values'][$row]['opponent'] = self::NO_LINES;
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
        $stored = self::counted($campaign) ? $this->campaigns->find($campaign['id']) : null;
        $synthesis = $stored?->getSynthesis();
        if (null === $stored || null === $synthesis) {
            return self::WITHOUT_VALUES;
        }
        $this->manager->detach($stored);
        $read = ['signature' => true, 'lists' => true, 'values' => true];

        return ['opponents' => array_map(
            static fn (array $opponent): array => array_intersect_key($opponent, $read),
            $synthesis['opponents'],
        )];
    }

    /**
     * Read from the configuration: the guard of a synthesis (`Simulation/CyberpunkCampaignSynthesis`) refuses one whose
     * values are not there when they were asked for, or are when they were not.
     *
     * @param Summary $campaign
     */
    private static function counted(array $campaign): bool
    {
        return \in_array('values', $campaign['configuration']['synthesis'] ?? [], true);
    }
}
