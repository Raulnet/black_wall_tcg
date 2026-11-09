<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Index;

use App\Plugin\Riftbound\Exception\InvalidDeckIndex;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Precondition;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionOperator;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;

/**
 * **Une précondition d'un usage, résolue** — `$defs.ResolvedPrecondition` de `DeckIndex.schema.json` (task E2/1.13) :
 * la précondition du Play (variable, opérateur, valeur) plus la case d'information contre laquelle la compilation l'a
 * validée. Elle passe par {@see Precondition}, qui tient le type de la valeur et l'opérateur admis.
 *
 * Un refus propre à la résolution : la case n'est jamais `full_state`, qu'aucun siège ne coche en partie
 * ({@see InvalidDeckIndex::FULL_STATE_BOX}). Aucune variable servie en E2 ne demande de case
 * ({@see PreconditionVariable::box()} rend `null`, `PreconditionVariable#cases`) : la case résolue est celle que le
 * compilateur (task 2.8) nomme, et l'accord entre les deux n'est pas un refus de cet objet tant qu'aucune variable
 * n'en demande une.
 */
final readonly class ResolvedPrecondition
{
    public function __construct(
        public PreconditionVariable $variable,
        public PreconditionOperator $operator,
        public int|bool|string $value,
        public InformationBox $box,
    ) {
        new Precondition($variable, $operator, $value);

        if (InformationBox::FullState === $box) {
            throw InvalidDeckIndex::fullStateBox($variable);
        }
    }

    public static function of(Precondition $precondition, InformationBox $box): self
    {
        return new self($precondition->variable, $precondition->operator, $precondition->value, $box);
    }
}
