<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\Referee;

/**
 * The Draft engine as the seat contracts play it (one-piece E5/4.4): the referee of `DraftRules`, **stepwise**
 * (`Referee::stepwise()`) — a fact is not advanced, the imposed steps that follow are taken one at a time, each its own
 * snapshot.
 *
 * Built on first use and kept for the request: the engine has no service container (the Draft is plain construction,
 * ADR 0250), and it holds nothing between two requests — every one re-reads the state from the last snapshot.
 */
final class OnePieceEngine
{
    private ?Referee $referee = null;

    public function referee(): Referee
    {
        return $this->referee ??= DraftRules::referee(new TrackedCorpus())->stepwise();
    }
}
