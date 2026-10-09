<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **391.3.a / 359.3.e.14.a — « *Recycle that spell AFTER YOU PLAY IT* » : le rang lié a-t-il JOUÉ sa
 * carte ?** (`Fizz, Trickster`, task-168).
 *
 * ```
 * 391.3.a.     Some Delayed Replacements take the form "then recycle it," or "then banish it," in
 *              reference to chain items being played by linked abilities or instructions.
 * 359.3.e.14.a. In order for a later linked instruction to execute, its earlier linked instruction
 *              must have executed.
 * ```
 *
 * Le jeu d'une carte par une résolution (420.3) est NOTÉ sur l'item qui résout au moment où il a
 * lieu (`PlayCard` `#note-le-jeu`, {@see ChainItem::playedKey()}) : un « *you may* » décliné, un sort
 * impayable ou sans cible (420.3.c) n'ont rien joué, et la carte reste au Trash où elle était. C'est
 * l'écart avec « *Then recycle it* » de `Kai'Sa`, qui nomme la carte désignée sans condition.
 */
final readonly class LimitedPlayWasMade implements BoardPredicate
{
    public function __construct(private int $rank)
    {
    }

    public function rule(): string
    {
        return '391.3.a';
    }

    public function label(): string
    {
        return 'limited_play_was_made';
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        return $game->topChainItem()?->choice(ChainItem::playedKey($this->rank)) === true;
    }
}
