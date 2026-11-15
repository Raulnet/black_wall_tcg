<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\DeckImport;

/**
 * A deck list whose first line that is neither blank nor a `//` comment is not `# Nom du deck` — one-piece E2/2.1.
 *
 * The only thing {@see OnePieceDeckListParser} throws on: a deck stored without a name could not be found again, and
 * no name is invented for it. The line it stopped on is part of the message, as every report of the parser.
 * A JSON-array list (E2/2.1.1) that is invalid JSON, not a non-empty array, or has no name first throws it
 * too.
 */
final class DeckListWithoutName extends \DomainException
{
    public static function atLine(?int $line): self
    {
        return new self(null === $line
            ? 'La liste de deck est vide : sa première ligne doit être « # Nom du deck ».'
            : sprintf('Ligne %d : la liste de deck n\'a pas de nom, elle doit commencer par « # Nom du deck ».', $line));
    }

    /**
     * A text that starts with `[` and is not a JSON array whose first element is the deck name (E2/2.1.1).
     */
    public static function inJsonArray(string $reason): self
    {
        return new self(sprintf(
            'Liste JSON sans nom : %s ; elle doit être un tableau dont le premier élément est le nom du deck.',
            $reason,
        ));
    }
}
