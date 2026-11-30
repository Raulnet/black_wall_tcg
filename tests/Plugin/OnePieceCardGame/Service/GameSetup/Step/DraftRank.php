<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;

/**
 * ONE rank of a game of the protocol, as the surveys of `SeventyGamesTest` read it (task-240, ADR 0468): where it is,
 * the state before, after, the fact — and its moves read once for every survey, without the engine's artefacts
 * (`plain()`) and with them (`read()`). It lives as long as its rank is read, never longer.
 */
final class DraftRank
{
    private ?StepMoves $plain = null;

    private ?StepMoves $read = null;

    public function __construct(
        public readonly string $at,
        public readonly GameState $before,
        public readonly GameState $after,
        public readonly ?StepFact $fact,
        public readonly CurrentPower $power,
        public readonly CompiledTexts $texts,
    ) {
    }

    /** The moves without the artefacts: what `StepMoves::of()` says of a rank with no compiled text. */
    public function plain(): StepMoves
    {
        return $this->plain ??= StepMoves::of($this->before, $this->after, $this->fact, $this->power);
    }

    /** The moves with the engine's artefacts read. */
    public function read(): StepMoves
    {
        return $this->read ??= StepMoves::of($this->before, $this->after, $this->fact, $this->power, $this->texts);
    }
}
