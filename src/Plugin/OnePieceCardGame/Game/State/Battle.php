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
 *
 * <a id="remplacement-du-degat"></a>
 * `replacement` is where the replacement of that damage stands (8.1.3.4, `Battle/DamageReplacements`): `asked` while
 * the player who would take it is asked whether to apply one (8.1.3.4.1), `settled` once it is answered or written
 * skipped — the damage is then never asked about again in this battle. Written only when it is not null.
 *
 * <a id="bloque"></a>
 * `blocked` says the Block step was answered by a [Bloqueur] whose « when you block » effects are resolving (7.1.2.2,
 * `Battle/BattleEffects::whenBlocking()`): the step stays at Block, its request is not posed again, and it hands over
 * once those effects are resolved, the guard of a changed zone read then (7.1.2.3). Cleared by the next step; written
 * only when true.
 *
 * <a id="verifiee"></a>
 * `checked` is the Life card a damage took whose [Déclenchement] is asked only once the « When … deals damage to your
 * opponent's Life » effects that damage opened have resolved (the FAQ, `qa_op03`: « your opponent checks their Life …,
 * and then this effect activates. After that, … your opponent can choose to activate it », `Resolve/DamageEvents`).
 * The card stays on top of its Life meanwhile. Written only when it is not null.
 */
#[Draft]
final readonly class Battle
{
    public const string ASKED = 'asked';
    public const string SETTLED = 'settled';

    public function __construct(
        public BattleStep $step,
        public string $attacker,
        public ?string $target = null,
        public ?int $damages = null,
        public ?string $replacement = null,
        public bool $blocked = false,
        public bool $ending = false,
        public ?string $checked = null,
    ) {
        if (null !== $damages && $damages < 0) {
            throw new \InvalidArgumentException('A battle deals no negative number of damages (4.6.2.2).');
        }
        if (!in_array($replacement, [null, self::ASKED, self::SETTLED], true)
            || (null !== $replacement && null === $damages)) {
            throw new \InvalidArgumentException('A damage is asked about or settled once it is determined (8.1.3.4).');
        }
    }

    /** 7.1 — the battle moves on to its next step (7.1.1 → 7.1.5), the same attacker and target. */
    public function withStep(BattleStep $step): self
    {
        return new self($step, $this->attacker, $this->target, $this->damages, $this->replacement);
    }

    /** 7.1.1.2 — the target chosen for the attack declared. */
    public function withTarget(string $target): self
    {
        return new self($this->step, $this->attacker, $target, $this->damages, $this->replacement, $this->blocked);
    }

    /** [Above](#bloque) — the Block step waits for the effects of the block. */
    public function withBlocked(): self
    {
        return new self($this->step, $this->attacker, $this->target, $this->damages, $this->replacement, true);
    }

    /**
     * <a id="fin"></a>
     * 7.1.5.2 — the « at the end of this battle » effects opened (`Resolve/EndOfBattleEvents`): the battle stays in
     * progress while they resolve, then the End of the battle goes on (7.1.5.3 → 7.1.5.5).
     */
    public function withEnding(): self
    {
        return new self(
            $this->step,
            $this->attacker,
            $this->target,
            $this->damages,
            $this->replacement,
            $this->blocked,
            true,
        );
    }

    /** 7.1.4.1.1, 7.1.4.1.1.3 — the damages still to deal to the Leader of the won battle. */
    public function withDamages(int $damages): self
    {
        return new self($this->step, $this->attacker, $this->target, $damages, $this->replacement);
    }

    /** [Above](#verifiee) — the Life card whose [Déclenchement] is asked after the effects of the damage, or none. */
    public function withChecked(?string $checked): self
    {
        return new self(
            $this->step,
            $this->attacker,
            $this->target,
            $this->damages,
            $this->replacement,
            $this->blocked,
            $this->ending,
            $checked,
        );
    }

    /** 8.1.3.4.1 — the replacement of the damage asked about, then settled. */
    public function withReplacement(string $replacement): self
    {
        return new self($this->step, $this->attacker, $this->target, $this->damages, $replacement);
    }

    /** @return array<string, int|string|bool|null> `damages`, `replacement` when not null, `blocked` when true */
    public function toArray(): array
    {
        $data = ['step' => $this->step->value, 'attacker' => $this->attacker, 'target' => $this->target];
        $data = null === $this->damages ? $data : $data + ['damages' => $this->damages];
        $data = null === $this->replacement ? $data : $data + ['replacement' => $this->replacement];

        $data = $this->blocked ? $data + ['blocked' => true] : $data;
        $data = null === $this->checked ? $data : $data + ['checked' => $this->checked];

        return $this->ending ? $data + ['ending' => true] : $data;
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            BattleStep::from(ArrayReader::string($data, 'step')),
            ArrayReader::string($data, 'attacker'),
            ArrayReader::nullableString($data, 'target'),
            array_key_exists('damages', $data) ? ArrayReader::int($data, 'damages') : null,
            array_key_exists('replacement', $data) ? ArrayReader::string($data, 'replacement') : null,
            true === ($data['blocked'] ?? false),
            true === ($data['ending'] ?? false),
            array_key_exists('checked', $data) ? ArrayReader::string($data, 'checked') : null,
        );
    }
}
