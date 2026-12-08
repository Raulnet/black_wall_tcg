<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Engine;

use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * What a seat's answer returns: the verdict of the offer, and — accepted — the fact it leaves and the state its
 * consequence leaves, BEFORE the imposed steps that follow (`Referee::advance()` takes them, one at a time).
 * Refused, `$fact` is null and `$state` is the state given, unchanged.
 */
final readonly class Answer
{
    public function __construct(
        public ActionVerdict $verdict,
        public ?Fact $fact,
        public GameState $state,
    ) {
    }

    public function isAccepted(): bool
    {
        return $this->verdict->isAccepted();
    }
}
