<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **Ce qu'une frame de la pile de continuations INTERROMPT** (schéma 1.49, task-124).
 *
 * <a id="pourquoi-un-vocabulaire"></a>
 * ## Pourquoi un vocabulaire fermé, et pas une clef de plus sur la frame
 *
 * Une frame dit **où** un pas du moteur s'est interrompu et **quoi** reprendre. Ce qu'il faut pour
 * reprendre n'est pas le même selon ce qui s'est interrompu : une résolution reprend au rang
 * SUIVANT d'un `CompiledEffect` recompilé (340.1, 420.3), un Cleanup de Combat reprendrait à une
 * sous-étape de la 468.1. Les deux ne partagent aucun champ, donc la frame est une **sorte** et non
 * un enregistrement à champs optionnels — un enregistrement dont la moitié des clefs seraient
 * `null` ne dirait plus lequel des deux pas attend.
 *
 * **`from()` LÈVE sur une valeur inconnue**, comme les neuf autres `from()` que
 * `.agent/database.md` énumère : un snapshot écrit par un moteur plus récent n'est jamais lu à
 * moitié.
 *
 * <a id="une-seule-est-ecrite"></a>
 * ## `combat_cleanup` n'a AUCUN producteur, et c'est nommé plutôt que promis
 *
 * Voir `docs/tasks/task-124-la-pile-de-continuations.md` § « Tranche 3 ». La valeur est **écrite**
 * parce que c'est elle qui rend le vocabulaire fermé lisible — un `kind` à une seule valeur ne se
 * distinguerait pas d'un champ absent — et parce que la frame qu'il faudrait poser est **montrée**
 * dans le dossier. Rien ne la produit aujourd'hui, et {@see Continuations::fromArray()} la relit
 * sans jamais avoir à l'écrire.
 */
enum ContinuationKind: string
{
    /**
     * 420.3 / 423.1.a — **une RÉSOLUTION** qui s'est arrêtée, pour demander ou pour laisser un sort
     * joué en son sein *linger* sur la Chain (359.3).
     *
     * La charge utile est {@see SuspendedResolution}, inchangée depuis le schéma 1.15 : c'est
     * exactement ce que `Boardgame::suspendedResolution()` rendait avant que la pile existe.
     */
    case Resolution = 'resolution';

    /**
     * 468.1 / 323.4 — **un COMBAT CLEANUP** interrompu au milieu de ses morts, par la question
     * qu'un Replacement OPTIONNEL pose (370, 371.2).
     *
     * **Aucun producteur** (`#une-seule-est-ecrite`).
     */
    case CombatCleanup = 'combat_cleanup';
}
