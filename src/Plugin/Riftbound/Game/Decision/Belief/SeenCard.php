<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **Une carte adverse vue** — combien de fois des exemplaires distincts en ont été vus, et la première zone où
 * elle est apparue. Une ligne de {@see SeenCards}. Porté, jamais compté ici : le comptage est la task 2.13.
 *
 * `firstZone` est un {@see ZoneId}, le vocabulaire fermé des zones que le CardAst partage avec le moteur — un nom
 * de zone, pas une zone : il ne donne accès à rien.
 */
final readonly class SeenCard
{
    public function __construct(
        public string $cardId,
        public int $count,
        public ZoneId $firstZone,
    ) {
        if ('' === trim($cardId)) {
            throw new \InvalidArgumentException('A seen card names its card.');
        }
        if ($count < 1) {
            throw new \InvalidArgumentException(sprintf(
                'A seen card was seen once at least: "%s" × %d.',
                $cardId,
                $count,
            ));
        }
    }
}
