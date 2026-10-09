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
     * Section id => the header **as printed** in `Resources/Decks/*.txt`.
     *
     * `SECTIONS` cannot serve on its own: reading is case- and space-insensitive
     * (`resolveSection()` folds `Main Deck`, `maindeck` and `MAINDECK` together), so
     * reversing it would export `Maindeck:` where every file on disk says `MainDeck:`. The
     * deck builder's text view is meant to be *identical* to those files, and the pair lives
     * here so that adding a section cannot update one direction and forget the other.
     */
    public const HEADERS = [
        'legend' => 'Legend',
        'champion' => 'Champion',
        'main' => 'MainDeck',
        'battlefield' => 'Battlefields',
        'rune' => 'Runes',
        'sideboard' => 'Sideboard',
    ];

    /**
     * The order the sections appear in on disk — **not** the order the builder displays
     * them in.
     *
     * The two are genuinely different and both are right. The deck panel shows groups in
     * the setup order of rule 110 (Legend, Champion, Battlefields, Runes, Main), because
     * that is the order a deck is put into play. The files, uniformly across all sixteen,
     * put the Main Deck third. Since the text view exists to be pasted back in, it follows
     * the files — so an export reads like the lists already in the repository instead of
     * like a second dialect of the same format.
     *
     * The parser itself does not care about section order; this is about the export being
     * recognisable, not about it being parseable.
     */
    public const EXPORT_ORDER = ['legend', 'champion', 'main', 'battlefield', 'rune', 'sideboard'];

    /**
     * `sideboard` is the one section id the Core Rules do not name (verified twice). It is
     * not an export artefact though: it is how a player adapts the deck **between the games
     * of a match** — rule 488 defines 1v1 (Match) as a Best of 3, first to two Game Wins,
     * and 488.5-6 already has the game state reset and the Battlefields rotated between
     * games. The main-deck half of that adaptation simply lives in the tournament rules
     * rather than in this document.
     *
     * That is why the cards are imported rather than dropped. They still never enter a
     * population on their own — `RiftboundDeckCompositionBuilder` counts only `maindeck`,
     * `runes`, `legend` and `champion` — but a caller-declared substitution can now move a
     * copy into the main deck before the KPI run, which is how the games 2-3 configuration
     * is analysed (`RiftboundSideboardSubstitution`, and
     * `src/Plugin/Riftbound/document/deck-analyse/README.md#sideboard`).
     *
     * What remains open is storage, not computation: `DeckAnalyse` is `OneToOne`, so a
     * post-sideboard analysis overwrites the game 1 one
     * (`src/Plugin/Riftbound/document/deck-analyse/limits.md#pistes`).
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

    /**
     * L'inverse, et il vit **ici** pour que les deux ne puissent pas diverger : rien ne stocke le
     * slug d'un deck, donc quiconque veut retrouver le fichier d'où vient une liste — le playbook
     * d'un deck, par exemple — doit refaire ce chemin en sens contraire.
     *
     * **La réciproque n'est pas exacte, et il faut le savoir avant de s'en servir.**
     * `deckNameFromPath()` écrase `_` et `-` sur la même espace, donc un fichier nommé avec des
     * tirets ne se retrouve pas. Les 34 listes du corpus n'utilisent que des `_`, ce qui rend la
     * réciproque exacte aujourd'hui — c'est un fait mesurable sur le dossier, pas une garantie, et
     * le jour où un tiret apparaît, ce qui casse est une recherche de fichier qui rend « pas de
     * playbook » : une réponse plausible et fausse. Un slug en base réglerait la question.
     */
    public function deckSlugFromName(string $name): string
    {
        return strtolower(str_replace(' ', '_', trim($name)));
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
