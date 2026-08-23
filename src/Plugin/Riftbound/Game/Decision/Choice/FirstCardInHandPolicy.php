<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Choice;

/**
 * **422.1.a** — la première carte de la main.
 *
 * <a id="aveu"></a>
 * ## Le nom est un aveu, pas une stratégie
 *
 * `first_card_in_hand` dit exactement ce que la classe fait, et ce qu'elle fait n'est pas un
 * jugement : elle prend la tête d'une liste dont l'ordre est celui de la main — l'ordre où les
 * cartes y sont arrivées, c'est-à-dire l'ordre de la pioche. Ce choix est **déterministe** et
 * **arbitraire**, comme celui de `FirstLegalTargetPolicy` et de `FirstPlayThenFirstMovePolicy`, et
 * pour la même raison : défausser *mieux* demanderait de comparer des cartes, donc `CardScorer` et
 * `HeuristicWeight` (`.agent/ai.md`).
 *
 * <a id="pire-cas"></a>
 * **Elle jette volontiers ce qu'il ne fallait pas**, et il faut le savoir avant de lire une
 * partie : la main est ordonnée par la pioche, donc la première carte est souvent la plus ancienne
 * — celle qu'on garde. Une machine peut ainsi défausser son Champion pour un « Discard 1 » qui
 * pioche derrière. Ce n'est pas un défaut à corriger ici par un `if` : « ne pas jeter sa carte la
 * plus chère » est déjà une heuristique, et l'écrire en passant est ce que ce chantier refuse.
 *
 * **Ce que le nom permet, et qui est le point** : une mesure qui compare deux comportements CPU
 * peut lire `session_decisions.decided_by` et savoir qu'elle ne compare rien. Un nom neutre
 * (`default_discard`, `smart_discard`) aurait laissé croire l'inverse.
 */
final readonly class FirstCardInHandPolicy implements ChoicePolicy
{
    public const NAME = 'first_card_in_hand';

    public function name(): string
    {
        return self::NAME;
    }

    public function choose(ChoiceView $view): string
    {
        return $view->first();
    }
}
