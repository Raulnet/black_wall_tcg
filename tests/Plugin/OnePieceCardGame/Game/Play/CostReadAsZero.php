<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Game\Card\PrintedCard;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;

/** The printed cards of a test, one number's cost read as zero — the corpus prints no cost of zero. */
final readonly class CostReadAsZero implements PrintedCards
{
    public function __construct(
        private PrintedCards $cards,
        private string $number,
    ) {
    }

    public function card(string $number): PrintedCard
    {
        $card = $this->cards->card($number);
        if ($number !== $this->number) {
            return $card;
        }

        return new PrintedCard(
            $card->number,
            $card->category,
            $card->colors,
            $card->life,
            0,
            $card->power,
            $card->counter,
        );
    }

    public function knows(string $number): bool
    {
        return $this->cards->knows($number);
    }
}
