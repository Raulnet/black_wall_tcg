<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

use App\Core\Contract\DeckLegalityInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Legality\LegalityCheck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkConstructionChecks;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkDeckPiles;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkFormatCheck;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkRamCheck;

/**
 * The checklist of a Cyberpunk TCG deck — cyberpunk E4/3.1, resolved by `DeckLegalityService` on `supports()`
 * (ADR 0194). Every line cites its rule, read in the rulebook; in the order of display:
 *
 * 1. {@see CyberpunkConstructionChecks} — 7.3 (three Legends), 7.3.1 (no two Legends of one name), 7.3.2 (40 to 50),
 *    7.3 (no Legend in the main deck), 7.3.3 (three copies), and the sideboard (0 to 7, ADR 0570) when there is one;
 * 2. {@see CyberpunkRamCheck} — 7.3.4, colour by colour (3.20);
 * 3. {@see CyberpunkFormatCheck} — 7.3.6, `standard` when the caller names no format (ADR 0563), the source's list and
 *    the one curated by hand (ADR 0568).
 *
 * A row this plugin cannot read (an unknown section, a card of another game) is a line of its own, OPEN, never dropped.
 */
final readonly class CyberpunkDeckLegality implements DeckLegalityInterface
{
    public function __construct(
        private CyberpunkConstructionChecks $construction,
        private CyberpunkRamCheck $ram,
        private CyberpunkFormatCheck $format,
    ) {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === CyberpunkGame::SLUG;
    }

    /**
     * @param array<string, \App\Core\Deck\Entity\DeckCard[]> $sections
     *
     * @return LegalityCheck[]
     */
    public function checks(Deck $deck, array $sections, ?string $format = null): array
    {
        $piles = CyberpunkDeckPiles::of($sections);
        $checks = [
            ...$this->construction->checks($piles),
            $this->ram->check($piles),
            $this->format->check($piles, $format, $deck->getGame()),
        ];
        if ($piles->unread > 0) {
            $checks[] = new LegalityCheck(
                sprintf(
                    '%d card(s) outside the legends, main and sideboard sections, or of another game',
                    $piles->unread,
                ),
                LegalityCheck::OPEN,
                null,
                [],
                'unread',
                $piles->unread,
                0,
            );
        }

        return $checks;
    }
}
