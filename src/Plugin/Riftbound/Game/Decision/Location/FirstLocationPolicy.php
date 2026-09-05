<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Location;

/**
 * **449.1** — la première case offerte.
 *
 * <a id="aveu"></a>
 * ## Le nom est un aveu, pas une stratégie
 *
 * `first_location` dit exactement ce que la classe fait, et ce qu'elle fait n'est pas un jugement :
 * elle prend la tête d'une liste dont l'ordre est celui de
 * `StandardMove::destinationsByInstruction()` — **la Base d'abord**, puis les Battlefields par
 * index. Ce choix est **déterministe** et **arbitraire**, comme celui de `FirstLegalTargetPolicy`
 * et de `FirstCardInHandPolicy`, et pour la même raison : choisir *mieux* demanderait de comparer
 * des cases, donc `CardScorer` et `HeuristicWeight` (`.agent/ai.md`).
 *
 * <a id="pire-cas"></a>
 * **Elle renvoie donc une unité à sa Base chaque fois qu'elle en vient d'un Battlefield**, et il
 * faut le savoir avant de lire une partie : c'est le pire coup possible pour la carte qui a ouvert
 * ce chantier — `Ride the Wind` (ogn-173-298, « *Move a friendly unit and ready it* ») sert à
 * **conquérir** un lieu (450) ou à ouvrir un Showdown (451), et retirer l'unité du Board rend le
 * sort à peu près inutile. Ce n'est pas un défaut à corriger ici par un `if` : « aller au
 * Battlefield contesté » est déjà une heuristique, et l'écrire en passant est ce que ce chantier
 * refuse.
 *
 * **Ce que le nom permet, et qui est le point** : une mesure qui compare deux comportements CPU
 * peut lire `session_decisions.decided_by` et savoir qu'elle ne compare rien. Un nom neutre
 * (`default_location`, `best_location`) aurait laissé croire l'inverse — et le coût de cet aveu-là
 * est **mesuré** plutôt que redouté (task-73 T3).
 */
final readonly class FirstLocationPolicy implements LocationPolicy
{
    public const NAME = 'first_location';

    public function name(): string
    {
        return self::NAME;
    }

    public function choose(LocationView $view): string
    {
        return $view->first();
    }
}
