<?php

declare(strict_types=1);

namespace App\Core\Session\Entity;

/**
 * Ce qu'il est advenu d'une décision soumise : elle a été appliquée, ou elle a été refusée.
 *
 * **Un refus est un fait de la partie, pas une erreur de transport.** C'est ce que cette colonne
 * achète : « le joueur a gardé sa main » et « le joueur a tenté d'écarter trois cartes et la 117.1
 * l'a refusé » sont deux choses qu'on veut relire, et la seconde ne laissait aucune trace tant que
 * seul un `422` la portait. Le journal de partie n'a d'intérêt que s'il raconte aussi ce qui n'a
 * pas eu lieu — un siège qui butte dix fois sur la même règle est un défaut d'interface, et rien
 * ne le disait.
 *
 * **Deux valeurs et pas trois.** Il n'y a pas d'« en attente » : une décision est soumise puis
 * tranchée dans la même requête, et le moteur est synchrone par conception (`.agent/roadmap.md`
 * met de côté `.rb-bd__waiting` pour cette raison exacte). Une troisième valeur supposerait une
 * décision qui survit à sa requête, ce que rien ne produit.
 *
 * C'est la deuxième colonne de `SessionDecision` que le Core **interprète**, après `controller` —
 * et pour la même raison qu'elle : la distinction a une conséquence dans le Core lui-même, un
 * refus n'ayant pas de snapshot à rattacher.
 */
enum DecisionOutcome: string
{
    /** La décision a été appliquée et a produit l'état que `snapshot` porte. */
    case Accepted = 'accepted';

    /** Une règle l'a refusée : aucun état n'a été écrit, `refusedReason` dit laquelle et pourquoi. */
    case Refused = 'refused';
}
