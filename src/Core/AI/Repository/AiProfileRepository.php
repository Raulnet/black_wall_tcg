<?php

declare(strict_types=1);

namespace App\Core\AI\Repository;

use App\Core\AI\Entity\AiProfile;
use App\Core\Game\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Les personnalités d'IA d'**un** jeu — et jamais d'un autre.
 *
 * `.agent/database.md` : « *les requêtes cross-game sont interdites — toujours filtrer par `game_id`
 * en premier* ». Les deux méthodes ci-dessous prennent donc un `Game` et n'ont pas de variante sans.
 *
 * @extends ServiceEntityRepository<AiProfile>
 */
class AiProfileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AiProfile::class);
    }

    /**
     * Tous les profils d'un jeu, **avec leurs poids**, en une requête.
     *
     * Le `JOIN` explicite est ce qui rend la lecture unique : `RiftboundSeatPolicyResolver` la fait
     * une fois par siège et par partie, et une hydratation paresseuse produirait une requête par
     * profil — le motif que `DeckCardRepository::summarizeDecks()` impose partout dans ce dépôt.
     *
     * @return list<AiProfile>
     */
    public function forGame(Game $game): array
    {
        /** @var list<AiProfile> $profiles */
        $profiles = $this->createQueryBuilder('p')
            ->addSelect('w')
            ->leftJoin('p.weights', 'w')
            ->andWhere('p.game = :game')->setParameter('game', $game)
            ->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();

        return $profiles;
    }

    public function findNamed(Game $game, string $name): ?AiProfile
    {
        return $this->findOneBy(['game' => $game, 'name' => $name]);
    }
}
