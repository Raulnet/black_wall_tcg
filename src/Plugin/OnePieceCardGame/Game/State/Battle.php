<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The battle in progress (7.1): its step, the attacking card and the target.
 *
 * The target is null between the declaration of the attack (7.1.1.1) and its choice (7.1.1.2). Both are instance ids;
 * no power is kept — the Damage step (7.1.4) compares powers it reads at that moment.
 *
 * <a id="degats-restants"></a>
 * `damages` is the number of damages the won battle still has to deal to the Leader (7.1.4.1.1, 7.1.4.1.1.3), null
 * until the Damage step has compared the powers: fixed once, when the battle is won (one, two with [Double attaque],
 * 10.1.2.1), then counted down one damage at a time, so that a `trigger` request in between (8.6.2.1: the damage is
 * suspended) resumes where it stopped and the powers are never compared twice. Written only when it is not null.
 */
#[Draft]
final readonly class Battle
{
    public function __construct(
        public BattleStep $step,
        public string $attacker,
        public ?string $target = null,
        public ?int $damages = null,
    ) {
        if (null !== $damages && $damages < 0) {
            throw new \InvalidArgumentException('A battle deals no negative number of damages (4.6.2.2).');
        }
    }

    /** 7.1 — the battle moves on to its next step (7.1.1 → 7.1.5), the same attacker and target. */
    public function withStep(BattleStep $step): self
    {
        return new self($step, $this->attacker, $this->target, $this->damages);
    }

    /** 7.1.1.2 — the target chosen for the attack declared. */
    public function withTarget(string $target): self
    {
        return new self($this->step, $this->attacker, $target, $this->damages);
    }

    /** 7.1.4.1.1, 7.1.4.1.1.3 — the damages still to deal to the Leader of the won battle. */
    public function withDamages(int $damages): self
    {
        return new self($this->step, $this->attacker, $this->target, $damages);
    }

    /** @return array<string, int|string|null> `damages` only when the Damage step has fixed it */
    public function toArray(): array
    {
        $data = ['step' => $this->step->value, 'attacker' => $this->attacker, 'target' => $this->target];

        return null === $this->damages ? $data : $data + ['damages' => $this->damages];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            BattleStep::from(ArrayReader::string($data, 'step')),
            ArrayReader::string($data, 'attacker'),
            ArrayReader::nullableString($data, 'target'),
            array_key_exists('damages', $data) ? ArrayReader::int($data, 'damages') : null,
        );
    }
}
