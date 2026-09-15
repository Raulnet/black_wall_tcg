<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **Une frame de la pile de continuations** — où un pas du moteur s'est interrompu, et de quoi le
 * reprendre (schéma 1.49, task-124).
 *
 * Le contrat tient en deux méthodes, et la seconde est celle qui compte : une frame se **sérialise
 * avec sa sorte**, donc `Continuations::fromArray()` sait laquelle relire sans avoir à deviner.
 *
 * @see ContinuationKind pour pourquoi c'est une sorte et non un enregistrement à champs optionnels
 */
interface Continuation extends \JsonSerializable
{
    /** Ce que cette frame interrompt — le discriminant que la relecture lit en premier. */
    public function kind(): ContinuationKind;

    /**
     * La frame attend-elle une réponse d'un siège, ou seulement que le moteur revienne ?
     *
     * <a id="parquee"></a>
     * **Une frame qui n'attend personne est PARQUÉE**, et c'est la distinction que la pile ajoute à
     * l'enregistrement plat : une résolution qui a joué un SORT (419.3) reste sur la pile pendant
     * que le sort *lingers* (359.3) et que l'autre siège répond dans la fenêtre de la 359.3.c —
     * elle n'attend aucune réponse, mais elle n'est pas finie pour autant.
     */
    public function awaitedSeat(): ?int;
}
