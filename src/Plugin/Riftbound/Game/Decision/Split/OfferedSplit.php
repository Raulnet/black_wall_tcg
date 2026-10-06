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
        /**
         * 142.4.b — cette part, ajoutée aux dégâts déjà marqués, atteint-elle la Might COURANTE de la
         * cible (`LethalInOrderSplitPolicy`) ? Une LECTURE servie à la politique, jamais une décision.
         */
        public bool $lethal = false,
    ) {
    }
}
