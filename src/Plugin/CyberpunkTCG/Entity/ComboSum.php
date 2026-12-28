<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** One sum of a line of combos (`document/engine/combos.md#ligne`): over its games, and over those it won. */
#[ORM\Embeddable]
final readonly class ComboSum
{
    public function __construct(
        #[ORM\Column(type: Types::INTEGER)]
        public int $total,
        #[ORM\Column(type: Types::INTEGER)]
        public int $inWins,
    ) {
    }
}
