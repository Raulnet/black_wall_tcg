<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckImport;

use App\Plugin\Riftbound\Exception\InvalidDeckListException;

/**
 * Reads the plain-text deck lists of `Resources/Decks/*.txt`:
 *
 *     Legend:
 *     1 Jinx, Loose Cannon
 *
 *     MainDeck:
 *     3 Brazen Buccaneer
 *
 * The section headers are a closed vocabulary owned by the plugin — the Core only stores
 * the resulting id as an opaque string in `DeckCard::$section` (see `.agent/plugin.md`:
 * game-specific knowledge never leaks into the Core). An unknown header is an error, not
 * a silently ignored block: it would mean the corpus grew a concept we do not model yet.
 */
final class RiftboundDeckListParser
{
    /** Header found in the files => `DeckCard::$section` id. */
    public const SECTIONS = [
        'legend' => 'legend',
        'champion' => 'champion',
        'maindeck' => 'main',
        'battlefields' => 'battlefield',
        'runes' => 'rune',
        'sideboard' => 'sideboard',
    ];

    /**
     * `sideboard` is the one section id the Core Rules do not name (verified twice). It is
     * not an export artefact though: it is how a player adapts the deck **between the games
     * of a match** — rule 486 defines 1v1 (Match) as a Best of 3, first to two Game Wins,
     * and 486.5-6 already has the game state reset and the Battlefields rotated between
     * games. The main-deck half of that adaptation simply lives in the tournament rules
     * rather than in this document.
     *
     * That is why the cards are imported rather than dropped — and also why they can never
     * enter a population here: `RiftboundDeckCompositionBuilder` reads only `maindeck`,
     * `runes`, `legend` and `champion`, so a sideboard card is never drawn, never channelled
     * and never counted by a KPI.
     *
     * The consequence for the analysis is stated once, in `src/Plugin/Riftbound/document/deck-analyse/limits.md#pistes`: a
     * stored `DeckAnalyse` describes the **game 1** configuration. Games 2 and 3 are a
     * different deck, so one analysis per deck cannot describe a match.
     */
    public const UNGROUNDED_SECTIONS = ['sideboard'];

    /**
     * @return list<array{quantity: int, name: string, section: string}> in file order
     *
     * @throws InvalidDeckListException
     */
    public function parse(string $contents): array
    {
        $lines = [];
        $section = null;

        foreach (preg_split('/\R/', $contents) ?: [] as $number => $raw) {
            $line = trim($raw);
            if ($line === '') {
                continue;
            }

            if (str_ends_with($line, ':')) {
                $section = $this->resolveSection(substr($line, 0, -1), $number + 1);

                continue;
            }

            $lines[] = $this->parseEntry($line, $section, $number + 1);
        }

        return $lines;
    }

    /**
     * Deck lists carry a display name nowhere, so the file name is the name:
     * `jinx_champion_deck_origin.txt` => `Jinx Champion Deck Origin`.
     */
    public function deckNameFromPath(string $path): string
    {
        $slug = pathinfo($path, PATHINFO_FILENAME);

        return ucwords(str_replace(['_', '-'], ' ', $slug));
    }

    private function resolveSection(string $header, int $lineNumber): string
    {
        $key = strtolower(str_replace([' ', '_'], '', trim($header)));
        $section = self::SECTIONS[$key] ?? null;
        if ($section === null) {
            throw new InvalidDeckListException(sprintf(
                'Unknown deck section "%s" on line %d (known: %s)',
                $header,
                $lineNumber,
                implode(', ', array_keys(self::SECTIONS)),
            ));
        }

        return $section;
    }

    /**
     * @return array{quantity: int, name: string, section: string}
     */
    private function parseEntry(string $line, ?string $section, int $lineNumber): array
    {
        if ($section === null) {
            throw new InvalidDeckListException(sprintf(
                'Card line "%s" on line %d appears before any section header',
                $line,
                $lineNumber,
            ));
        }

        if (preg_match('/^(\d+)\s+(\S.*)$/u', $line, $matches) !== 1) {
            throw new InvalidDeckListException(sprintf(
                'Malformed deck line "%s" on line %d, expected "<quantity> <card name>"',
                $line,
                $lineNumber,
            ));
        }

        return [
            'quantity' => (int) $matches[1],
            'name' => trim($matches[2]),
            'section' => $section,
        ];
    }
}
