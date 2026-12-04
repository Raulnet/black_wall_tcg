<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Query;

use App\Core\Card\Query\CardListFilter;
use App\Core\Card\Query\CardPage;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use Doctrine\ORM\EntityManagerInterface;

/**
 * One page of Cyberpunk TCG cards for a {@see CyberpunkCardCriteria} (cyberpunk E2/5.1): counted in SQL, the ids of
 * the page read in SQL, then those rows hydrated — the shape of the default `/cards` repository.
 *
 * **One card once, by default** (ADR 0546): among the printings the criteria keep, each card (`source_card_id`)
 * shows ONE — its default printing when it is kept, else its first kept printing by Set and number. A criterion that
 * only variants satisfy (French, `Iconic Legend`, a variant's number) thus still shows the card, through the variant
 * that matches (5.1, question 4). `printing=all` shows every kept printing.
 *
 * Ordered by collection number, then by `origin_id` (Set and number), then by id: the binder's order.
 */
final readonly class CyberpunkCardPages
{
    public const PER_PAGE = CardListFilter::PER_PAGES[0];

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /** Cards (one per `source_card_id`) or printings, as the criteria ask. */
    public function count(CyberpunkCardCriteria $criteria): int
    {
        $what = $criteria->allPrintings ? 'COUNT(*)' : 'COUNT(DISTINCT cc.source_card_id)';

        return (int) $this->entityManager->getConnection()->fetchOne(
            'SELECT '.$what.' '.$criteria->sql(),
            $criteria->parameters(),
            $criteria->types(),
        );
    }

    /** A page out of bounds is brought back to the last one, the default repository's contract. */
    public function page(CyberpunkCardCriteria $criteria, int $page): CardPage
    {
        $total = $this->count($criteria);
        if ($total === 0) {
            return new CardPage([], 0, 1, self::PER_PAGE);
        }
        $page = max(1, min($page, (int) ceil($total / self::PER_PAGE)));
        $ids = array_map('intval', $this->entityManager->getConnection()->fetchFirstColumn(
            'SELECT p.id FROM ('.self::kept($criteria).') p ORDER BY p.collector_number ASC, p.origin_id ASC, p.id ASC'
            .' LIMIT '.self::PER_PAGE.' OFFSET '.(($page - 1) * self::PER_PAGE),
            $criteria->parameters(),
            $criteria->types(),
        ));

        return new CardPage($this->cards($ids), $total, $page, self::PER_PAGE);
    }

    /** The kept printings — one per card unless every printing is asked. */
    private static function kept(CyberpunkCardCriteria $criteria): string
    {
        $columns = 'c.id, cc.collector_number, c.origin_id';
        if ($criteria->allPrintings) {
            return 'SELECT '.$columns.' '.$criteria->sql();
        }

        return 'SELECT DISTINCT ON (cc.source_card_id) '.$columns.' '.$criteria->sql()
            .' ORDER BY cc.source_card_id, cc.default_printing DESC, c.origin_id ASC, c.id ASC';
    }

    /**
     * @param list<int> $ids in page order
     * @return list<CardCyberpunk>
     */
    private function cards(array $ids): array
    {
        /** @var list<CardCyberpunk> $rows */
        $rows = $this->entityManager->createQueryBuilder()
            ->select('c', 'cs')
            ->from(CardCyberpunk::class, 'c')
            ->innerJoin('c.cardSet', 'cs')
            ->where('c.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
        $byId = [];
        foreach ($rows as $card) {
            $byId[(int) $card->getId()] = $card;
        }

        return array_values(array_filter(array_map(static fn (int $id): ?CardCyberpunk => $byId[$id] ?? null, $ids)));
    }
}
