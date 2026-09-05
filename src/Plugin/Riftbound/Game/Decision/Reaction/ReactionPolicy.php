<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Reaction;

use App\Plugin\Riftbound\Game\Decision\NamedPolicy;

/**
 * Ce qu'un siège CPU fait de la fenêtre de **Reactions** (359.3.c, 338.1) — la moitié « répondeur »
 * du contrat des deux moitiés (`docs/tasks/task-07`) : toute attente que le moteur sait produire
 * pour un humain doit avoir un répondeur **nommé** pour une machine.
 *
 * Même forme que {@see \App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhasePolicy}, et pour la
 * même raison : le nom de la politique est ce que `session_decisions.decided_by` consigne, donc ce
 * qu'une mesure compare.
 *
 * <a id="deux-choix"></a>
 * ## L'interface a cessé d'être binaire, et c'est tout ce que la task-74 change au contrat
 *
 * Elle portait `passes(): bool` **sans vue**, et son propre docblock datait la borne : « *Une
 * politique qui saurait jouer aurait besoin de savoir laquelle et pourquoi — c'est un profil d'IA,
 * avec `CardScorer` et `HeuristicWeight` derrière lui, et rien de tout ça n'existe.* » Tout cela
 * existe depuis la task-31 : `ActionFeature` porte huit lectures, `SeatWeights` les poids, et
 * `heuristic_weights` leur provenance. La borne est donc tombée d'elle-même, et l'interface porte
 * désormais la question que la 338.1 pose réellement — jouer **quoi**, ou passer.
 *
 * **Une interface sans vue ne pouvait rendre qu'une réponse** : il n'y avait rien à regarder, donc
 * `PassAlwaysPolicy` n'était pas un choix mais la seule valeur exprimable. C'est ce que
 * {@see ReactionView} `#pourquoi-une-vue` corrige.
 */
interface ReactionPolicy extends NamedPolicy
{
    /**
     * L'identifiant du geste à jouer, ou `null` pour **passer Priority** (338.1.b).
     *
     * <a id="null"></a>
     * **`null` et non l'identifiant de la passe**, alors que la 338.1.b est bien dans l'offre. C'est
     * la distinction que {@see \App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhasePolicy::choose()}
     * `#null` impose, et elle vaut ici pour une raison de règle plus forte encore : passer est le
     * seul geste qui fasse **avancer** le cycle FEPR (339), les deux autres y ajoutent un item et
     * rouvrent l'étape 2. L'appelant a besoin de distinguer « je réponds ceci » de « je rends la
     * parole », et fabriquer l'identifiant de la passe ici obligerait une politique à connaître le
     * format d'action que {@see OfferedReaction} lui refuse justement.
     *
     * L'identifiant rendu doit venir de `$view->actions` — l'appelant le revérifie contre l'offre
     * (`RiftboundSeatOffer::assertLegalReaction()`), et un identifiant inventé est un défaut de
     * moteur, pas un refus poli.
     */
    public function choose(ReactionView $view): ?string;
}
