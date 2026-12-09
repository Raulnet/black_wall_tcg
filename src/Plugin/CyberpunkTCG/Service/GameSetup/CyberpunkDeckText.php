<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;

/**
 * A deck in base, written back as the list text the engine reads — cyberpunk E8/4.1.
 *
 * <a id="le-pont"></a>
 * **Why a text and not a reader of entities**: the engine reads a deck in ONE place, `Game/Deck/GameDeckReader`,
 * which parses a list, resolves each name on the printed corpus and holds it to 7.3 (`DeckRequirements`). A second
 * reader working on `DeckCard` rows would have to resolve names and build a `GameDeck` again — two readings of the
 * same deck, which could disagree. Writing the rows back as a list keeps the reader single, and `Game/` free of
 * Doctrine (ADR 0662): this class is the only one that reads the entity.
 *
 * The list is the plugin's format (`document/deck/README.md`): `# name`, then one heading per section and one line
 * `quantity Name: Subtitle` per row — `Card::$name` is the card's display name, the key the importer resolves.
 * **The order is the rows' id order**, which is the list's order for a deck imported once (the importer adds its rows
 * in list order); a deck edited in the builder keeps the order its rows were added in. The main deck is written under
 * ONE heading, `// Units`: the reader only reads the section a heading opens, and splitting by type would reorder
 * the rows. The sideboard is written too: the reader counts its copies under 7.3.3
 * (ADR 0676) and plays none of them (ADR 0664).
 */
final readonly class CyberpunkDeckText
{
    /** The heading word under which each section is written; `Units` opens the main deck (`CyberpunkDeckSection`). */
    private const array HEADINGS = ['legends' => 'Legends', 'main' => 'Units', 'sideboard' => 'Sideboard'];

    public function of(Deck $deck): string
    {
        $rows = $deck->getDeckCards()->toArray();
        usort($rows, static fn (DeckCard $a, DeckCard $b): int => ($a->getId() ?? 0) <=> ($b->getId() ?? 0));
        $lines = ['# ' . (string) $deck->getName()];
        foreach (CyberpunkDeckSection::cases() as $section) {
            $inSection = array_filter(
                $rows,
                static fn (DeckCard $row): bool => $section->value === $row->getSection(),
            );
            if ([] === $inSection) {
                continue;
            }
            $lines[] = '';
            $lines[] = '// ' . self::HEADINGS[$section->value];
            foreach ($inSection as $row) {
                $lines[] = sprintf('%d %s', $row->getQuantity(), (string) $row->getCard()?->getName());
            }
        }

        return implode("\n", $lines) . "\n";
    }
}
