<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Predict;

use App\Plugin\Riftbound\Game\Decision\Choice\ChoiceView;
use App\Plugin\Riftbound\Game\Decision\NamedPolicy;

/**
 * **436.1 — ce qu'un siège CPU recycle du dessus de son Main Deck**, et le nom de ce qui a répondu.
 *
 * <a id="une-troisieme-question-sous-choice"></a>
 * ## Hors de `policyFor()`, et c'est la TROISIÈME — le précédent d'`OptionalCostPolicy` et de `ModePolicy`
 *
 * `ResolvedSeatProfile::policyFor()` associe **une** politique à un genre d'attente, et
 * `AwaitingKind::Choice` en a déjà deux — « quelle carte je défausse » (422.1.a) et « quel mode je
 * prends » (355.3). Celle-ci répond sous le même genre à une troisième question : « que je garde
 * de ce que je viens de voir ». Les fondre ferait consigner `first_card_in_hand` pour une décision
 * qu'elle n'a pas prise.
 *
 * <a id="la-vue-est-partagee"></a>
 * **Elle lit une `ChoiceView` et non une vue à elle**, à l'inverse de `ModePolicy` : la forme de la
 * question est la MÊME — un siège, un rang d'instruction, un compte dû, une liste d'offres —, seule
 * la zone d'où viennent les candidates diffère, et une politique n'a pas à la connaître. Une
 * seconde vue aurait été une seconde chose à tenir d'accord pour aucune question de plus.
 *
 * **C'est un point d'insertion de la phase 3** comme les autres : `CardScorer` remplacera
 * l'implémentation derrière cette interface.
 */
interface PredictPolicy extends NamedPolicy
{
    /**
     * L'identifiant de l'action retenue — un `choice:{rang}:{instance}` pour recycler une carte,
     * ou le `predict:{rang}:keep` de la 436.1.a pour garder le reste.
     *
     * Jamais `null` : la question est ouverte, donc il y a une réponse — et « zéro » en est une,
     * portée par un identifiant plutôt que par une absence.
     */
    public function choose(ChoiceView $view): string;
}
