<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * One player's side of the table: the seven card zones of 3.2 → 3.10 and the ten DON!! cards.
 *
 * The nine zones of the rulebook are all here, two of them DERIVED: the DON!! deck (3.3) and the cost area (3.9) are
 * the DON!! whose state says so (`donsIn()`), never a second list that could disagree with the first.
 *
 * Complete by design (E5-7): the deck, the hand and the Life keep the identity and the order of their hidden cards,
 * so that a per-seat projection is later one more function, not a rewrite. No projection lives here.
 *
 * <a id="degat-sans-vie"></a>
 * `$leaderDamagedWithoutLife` is the one EVENT the state keeps for a rule that reads it later: a damage was dealt to
 * this seat's Leader while its Life was empty (7.1.4.1.1.1, 4.6.2) — the defeat condition of 9.2.1.1, which the rule
 * processing (`End/RuleProcessing`) reads and turns into the end of the game. Nothing re-derives it once the battle is over:
 * an empty Life alone is no defeat. Serialised only when true (`leaderDamagedWithoutLife: true`).
 */
#[Draft]
final readonly class SeatState
{
    /** @var array<string, CardZone> keyed by `ZoneKind` value, in rule order */
    public array $zones;

    /**
     * @param array<string, CardZone> $zones the seven card zones; a missing one is empty
     * @param list<DonCard>           $dons  the ten DON!! cards, in identity order
     */
    public function __construct(
        public int $seat,
        array $zones,
        public array $dons,
        public bool $leaderDamagedWithoutLife = false,
    ) {
        $ordered = [];
        foreach (ZoneKind::cardZones() as $kind) {
            $zone = $zones[$kind->value] ?? new CardZone($kind);
            if ($zone->kind !== $kind) {
                throw new \InvalidArgumentException(
                    sprintf('Zone "%s" filed as "%s".', $zone->kind->value, $kind->value),
                );
            }
            $ordered[$kind->value] = $zone;
        }
        if ([] !== array_diff_key($zones, $ordered)) {
            throw new \InvalidArgumentException('A seat has only the seven card zones of 3.1.1 besides its DON!!.');
        }
        $this->zones = $ordered;
    }

    public function zone(ZoneKind $kind): CardZone
    {
        return $this->zones[$kind->value]
            ?? throw new \LogicException(sprintf('Zone "%s" is read through donsIn(), not as cards.', $kind->value));
    }

    public function withZone(CardZone $zone): self
    {
        return new self(
            $this->seat,
            [$zone->kind->value => $zone] + $this->zones,
            $this->dons,
            $this->leaderDamagedWithoutLife,
        );
    }

    /** @param list<DonCard> $dons */
    public function withDons(array $dons): self
    {
        return new self($this->seat, $this->zones, $dons, $this->leaderDamagedWithoutLife);
    }

    /** 7.1.4.1.1.1, 9.2.1.1 — a damage was dealt to this seat's Leader with no card left in its Life. */
    public function withLeaderDamagedWithoutLife(): self
    {
        return new self($this->seat, $this->zones, $this->dons, true);
    }

    /** @return list<DonCard> */
    public function donsIn(DonState $state): array
    {
        return array_values(array_filter($this->dons, static fn (DonCard $don): bool => $don->state === $state));
    }

    /** @return list<DonCard> the DON!! given to this card (6.5.5.1) */
    public function donsGivenTo(string $cardId): array
    {
        return array_values(array_filter($this->dons, static fn (DonCard $don): bool => $don->holder === $cardId));
    }

    /** @return array<string, CardInstance> every card of the seat, keyed by id */
    public function cardsById(): array
    {
        $cards = [];
        foreach ($this->zones as $zone) {
            foreach ($zone->cards as $card) {
                $cards[$card->id] = $card;
            }
        }

        return $cards;
    }

    /**
     * The seven card zones in rule order, then the ten DON!! in identity order.
     *
     * @return array{
     *     seat: int,
     *     zones: array<string, list<array<string, int|string|bool>>>,
     *     don: list<array<string, string>>,
     *     leaderDamagedWithoutLife?: true,
     * }
     */
    public function toArray(): array
    {
        $data = [
            'seat' => $this->seat,
            'zones' => array_map(static fn (CardZone $zone): array => $zone->toArray(), $this->zones),
            'don' => array_map(static fn (DonCard $don): array => $don->toArray(), $this->dons),
        ];
        if ($this->leaderDamagedWithoutLife) {
            $data['leaderDamagedWithoutLife'] = true;
        }

        return $data;
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        $raw = ArrayReader::array($data, 'zones');
        $zones = [];
        foreach (ZoneKind::cardZones() as $kind) {
            $zones[$kind->value] = CardZone::fromArray($kind, ArrayReader::listOfArrays($raw, $kind->value));
        }
        if (count($raw) !== count($zones)) {
            throw new \InvalidArgumentException('A seat payload names a zone the state does not carry.');
        }
        $dons = array_map(
            static fn (array $don): DonCard => DonCard::fromArray($don),
            ArrayReader::listOfArrays($data, 'don'),
        );

        if (array_key_exists('leaderDamagedWithoutLife', $data) && true !== $data['leaderDamagedWithoutLife']) {
            throw new \InvalidArgumentException('Seat key "leaderDamagedWithoutLife" is written only as true.');
        }

        return new self(
            ArrayReader::int($data, 'seat'),
            $zones,
            $dons,
            array_key_exists('leaderDamagedWithoutLife', $data),
        );
    }
}
