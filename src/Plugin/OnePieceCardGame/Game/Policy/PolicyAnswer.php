<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Policy;

use App\Plugin\OnePieceCardGame\Game\Draft;

/** What a seat policy returns: the identifier of the action it chose, and its chance after the choice. */
#[Draft]
final readonly class PolicyAnswer
{
    public function __construct(
        public string $actionId,
        public PolicyChance $chance,
    ) {
    }
}
