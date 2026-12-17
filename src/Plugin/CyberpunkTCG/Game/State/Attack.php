<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * The attack in progress (9.4), at most one: only the turn player attacks, as a Main Phase action (9.2), and an
 * attack ends before the Main Phase continues (9.24).
 *
 * - `$attacker` — the identity of the attacking Unit (9.4.3), in the field of the active seat;
 * - `$target` — the identity of the defending Unit (9.4.4), or **`null` for the defending Gig area** (9.4.5): an
 *   attack has exactly these two kinds of target (9.3);
 * - `$step` — the step it has reached ([`AttackStep`](AttackStep.php));
 * - `$chosen` — the Gig dice the attacker has chosen to steal so far, one at a time (11.5.1.4), in the order chosen,
 *   none moved yet: they move together once all are chosen (11.5.1.6.1). Empty outside the Steal Step.
 *
 * **Not stored**, because the state re-derives it: the attacking player (the active seat, 9.4.1), the defending player
 * (the other, 9.4.2), the power of the attacker (3.17.2, its printed power plus that of its equipped Gears, ADR 0692)
 * and the number of dice it steals (9.20.1).
 */
final readonly class Attack
{
    private const array KEYS = ['attacker', 'target', 'step', 'chosen'];

    /** @param list<DieIdentity> $chosen */
    public function __construct(
        public string $attacker,
        public ?string $target,
        public AttackStep $step,
        public array $chosen = [],
    ) {
    }

    public function withStep(AttackStep $step): self
    {
        return new self($this->attacker, $this->target, $step, $this->chosen);
    }

    /** E8/2.22, 9.9.1, 11.28.3: a Unit that uses {Blocker} becomes the defending Unit, replacing the target. */
    public function withTarget(string $target): self
    {
        return new self($this->attacker, $target, $this->step, $this->chosen);
    }

    public function withChosen(DieIdentity ...$chosen): self
    {
        return new self($this->attacker, $this->target, $this->step, array_values($chosen));
    }

    /**
     * @return array{attacker: string, target: ?string, step: string, chosen: list<array{owner: int, shape: string}>}
     */
    public function toArray(): array
    {
        return [
            'attacker' => $this->attacker,
            'target' => $this->target,
            'step' => $this->step->value,
            'chosen' => array_map(static fn (DieIdentity $die): array => $die->toArray(), $this->chosen),
        ];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        StateReader::exactKeys($data, self::KEYS, 'attack');

        return new self(
            StateReader::string($data, 'attacker'),
            StateReader::nullableString($data, 'target'),
            AttackStep::from(StateReader::string($data, 'step')),
            array_map(DieIdentity::fromArray(...), StateReader::listOfArrays($data, 'chosen')),
        );
    }

    /**
     * <a id="le-fight-retenu"></a>
     * The attack a power reading of `$card` sees — E11/2.2.2, ADR 0880: the attack in progress, or, once it has ended
     * (9.13) while `$card` lost its fight and its defeat waits for a replacement, **the fight that loser lost**, read
     * from the mark of its defeat (`ReplacedMark::$fight`, 1.15), at its Fight Step: its « while fighting » and
     * « while attacking » bonuses stay until its defeat (11.4.2.3.1, 11.23.3). `null` otherwise. Only that loser's
     * reads see it: the invariants still forbid an attack whose piece left the field (9.13).
     */
    public static function fought(GameState $state, string $card): ?self
    {
        if (null !== $state->attack) {
            return $state->attack;
        }
        foreach ($state->effects->replaced as $mark) {
            if (null !== $mark->fight && \in_array($card, $mark->cards, true)) {
                return new self($mark->fight['attacker'], $mark->fight['target'], AttackStep::Fight);
            }
        }

        return null;
    }
}
