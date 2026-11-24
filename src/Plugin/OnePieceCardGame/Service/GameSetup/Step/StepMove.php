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
 */
final readonly class StepMove
{
    /** @param array<string, mixed> $fields */
    private function __construct(
        public StepMoveKind $kind,
        public array $fields,
        public ?string $card = null,
        public ?GameState $from = null,
        public ?GameState $to = null,
    ) {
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

    /** @return array<string, mixed> the move as `$names` serves it */
    public function toArray(StepNames $names): array
    {
        if (null === $this->card || null === $this->from || null === $this->to) {
            return ['kind' => $this->kind->value, ...$this->fields];
        }

        return ['kind' => $this->kind->value, ...$names->card($this->card, $this->from, $this->to), ...$this->fields];
    }
}
