<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Naming;

use App\Plugin\Riftbound\Game\Decision\NamedPolicy;

/**
 * **762 / 763 — qui nomme quoi** (task-204) : une politique lit une {@see NamingView} et rend un
 * identifiant d'action de l'offre ([ADR 0065](../../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).
 *
 * <a id="une-septieme-question-sous-choice"></a>
 * La SEPTIÈME question sous `AwaitingKind::Choice`, hors de `policyFor()` pour la raison des cinq
 * précédentes ({@see \App\Plugin\Riftbound\Service\GameSetup\ResolvedSeatProfile} `#hors-policyfor`) :
 * « quelle valeur je nomme » n'est pas « quelle carte je défausse ». `decidedBy()` rend ce qui a
 * RÉPONDU pour cette vue — la politique quand une lecture tranche, son aveu sinon.
 */
interface NamingPolicy extends NamedPolicy
{
    public function choose(NamingView $view): string;

    public function decidedBy(NamingView $view): string;
}
