<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * ONE move of a step (one-piece E5/4.6) — a case of `StepMoveKind` and its fields.
 *
 * <a id="carte"></a>
 * **A card move keeps the two states it goes between** (`$from`, `$to`): the card is named, for a seat, as that seat
 * sees it in them (`StepNames`). A move inside a step goes between INTERMEDIATE states when the step has some — the
 * mulligan's hand returned to the deck before the shuffle — so that a hidden card is named by a place that depends on
 * no hidden identity.
 *
 * <a id="revele"></a>
 * **A card REVEALED by its move** (`revealed()`, one-piece E5/4.12) is a card move like the others, which also says,
 * to a seat that did not see the card where it was, the name it had there: `revealed: s1-hand-03`. Only the fact that
 * reveals a card builds it — a Character played from the hand —; the other card moves serve no such key.
 *
 * <a id="effet"></a>
 * **An effect** (`effect()`, one-piece E5/4.19) is no card move — it moves nothing, `$card` stays null and
 * `StepMoves::covers()` does not read it —, but it names a card: the state after the rank (`$seenIn`) says whether a
 * seat sees that card, and a seat that does not is served no move at all (`servedTo()`), the masking of `resolution`.
 */
final readonly class StepMove
{
    /**
     * @param array<string, mixed> $fields
     * @param list<string>         $chosen the cards of a `choose`, by identity
     * @param string|null          $verb   [below](#raison) — never served
     */
    private function __construct(
        public StepMoveKind $kind,
        public array $fields,
        public ?string $card = null,
        public ?GameState $from = null,
        public ?GameState $to = null,
        public bool $reveals = false,
        public ?GameState $seenIn = null,
        public bool $nothing = false,
        public array $chosen = [],
        public ?string $verb = null,
    ) {
    }

    /**
     * [Above](#choisi) — the cards `$seat` chose, in its order, each named as the reader sees it in the two states.
     *
     * @param list<string> $cards
     */
    public static function chosen(int $seat, array $cards, ?int $top, GameState $from, GameState $to): self
    {
        $fields = ['seat' => $seat, ...null === $top ? [] : ['top' => $top]];

        return new self(StepMoveKind::Choose, $fields, null, $from, $to, false, null, false, $cards);
    }

    /**
     * [Above](#effet) — the effect `$fields` names, served to a seat only when its card is not hidden from it in
     * `$after`. `$nothing` (never served, `withNothing()`) tells the journal its rank changed nothing else.
     *
     * @param array<string, int|string|null> $fields `seat`, `card`, `effect`, `window`, `outcome` (`EffectSteps`)
     */
    public static function effect(array $fields, GameState $after): self
    {
        return new self(StepMoveKind::Effect, $fields, null, null, null, false, $after);
    }

    /** The same effect move, said to have changed nothing (`effect.nothing`). */
    public function withNothing(): self
    {
        return new self($this->kind, $this->fields, null, null, null, false, $this->seenIn, true);
    }

    /**
     * [Above](#raison) — the same card move, its reason kept and `$fields` (`position`, `rested`) added after its own.
     *
     * @param array<string, mixed> $fields
     */
    public function saying(string $verb, array $fields = []): self
    {
        return new self(
            $this->kind,
            [...$this->fields, ...$fields],
            $this->card,
            $this->from,
            $this->to,
            $this->reveals,
            $this->seenIn,
            $this->nothing,
            $this->chosen,
            $verb,
        );
    }

    /** Whether `$names` serves this move at all: an `effect` of a card its seat does not see is not served. */
    public function servedTo(StepNames $names): bool
    {
        return null === $this->seenIn || !$names->hides((string) $this->fields['card'], $this->seenIn);
    }

    /** @param array<string, mixed> $fields */
    public static function plain(StepMoveKind $kind, array $fields): self
    {
        return new self($kind, $fields);
    }

    /**
     * @param array{seat: int, zone: string} $where  the place the card leaves
     * @param array{seat: int, zone: string} $whence the place the card reaches
     */
    public static function card(
        string $card,
        array $where,
        array $whence,
        bool $faceDown,
        GameState $from,
        GameState $to,
    ): self {
        $fields = ['from' => $where, 'to' => $whence, 'faceDown' => $faceDown];

        return new self(StepMoveKind::Move, $fields, $card, $from, $to);
    }

    /**
     * [Above](#revele) — a card move whose card a seat that did not see it where it was is told the name it had there.
     *
     * @param array{seat: int, zone: string} $where  the place the card leaves
     * @param array{seat: int, zone: string} $whence the place the card reaches, where both seats see it
     */
    public static function revealed(string $card, array $where, array $whence, GameState $from, GameState $to): self
    {
        $fields = ['from' => $where, 'to' => $whence, 'faceDown' => false];

        return new self(StepMoveKind::Move, $fields, $card, $from, $to, true);
    }

    /** @return array<string, mixed> the move as `$names` serves it */
    public function toArray(StepNames $names): array
    {
        if (StepMoveKind::Choose === $this->kind && null !== $this->from && null !== $this->to) {
            $top = array_diff_key($this->fields, ['seat' => 0]);

            return ['kind' => $this->kind->value, 'seat' => $this->fields['seat'],
                'cards' => $names->chosen($this->chosen, $this->from, $this->to), ...$top];
        }
        if (null === $this->card || null === $this->from || null === $this->to) {
            return ['kind' => $this->kind->value, ...$this->fields];
        }
        $card = $names->card($this->card, $this->from, $this->to);
        $revealed = $this->reveals ? $names->revealed($this->card, $this->from) : null;

        return [
            'kind' => $this->kind->value,
            ...$card,
            ...null === $revealed ? [] : ['revealed' => $revealed],
            ...$this->fields,
        ];
    }
}
