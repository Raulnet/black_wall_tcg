<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Split;

use App\Plugin\Riftbound\Game\Decision\NamedPolicy;

/**
 * **355.14.e — la politique qui RÉPARTIT les dégâts d'un split**, la CINQUIÈME question hors de
 * `policyFor()` sous le genre `choice` (task-145) — à côté de la défausse, du mode, de la
 * prédiction et de la destination.
 */
interface SplitPolicy extends NamedPolicy
{
    public function choose(SplitView $view): string;
}
