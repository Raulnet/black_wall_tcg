<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Mode;

use App\Plugin\Riftbound\Game\Decision\NamedPolicy;

/**
 * **355.3 — quel mode un siège CPU prend**, et le nom de ce qui a répondu.
 *
 * <a id="une-seconde-question-sous-choice"></a>
 * ## Hors de `policyFor()`, et c'est le précédent d'`OptionalCostPolicy`
 *
 * `ResolvedSeatProfile::policyFor()` associe **une** politique à un genre d'attente, et le genre
 * `Choice` en a déjà une — la 423.1.a, « quelle carte je défausse » (`FirstCardInHandPolicy`). Les
 * deux répondent sous ce genre sans répondre à la même question : l'une désigne une carte d'une
 * main, l'autre un rang dans une liste imprimée. Le profil porte donc les deux côte à côte, comme
 * il porte déjà `most_runes_ready` et `declines_optional_costs` sous `Pay`.
 *
 * <a id="point-d-insertion"></a>
 * **C'est un point d'insertion de la phase 3**, comme les six autres : `CardScorer` remplacera
 * l'implémentation derrière cette interface, recevra une `ModeView` et rendra un rang.
 */
interface ModePolicy extends NamedPolicy
{
    /**
     * Le **rang** du mode retenu — jamais `null`.
     *
     * La 355.3 dit « *make the appropriate choices now* » : il n'y a pas de « ne rien choisir », et
     * une politique qui pourrait s'abstenir laisserait un item Pending que rien ne finaliserait.
     *
     * Le rang rendu doit venir de `$view->modes` ; l'appelant le revérifie contre l'offre, et un
     * rang inventé est un défaut de moteur et non un refus poli.
     */
    public function choose(ModeView $view): int;
}
