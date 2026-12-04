<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Query;

use App\Core\Card\Query\CardCatalogFilterInterface;
use App\Core\Card\Query\CardPage;
use App\Core\Contract\CardCatalogInterface;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;

/**
 * The card catalogue of Cyberpunk TCG (cyberpunk E2/5.1, ADR 0546): `/cards` filters its corpus by what its rows carry
 * — color, type, classification, rarity, language, cost, power, RAM, Sell Tag, collection number, Set, name,
 * printings — and by what its compiled CardAst says — keyword, ability genre, verb.
 *
 * A thin façade over the plugin's services, each with one job: {@see CyberpunkCardFilter} reads the url,
 * {@see CyberpunkCardCriteria} writes the SQL, {@see CyberpunkCardPages} counts and pages (one card once by default),
 * {@see CyberpunkCardChips} names the active criteria, {@see CyberpunkCardFiltersContext} fills the bar. Nothing here
 * imports another plugin (ADR 0064).
 *
 * **`total()` counts what the list looks at** (ADR 0547): cards (one per `source_card_id`, 154 today) by default,
 * every printing (867) under `printing=all` — no other criterion of the filter, so « N of M » reads « 154 of 154 »,
 * « 867 of 867 », « 60 of 867 ».
 */
final readonly class CyberpunkCardCatalog implements CardCatalogInterface
{
    public const FILTERS_TEMPLATE = 'card/cyberpunk_tcg/_filters.html.twig';

    public function __construct(
        private CyberpunkFacetDictionary $dictionary,
        private CyberpunkCardPages $pages,
        private CyberpunkCardChips $chips,
        private CyberpunkCardFiltersContext $filtersContext,
    ) {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === CyberpunkGame::SLUG;
    }

    /** @param array<string, mixed> $query */
    public function filter(array $query): CyberpunkCardFilter
    {
        return CyberpunkCardFilter::fromQuery($query, $this->dictionary);
    }

    public function page(Game $game, CardCatalogFilterInterface $filter, int $page): CardPage
    {
        return $this->pages->page(CyberpunkCardCriteria::of(self::own($filter), (int) $game->getId()), $page);
    }

    public function total(Game $game, CardCatalogFilterInterface $filter): int
    {
        return $this->pages->count(CyberpunkCardCriteria::game((int) $game->getId(), self::own($filter)->allPrintings));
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

    private static function own(CardCatalogFilterInterface $filter): CyberpunkCardFilter
    {
        if (!$filter instanceof CyberpunkCardFilter) {
            throw new \InvalidArgumentException(\sprintf(
                'The Cyberpunk TCG card catalogue reads a %s, %s given.',
                CyberpunkCardFilter::class,
                $filter::class,
            ));
        }

        return $filter;
    }
}
