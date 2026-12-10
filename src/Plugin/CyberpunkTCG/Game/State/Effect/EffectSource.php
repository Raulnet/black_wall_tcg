<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State\Effect;

use App\Plugin\CyberpunkTCG\Game\State\StateReader;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * The card an effect comes from (10.1, 10.1.4), and what 10.10.1 asks to remember of it: **the piece as it was last
 * known**, in the area the effect saw it in.
 *
 * - `id`, `card`, `owner` — the identity in the game, its corpus card and its owner (1.7.1), which never change;
 * - `seat`, `zone` — where it was: the seat whose area held it and that area, both `null` for a card in no area (a
 *   Program being played, 4.14). The piece is still « valid » (10.10) while that identity is still in that area;
 * - `faceUp` — its face there;
 * - `power` — its Power there (3.17.2: printed, Gears and effects with a duration), `null` for a card that has none.
 *   It is the one characteristic no later state re-derives once the piece has left: its Gears are unequipped and the
 *   effects on it stop (10.22.3).
 *
 * **Who writes it keeps it the last known**: the effect becomes pending with the piece where it is; the step that
 * moves the piece away while an effect remembers it rewrites the record from the state before the move (E8/2.12).
 * Not kept: its readiness, Lag, Gears and any other characteristic — a fiche that needs one adds it by a version.
 */
final readonly class EffectSource
{
    private const array KEYS = ['id', 'card', 'owner', 'seat', 'zone', 'faceUp', 'power'];

    public function __construct(
        public string $id,
        public string $card,
        public int $owner,
        public ?int $seat,
        public ?ZoneKind $zone,
        public bool $faceUp,
        public ?int $power = null,
    ) {
        if ('' === $id || '' === $card) {
            throw new \InvalidArgumentException('The source of an effect has an identity and a card.');
        }
        AbilityPath::seat($owner, 'owner of a source');
        if (null !== $seat) {
            AbilityPath::seat($seat, 'seat holding a source');
        }
        if ((null === $seat) !== (null === $zone)) {
            throw new \InvalidArgumentException('A source is in an area of a seat, or in no area: both or neither.');
        }
        if (null !== $zone && $zone->holdsDice()) {
            throw new \InvalidArgumentException(sprintf('A source is a card: the %s area holds dice.', $zone->value));
        }
    }

    /** @return array{id: string, card: string, owner: int, seat: ?int, zone: ?string, faceUp: bool, power: ?int} */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'card' => $this->card,
            'owner' => $this->owner,
            'seat' => $this->seat,
            'zone' => $this->zone?->value,
            'faceUp' => $this->faceUp,
            'power' => $this->power,
        ];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        StateReader::exactKeys($data, self::KEYS, 'effect source');
        $zone = StateReader::nullableString($data, 'zone');

        return new self(
            StateReader::string($data, 'id'),
            StateReader::string($data, 'card'),
            StateReader::int($data, 'owner'),
            StateReader::nullableInt($data, 'seat'),
            null === $zone ? null : ZoneKind::from($zone),
            StateReader::bool($data, 'faceUp'),
            StateReader::nullableInt($data, 'power'),
        );
    }
}
