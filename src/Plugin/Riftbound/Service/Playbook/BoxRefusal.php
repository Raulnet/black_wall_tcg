<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

/**
 * **Pourquoi une précondition ne se lit pas aux cases cochées** — le refus de {@see PreconditionBoxChecker} (task
 * E2/2.5), fermé à deux. Ce n'est pas `RefusalReason` (task 1.14) : celui-ci dit pourquoi la **compilation** a refusé
 * un usage, celui-là pourquoi **une variable** est illisible ; la traduction de l'un dans l'autre est celle du
 * compilateur (task 2.8).
 */
enum BoxRefusal: string
{
    /**
     * La case que la variable requiert n'est pas cochée dans l'ensemble (guideline §5.3, règle 3 de
     * `docs/etude/variables.md`) : l'usage lirait une information cachée à ce niveau.
     */
    case HiddenAtLevel = 'hidden_at_level';

    /**
     * La case requise serait `full_state` — que la règle 2 du catalogue réserve à l'analyse, jamais à une condition
     * jouée. **Défense en profondeur** : `PreconditionVariable::box()` (task 1.6) ne rend jamais `full_state`, donc
     * aucun cas du vocabulaire ne produit ce refus aujourd'hui ; il ne sert que si une insertion future l'oubliait.
     */
    case NeverReadable = 'never_readable';
}
