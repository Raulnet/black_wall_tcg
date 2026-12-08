<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * One physical card in a game: its identity in this game, the card of the corpus it is, its owner, and the two facts
 * of the board nothing else derives.
 *
 * - `$id` is the identity, stable from one state to the next; two copies of the same card are two instances. Who
 *   assigns it, and how, is the deck of a game (fiche 2.2).
 * - `$card` names the card of the corpus, OPAQUE here: which identifier of the corpus it carries (a deck carries the
 *   card, not a printing — ADR 0563) is fiche 2.2's to say, and the state never reads it.
 * - `$owner` is the seat that brought the card (1.7.1); it never changes (1.7.3).
 * - **the controller is NOT stored** (1.7.2): it is the seat whose field, Legends area or Eddies area holds the card,
 *   and nobody in any other area (`GameState::controllerOf()`).
 * - `$readiness` is set exactly when the card is in the field, the Legends area or the Eddies area (8.6.3), null
 *   elsewhere.
 * - `$faceUp` is stored for every card: the Legends area (5.7.1, 5.7.4.1), the Eddies area (5.8.1.2, 11.12.1.1) and the
 *   field (11.30.1.2 « while this card is face-up on the field ») each hold both faces. A card sold shows its face in
 *   the Eddies area until the end of its player's turn, then turns face down (ADR 0667).
 *
 * <a id="points-d-extension"></a>
 * **What the palier A does not produce, and so does not carry** — each enters by a version of the state contract,
 * never as a key nobody writes: the Lag condition (5.6.4, 11.3), the Gear a card is equipped with (4.10.2, 11.9.1.3),
 * a face-down Legend « known » to its player (5.7.4.2), an effect waiting on the card or a permission it holds. No
 * cost, no power: they are read from the printed card and the effects in progress.
 */
final readonly class CardInstance
{
    private const array KEYS = ['id', 'card', 'owner', 'faceUp', 'state'];

    public function __construct(
        public string $id,
        public string $card,
        public int $owner,
        public bool $faceUp = false,
        public ?Readiness $readiness = null,
    ) {
        if (0 !== $owner && 1 !== $owner) {
            throw new \InvalidArgumentException(sprintf('A card is owned by seat 0 or 1, not %d.', $owner));
        }
    }

    public function withReadiness(?Readiness $readiness): self
    {
        return new self($this->id, $this->card, $this->owner, $this->faceUp, $readiness);
    }

    public function withFaceUp(bool $faceUp): self
    {
        return new self($this->id, $this->card, $this->owner, $faceUp, $this->readiness);
    }

    /**
     * Every key always written: `state` is null outside the three oriented areas.
     *
     * @return array{id: string, card: string, owner: int, faceUp: bool, state: string|null}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'card' => $this->card,
            'owner' => $this->owner,
            'faceUp' => $this->faceUp,
            'state' => $this->readiness?->value,
        ];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        StateReader::exactKeys($data, self::KEYS, 'card');
        $state = StateReader::nullableString($data, 'state');

        return new self(
            StateReader::string($data, 'id'),
            StateReader::string($data, 'card'),
            StateReader::int($data, 'owner'),
            StateReader::bool($data, 'faceUp'),
            null === $state ? null : Readiness::from($state),
        );
    }
}
