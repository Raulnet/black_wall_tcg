<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * A human gesture refused (`OnePieceSessionAnswer`): who tried what, on which state, the rule and the reason, word for
 * word, the code that counts it, and the offer that seat was served — its journal line's alternatives.
 */
final readonly class OnePieceRefused
{
    public function __construct(
        public int $seat,
        public GameState $state,
        public string $actionId,
        public string $rule,
        public string $reason,
        public OnePieceRefusal $code,
        public ?Offer $offer,
    ) {
    }
}
