<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * One physical card in a game: its card number, its identity in this game, and the few facts of the board that
 * nothing else derives.
 *
 * - `$id` is the identity, stable from one state to the next and assigned deterministically (`NewGameState`). Two
 *   copies of the same number are two instances. A card that moves keeps its id; 3.1.6 (a card leaving the
 *   Character or Stage area is a NEW card) is a fact about EFFECTS, which the effects in progress (fiche 3.1) will
 *   read from the move, not from a new id.
 * - `$orientation` is set exactly when the card is in an oriented zone (4.4.1: Leader, Character, Stage), null
 *   elsewhere — a card in hand is neither active nor rested.
 * - `$faceUp` is true only for a Life card added face up (3.10.2.1); every other zone fixes the face by its rule.
 * - `$arrivedOnTurn` is the turn the card entered its current zone, 0 for the setup (5.2) — 3.7.4 reads it.
 *
 * **No power, no current cost** (E5-5): both are recomputed on each read from the printed card, the DON!! given
 * during its owner's turn (6.5.5.2) and the effects in progress (fiche 3.1). The card number is the only link to the
 * printed card.
 */
#[Draft]
final readonly class CardInstance
{
    public function __construct(
        public string $id,
        public string $cardNumber,
        public ?Orientation $orientation = null,
        public bool $faceUp = false,
        public int $arrivedOnTurn = 0,
    ) {
    }

    public function withOrientation(?Orientation $orientation): self
    {
        return new self($this->id, $this->cardNumber, $orientation, $this->faceUp, $this->arrivedOnTurn);
    }

    public function withFaceUp(bool $faceUp): self
    {
        return new self($this->id, $this->cardNumber, $this->orientation, $faceUp, $this->arrivedOnTurn);
    }

    public function withArrivedOnTurn(int $turn): self
    {
        return new self($this->id, $this->cardNumber, $this->orientation, $this->faceUp, $turn);
    }

    /**
     * `state` only when oriented, `faceUp` only when true: a key is present exactly when it says something.
     *
     * @return array<string, int|string|bool>
     */
    public function toArray(): array
    {
        $data = ['id' => $this->id, 'card' => $this->cardNumber, 'arrived' => $this->arrivedOnTurn];
        if (null !== $this->orientation) {
            $data['state'] = $this->orientation->value;
        }
        if ($this->faceUp) {
            $data['faceUp'] = true;
        }

        return $data;
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        $state = array_key_exists('state', $data) ? Orientation::from(ArrayReader::string($data, 'state')) : null;
        if (array_key_exists('faceUp', $data) && true !== $data['faceUp']) {
            throw new \InvalidArgumentException('State key "faceUp" is written only as true.');
        }

        return new self(
            ArrayReader::string($data, 'id'),
            ArrayReader::string($data, 'card'),
            $state,
            array_key_exists('faceUp', $data),
            ArrayReader::int($data, 'arrived'),
        );
    }
}
