<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\OrderTriggers;

use App\Plugin\Riftbound\Game\Decision\NamedPolicy;

/**
 * Dans quel **ordre** un siège CPU place ses déclenchements simultanés (383.3.d) — la moitié
 * « répondeur » de l'attente `order_triggers`, et la **huitième** politique du chantier.
 *
 * <a id="pourquoi"></a>
 * ## Pourquoi elle arrive avec son attente et pas avant
 *
 * Le contrat des deux moitiés (task-07, `SeatDecisionContractTest`) veut qu'une attente offerte à
 * un humain ait un répondeur nommé **dans le même commit** : une file de déclenchements que
 * personne ne saurait ordonner est une partie bloquée — les capacités n'atteindraient jamais la
 * Chain, donc rien ne résoudrait, donc le tour ne repartirait pas. C'est le cas le plus net de tous
 * ceux que ce contrat a couverts, parce que l'attente s'ouvre **sans qu'aucun joueur ait agi** : un
 * Cleanup suffit.
 *
 * <a id="point-d-insertion"></a>
 * **C'est un point d'insertion de la phase 3, et il est plus subtil que les sept autres.** Les
 * autres politiques choisissent **quoi** faire ; celle-ci choisit **dans quel ordre** faire deux
 * choses qui auront toutes deux lieu. La 340.1 résout la Chain du plus récent au plus ancien, donc
 * l'ordre de placement est l'ordre **inverse** de la résolution — placer « pioche » puis « brûle »
 * fait brûler d'abord. Un `CardScorer` qui l'ignorerait rendrait systématiquement l'ordre contraire
 * à celui qu'il croit choisir, et c'est le genre de faute qu'aucun test d'unité ne voit.
 */
interface OrderTriggersPolicy extends NamedPolicy
{
    /**
     * L'identifiant de l'ordre retenu — **jamais `null`**.
     *
     * <a id="pas-de-null"></a>
     * Comme `ChoicePolicy::choose()` et pour la même raison de règle : la 383.3.d ne dit pas
     * « *may* », elle dit que le joueur **sélectionne** l'ordre. Une politique qui pourrait
     * s'abstenir laisserait une file que rien ne placerait.
     *
     * L'identifiant rendu doit venir de `$view->orders` ; l'appelant le revérifie, et un
     * identifiant inventé est un défaut de moteur, pas un refus poli.
     */
    public function choose(OrderTriggersView $view): string;
}
