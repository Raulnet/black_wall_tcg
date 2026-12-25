<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkColor;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkRam;

/**
 * What a card PRINTS, as the texts of a session say it — cyberpunk E12/4.3: its name and its RAM from the tracked corpus
 * `Cards/cards.json`, its lines and their keywords from its CardAst (`Resources/Knowledge/CardAst/{slug}.json`, written
 * by `cyberpunk:ast:generate`), the definition of a keyword from the dictionary and the rulebook.
 *
 * <a id="sans-moteur"></a>
 * **No class of an engine is read here**: these are the two files the compiler writes and the corpus tracks;
 * the engine plays from its own copy of them (`native/cyberpunk/data/cards.json`).
 *
 * Read once per request at their first use, never between two (`NoStaticDataTest`). A card the corpus does not carry, or
 * whose artifact is missing or of another schema, throws, naming it.
 */
final class CyberpunkPrintedCards
{
    private const string PLUGIN = __DIR__ . '/../..';
    private const string CORPUS = self::PLUGIN . '/Cards/cards.json';
    private const string ARTIFACTS = self::PLUGIN . '/Resources/Knowledge/CardAst';

    /** The version of `Resources/Schema/CardAst.schema.json` read. */
    private const string SCHEMA = '1.6';

    /** @var array<string, array<string, mixed>>|null the entries of the corpus, by slug */
    private ?array $corpus = null;

    /** @var array<string, list<array<string, mixed>>> the lines of the cards read, by slug */
    private array $lines = [];

    private ?CyberpunkKeywordRules $keywords = null;

    /** Its name alone (3.9), as the journal and a refusal write it. */
    public function name(string $card): string
    {
        return $this->entry($card)['name'];
    }

    /** `Name: Subtitle`, or `Name` (3.9, 3.10): the name the screen writes. */
    public function displayName(string $card): string
    {
        $subtitle = $this->entry($card)['subname'] ?? null;

        return $this->name($card) . (\is_string($subtitle) && '' !== $subtitle ? ': ' . $subtitle : '');
    }

    /** @return array<string, string> the display name of every card of the corpus, by slug */
    public function displayNames(): array
    {
        $this->corpus ??= array_column(self::decoded(self::CORPUS)['cards'], null, 'slug');
        $slugs = array_map(strval(...), array_keys($this->corpus));

        return array_combine($slugs, array_map($this->displayName(...), $slugs));
    }

    /** 3.20.1: a number and a colour; `null` when the card prints no RAM or has no colour. */
    public function ram(string $card): ?CyberpunkRam
    {
        $entry = $this->entry($card);
        $color = \is_string($entry['color'] ?? null) ? CyberpunkColor::tryFrom($entry['color']) : null;

        return null === $color || !\is_int($entry['ram'] ?? null) ? null : new CyberpunkRam($color, $entry['ram']);
    }

    /** @return list<array<string, mixed>> its printed lines, as its CardAst carries them; none when it prints no text */
    public function lines(string $card): array
    {
        return $this->lines[$card] ??= self::read($card);
    }

    /** @return array<string, mixed>|null the line `$index` of the card */
    public function line(string $card, int $index): ?array
    {
        foreach ($this->lines($card) as $line) {
            if ($line['index'] === $index) {
                return $line;
            }
        }

        return null;
    }

    /** The name, definition and rule of each keyword (E9/4.4, ADR 0788). */
    public function keywords(): CyberpunkKeywordRules
    {
        return $this->keywords ??= new CyberpunkKeywordRules(self::PLUGIN);
    }

    /** @return array<string, mixed> */
    private function entry(string $card): array
    {
        $this->corpus ??= array_column(self::decoded(self::CORPUS)['cards'], null, 'slug');

        return $this->corpus[$card]
            ?? throw new \InvalidArgumentException(sprintf('No card %s in the corpus.', $card));
    }

    /** @return list<array<string, mixed>> */
    private static function read(string $card): array
    {
        $path = self::ARTIFACTS . '/' . $card . '.json';
        if (1 !== preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $card) || !is_file($path)) {
            throw new \RuntimeException(sprintf(
                'No CardAst of the card %s at %s: `make cyberpunk-ast-generate` writes them.',
                $card,
                $path,
            ));
        }
        $artifact = self::decoded($path);
        if (self::SCHEMA !== ($artifact['schemaVersion'] ?? null)) {
            throw new \RuntimeException(sprintf(
                'The CardAst of the card %s is not of the schema %s.',
                $card,
                self::SCHEMA,
            ));
        }

        return $artifact['lines'];
    }

    /** @return array<string, mixed> */
    private static function decoded(string $path): array
    {
        return json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
    }
}
