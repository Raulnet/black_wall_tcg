<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Target;

use App\Plugin\Riftbound\Game\Decision\Scoring\ActionScoring;
use App\Plugin\Riftbound\Game\Decision\Scoring\ScoringPolicy;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;

/**
 * Choisir une cible (355.8) par un **score**, et non par le rang d'une unité sur le plateau.
 *
 * <a id="le-genre-ou-le-score-dit-le-plus"></a>
 * ## C'est le genre où la notation a le plus à dire, et c'est mesuré
 *
 * {@see FirstLegalTargetPolicy} `#aveu` prend la tête d'une liste dont l'ordre est celui du
 * plateau, « *et elle vise volontiers une unité amie* » — la 355.9.b ne restreint le contrôleur que
 * quand la carte l'écrit, la 141.1.a.1 met les deux camps au même endroit, donc une machine se
 * brûle elle-même. Deux remesures CPU vs CPU finissent sur ce constat sans pouvoir l'imputer :
 * `.agent/mesures.md#duree-cpu-23-2` (un `+2 [M]` de `Discipline` posé sur une amie) et
 * `#duree-cpu-23-4` (un `[Assault 3]` de `Cleave` sur une amie **au repos**, où un bonus
 * d'attaquant ne vaut rien).
 *
 * Les quatre lectures qui manquaient à ces deux mesures sont exactement celles du vecteur :
 * `enemy_controlled` (à qui c'est), `might` (ce que ça vaut), `contested_battlefield` (si ça va
 * servir) et `in_combat` (si ça sert **maintenant**, 807.1.d.1). Ce n'est toujours pas un jugement
 * écrit dans ce fichier : la politique ne sait pas si viser une amie est bon, elle sait seulement
 * que les deux cas se distinguent.
 *
 * <a id="jamais-null"></a>
 * **Jamais `null`**, et c'est la règle et non la politique : {@see TargetPolicy::choose()}
 * `#pas-de-null` cite la 355.8 (« *valid choices **must** be made for all targets* »), et
 * `TargetView` refuse de naître sur une liste vide. Un score nul ou négatif partout ne dispense donc
 * de rien — on vise le moins mauvais, ce qui est ce que la règle demande.
 */
final readonly class BestScoreTargetPolicy implements TargetPolicy, ScoringPolicy
{
    public function __construct(
        private ActionScoring $scoring,
        private SeatWeights $weights,
    ) {
    }

    public function name(): string
    {
        return $this->weights->decidedBy();
    }

    public function choose(TargetView $view): string
    {
        // `TargetView` garantit au moins une candidate (355.8), donc `best()` ne peut pas rendre
        // `null` ici — le repli est un garde bruyant et non un choix par défaut.
        return $this->scoring->best($view->candidates())
            ?? throw new \LogicException('Rule 355.8: a target decision was ranked with no candidate.');
    }

    public function explain(array $candidates): array
    {
        return $this->scoring->explain($candidates);
    }
}
