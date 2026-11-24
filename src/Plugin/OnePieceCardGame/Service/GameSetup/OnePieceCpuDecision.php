<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyChance;

/**
 * What a CPU seat's answer gave (`OnePieceCpuAnswer`): the game with its ONE fact recorded, the identifiers it answered
 * in order (the play, then its payment), and its policy's chance after them — the counter written into the state its
 * fact gives (`policyPicks`, `State/StatePolicy`, ADR 0372), which the next answer of this seat starts from.
 */
final readonly class OnePieceCpuDecision
{
    /** @param non-empty-list<string> $answers */
    public function __construct(
        public LiveGame $game,
        public array $answers,
        public PolicyChance $chance,
    ) {
    }

    public function fact(): Fact
    {
        return $this->game->log->facts[$this->game->log->count() - 1]
            ?? throw new \LogicException('A CPU decision records one fact.');
    }
}
