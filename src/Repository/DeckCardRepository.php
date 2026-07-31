<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DeckCard>
 */
class DeckCardRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DeckCard::class);
    }

    /**
     * Composition summary of the given decks, in one grouped query — the decks list would
     * otherwise walk each deck's collection just to add up its quantities.
     *
     * The sections are returned as they are stored: their vocabulary belongs to the
     * plugin (`.agent/plugin.md`), so neither this repository nor the view names them.
     *
     * @param Deck[] $decks
     * @return array<int, array{copies: int, lines: int, sections: array<string, int>}>
     *         deck id => summary; decks with no card at all are absent
     */
    public function summarizeDecks(array $decks): array
    {
        if ($decks === []) {
            return [];
        }

        $rows = $this->createQueryBuilder('dc')
            ->select(
                'IDENTITY(dc.deck) AS deckId',
                'dc.section AS section',
                'SUM(dc.quantity) AS copies',
                'COUNT(dc.id) AS cardLines',
            )
            ->andWhere('dc.deck IN (:decks)')
            ->setParameter('decks', $decks)
            ->groupBy('dc.deck')
            ->addGroupBy('dc.section')
            ->orderBy('dc.section', 'ASC')
            ->getQuery()
            ->getScalarResult()
        ;

        $summaries = [];
        foreach ($rows as $row) {
            $deckId = (int) $row['deckId'];
            $summaries[$deckId] ??= ['copies' => 0, 'lines' => 0, 'sections' => []];
            $summaries[$deckId]['copies'] += (int) $row['copies'];
            $summaries[$deckId]['lines'] += (int) $row['cardLines'];
            $summaries[$deckId]['sections'][(string) $row['section']] = (int) $row['copies'];
        }

        return $summaries;
    }

    /**
     * Full composition of a deck, cards joined in one query — the `DeckAnalyzer` reads
     * every line anyway, so lazy loading them one by one would be pure N+1.
     *
     * `domains` and `classifications` are fetched along the way: the deck view prints
     * them for every card, and a plugin template is free to use them.
     *
     * @return DeckCard[]
     */
    public function findByDeckWithCards(Deck $deck): array
    {
        return $this->createQueryBuilder('dc')
            ->addSelect('c', 'dom', 'cla')
            ->innerJoin('dc.card', 'c')
            ->leftJoin('c.domains', 'dom')
            ->leftJoin('c.classifications', 'cla')
            ->andWhere('dc.deck = :deck')
            ->setParameter('deck', $deck)
            ->orderBy('dc.section', 'ASC')
            ->addOrderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * Same rows as `findByDeckWithCards()`, keyed by section so a view can render one
     * block per section without knowing the section vocabulary of the game.
     *
     * @return array<string, list<DeckCard>> section => lines, sections in name order
     */
    public function findByDeckGroupedBySection(Deck $deck): array
    {
        $grouped = [];
        foreach ($this->findByDeckWithCards($deck) as $deckCard) {
            $grouped[(string) $deckCard->getSection()][] = $deckCard;
        }

        return $grouped;
    }
}
