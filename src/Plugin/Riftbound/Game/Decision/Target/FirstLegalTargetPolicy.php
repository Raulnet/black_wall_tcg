<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Target;

/**
 * **355.8** — la première cible que le moteur a énumérée.
 *
 * <a id="aveu"></a>
 * ## Le nom est un aveu, pas une stratégie
 *
 * `first_legal_target` dit exactement ce que la classe fait, et ce qu'elle fait n'est pas un
 * jugement : elle prend la tête d'une liste dont l'ordre est celui du plateau (les deux Bases, puis
 * les Battlefields). Ce choix est **déterministe** et **arbitraire**, comme celui de
 * `FirstPlayThenFirstMovePolicy` et pour la même raison — viser *mieux* demanderait de comparer des
 * unités, donc `CardScorer` et `HeuristicWeight` (`.agent/ai.md`), et fabriquer cette comparaison
 * ici produirait une stratégie que rien ne mesure.
 *
 * **Ce que le nom permet, et qui est le point** : une mesure qui compare deux comportements CPU
 * peut lire `session_decisions.decided_by` et savoir qu'elle ne compare rien. Un nom neutre
 * (`default_target`, `smart_target`) aurait laissé croire l'inverse.
 *
 * <a id="pire-cas"></a>
 * **Elle vise volontiers une unité amie**, et il faut le savoir avant de lire une partie : la
 * 355.9.b ne restreint le contrôleur que quand la carte l'écrit, donc « Deal 3 to a unit » admet
 * les deux camps et cette politique prend la première du plateau — celle du siège 0. Une machine
 * peut donc se brûler elle-même. Ce n'est pas un défaut à corriger ici par un `if` : « ne pas viser
 * ses propres unités » est déjà une heuristique, et l'écrire en passant est précisément ce que ce
 * chantier refuse. C'est en revanche exactement le genre d'écart qu'une mesure doit pouvoir
 * imputer, ce que le nom rend possible.
 */
final readonly class FirstLegalTargetPolicy implements TargetPolicy
{
    public const NAME = 'first_legal_target';

    public function name(): string
    {
        return self::NAME;
    }

    public function choose(TargetView $view): string
    {
        return $view->first();
    }
}
