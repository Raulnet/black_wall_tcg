<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Run;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The deck lists of `Resources/Decks/`, read as files by their name without extension — no database, no `Deck` row:
 * the Draft plays a list as written, and `DraftRules::origin()` checks it against 5.1.2.
 */
#[Draft]
final readonly class DeckLists
{
    public const string DIRECTORY = __DIR__ . '/../../Resources/Decks';

    public function __construct(private string $directory = self::DIRECTORY)
    {
    }

    public function text(string $name): string
    {
        $path = $this->directory . '/' . $name . '.txt';
        if (!preg_match('/^[A-Za-z0-9_.-]+$/', $name) || !is_file($path)) {
            throw new \InvalidArgumentException(sprintf(
                'No deck list "%s" in Resources/Decks/: expected one of %s.',
                $name,
                implode(', ', $this->names()),
            ));
        }

        return (string) file_get_contents($path);
    }

    /** @return list<string> */
    public function names(): array
    {
        $names = array_map(
            static fn (string $path): string => basename($path, '.txt'),
            glob($this->directory . '/*.txt') ?: [],
        );
        sort($names, SORT_STRING);

        return $names;
    }
}
