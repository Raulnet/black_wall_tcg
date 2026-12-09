<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * One seat of a game: its nine areas (chapter 05), seven holding cards and two holding Gig dice.
 *
 * Each area is a list whose index 0 has one meaning per area ([`ZoneKind`](ZoneKind.php#ordre)): the order of the
 * Legends from left to right (7.7.4) and the stack of the fixer area (7.8.1) are kept, as every other order is.
 *
 * **Nothing derived is stored**: no Street Cred (5.11.3, the sum of the values of the Gig area), no number of Eddies
 * (5.8.1.1, the cards of the Eddies area, whatever their face — ADR 0689), no count of a hand or a deck (5.4.4,
 * 5.5.5). They are read from the areas. The rules that move a card between areas are waves 2 and 3; this object checks none of them —
 * `GameStateInvariants` is the verifier.
 *
 * <a id="une-fois-par-tour"></a>
 * **The two actions taken once per turn** (contract 1.1), each the identity of the card it moved, null while not
 * taken this turn; both fall back to null at the end of each turn:
 *
 * - `$soldThisTurn` — the card this seat sold by its « Sell for Turn » action (8.11.1), and only by it: a sale by an
 *   effect does not count (11.12.2.2) and enters face down (ADR 0690). It is the card that stays face up in the
 *   Eddies area until the end of its player's turn (ADR 0667) and pays from the turn of its sale (ADR 0689).
 * - `$calledThisTurn` — the Legend this seat called (8.12.1, 11.14.2), in its Main Phase or, during the Rival's turn,
 *   as a reaction in the React Step (8.12.2, 11.14.2.2): both seats can call one in the same turn, hence one per seat.
 *
 * Neither is derived from the areas: a face-up card of the Eddies area does not say the action was taken once the
 * card has left it, nor a face-up Legend that it was called this turn rather than before.
 */
final readonly class SeatState
{
    /** @var array<string, list<CardInstance>> the seven card areas, keyed by `ZoneKind` value, in rule order */
    private array $cards;

    /** @var array<string, list<GigDie>> the fixer area and the Gig area, keyed by `ZoneKind` value */
    private array $dice;

    /**
     * @param array<string, list<CardInstance>> $cards an area left out is empty
     * @param array<string, list<GigDie>>       $dice  an area left out is empty
     */
    public function __construct(
        public int $seat,
        array $cards = [],
        array $dice = [],
        public ?string $soldThisTurn = null,
        public ?string $calledThisTurn = null,
    ) {
        if (0 !== $seat && 1 !== $seat) {
            throw new \InvalidArgumentException(sprintf('A game has seats 0 and 1, not %d.', $seat));
        }
        $this->cards = self::areas(ZoneKind::cardZones(), $cards);
        $this->dice = self::areas(ZoneKind::diceZones(), $dice);
    }

    /** @return list<CardInstance> */
    public function cards(ZoneKind $zone): array
    {
        return $this->cards[$zone->value] ?? throw new \InvalidArgumentException(
            sprintf('The %s area holds Gig dice, not cards.', $zone->value),
        );
    }

    /** @return list<GigDie> */
    public function dice(ZoneKind $zone): array
    {
        return $this->dice[$zone->value] ?? throw new \InvalidArgumentException(
            sprintf('The %s area holds cards, not Gig dice.', $zone->value),
        );
    }

    /** @param list<CardInstance> $cards */
    public function withCards(ZoneKind $zone, array $cards): self
    {
        $this->cards($zone);

        $cards = [...$this->cards, $zone->value => $cards];

        return new self($this->seat, $cards, $this->dice, $this->soldThisTurn, $this->calledThisTurn);
    }

    /** @param list<GigDie> $dice */
    public function withDice(ZoneKind $zone, array $dice): self
    {
        $this->dice($zone);
        $dice = [...$this->dice, $zone->value => $dice];

        return new self($this->seat, $this->cards, $dice, $this->soldThisTurn, $this->calledThisTurn);
    }

    /** [The two actions taken once per turn](#une-fois-par-tour): the card sold, the Legend called, or null. */
    public function withTurnActions(?string $sold, ?string $called): self
    {
        return new self($this->seat, $this->cards, $this->dice, $sold, $called);
    }

    /** The card area that holds this identity, null when none of this seat's does. */
    public function zoneOf(string $cardId): ?ZoneKind
    {
        foreach (ZoneKind::cardZones() as $zone) {
            foreach ($this->cards[$zone->value] as $card) {
                if ($card->id === $cardId) {
                    return $zone;
                }
            }
        }

        return null;
    }

    /**
     * Every card of the seven areas, area by area in rule order.
     *
     * @return list<CardInstance>
     */
    public function allCards(): array
    {
        return array_merge(...array_values($this->cards));
    }

    /**
     * @return array<string, mixed> `seat`, `zones` (each area by `ZoneKind` value, in rule order), `soldThisTurn` and
     *                              `calledThisTurn`
     */
    public function toArray(): array
    {
        $zones = [];
        foreach (ZoneKind::cases() as $zone) {
            $zones[$zone->value] = $zone->holdsDice()
                ? array_map(static fn (GigDie $die): array => $die->toArray(), $this->dice[$zone->value])
                : array_map(static fn (CardInstance $card): array => $card->toArray(), $this->cards[$zone->value]);
        }

        return [
            'seat' => $this->seat,
            'zones' => $zones,
            'soldThisTurn' => $this->soldThisTurn,
            'calledThisTurn' => $this->calledThisTurn,
        ];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        StateReader::exactKeys($data, ['seat', 'zones', 'soldThisTurn', 'calledThisTurn'], 'seat');
        $zones = StateReader::array($data, 'zones');
        $names = array_map(static fn (ZoneKind $zone): string => $zone->value, ZoneKind::cases());
        StateReader::exactKeys($zones, $names, 'set of areas');
        $cards = [];
        foreach (ZoneKind::cardZones() as $zone) {
            $list = StateReader::listOfArrays($zones, $zone->value);
            $cards[$zone->value] = array_map(CardInstance::fromArray(...), $list);
        }
        $dice = [];
        foreach (ZoneKind::diceZones() as $zone) {
            $dice[$zone->value] = array_map(GigDie::fromArray(...), StateReader::listOfArrays($zones, $zone->value));
        }

        return new self(
            StateReader::int($data, 'seat'),
            $cards,
            $dice,
            StateReader::nullableString($data, 'soldThisTurn'),
            StateReader::nullableString($data, 'calledThisTurn'),
        );
    }

    /**
     * Every area of `$zones` present, in that order, and no other key.
     *
     * @template T
     *
     * @param list<ZoneKind>        $zones
     * @param array<string, list<T>> $given
     *
     * @return array<string, list<T>>
     */
    private static function areas(array $zones, array $given): array
    {
        $areas = [];
        foreach ($zones as $zone) {
            $areas[$zone->value] = $given[$zone->value] ?? [];
            unset($given[$zone->value]);
        }
        if ([] !== $given) {
            throw new \InvalidArgumentException(sprintf('No such area here: %s.', implode(', ', array_keys($given))));
        }

        return $areas;
    }
}
