<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The nine zones each player has (3.1.1, 3.1.3), in the order the rulebook numbers them, `3.2` → `3.10`.
 *
 * Each case answers what ITS rule imposes, and nothing else:
 *
 * - open or secret (3.1.5) — deck, hand and Life are secret, the six others open; a face-up Life card is an open
 *   card by exception (3.10.2.1), which the card itself carries (`CardInstance::$faceUp`), not the zone;
 * - whether the order of its cards means something (`isOrdered()`);
 * - its capacity — one Leader (3.6.1, 5.1.2), five Characters (3.7.6), one Stage (3.8.5);
 * - whether its cards are oriented, active or rested (4.4.1);
 * - whether it holds cards of the deck or DON!! cards (3.3, 3.9.1).
 *
 * `donDeck` and `cost` hold DON!! only: the state does not keep them as card lists but derives them from each
 * seat's ten `DonCard` (see `DonState`).
 */
#[Draft]
enum ZoneKind: string implements CitesRule
{
    case Deck = 'deck';
    case DonDeck = 'don_deck';
    case Hand = 'hand';
    case Trash = 'trash';
    case Leader = 'leader';
    case Character = 'character';
    case Stage = 'stage';
    case Cost = 'cost';
    case Life = 'life';

    public function rule(): string
    {
        return match ($this) {
            self::Deck => '3.2',
            self::DonDeck => '3.3',
            self::Hand => '3.4',
            self::Trash => '3.5',
            self::Leader => '3.6',
            self::Character => '3.7',
            self::Stage => '3.8',
            self::Cost => '3.9',
            self::Life => '3.10',
        };
    }

    /** The sub-rule that says whether this zone is open or secret. */
    public function visibilityRule(): string
    {
        return match ($this) {
            self::Deck => '3.2.2',
            self::DonDeck => '3.3.2',
            self::Hand => '3.4.2',
            self::Trash => '3.5.2',
            self::Leader => '3.6.2',
            self::Character => '3.7.2',
            self::Stage => '3.8.2',
            self::Cost => '3.9.2',
            self::Life => '3.10.2',
        };
    }

    public function isOpen(): bool
    {
        return !in_array($this, [self::Deck, self::Hand, self::Life], true);
    }

    /**
     * Whether the ORDER of the zone is game information the state must keep.
     *
     * The deck (3.2.2, nobody may change it) and the Life (3.10.2, the top card is the one that moves) are stacks;
     * the trash is one too, new cards on top (3.5.2). The hand (3.4.2), the DON!! deck (3.3.2) and the cost area
     * (3.9.2) are freely reordered by their owner, and the field zones have no order rule. The state stores every
     * card zone as a list anyway — index 0 is the TOP of a stack — so an unordered zone simply keeps an order nobody
     * reads.
     */
    public function isOrdered(): bool
    {
        return in_array($this, [self::Deck, self::Trash, self::Life], true);
    }

    /** At most this many cards (null: no limit), with the rule that says so in `capacityRule()`. */
    public function capacity(): ?int
    {
        return match ($this) {
            self::Leader, self::Stage => 1,
            self::Character => 5,
            default => null,
        };
    }

    public function capacityRule(): ?string
    {
        return match ($this) {
            self::Leader => '3.6.1',
            self::Character => '3.7.6',
            self::Stage => '3.8.5',
            default => null,
        };
    }

    /** 4.4.1: the cards of the Leader, Character, Stage and cost areas are active or rested. */
    public function isOriented(): bool
    {
        return in_array($this, [self::Leader, self::Character, self::Stage, self::Cost], true);
    }

    /** The DON!! deck (3.3) and the cost area (3.9.1) hold DON!! cards, never a card of the deck. */
    public function holdsDon(): bool
    {
        return self::DonDeck === $this || self::Cost === $this;
    }

    /**
     * The seven zones that hold cards of the deck and the Leader, in rule order.
     *
     * @return list<self>
     */
    public static function cardZones(): array
    {
        return array_values(array_filter(self::cases(), static fn (self $zone): bool => !$zone->holdsDon()));
    }
}
