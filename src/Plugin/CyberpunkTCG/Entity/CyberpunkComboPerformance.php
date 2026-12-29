<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Entity;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\Repository\CyberpunkComboPerformanceRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * What one chain did in one campaign, or one combo of a former format, for one seat, against one signature and at one
 * position (cyberpunk E17/2.6, 2.8, ADR 0933, 0936); `document/engine/combos.md#index`.
 *
 * <a id="derivee"></a>
 * **Entirely derived from the stored synthesis** ({@see \App\Plugin\CyberpunkTCG\Simulation\Combos\ComboRows}): written
 * when a campaign is stored, rebuilt by `cyberpunk:combos:index`, deleted with its campaign, never entered nor changed.
 *
 * <a id="celui-qui-joue"></a>
 * **Everything is said from the side that PLAYS the combo**: a row of the opponent's part has the opponent's signature,
 * the studied deck's as its rival, and the opponent's position, the other one than the synthesis files it under. Two
 * rows of the same situation then have the same columns, whichever deck was studied.
 */
#[ORM\Entity(repositoryClass: CyberpunkComboPerformanceRepository::class)]
#[ORM\Table(name: 'cyberpunk_combo_performances')]
#[ORM\UniqueConstraint(
    name: 'uniq_cyberpunk_combo_performance',
    columns: ['campaign_id', 'seat', 'signature', 'rival_signature', 'position', 'definition', 'combo', 'links'],
)]
#[ORM\Index(name: 'idx_cyberpunk_combo_performance_combo', columns: ['game_id', 'combo'])]
class CyberpunkComboPerformance
{
    /** A sum of a line of the synthesis, and of this entity => the prefix of its two columns. */
    public const array SUMS = [
        'value' => 'value',
        'startTurn' => 'start_turn',
        'gap' => 'gap',
        'powerPlayed' => 'power_played',
        'eddiesSpent' => 'eddies_spent',
        'rivalPowerDefeated' => 'rival_power_defeated',
        'gigsStolen' => 'gigs_stolen',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * @param string $combo          its cards, {@see \App\Plugin\CyberpunkTCG\Simulation\Combos\ComboKey}
     * @param string $links          what links them, {@see \App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks::of()},
     *                               empty for a combo
     * @param string $definition     {@see \App\Plugin\CyberpunkTCG\Simulation\Combos\ComboDefinition}: `chain` or `combo`
     * @param string $seat           whose part of the synthesis it comes from: `deck` or `opponent`
     * @param string $signature      the one of the seat that plays it
     * @param string $rivalSignature the one it is played against
     * @param string $position       `first` or `second`: the one of the seat that plays it
     * @param string $lists          the opponent lists of these games, by name, one space between two: the rivals of a
     *                               `deck` row, those that may have played an `opponent` row
     * @param string $conditions     {@see \App\Plugin\CyberpunkTCG\Simulation\Combos\ComboConditions::id()}
     */
    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public readonly Game $game,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public readonly SimulationCampaign $campaign,
        #[ORM\Column(type: Types::TEXT, options: ['collation' => 'C'])]
        public readonly string $combo,
        #[ORM\Column(type: Types::TEXT)]
        public readonly string $links,
        #[ORM\Column(length: 5)]
        public readonly string $definition,
        #[ORM\Column(length: 8)]
        public readonly string $seat,
        #[ORM\Column(length: 3)]
        public readonly string $signature,
        #[ORM\Column(length: 3)]
        public readonly string $rivalSignature,
        #[ORM\Column(length: 6)]
        public readonly string $position,
        #[ORM\Column(type: Types::TEXT)]
        public readonly string $lists,
        #[ORM\Column(length: 12)]
        public readonly string $conditions,
        #[ORM\Column]
        public readonly int $games,
        #[ORM\Column]
        public readonly int $wins,
        #[ORM\Embedded(columnPrefix: 'value_')]
        public readonly ComboSum $value,
        #[ORM\Embedded(columnPrefix: 'start_turn_')]
        public readonly ComboSum $startTurn,
        #[ORM\Embedded(columnPrefix: 'gap_')]
        public readonly ComboSum $gap,
        #[ORM\Embedded(columnPrefix: 'power_played_')]
        public readonly ComboSum $powerPlayed,
        #[ORM\Embedded(columnPrefix: 'eddies_spent_')]
        public readonly ComboSum $eddiesSpent,
        #[ORM\Embedded(columnPrefix: 'rival_power_defeated_')]
        public readonly ComboSum $rivalPowerDefeated,
        #[ORM\Embedded(columnPrefix: 'gigs_stolen_')]
        public readonly ComboSum $gigsStolen,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }
}
