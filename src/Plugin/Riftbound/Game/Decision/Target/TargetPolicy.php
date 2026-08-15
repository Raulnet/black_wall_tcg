<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Target;

use App\Plugin\Riftbound\Game\Decision\NamedPolicy;

/**
 * Ce qu'un siège CPU vise (355.8) — la moitié « répondeur » de l'attente `target`, et **la sixième
 * politique** du chantier.
 *
 * <a id="pourquoi"></a>
 * ## Pourquoi elle arrive avec son attente et pas avant
 *
 * Le contrat des deux moitiés (task-07, `SeatDecisionContractTest`) veut qu'une attente offerte à
 * un humain ait un répondeur nommé **dans le même commit** : sans elle, la première partie où une
 * machine joue `Falling Star` resterait bloquée devant un choix que personne ne ferait. Ce qui
 * s'est passé pour `most_runes_ready` — écrite une tranche trop tôt, jamais atteinte — ne se
 * reproduit pas ici : `AwaitingKind::Target` gagne son producteur et son répondeur ensemble.
 *
 * <a id="point-d-insertion"></a>
 * **C'est un point d'insertion de la phase 3, et rien d'autre ne bougera.** `CardScorer` et
 * `ActionEvaluator` (`.agent/ai.md`) remplaceront l'implémentation **derrière cette interface** :
 * ce qu'ils recevront est une `TargetView`, ce qu'ils rendront est un identifiant, et
 * `session_decisions.decided_by` portera leur nom au lieu du nom d'aveu. Choisir quelle unité
 * brûler est d'ailleurs le premier endroit du moteur où un score changerait *l'issue* d'une partie
 * et pas seulement sa longueur.
 */
interface TargetPolicy extends NamedPolicy
{
    /**
     * L'identifiant de la cible à choisir — **jamais `null`**.
     *
     * <a id="pas-de-null"></a>
     * La différence avec `MainPhasePolicy::choose()` est celle de leurs règles : la 305 offre
     * toujours de ne rien faire, la 355.8 n'offre rien de tel — « *valid choices **must** be made
     * for all targets* ». Une politique qui pourrait s'abstenir laisserait un item Pending que rien
     * ne finaliserait, c'est-à-dire une partie bloquée sur une carte déjà posée sur la Chain.
     *
     * L'identifiant rendu doit venir de `$view->targets` ; l'appelant le revérifie, et un
     * identifiant inventé est un défaut de moteur, pas un refus poli.
     */
    public function choose(TargetView $view): string;
}
