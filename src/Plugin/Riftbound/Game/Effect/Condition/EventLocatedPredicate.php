<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

/**
 * **Un prédicat dont la population est bornée au Battlefield du FAIT** (383.2.a, 471.1).
 *
 * ```
 * 383.2.c. The Condition of a Trigger is evaluated after a potentially inciting event has been
 *          processed.
 * ```
 *
 * <a id="pourquoi-une-seconde-interface"></a>
 * ## Pourquoi un second contrat, et pas un paramètre de plus sur `isSatisfiedBy()`
 *
 * {@see BoardPredicate} reçoit le siège, le sujet et la **charge utile** du fait (task-98) — trois
 * choses que seize implémentations lisent ou ignorent. Le Battlefield du fait n'en est pas une
 * quatrième : il ne vaut que pour la lecture d'une **déclenchée** (383.2.a), à l'instant où le
 * détecteur tient l'événement, et une signature de plus l'aurait imposé aux quinze autres — dont
 * les lecteurs de passive, de coût et de résolution, qui n'ont aucun fait sous la main.
 *
 * Le détecteur demande donc au prédicat de se **borner** avant de l'interroger, et un prédicat qui
 * n'implémente pas ce contrat est évalué tel quel — la stance de `ReadsDeclaredCharacteristics`.
 *
 * <a id="rien-nest-stocke"></a>
 * ## Rien n'est stocké, et c'est ce qui garde `PendingTrigger` intact
 *
 * ⚖️ n°4 de la task-142 (option A) : le Battlefield est lu **à la détection** et n'est porté par
 * aucun item. Le porter aurait été un schéma de plus pour une lecture que la 383.2.a fait au seul
 * instant où le fait existe — et la résolution, elle, garde son refus (`zone:role:event_param`).
 */
interface EventLocatedPredicate extends BoardPredicate
{
    /**
     * Le même prédicat, borné à cette Location-là — `null` quand le fait ne nomme aucun
     * Battlefield, ce dont l'implémentation tire un **`false`** : « *that battlefield* » sans
     * référent n'a pas de réponse vraie (359.3.e.14.a).
     */
    public function atEventLocation(?string $location): BoardPredicate;
}
