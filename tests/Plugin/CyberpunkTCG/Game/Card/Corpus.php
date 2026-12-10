<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Card;

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;

/**
 * The tracked corpus and deck lists, read from the repository — built fresh at each call, never cached in a static
 * (`tests/Support/NoStaticDataTest`).
 */
final class Corpus
{
    public const string ROOT = __DIR__ . '/../../../../..';
    public const string CORPUS = self::ROOT . '/src/Plugin/CyberpunkTCG/Cards/cards.json';
    public const string DECKS = self::ROOT . '/src/Plugin/CyberpunkTCG/Resources/Decks';

    public static function tracked(): TrackedPrintedCorpus
    {
        return TrackedPrintedCorpus::fromFile(self::CORPUS);
    }

    /**
     * What a game reads of the cards (E8/1.6): the tracked corpus and the CardAst artifacts on disk, which
     * `make cyberpunk-ast-generate` (and `make db-test`) writes — an absent one throws, naming the card.
     */
    public static function cards(): AbilityCharacteristics
    {
        return AbilityCharacteristics::inPlugin(self::ROOT . '/src/Plugin/CyberpunkTCG');
    }

    public static function list(string $file): string
    {
        return (string) file_get_contents(self::DECKS . '/' . $file);
    }

    /** @return list<string> the eight lists of `Resources/Decks/`, by file name */
    public static function lists(): array
    {
        $files = array_map(static fn (string $path): string => basename($path), glob(self::DECKS . '/*.txt') ?: []);
        sort($files);

        return $files;
    }
}
