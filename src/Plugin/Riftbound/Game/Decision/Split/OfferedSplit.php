<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Split;

/**
 * **355.14.e — une part offerte** : tant de dégâts à cette cible-ci (`split:{rang}:{instance}:{montant}`).
 */
final readonly class OfferedSplit
{
    public function __construct(
        public string $id,
        public string $instanceId,
        public int $amount,
    ) {
    }
}
