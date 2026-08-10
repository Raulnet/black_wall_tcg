<?php

declare(strict_types=1);

namespace App\Core\Session\Exception;

use App\Core\Session\Entity\SessionStatus;

/**
 * Une transition du cycle de vie a été refusée, **avec ses motifs**.
 *
 * Le pendant de `SessionSetupRefusedException` pour le franchissement plutôt que le montage, et
 * la même exigence : un refus est toujours attribué. Elle porte les motifs que les gardes ont
 * accumulés — c'est-à-dire ce que les plugins ont répondu — parce qu'un « transition non
 * autorisée » sans raison laisse une partie bloquée sans que rien ne l'explique, et que la
 * personne qui débogue ne peut alors que relire le code des gardes.
 *
 * Elle englobe aussi le refus purement structurel : demander `conclude` sur une session en
 * `setup` n'atteint aucune garde, le workflow bloquant sur le marking. `$from` est là pour que
 * les deux cas se lisent pareil.
 */
class SessionTransitionRefusedException extends \RuntimeException
{
    /**
     * @param list<string> $blockers un motif par obstacle, jamais vide — une exception levée
     *                               sans motif serait exactement ce que cette classe corrige
     */
    public function __construct(
        public readonly string $transition,
        public readonly SessionStatus $from,
        public readonly array $blockers,
    ) {
        parent::__construct(sprintf(
            'Transition "%s" is not allowed from "%s": %s',
            $transition,
            $from->value,
            $blockers === [] ? 'no reason given' : implode(' ', $blockers),
        ));
    }
}
