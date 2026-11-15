<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck;

use App\Core\Contract\DeckLegalityInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Legality\LegalityCheck;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceConstructionChecks;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceDeckPiles;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceFormatCheck;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceOverrideChecks;
use App\Plugin\OnePieceCardGame\OnePieceGame;

/**
 * The checklist of a One Piece deck — one-piece E2/3.1, resolved by `DeckLegalityService` on `supports()` (ADR 0194).
 *
 * Three families, one class each, in the order of display:
 *
 * 1. {@see OnePieceConstructionChecks} — 5.1.2 (one Leader, fifty cards, the DON!! deck), 5.1.2.1, 5.1.2.2, 5.1.2.3;
 * 2. {@see OnePieceFormatCheck} — the format's list, by card number, OPEN since no rule of the rulebook founds it;
 * 3. {@see OnePieceOverrideChecks} — 5.1.2.4, a signal per card of the tracked list the deck holds.
 *
 * Every count is by card number (`CardOnePiece::$cardNumber`), never by row: a row is a printing (ADR 0191).
 */
final readonly class OnePieceDeckLegality implements DeckLegalityInterface
{
    public function __construct(
        private OnePieceConstructionChecks $construction,
        private OnePieceFormatCheck $format,
        private OnePieceOverrideChecks $overrides,
    ) {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === OnePieceGame::SLUG;
    }

    /**
     * @param array<string, \App\Core\Deck\Entity\DeckCard[]> $sections
     *
     * @return LegalityCheck[]
     */
    public function checks(Deck $deck, array $sections, ?string $format = null): array
    {
        $piles = OnePieceDeckPiles::of($sections);
        $present = $this->overrides->present($piles);

        return [
            ...$this->construction->checks($piles, $present),
            $this->format->check($deck->getGame(), $piles, $format),
            ...$this->overrides->checks($piles, $present),
        ];
    }
}
