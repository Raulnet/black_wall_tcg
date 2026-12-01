<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\Declared\DeclaredDraws;
use App\Plugin\OnePieceCardGame\Game\Policy\DeclaredAnswers;

/**
 * What a session without a seed plays instead of chance (one-piece E5/5.4, ADR 0495): its draws and the answers of
 * its two seats, built from a `Declaration` by `OnePieceDeclaredGames` alone and held there, beside the session —
 * never in its state.
 */
final readonly class OnePieceDeclaredGame
{
    /** @param array{0: DeclaredAnswers, 1: DeclaredAnswers} $answers by seat */
    public function __construct(
        public DeclaredDraws $draws,
        public array $answers,
    ) {
    }

    public function answers(int $seat): DeclaredAnswers
    {
        return 0 === $seat ? $this->answers[0] : $this->answers[1];
    }
}
