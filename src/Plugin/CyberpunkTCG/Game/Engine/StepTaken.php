<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Engine;

use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * One imposed step, taken: its name — a step of the setup (`Setup\SetupStep`) or of the turn (`Turn\TurnStep`), both
 * an [`ImposedStep`](ImposedStep.php) —, the seat it was about (`null` when both), the state it left, and what the
 * state does not keep.
 *
 * <a id="ce-que-l-etat-ne-garde-pas"></a>
 * **`$revealed` is what the step showed and the state forgets** — the values of the two d20 of a throw (7.5.1,
 * ADR 0670: `rolls`, seat 0 then seat 1, and `chooser`, `null` on a tie), or the count of Gigs a turn begins with
 * (1.10). A shuffle shows nothing (7.6.1). `$draws`
 * are the ranks of the draws the step took from the game's chance, in order: what a declared game declares (fiche 2.4).
 * The fiche 4.2 writes one snapshot per step and serves this beside it; nothing here is needed to continue the game.
 */
final readonly class StepTaken
{
    /**
     * @param array<string, mixed> $revealed
     * @param list<int>            $draws
     */
    public function __construct(
        public ImposedStep $step,
        public ?int $seat,
        public GameState $state,
        public array $revealed = [],
        public array $draws = [],
    ) {
    }

    /**
     * @return array{step: string, rules: list<string>, seat: int|null, revealed: array<string, mixed>,
     *     draws: list<int>}
     */
    public function toArray(): array
    {
        return [
            'step' => $this->step->value,
            'rules' => $this->step->rules(),
            'seat' => $this->seat,
            'revealed' => $this->revealed,
            'draws' => $this->draws,
        ];
    }
}
