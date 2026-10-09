<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Location;

use App\Plugin\Riftbound\Game\Decision\NamedPolicy;

/**
 * Où un siège CPU **envoie** une unité qu'un effet déplace (451.1) — la moitié « répondeur » de la
 * quatrième source du genre `choice`.
 *
 * <a id="pourquoi"></a>
 * ## Elle arrive avec son attente, comme les six précédentes
 *
 * Le contrat des deux moitiés (task-07, `SeatDecisionContractTest`) veut qu'une attente offerte à
 * un humain ait un répondeur nommé **dans le même commit** : une résolution suspendue que personne
 * ne saurait reprendre est une Chain qui ne se vide jamais. C'est d'autant plus vrai ici que la
 * question s'ouvre **au milieu** d'une résolution — l'item est Finalized, la 321 interdit qu'un
 * Cleanup coure, et le tour reste gelé (336) tant que personne ne répond.
 *
 * <a id="une-quatrieme-question-sous-choice"></a>
 * ## Une QUATRIÈME question sous le genre `choice`, et une politique de plus
 *
 * `AwaitingKind::Choice` portait déjà « quelle carte je défausse » (423.1.a), « quel mode je
 * prends » (355.3) et « que je garde du dessus de mon deck » (437.1). Celle-ci demande **où
 * j'envoie une unité** — le même genre servi de la même façon, donc rien à distinguer côté
 * navigateur (`.agent/routing.md`, « *une source de plus n'est pas un genre de plus* »), mais une
 * question à laquelle aucune des trois autres ne sait répondre : les leurs désignent une carte,
 * celle-ci une case.
 *
 * Les fondre ferait consigner `first_card_in_hand` pour une décision qu'elle n'a pas prise, ce que
 * `session_decisions.decided_by` existe précisément pour empêcher.
 *
 * <a id="point-d-insertion"></a>
 * **C'est un point d'insertion de la phase 3.** Ce qu'un scoreur y remplacera est
 * l'implémentation **derrière cette interface** ; ce qui lui manque aujourd'hui est nommé plutôt
 * que promis — `ActionFeature` note des actions portant une instance, et personne n'a encore
 * mesuré ce que `contested_battlefield` (190.3.a.1) et `enemy_controlled` (355.9.b) valent lues sur
 * une **case** plutôt que sur un objet.
 */
interface LocationPolicy extends NamedPolicy
{
    /**
     * L'identifiant de la case où envoyer l'unité — **jamais `null`**.
     *
     * La 451 n'offre pas de ne pas bouger : « *Spells, Abilities, or other effects may cause a Move
     * to occur* », et la question ne s'ouvre que quand le Move aura lieu. Une politique qui pourrait
     * s'abstenir laisserait une résolution suspendue que rien ne reprendrait.
     *
     * L'identifiant rendu doit venir de `$view->locations` ; l'appelant le revérifie contre la 448.1
     * (`PlayCard::moveToLocation()`), et un identifiant inventé est un défaut de moteur, pas un
     * refus poli.
     */
    public function choose(LocationView $view): string;
}
