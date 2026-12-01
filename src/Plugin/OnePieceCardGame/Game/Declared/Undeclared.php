<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Declared;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * A draw, or the answer of a CPU seat, that a game without a seed does not declare (one-piece E5/5.4, ADR 0495,
 * point 2): **a declared game is declared for ever** — there is no fallback on chance, so the engine stops here.
 *
 * Three cases: the game's own chance asked on a game without a seed (`Chance`, `Policy/PolicyChance`), a rank of the
 * game's draws past the declaration (`DeclaredDraws`), an answer of a seat past its declared answers
 * (`Policy/DeclaredAnswers`).
 */
#[Draft]
final class Undeclared extends \RuntimeException
{
    public static function seedless(string $what): self
    {
        return new self(sprintf(
            'The game has no seed (its draws are declared): nothing declares the %s, and nothing draws it (ADR 0495).',
            $what,
        ));
    }

    public static function draw(int $rank): self
    {
        return new self(sprintf('The declaration of the game has no draw at rank %d (ADR 0495).', $rank));
    }

    public static function answer(int $seat, int $rank): self
    {
        return new self(sprintf('The declaration of the game has no answer %d for seat %d (ADR 0495).', $rank, $seat));
    }
}
