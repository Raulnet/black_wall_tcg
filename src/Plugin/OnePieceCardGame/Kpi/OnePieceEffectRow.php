<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * One node of the effect index met in a deck — one-piece E3/2.8: the card, the family the index gave it, the effect
 * and the node the index named, read in the artifact.
 *
 * - `$section`: `text` (the card's text, used from the hand or the field) or `trigger` (its `[Déclenchement]`, which
 *   activates only from the Life, 10.1.5);
 * - `$conditional`: the effect or the node carries a condition — an « if » (8.3.3) or an effect condition
 *   `[DON!! xX]`, `[Votre tour]`, `[Tour adverse]` (8.3.2); `[Une fois par tour]` is not a condition;
 * - `$never`: one of those conditions can never hold with the deck's Leader ({@see OnePieceLeaderConditions});
 * - `$leader`: the row is the Leader's own, which is not in the draw.
 */
final readonly class OnePieceEffectRow
{
    /** The effect conditions of 8.3.2, as the compiler names them. */
    public const CONDITION_RESTRICTIONS = ['don_x', 'your_turn', 'opponents_turn'];

    /**
     * @param array<string, mixed> $effect
     * @param array<string, mixed> $node
     */
    public function __construct(
        public string $card,
        public int $copies,
        public bool $leader,
        public string $family,
        public string $section,
        public array $effect,
        public array $node,
        public bool $conditional,
        public bool $never,
    ) {
    }

    public function effectId(): string
    {
        return (string) ($this->effect['id'] ?? '');
    }

    /** Usable from the hand and not impossible with this Leader: the `possible` group. */
    public function possible(): bool
    {
        return 'text' === $this->section && !$this->never;
    }

    /** Usable from the hand without any condition: the `unconditional` group. */
    public function unconditional(): bool
    {
        return 'text' === $this->section && !$this->conditional;
    }

    /**
     * The quantity of the node's target as printed: its kind (`exactly_n`, `up_to_n`, `all`…) and its value when it
     * is a number — null for a counted or a missing value, never a guess.
     *
     * @return array{kind: string|null, value: int|null}
     */
    public function quantity(): array
    {
        $target = \is_array($this->node['target'] ?? null) ? $this->node['target'] : [];
        $quantity = \is_array($target['quantity'] ?? null) ? $target['quantity'] : [];

        return [
            'kind' => \is_string($quantity['quantity'] ?? null) ? $quantity['quantity'] : null,
            'value' => \is_int($quantity['value'] ?? null) ? $quantity['value'] : null,
        ];
    }

    /**
     * What every payload writes of the row, before its family's own reading.
     *
     * @return array<string, mixed>
     */
    public function describe(): array
    {
        return [
            'conditional' => $this->conditional,
            'effect' => $this->effectId(),
            'family' => $this->family,
            'never' => $this->never,
            'node' => (string) ($this->node['id'] ?? ''),
            'section' => $this->section,
        ];
    }
}
