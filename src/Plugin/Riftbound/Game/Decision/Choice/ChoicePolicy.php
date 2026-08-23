<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Choice;

use App\Plugin\Riftbound\Game\Decision\NamedPolicy;

/**
 * Ce qu'un siège CPU **défausse** (422.1.a) — la moitié « répondeur » de l'attente `choice`, et la
 * **septième** politique du chantier.
 *
 * <a id="pourquoi"></a>
 * ## Pourquoi elle arrive avec son attente et pas avant
 *
 * Le contrat des deux moitiés (task-07, `SeatDecisionContractTest`) veut qu'une attente offerte à
 * un humain ait un répondeur nommé **dans le même commit** : une résolution qui se suspend et que
 * personne ne saurait reprendre est une partie bloquée, et la Chain ne se viderait jamais. Ce qui
 * s'est passé pour `most_runes_ready` — écrite une tranche trop tôt, jamais atteinte — ne se
 * reproduit pas ici : `AwaitingKind::Choice` gagne son producteur et son répondeur ensemble.
 *
 * <a id="point-d-insertion"></a>
 * **C'est un point d'insertion de la phase 3, et le plus exposé de tous.** `CardScorer` et
 * `ActionEvaluator` (`.agent/ai.md`) remplaceront l'implémentation **derrière cette interface** :
 * ce qu'ils recevront est une `ChoiceView`, ce qu'ils rendront est un identifiant, et
 * `session_decisions.decided_by` portera leur nom au lieu du nom d'aveu. Jeter la bonne carte est
 * la décision où un humain voit une IA se tromper le plus vite — et c'est précisément pourquoi le
 * nom de celle d'aujourd'hui doit avouer.
 */
interface ChoicePolicy extends NamedPolicy
{
    /**
     * L'identifiant de la carte à défausser — **jamais `null`**.
     *
     * <a id="pas-de-null"></a>
     * La différence avec `MainPhasePolicy::choose()` est celle de leurs règles : la 305 offre
     * toujours de ne rien faire, la 422.2.a n'offre rien de tel — « *A player **must** Discard
     * cards when instructed to do so* ». Une politique qui pourrait s'abstenir laisserait une
     * résolution suspendue que rien ne reprendrait, c'est-à-dire une Chain qui ne se vide pas.
     *
     * L'identifiant rendu doit venir de `$view->cards` ; l'appelant le revérifie, et un
     * identifiant inventé est un défaut de moteur, pas un refus poli.
     */
    public function choose(ChoiceView $view): string;
}
