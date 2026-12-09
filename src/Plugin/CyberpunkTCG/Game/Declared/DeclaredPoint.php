<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Declared;

use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\PhaseStep;

/**
 * Where a declared game stops — cyberpunk E8/2.11, ADR 0665: a NAMED point, the first state of the game that is it.
 *
 * <a id="les-points"></a>
 * - `phase(turn, phase)` — the phase just begun: its first state, no step of it taken yet (8.6, 8.8, 8.1.1); the Main
 *   Phase is the state where `open_main_phase` has asked the turn player, no attack under way;
 * - `step(turn, step)` — the state an imposed step of the turn leaves (`PhaseStep`: 8.6.1 to 8.6.4, 8.16 to 8.17);
 * - `attack(turn, step)` — the first state of an attack in that step (9.3, 9.7, 9.16, 9.20);
 * - `request(kind, seat, turn)` — the first state where that seat is asked that request (`turn` null: any turn);
 * - `end()` — the game over (1.13, 1.17): `result` written.
 *
 * It is not part of the [declaration](Declaration.php#forme), whose stored form it leaves as it is: the declaration
 * says what chance and the seats decide, the point says where a caller looks at it. [`DeclaredGame::to()`](
 * DeclaredGame.php#jusqu-au-point) plays to it and refuses a declaration that does not pass through it.
 */
final readonly class DeclaredPoint
{
    private function __construct(
        private string $name,
        private string $rule,
        private ?int $turn = null,
        private ?Phase $phase = null,
        private ?PhaseStep $step = null,
        private ?AttackStep $attack = null,
        private ?RequestKind $request = null,
        private ?int $seat = null,
    ) {
    }

    public static function phase(int $turn, Phase $phase): self
    {
        return new self(sprintf('turn %d, %s phase', $turn, $phase->value), $phase->rule(), $turn, $phase);
    }

    public static function step(int $turn, PhaseStep $step): self
    {
        return new self(sprintf('turn %d, step %s', $turn, $step->value), $step->phase()->rule(), $turn, step: $step);
    }

    public static function attack(int $turn, AttackStep $step): self
    {
        return new self(sprintf('turn %d, attack %s', $turn, $step->value), $step->rule(), $turn, attack: $step);
    }

    public static function request(RequestKind $kind, int $seat, ?int $turn = null): self
    {
        $name = sprintf('%s asked to seat %d%s', $kind->value, $seat, null === $turn ? '' : ', turn ' . $turn);

        return new self($name, $kind->rule(), $turn, request: $kind, seat: $seat);
    }

    /** 1.13: the game is over — whoever wins, whatever the cause. */
    public static function end(): self
    {
        return new self('the end of the game', '1.13');
    }

    public function isAt(GameState $state): bool
    {
        if (null === $this->turn && null === $this->request) {
            return null !== $state->result;
        }

        return (null === $this->turn || $state->turn === $this->turn)
            && $this->phaseIs($state)
            && (null === $this->step || $state->phaseStep === $this->step)
            && (null === $this->attack || $state->attack?->step === $this->attack)
            && (null === $this->request
                || ($state->request?->kind === $this->request && $state->request->seat === $this->seat));
    }

    /** What the point is, for a refusal: `turn 3, main phase`. */
    public function name(): string
    {
        return $this->name;
    }

    /** The rule the point is named by. */
    public function rule(): string
    {
        return $this->rule;
    }

    /** A phase just begun: no step of it taken, and its Main Phase asked with no attack under way. */
    private function phaseIs(GameState $state): bool
    {
        if (null === $this->phase) {
            return true;
        }
        if ($state->phase !== $this->phase || null !== $state->phaseStep) {
            return false;
        }

        return Phase::Main !== $this->phase
            || (null === $state->attack && RequestKind::MainPhase === $state->request?->kind);
    }
}
