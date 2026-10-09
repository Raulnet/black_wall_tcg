<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Replacement;

use App\Plugin\Riftbound\Game\Decision\NamedPolicy;

/**
 * **371.2.a — appliquer ou non un Replacement d'entrée optionnel** (task-210, `Entrenched Boar` : « *You may have
 * me enter ready. If you do, I can't move this turn.* ») : une politique lit une {@see EntryStateView} et rend un
 * identifiant d'action de l'offre
 * ([ADR 0065](../../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).
 *
 * Hors de `ResolvedSeatProfile::policyFor()` pour la raison de {@see TokenCopiesPolicy} `#hors-policyfor` : la
 * question ne porte aucun coût.
 */
interface EntryStatePolicy extends NamedPolicy
{
    public function choose(EntryStateView $view): string;
}
