<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Support;

use App\Plugin\CyberpunkTCG\Deck\Played\TrackedPrintedCorpus;

/**
 * The tracked corpus and deck lists, read from the repository — built fresh at each call, never cached in a static
 * (`tests/Support/NoStaticDataTest`).
 */
final class CyberpunkRepository
{
    public const string ROOT = __DIR__ . '/../../../..';
    public const string CORPUS = self::ROOT . '/src/Plugin/CyberpunkTCG/Cards/cards.json';
    public const string DECKS = self::ROOT . '/src/Plugin/CyberpunkTCG/Resources/Decks';

    public static function tracked(): TrackedPrintedCorpus
    {
        return TrackedPrintedCorpus::fromFile(self::CORPUS);
    }

    public static function list(string $file): string
    {
        return (string) file_get_contents(self::DECKS . '/' . $file);
    }

    /** @return list<string> the nine lists of `Resources/Decks/`, by file name */
    public static function lists(): array
    {
        $files = array_map(static fn (string $path): string => basename($path), glob(self::DECKS . '/*.txt') ?: []);
        sort($files);

        return $files;
    }
}
