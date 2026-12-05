<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Twig;

use App\Core\Deck\Entity\DeckCard;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkDeckPiles;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkRamCheck;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * What the page of a Cyberpunk TCG deck (`templates/deck/cyberpunk_tcg/cards.html.twig`) needs and the Core's deck
 * controller does not hand it — cyberpunk E4/5.1. The controller passes the deck's rows by section and nothing else;
 * the plugin reads them here, the way the card sheet reads its printings ({@see CyberpunkCardExtension}), and the Core
 * is not changed for them.
 *
 * - `cyberpunk_ram_limits(sections)` — the RAM Limit of each colour (3.20.5.1), computed by the checklist's own
 *   {@see CyberpunkRamCheck::limits()}: the page and the 7.3.4 line cannot disagree;
 * - `cyberpunk_main_groups(lines)` — the main deck by card type, in the order of the official list (`Units`, `Gears`,
 *   `Programs`, {@see CyberpunkDeckSection::headings()}); a type the list does not print is never hidden, it goes last
 *   under its own name.
 */
final class CyberpunkDeckExtension extends AbstractExtension
{
    public function __construct(private readonly CyberpunkRamCheck $ram)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('cyberpunk_ram_limits', $this->ramLimits(...)),
            new TwigFunction('cyberpunk_main_groups', $this->mainGroups(...)),
        ];
    }

    /**
     * @param array<string, DeckCard[]> $sections
     *
     * @return array<string, int> colour => limit, the four colours in the order of `CyberpunkColor`
     */
    public function ramLimits(array $sections): array
    {
        return $this->ram->limits(CyberpunkDeckPiles::of($sections))->toArray();
    }

    /**
     * @param DeckCard[] $lines the `main` rows
     *
     * @return list<array{heading: string, lines: list<DeckCard>}> the non-empty groups, official order first
     */
    public function mainGroups(array $lines): array
    {
        $groups = [];
        foreach (CyberpunkDeckSection::Main->headings() as $heading) {
            $groups[$heading] = [];
        }
        foreach ($lines as $line) {
            $card = $line->getCard();
            $type = $card instanceof CardCyberpunk ? (string) $card->getCardType() : '';
            $heading = self::heading($type);
            $groups[$heading] ??= [];
            $groups[$heading][] = $line;
        }

        $shown = [];
        foreach ($groups as $heading => $groupLines) {
            if ([] !== $groupLines) {
                $shown[] = ['heading' => $heading, 'lines' => $groupLines];
            }
        }

        return $shown;
    }

    /** `Unit` → `Units`, as the list prints it; a type it does not print keeps its name, `Other` when it has none. */
    private static function heading(string $type): string
    {
        if ('' === $type) {
            return 'Other';
        }
        $plural = $type.'s';

        return \in_array($plural, CyberpunkDeckSection::Main->headings(), true) ? $plural : $type;
    }
}
