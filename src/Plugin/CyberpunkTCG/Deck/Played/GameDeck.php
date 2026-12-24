<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Played;

/**
 * A deck a game may start with — cyberpunk E8/2.2: its two parts of 7.3, « *3 Legend cards and a "main deck"
 * of 40-50 non-Legend cards* », one entry per COPY, in the order of the list. The sideboard is not here (ADR 0664):
 * the reader counts its copies under 7.3.3 and keeps none.
 *
 * Built only by {@see GameDeckReader}, which refuses a deck that does not follow 7.3: an instance is a deck that does.
 * What plays it is the Rust engine, which reads the list again (`native/cyberpunk/src/deck/`).
 */
final readonly class GameDeck
{
    /**
     * @param list<PrintedCard> $legends the three Legends, in the order of the list
     * @param list<PrintedCard> $main    the main deck, one entry per copy, in the order of the list
     */
    public function __construct(public string $title, public array $legends, public array $main)
    {
    }
}
