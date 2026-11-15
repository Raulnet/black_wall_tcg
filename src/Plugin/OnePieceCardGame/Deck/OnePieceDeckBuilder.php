<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck;

use App\Core\Contract\DeckBuilderInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\OnePieceGame;

/**
 * The One Piece Card Game's own deck builder (`DeckBuilderInterface`, one-piece E2/1.4): `/decks/new` creates a One
 * Piece deck and `/decks/{id}/build` renders this template — a thin shell whose module
 * (`public/js/deckbuilder-onepiece/`, E2/5.2) loads everything from `/api/onepiece/decks/{id}` (E2/4.2). The context
 * still names the two sections a list composes (5.1.2) and the DON!! deck size; the screen reads both from the API.
 *
 * Autoconfigured by the contract's tag (`app.deck_builder`), so `DeckBuilderService::builder()` hands it out for the
 * game whose slug is {@see OnePieceGame::SLUG}, and nothing for any other.
 */
final readonly class OnePieceDeckBuilder implements DeckBuilderInterface
{
    public const TEMPLATE = 'deck/one_piece/build.html.twig';

    public function supports(Game $game): bool
    {
        return $game->getSlug() === OnePieceGame::SLUG;
    }

    public function template(): string
    {
        return self::TEMPLATE;
    }

    /** @return array{sections: list<OnePieceDeckSection>, donDeckSize: int} */
    public function context(Deck $deck): array
    {
        return [
            'sections' => OnePieceDeckSection::cases(),
            'donDeckSize' => OnePieceDeckSection::DON_DECK_SIZE,
        ];
    }
}
