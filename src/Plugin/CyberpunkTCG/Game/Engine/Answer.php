<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Engine;

use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedEffect;

/**
 * What a seat's answer returns: the verdict of the offer, and — accepted — the fact it leaves and the state its
 * consequence leaves, BEFORE the imposed steps that follow (`Referee::advance()` takes them, one at a time).
 * Refused, `$fact` is null and `$state` is the state given, unchanged.
 *
 * Beside the state, what it does not keep (E8/2.7, `Turn\Played`): `$paid`, the identities spent to pay, in the order
 * they were spent, and `$skipped`, the effects the answer did not resolve (ADR 0692) — both empty for an answer that
 * pays nothing and skips nothing.
 */
final readonly class Answer
{
    /**
     * @param list<string>        $paid
     * @param list<SkippedEffect> $skipped
     */
    public function __construct(
        public ActionVerdict $verdict,
        public ?Fact $fact,
        public GameState $state,
        public array $paid = [],
        public array $skipped = [],
    ) {
    }

    public function isAccepted(): bool
    {
        return $this->verdict->isAccepted();
    }
}
