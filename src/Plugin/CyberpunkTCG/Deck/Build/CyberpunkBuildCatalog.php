<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Build;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkColor;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckRamLimits;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkRamLimits;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkDeckPiles;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkRamCheck;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use App\Plugin\CyberpunkTCG\Query\CyberpunkCardCriteria;
use App\Plugin\CyberpunkTCG\Query\CyberpunkCardFilter;
use App\Plugin\CyberpunkTCG\Query\CyberpunkCardPages;
use App\Plugin\CyberpunkTCG\Query\CyberpunkFacetDictionary;
use App\Repository\DeckCardRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The deck builder's catalogue — cyberpunk E4/3.3, the server of the builder's screen (path B of E4/0.1, ADR 0564).
 *
 * - **The criteria are `/cards`'** ({@see CyberpunkCardFilter}, {@see CyberpunkCardCriteria},
 *   {@see CyberpunkCardPages}), read and paged by them unchanged, the game the first clause of the query — except
 *   `printing=all`, which the builder drops: **a card is shown once** (ADR 0563).
 * - **By its default printing**: a page of `CyberpunkCardPages` shows a card through a variant when only the variant
 *   matches (French, a variant's number); the entry is then that card's default printing, the one a deck carries
 *   (`CyberpunkDeckImporter`, ADR 0563), read by one more query, game first.
 * - **Each card judged by the deck's RAM Limits** ({@see CyberpunkRamLimits::check()}, 3.20.5.2), the limits being
 *   those the checklist's 7.3.4 line compares to ({@see CyberpunkRamCheck::limits()}): the screen and the checklist
 *   cannot disagree. Which section takes which card, and what a refusal says: {@see CyberpunkBuildEntry}.
 *
 * It writes nothing.
 */
final readonly class CyberpunkBuildCatalog
{
    public const PER_PAGE = CyberpunkCardPages::PER_PAGE;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private CyberpunkFacetDictionary $dictionary,
        private CyberpunkCardPages $pages,
        private CyberpunkRamLimits $ramLimits,
        private CyberpunkRamCheck $ramCheck,
        private DeckCardRepository $deckCards,
    ) {
    }

    /**
     * The filter of `/cards` read from the query bag, `printing` dropped: the builder shows a card once.
     *
     * @param array<string, mixed> $query
     */
    public function filter(array $query): CyberpunkCardFilter
    {
        unset($query['printing']);

        return CyberpunkCardFilter::fromQuery($query, $this->dictionary);
    }

    /** The RAM Limits of the deck as it is stored — those of the checklist's 7.3.4 line. */
    public function limits(Deck $deck): CyberpunkDeckRamLimits
    {
        return $this->ramCheck->limits(CyberpunkDeckPiles::of($this->deckCards->findByDeckGroupedBySection($deck)));
    }

    /**
     * The page of `$deck`'s catalogue for a raw query bag (`page` read from it, 1 by default).
     *
     * @param array<string, mixed> $query
     */
    public function forDeck(Deck $deck, array $query): CyberpunkBuildPage
    {
        $game = $deck->getGame() ?? throw new \LogicException('A deck under construction belongs to a game.');
        $page = isset($query['page']) && \is_scalar($query['page']) ? max(1, (int) $query['page']) : 1;

        return $this->page($game, $this->filter($query), $page, $this->limits($deck));
    }

    public function page(
        Game $game,
        CyberpunkCardFilter $filter,
        int $page,
        CyberpunkDeckRamLimits $limits,
    ): CyberpunkBuildPage {
        if ($filter->allPrintings) {
            throw new \InvalidArgumentException('The builder shows a card once: read the filter by filter().');
        }
        $cards = $this->pages->page(CyberpunkCardCriteria::of($filter, (int) $game->getId()), $page);
        /** @var list<CardCyberpunk> $shown */
        $shown = $cards->items;
        $entries = array_map(
            fn (CardCyberpunk $card): CyberpunkBuildEntry => $this->entry($card, $limits),
            $this->defaults($game, $shown),
        );

        return new CyberpunkBuildPage($entries, $cards->total, $cards->page, $cards->perPage, $limits, $filter);
    }

    private function entry(CardCyberpunk $card, CyberpunkDeckRamLimits $limits): CyberpunkBuildEntry
    {
        if (CyberpunkDeckSection::LEGEND_TYPE === $card->getCardType()) {
            return new CyberpunkBuildEntry($card, null);
        }
        $color = CyberpunkColor::tryFrom((string) $card->getColor());

        return new CyberpunkBuildEntry(
            $card,
            null === $color ? null : $this->ramLimits->check($limits, $color, $card->getRam()),
        );
    }

    /**
     * Each shown printing replaced by its card's default printing, in page order; a card with no default printing
     * (none in the corpus) keeps the printing shown.
     *
     * @param list<CardCyberpunk> $shown
     *
     * @return list<CardCyberpunk>
     */
    private function defaults(Game $game, array $shown): array
    {
        $variants = array_values(array_unique(array_map(
            static fn (CardCyberpunk $card): string => (string) $card->getSourceCardId(),
            array_filter($shown, static fn (CardCyberpunk $card): bool => !$card->isDefaultPrinting()),
        )));
        if ([] === $variants) {
            return $shown;
        }
        /** @var list<CardCyberpunk> $defaults */
        $defaults = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(CardCyberpunk::class, 'c')
            ->where('c.game = :game')
            ->andWhere('c.defaultPrinting = true')
            ->andWhere('c.sourceCardId IN (:sources)')
            ->setParameter('game', $game)
            ->setParameter('sources', $variants)
            ->getQuery()
            ->getResult();
        $bySource = [];
        foreach ($defaults as $card) {
            $bySource[(string) $card->getSourceCardId()] = $card;
        }

        return array_map(
            static fn (CardCyberpunk $card): CardCyberpunk => $bySource[(string) $card->getSourceCardId()] ?? $card,
            $shown,
        );
    }
}
