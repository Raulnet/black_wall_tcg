<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboConditions;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboDefinition;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboKey;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use App\Plugin\CyberpunkTCG\Simulation\NamedPlays;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisCounters;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisGains;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisJourneys;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;

/**
 * What ONE campaign says of a deck list against one signature, at one position (cyberpunk E17/3.2,
 * `document/playbook/README.md#playbook-derive`): the rows of the seat it sat in, by the name of the play.
 *
 * <a id="son-siege"></a>
 * **The list is the studied deck, or an opponent ALONE under its signature**: with another list beside it, nothing says
 * which of the two played what. Facing itself, it is read from the studied seat only: both seats are the same games.
 *
 * @phpstan-import-type Conditions from ComboConditions
 *
 * @phpstan-type Rows array<string, array<string, mixed>>
 */
final readonly class DeckMatchup
{
    /**
     * @param string             $campaign   its `id` in the library
     * @param string             $deck       the list the campaign studied
     * @param list<string>       $lists      the opponent lists of these games
     * @param string             $rival      the signature this list faces
     * @param string             $position   the one of this list, `first` or `second`
     * @param Conditions         $conditions
     * @param array<string, int> $points
     * @param Rows               $chains     by name; their games, wins and value are those of the index
     * @param Rows               $starts     by name
     * @param array<string, list<array<string, mixed>>> $alone the counters of one card, by card
     * @param array<string, mixed>|null $journeys those of the studied deck, `null` when they were not counted: the
     *                                            rival's are read with the plays named to another list
     * @param string                    $reading  the same for two campaigns whose journeys add up ({@see DeckPlans})
     * @param list<array{hand: list<string>, games: int, wins: int}>|null $kept the opening hands the studied deck
     *                                            kept, `null` when its campaign did not count them
     */
    public function __construct(
        public string $campaign,
        public int $seed,
        public int $seeds,
        public string $seat,
        public string $deck,
        public array $lists,
        public string $rival,
        public string $position,
        public int $games,
        public int $wins,
        public array $conditions,
        public array $points,
        public array $chains,
        public array $starts,
        public array $alone,
        public ?array $journeys = null,
        public string $reading = '',
        public ?array $kept = null,
    ) {
    }

    /**
     * @param string          $list    the name of the deck list
     * @param IndexedCampaign $indexed one that may enter ({@see DeckPlaybook::refusal()})
     * @param string          $studied the signature of the list it studied
     *
     * @return iterable<self> none when the list did not play in it, or cannot be told from another
     */
    public static function in(string $list, IndexedCampaign $indexed, string $studied): iterable
    {
        $deck = $indexed->campaign->getConfiguration()['deck'];
        foreach ($indexed->campaign->getSynthesis()['opponents'] ?? [] as $opponent) {
            $seat = match (true) {
                $list === $deck => 'deck',
                [$list] === $opponent['lists'] => 'opponent',
                default => null,
            };
            if (null === $seat) {
                continue;
            }
            foreach (CampaignCombos::POSITIONS as $rank => $position) {
                // A named play is written at a position no game was played at.
                if (0 !== $opponent[$position]['games']) {
                    yield self::of($indexed, $opponent, $seat, $rank, 'deck' === $seat ? $opponent['signature'] : $studied);
                }
            }
        }
    }

    /**
     * Whether some of its games are those of another: the same seat, seed and studied deck, and a common opponent list
     * (`document/engine/combos.md#lire-l-index`).
     */
    public function shares(self $other): bool
    {
        return $this->seat === $other->seat && $this->seed === $other->seed && $this->deck === $other->deck
            && [] !== array_intersect($this->lists, $other->lists);
    }

    /** @param array<string, mixed> $opponent the matchup, as the synthesis files it */
    private static function of(IndexedCampaign $indexed, array $opponent, string $seat, int $rank, string $rival): self
    {
        $campaign = $indexed->campaign;
        $configuration = $campaign->getConfiguration();
        $played = $opponent[CampaignCombos::POSITIONS[$rank]];
        $combos = $played['combos'];
        $position = CampaignCombos::POSITIONS['deck' === $seat ? $rank : 1 - $rank];
        $chains = $combos[$seat][ComboDefinition::Chain->key()];
        $alone = [];
        foreach ($combos[$seat][SynthesisCounters::PART]['lines'] as $line) {
            $alone[$line['card']][] = $line;
        }

        return new self(
            LibraryCampaign::cited($campaign)['id'],
            $campaign->getSeed(),
            $configuration['seeds'],
            $seat,
            $configuration['deck'],
            $opponent['lists'],
            $rival,
            $position,
            $played['games'],
            'deck' === $seat ? $played['wins'] : $played['games'] - $played['wins'] - $played['draws'],
            ComboConditions::of($configuration, $campaign->getSettings(), $seat),
            $combos['points'],
            self::indexed($chains['suites'], $indexed, [$seat, $rival, $position]),
            array_column(array_map(
                static fn (array $start): array => [ComboLinks::name($start), $start],
                $chains['starts'],
            ), 1, 0),
            $alone,
            'deck' === $seat ? $combos[$seat][SynthesisJourneys::PART] ?? null : null,
            self::reading($campaign, $seat),
            'deck' === $seat && isset($played['openingHand']) ? self::kept($played['openingHand']['hands']) : null,
        );
    }

    /**
     * Neither a hand that was changed nor the one a mulligan brought (`document/playbook/README.md#main-derivee`).
     *
     * @param list<array<string, mixed>> $hands one row by exact hand
     *
     * @return list<array{hand: list<string>, games: int, wins: int}>
     */
    private static function kept(array $hands): array
    {
        $kept = [];
        foreach ($hands as ['hand' => $hand, 'kept' => $of]) {
            if (0 !== $of['games']) {
                $kept[] = ['hand' => $hand, 'games' => $of['games'], 'wins' => $of['wins']];
            }
        }

        return $kept;
    }

    /** The plays its journeys were read with, whatever their order, and how its games were played. */
    private static function reading(SimulationCampaign $campaign, string $seat): string
    {
        $configuration = $campaign->getConfiguration();
        $names = array_map(static fn (array $play): string => json_encode([
            ComboLinks::name(['links' => ComboLinks::sorted($play['links'])] + $play),
            SynthesisRows::name($play, ['intention']),
        ], \JSON_THROW_ON_ERROR), NamedPlays::all($configuration));
        sort($names, \SORT_STRING);
        $conditions = ComboConditions::of($configuration, $campaign->getSettings(), $seat);

        return hash('sha256', json_encode([$names, $conditions], \JSON_THROW_ON_ERROR | \JSON_PRESERVE_ZERO_FRACTION));
    }

    /**
     * The chains with the numbers of the index, and what the index has no column for: the Units, what a chain
     * brings in and the counters.
     *
     * @param list<array<string, mixed>>    $suites
     * @param array{string, string, string} $at     the seat, the signature it faces, its position
     *
     * @return Rows
     *
     * @throws \InvalidArgumentException a chain the index has not
     */
    private static function indexed(array $suites, IndexedCampaign $indexed, array $at): array
    {
        $beside = array_flip([...PlayWeight::UNITS, ...SynthesisGains::keys(), SynthesisCounters::PART]);
        $lines = [];
        foreach ($indexed->rows as $row) {
            if ($at === [$row['seat'], $row['rival_signature'], $row['position']]) {
                $lines[$row['combo'].' | '.$row['links']] = $row;
            }
        }
        $chains = [];
        foreach ($suites as $suite) {
            $name = ComboLinks::name($suite);
            $line = $lines[$name] ?? throw new \InvalidArgumentException(\sprintf(
                'La campagne %d n\'a pas à l\'index `%s` : `make cyberpunk-combos-index`.',
                (int) $indexed->campaign->getId(),
                ComboKey::of($suite['cards']),
            ));
            $chains[$name] = [
                'games' => (int) $line['games'],
                'wins' => (int) $line['wins'],
                'value' => ['total' => (int) $line['value_total'], 'inWins' => (int) $line['value_in_wins']],
            ] + array_intersect_key($suite, $beside);
        }

        return $chains;
    }
}
