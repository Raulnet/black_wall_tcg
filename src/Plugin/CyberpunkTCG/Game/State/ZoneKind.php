<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * The nine areas each player has (chapter 05), in the order the rulebook numbers them, `5.4` → `5.13`.
 *
 * The « friendly » and « rival » Gig areas (5.11, 5.12) are ONE area seen from each side: each seat has its own
 * `Gig`, and the rival Gig area of a seat is the `Gig` of the other seat.
 *
 * Each case answers what ITS rule imposes, and nothing else:
 *
 * - public or hidden (5.3), with the sub-rule that says so (`visibilityRule()`);
 * - whether it holds Gig dice instead of cards (`holdsDice()` — the fixer area and the Gig area, 5.10, 5.11, 6.1);
 * - whether the seat CONTROLS what it holds (1.7.2: the friendly Gig area, field, Legends area, Eddies area) — the
 *   controller is never stored, it is the seat whose area holds the piece (`GameState::controllerOf()`);
 * - whether its cards are ready or spent (8.6.3: the Legends area, field and Eddies area).
 *
 * <a id="ordre"></a>
 * **Every area is stored as a list, and index 0 has one meaning per area**: the TOP of a pile for the deck (5.5.3,
 * 5.5.8), the trash (5.9.4), the removed pile (5.13.1) and the fixer area (7.8.1 stacks d4 at the bottom, so a full
 * fixer area reads `d20 … d4`); the LEFT-MOST card of the Legends area (7.7.4). The hand keeps an order its player may
 * change (5.4.2); the field, the Eddies area and the Gig area have no order rule and keep one nobody reads.
 */
enum ZoneKind: string
{
    case Hand = 'hand';
    case Deck = 'deck';
    case Field = 'field';
    case Legends = 'legends';
    case Eddies = 'eddies';
    case Trash = 'trash';
    case Fixer = 'fixer';
    case Gig = 'gig';
    case Removed = 'removed';

    public function rule(): string
    {
        return match ($this) {
            self::Hand => '5.4',
            self::Deck => '5.5',
            self::Field => '5.6',
            self::Legends => '5.7',
            self::Eddies => '5.8',
            self::Trash => '5.9',
            self::Fixer => '5.10',
            self::Gig => '5.11',
            self::Removed => '5.13',
        };
    }

    public function visibility(): Visibility
    {
        return self::Hand === $this || self::Deck === $this ? Visibility::Hidden : Visibility::Public;
    }

    /** The sub-rule that says whether this area is public or hidden. */
    public function visibilityRule(): string
    {
        return match ($this) {
            self::Hand => '5.4.2',
            self::Deck => '5.5.2',
            self::Field => '5.6.3',
            self::Legends => '5.7.4',
            self::Eddies => '5.8.3',
            self::Trash => '5.9.2',
            self::Fixer => '5.10.2',
            self::Gig => '5.11.2',
            self::Removed => '5.13.1',
        };
    }

    /** 5.10.1, 5.11.3, 6.1: the fixer area and the Gig area hold Gig dice, never a card. */
    public function holdsDice(): bool
    {
        return self::Fixer === $this || self::Gig === $this;
    }

    /** 1.7.2: the seat controls the pieces of its Gig area, field, Legends area and Eddies area — and no other. */
    public function isControlled(): bool
    {
        return in_array($this, [self::Field, self::Legends, self::Eddies, self::Gig], true);
    }

    /** 8.6.3: the cards of the Legends area, the field and the Eddies area are ready or spent. */
    public function isOriented(): bool
    {
        return in_array($this, [self::Field, self::Legends, self::Eddies], true);
    }

    /**
     * The seven areas that hold cards, in rule order.
     *
     * @return list<self>
     */
    public static function cardZones(): array
    {
        return array_values(array_filter(self::cases(), static fn (self $zone): bool => !$zone->holdsDice()));
    }

    /**
     * The two areas that hold Gig dice, in rule order.
     *
     * @return list<self>
     */
    public static function diceZones(): array
    {
        return [self::Fixer, self::Gig];
    }
}
