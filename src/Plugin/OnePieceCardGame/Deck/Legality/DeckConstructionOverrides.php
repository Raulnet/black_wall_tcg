<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Legality;

/**
 * Reads the tracked list of the cards whose text replaces a deck-building rule (one-piece E2/1.3, ADR 0195).
 *
 * The file is validated against its schema by `DeckConstructionOverridesTest`; this reader only refuses a version it
 * does not know, so a list written for another schema is never read as if it were this one.
 */
final class DeckConstructionOverrides
{
    public const VERSION = '1.1';

    private const LIST = __DIR__ . '/../../Resources/Dictionary/deck-construction-overrides.json';

    /** @var array<string, DeckConstructionOverride>|null */
    private ?array $byNumber = null;

    public function __construct(private readonly string $path = self::LIST)
    {
    }

    /**
     * The listed entries, keyed by card number.
     *
     * @return array<string, DeckConstructionOverride>
     */
    public function byNumber(): array
    {
        return $this->byNumber ??= $this->read();
    }

    /**
     * @return array<string, DeckConstructionOverride>
     */
    private function read(): array
    {
        $document = json_decode((string) file_get_contents($this->path), true, 512, \JSON_THROW_ON_ERROR);
        if (!\is_array($document) || ($document['version'] ?? null) !== self::VERSION) {
            throw new \UnexpectedValueException(sprintf(
                '%s: expected version %s of the deck-construction overrides.',
                $this->path,
                self::VERSION,
            ));
        }

        $entries = [];
        foreach ($document['overrides'] ?? [] as $entry) {
            $entries[(string) $entry['number']] = new DeckConstructionOverride(
                (string) $entry['number'],
                (string) $entry['name'],
                (string) $entry['printed'],
                (string) $entry['rule'],
                (string) $entry['kind'],
            );
        }

        return $entries;
    }
}
