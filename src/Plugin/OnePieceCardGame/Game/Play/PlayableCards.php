<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * 6.5.3.1 — « Vous pouvez jouer une carte Personnage ou une carte Lieu en vous acquittant de son coût, ou activer une
 * carte Événement ayant [Principale] depuis votre main. » What KIND of card of the hand the Main phase may play.
 *
 * The category is printed (`PrintedCards`); whether an Event has `[Principale]` (10.2.3.1) is what the compiler read
 * in its text — a `main` window of its artefact (`CompiledTexts`), never a list of cards. An Event the compiler did
 * not read as `[Main]` is not offered: a gap of the AST, named by the fiche, never repaired here.
 *
 * Whether the seat can PAY is the cost's business (`CurrentCost`), read by whoever offers.
 */
#[Draft]
final readonly class PlayableCards
{
    public function __construct(
        private PrintedCards $cards,
        private CompiledTexts $texts,
    ) {
    }

    public function category(string $number): OnePieceCardCategory
    {
        return $this->cards->card($number)->category;
    }

    public function isPlayable(string $number): bool
    {
        return match ($this->category($number)) {
            OnePieceCardCategory::Character, OnePieceCardCategory::Stage => true,
            OnePieceCardCategory::Event => in_array('main', $this->texts->windows($number), true),
            default => false,
        };
    }

    /**
     * 10.2.4.1 — an Event whose text has a `[Contre]` (a `counter` window of its artefact): activated from the hand at
     * the opponent's Counter step (7.1.3.1.2, `Battle/CounterEvents`), never in the Main phase.
     */
    public function isCounterEvent(string $number): bool
    {
        return OnePieceCardCategory::Event === $this->category($number)
            && in_array('counter', $this->texts->windows($number), true);
    }

    /** The rule that says how a card of this category is paid for and where it goes. */
    public function payingRule(string $number): string
    {
        return match ($this->category($number)) {
            OnePieceCardCategory::Event => '2.7.3',
            OnePieceCardCategory::Stage => '2.7.4',
            default => '2.7.2',
        };
    }
}
