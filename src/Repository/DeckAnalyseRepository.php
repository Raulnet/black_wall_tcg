<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckAnalyse;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DeckAnalyse>
 */
class DeckAnalyseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DeckAnalyse::class);
    }

    /**
     * The newest version of a deck's analysis, or null when it has never been analysed.
     *
     * `findOneBy` with an order rather than `findOneByDeck`, which no longer means anything:
     * a deck holds a history, so "the analysis of this deck" is a question with as many
     * answers as there are versions.
     */
    public function findLatestByDeck(Deck $deck): ?DeckAnalyse
    {
        return $this->findOneBy(['deck' => $deck], ['version' => 'DESC']);
    }

    public function findOneByDeckAndVersion(Deck $deck, int $version): ?DeckAnalyse
    {
        return $this->findOneBy(['deck' => $deck, 'version' => $version]);
    }

    /**
     * The version the next analysis of this deck must take: `max + 1`, or 1 for a deck that
     * has none.
     *
     * Read from the database rather than from `count($deck->getAnalyses())`, because a
     * deleted version must not hand its number to a new one — a history whose numbers get
     * reused is a history that lies.
     */
    public function nextVersionFor(Deck $deck): int
    {
        if ($deck->getId() === null) {
            return 1;
        }

        $highest = $this->createQueryBuilder('a')
            ->select('MAX(a.version)')
            ->andWhere('a.deck = :deck')
            ->setParameter('deck', $deck)
            ->getQuery()
            ->getSingleScalarResult()
        ;

        return (int) $highest + 1;
    }

    /**
     * L'analyse la plus récente de chaque deck, en **scalaires** et en une requête.
     *
     * Sert la ligne « analyses à jour » de l'accueil (`getdesign.md` §8.4), qui a besoin de
     * trois champs par deck et d'aucun KPI. Hydrater les entités coûterait ici les 27 colonnes
     * JSON de chaque version — soit tout le payload d'analyse du corpus pour afficher un
     * rapport `34 / 34`.
     *
     * Le `MAX(version)` en sous-requête plutôt qu'un `GROUP BY` : ce qui est demandé n'est pas
     * le plus grand numéro mais **la ligne qui le porte**, et ses trois autres champs.
     *
     * @return array<int, array{
     *     deckId: int,
     *     gameSlug: string,
     *     deckRevision: int,
     *     analysedRevision: ?int,
     *     algorithmVersion: string,
     * }>
     */
    public function latestPerDeck(): array
    {
        /** @var array<int, array<string, mixed>> $rows */
        $rows = $this->createQueryBuilder('a')
            ->select(
                'IDENTITY(a.deck) AS deckId',
                'g.slug AS gameSlug',
                'd.revision AS deckRevision',
                'a.deckRevision AS analysedRevision',
                'a.algorithmVersion AS algorithmVersion',
            )
            ->innerJoin('a.deck', 'd')
            ->innerJoin('d.game', 'g')
            ->andWhere('a.version = (SELECT MAX(a2.version) FROM ' . DeckAnalyse::class . ' a2 WHERE a2.deck = d)')
            ->getQuery()
            ->getResult()
        ;

        return array_map(static fn (array $row): array => [
            'deckId' => (int) $row['deckId'],
            'gameSlug' => (string) $row['gameSlug'],
            'deckRevision' => (int) $row['deckRevision'],
            'analysedRevision' => $row['analysedRevision'] === null ? null : (int) $row['analysedRevision'],
            'algorithmVersion' => (string) $row['algorithmVersion'],
        ], $rows);
    }
}
