<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The battle in progress (7.1): its step, the attacking card and the target.
 *
 * The target is null between the declaration of the attack (7.1.1.1) and its choice (7.1.1.2). Both are instance ids;
 * no power is kept — the Damage step (7.1.4) compares powers it reads at that moment.
 */
#[Draft]
final readonly class Battle
{
    public function __construct(
        public BattleStep $step,
        public string $attacker,
        public ?string $target = null,
    ) {
    }

    /** 7.1 — the battle moves on to its next step (7.1.1 → 7.1.5), the same attacker and target. */
    public function withStep(BattleStep $step): self
    {
        return new self($step, $this->attacker, $this->target);
    }

    /** 7.1.1.2 — the target chosen for the attack declared. */
    public function withTarget(string $target): self
    {
        return new self($this->step, $this->attacker, $target);
    }

    /** @return array{step: string, attacker: string, target: string|null} */
    public function toArray(): array
    {
        return ['step' => $this->step->value, 'attacker' => $this->attacker, 'target' => $this->target];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            BattleStep::from(ArrayReader::string($data, 'step')),
            ArrayReader::string($data, 'attacker'),
            ArrayReader::nullableString($data, 'target'),
        );
    }
}
