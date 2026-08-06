<?php

declare(strict_types=1);

namespace App\Core\Deck\Exception;

use App\Core\Deck\Entity\Deck;

/**
 * Raised when no plugin claims the deck's game. It is a configuration error, not a user
 * error: a game with cards in base but no `DeckAnalyseInterface` implementation means the
 * plugin is incomplete (`.agent/plugin.md`), so it must be loud rather than silently
 * producing an empty analysis.
 */
final class UnsupportedDeckAnalyseException extends \RuntimeException
{
    public static function forDeck(Deck $deck): self
    {
        return new self(sprintf(
            'No deck analyser supports game "%s" (deck "%s")',
            $deck->getGame()?->getSlug() ?? 'unknown',
            $deck->getName() ?? 'unnamed',
        ));
    }
}
