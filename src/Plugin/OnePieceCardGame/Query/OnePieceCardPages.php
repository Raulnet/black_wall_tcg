<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Query;

use App\Core\Card\Query\CardListFilter;
use App\Core\Card\Query\CardPage;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Pages the cards an {@see OnePieceCardCriteria} retains — one-piece E1/3.2. Only queries.
 *
 * **The conventions of the default path** (`CardRepository::search()`), so both look alike on screen: the page size is
 * `CardListFilter::PER_PAGES[0]` (36), the count comes BEFORE the offset so that an out-of-range page is brought back
 * to the last one (a stale bookmark is not an empty result), and the order is closed by the card id after the card
 * number — a tie left open would let two rows swap between two pages under `LIMIT`/`OFFSET`.
 *
 * **Three queries for a page, never more**: the filtered count, the ids of the page (SQL, where the JSON criteria
 * live), then the rows by DQL (`CardOnePiece` and its Set, one query, put back in the page's order). An empty result
 * stops after the count.
 */
final readonly class OnePieceCardPages
{
    public const PER_PAGE = CardListFilter::PER_PAGES[0];

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function count(OnePieceCardCriteria $criteria): int
    {
        return (int) $this->entityManager->getConnection()->fetchOne(
            'SELECT COUNT(*) ' . $criteria->sql(),
            $criteria->parameters(),
            $criteria->types(),
        );
    }

    public function page(OnePieceCardCriteria $criteria, int $page): CardPage
    {
        $total = $this->count($criteria);
        $page = max(1, min($page, (int) ceil($total / self::PER_PAGE)));
        if ($total === 0) {
            return new CardPage([], 0, 1, self::PER_PAGE);
        }

        $ids = array_map('intval', $this->entityManager->getConnection()->fetchFirstColumn(
            'SELECT c.id ' . $criteria->sql() . ' ORDER BY op.card_number ASC, c.origin_id ASC, c.id ASC'
            . ' LIMIT ' . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE),
            $criteria->parameters(),
            $criteria->types(),
        ));

        return new CardPage($this->cards($ids), $total, $page, self::PER_PAGE);
    }

    /**
     * @param list<int> $ids
     * @return list<CardOnePiece> in the order of `$ids`
     */
    private function cards(array $ids): array
    {
        /** @var list<CardOnePiece> $rows */
        $rows = $this->entityManager->createQueryBuilder()
            ->select('c', 'cs')
            ->from(CardOnePiece::class, 'c')
            ->innerJoin('c.cardSet', 'cs')
            ->where('c.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();

        $byId = [];
        foreach ($rows as $card) {
            $byId[(int) $card->getId()] = $card;
        }

        return array_values(array_filter(array_map(static fn (int $id): ?CardOnePiece => $byId[$id] ?? null, $ids)));
    }
}
