<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Reaction;

/**
 * Ce qu'un siège CPU fait de la fenêtre de **Reactions** (359.3.c, 338.1) — la moitié « répondeur »
 * du contrat des deux moitiés (`docs/tasks/task-07`) : toute attente que le moteur sait produire
 * pour un humain doit avoir un répondeur **nommé** pour une machine, dans le même commit.
 *
 * Même forme que `MulliganPolicy` et `PaymentPolicy`, et pour la même raison : le nom de la
 * politique est ce que `session_decisions.decided_by` consigne, donc ce qu'une mesure compare.
 *
 * <a id="deux-choix"></a>
 * **L'interface ne propose qu'un choix binaire, et c'est délibérément en-dessous de la règle.** La
 * 338.1 offre deux choses au joueur prioritaire : jouer une carte ou une capacité légalement timée,
 * ou passer Priority. Une politique qui saurait *jouer* aurait besoin de savoir laquelle et
 * pourquoi — c'est un profil d'IA, avec `CardScorer` et `HeuristicWeight` derrière lui
 * (`.agent/ai.md`), et rien de tout ça n'existe. L'interface porte donc la question que le moteur
 * sait poser aujourd'hui, plutôt qu'une signature riche dont une seule branche serait implémentée.
 */
interface ReactionPolicy
{
    /**
     * L'identifiant consigné dans `decided_by` — vocabulaire fermé côté plugin, opaque côté Core.
     */
    public function name(): string;

    /**
     * Ce siège passe-t-il Priority ?
     *
     * `false` n'a aucun appelant capable de l'honorer aujourd'hui (`#deux-choix`), et la seule
     * implémentation rend donc toujours `true`.
     */
    public function passes(): bool;
}
