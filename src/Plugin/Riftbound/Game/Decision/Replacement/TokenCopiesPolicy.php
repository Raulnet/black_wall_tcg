<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Replacement;

use App\Plugin\Riftbound\Game\Decision\NamedPolicy;

/**
 * **371.2.a — appliquer ou non un Replacement qui ajoute des jetons à une création** (task-209, `Zilean, Time
 * Mage`) : une politique lit une {@see TokenCopiesView} et rend un identifiant d'action de l'offre
 * ([ADR 0065](../../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).
 *
 * <a id="hors-policyfor"></a>
 * Hors de `ResolvedSeatProfile::policyFor()` pour la raison des questions précédentes sous `AwaitingKind::Choice` :
 * « *veux-tu un jeton de plus ?* » n'est pas « *veux-tu payer ce coût ?* » — la question de la mort
 * (`declines_optional_costs`) porte un coût, celle-ci aucun.
 */
interface TokenCopiesPolicy extends NamedPolicy
{
    public function choose(TokenCopiesView $view): string;
}
