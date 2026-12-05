<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

/**
 * The sections of a Cyberpunk TCG deck, a closed vocabulary of the plugin — cyberpunk E4/1.1.
 *
 * The value is what `DeckCard::$section` stores: the Core keeps that column an opaque string, and this enum is the
 * closed list the plugin accepts in it. Rule 7.3: « A legal deck of Cyberpunk TCG cards contains 3 Legend cards and a
 * "main deck" of 40-50 non-Legend cards », and ADR 0563 keeps a sideboard:
 *
 * - `legends` — the three Legends (7.3, 7.3.1), which give the deck its RAM Limits (3.20.3);
 * - `main` — the main deck, Units, Gears and Programs (7.3.2 to 7.3.4);
 * - `sideboard` — named by rule 1.7.1 (« side deck ») and defined nowhere else in the rulebook.
 *
 * **The list prints the main deck under three headings** (`Units`, `Gears`, `Programs`, see {@see self::headings()}):
 * they are a presentation by card type, not three sections — every one of them is stored as `main`. The six dice
 * (7.2) are not a section either: they are always the same set, nothing to build (ADR 0563).
 *
 * The full list format is written in `document/deck/README.md`.
 */
enum CyberpunkDeckSection: string
{
    /** The card type rule 7.3 names for the Legends section (« 3 Legend cards »), as the corpus writes it. */
    public const string LEGEND_TYPE = 'Legend';

    /** 7.3, 7.3.1 — three Legend cards, no two with the same name. */
    case Legends = 'legends';

    /** 7.3, 7.3.2 — 40 to 50 non-Legend cards. */
    case Main = 'main';

    /** 1.7.1 names it; its size and rules are written nowhere (⚖️ of E4/1.1). */
    case Sideboard = 'sideboard';

    public function label(): string
    {
        return match ($this) {
            self::Legends => 'Legends',
            self::Main => 'Main deck',
            self::Sideboard => 'Sideboard',
        };
    }

    /**
     * The `// Heading (count)` words of a list that open this section, as the reference deck prints them.
     *
     * @return list<string>
     */
    public function headings(): array
    {
        return match ($this) {
            self::Legends => ['Legends'],
            self::Main => ['Units', 'Gears', 'Programs'],
            self::Sideboard => ['Sideboard'],
        };
    }
}
