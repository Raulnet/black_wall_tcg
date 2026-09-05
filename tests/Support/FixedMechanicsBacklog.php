<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Core\Contract\MechanicsBacklogInterface;
use App\Core\Game\Entity\Game;

/**
 * Un fournisseur de backlog qui rend des lignes **fabriquées** — le double de test partagé par le
 * garde du service Core et par celui de la commande générique.
 *
 * Une classe nommée et non une classe anonyme : `@phpstan-import-type` ne franchit pas la
 * frontière d'un `new class`, donc la forme de la ligne y serait retapée à la main dans chaque
 * test — trois copies d'une même forme à tenir d'accord, ce qui est ce que l'alias sur le contrat
 * existe pour éviter.
 *
 * `$supported` porte le slug que ce double reconnaît, `null` voulant dire « tous » : les deux
 * gardes ont besoin des deux réponses, et un double qui accepterait toujours ne pourrait pas
 * éprouver la résolution par jeu.
 *
 * @phpstan-import-type BacklogRow from MechanicsBacklogInterface
 */
final readonly class FixedMechanicsBacklog implements MechanicsBacklogInterface
{
    /**
     * @param list<BacklogRow> $rows
     */
    public function __construct(
        private array $rows,
        private ?string $supported = null,
    ) {
    }

    public function supports(Game $game): bool
    {
        return $this->supported === null || $game->getSlug() === $this->supported;
    }

    /**
     * @return list<BacklogRow>
     */
    public function backlog(Game $game): array
    {
        return $this->rows;
    }
}
