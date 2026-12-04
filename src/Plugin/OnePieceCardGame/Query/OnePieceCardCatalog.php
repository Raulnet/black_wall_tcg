<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Query;

use App\Core\Card\Query\CardCatalogFilterInterface;
use App\Core\Card\Query\CardPage;
use App\Core\Contract\CardCatalogInterface;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\OnePieceGame;

/**
 * The One Piece Card Game's own card catalogue (`CardCatalogInterface`, 1.6) — one-piece E1/3.2: the filter of 2.4,
 * a page of the cards it retains, the game's total, the chips of the active criteria and what the filter bar of 5.1
 * offers.
 *
 * It only routes: the SQL is {@see OnePieceCardCriteria} (written) and {@see OnePieceCardPages} (executed), the
 * chips {@see OnePieceCardChips}, the bar {@see OnePieceCardFiltersContext}. Autoconfigured by the contract's tag
 * (`app.card_catalog`), so `CardCatalogService::catalog()` hands it out for the game whose slug is
 * {@see self::GAME_SLUG}, and nothing for any other.
 *
 * **Queries**: a page costs three (filtered count, ids, rows — one when nothing matches), `total()` one, `chips()` at
 * most one (the Set's name), `filtersContext()` three. None grows with the number of options or of cards.
 */
final readonly class OnePieceCardCatalog implements CardCatalogInterface
{
    /** The slug of the One Piece game in the `game` table (ADR 0179), from its one source. */
    public const GAME_SLUG = OnePieceGame::SLUG;

    public const FILTERS_TEMPLATE = 'card/one_piece/_filters.html.twig';

    public function __construct(
        private OnePieceKeywordDictionary $dictionary,
        private OnePieceCardPages $pages,
        private OnePieceCardChips $chips,
        private OnePieceCardFiltersContext $filtersContext,
    ) {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === self::GAME_SLUG;
    }

    /** @param array<string, mixed> $query */
    public function filter(array $query): OnePieceCardFilter
    {
        return OnePieceCardFilter::fromQuery($query, $this->dictionary->ids());
    }

    public function page(Game $game, CardCatalogFilterInterface $filter, int $page): CardPage
    {
        return $this->pages->page(OnePieceCardCriteria::of(self::own($filter), (int) $game->getId()), $page);
    }

    /** Every printing of the game, whatever the filter: this list always counts the same thing (ADR 0547). */
    public function total(Game $game, CardCatalogFilterInterface $filter): int
    {
        self::own($filter);

        return $this->pages->count(OnePieceCardCriteria::game((int) $game->getId()));
    }

    public function chips(Game $game, CardCatalogFilterInterface $filter): array
    {
        return $this->chips->chips($game, self::own($filter));
    }

    public function filtersTemplate(): string
    {
        return self::FILTERS_TEMPLATE;
    }

    public function filtersContext(Game $game, CardCatalogFilterInterface $filter): array
    {
        return $this->filtersContext->context($game, self::own($filter));
    }

    /** A filter this catalogue did not make is a programming error (the contract), never a silent empty page. */
    private static function own(CardCatalogFilterInterface $filter): OnePieceCardFilter
    {
        if (!$filter instanceof OnePieceCardFilter) {
            throw new \InvalidArgumentException(sprintf(
                'The One Piece card catalogue reads an %s, %s given.',
                OnePieceCardFilter::class,
                $filter::class,
            ));
        }

        return $filter;
    }
}
