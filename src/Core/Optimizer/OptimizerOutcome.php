<?php

declare(strict_types=1);

namespace App\Core\Optimizer;

/**
 * **Ce qu'un run a produit** — le meilleur vecteur, et le meilleur de CHAQUE génération.
 *
 * <a id="chaque-generation"></a>
 * ## Les générations sont gardées, pas seulement la dernière
 *
 * `.agent/ai.md` l'écrit depuis le premier jour — « *on peut revenir à n'importe quelle génération
 * via `HeuristicSnapshot`* » — et c'est ce que cette liste rend possible. Ce n'est pas de
 * l'archivage : c'est la **courbe** qui dit si un run a convergé ou s'il a stagné, et un run dont on
 * ne verrait que la fin ne permettrait pas de distinguer « il a trouvé » de « il n'a rien trouvé et
 * le premier tirage était le meilleur ».
 *
 * C'est la même raison qui fait publier la suite des demi-tours graine par graine plutôt que leur
 * moyenne (`riftbound:game:measure` `report()`) : un agrégat cache ce qui s'est passé en chemin.
 *
 * <a id="best-peut-etre-l-aveu"></a>
 * **`best()` peut très bien être un vecteur qui perd**, et ce n'est pas un cas d'erreur : la task-36
 * écrit qu'« *le résultat peut être « aucun vecteur ne bat l'aveu », et il se publie* ». L'outcome ne
 * porte donc aucun verdict — seulement des taux, que la confrontation de la tranche 3 met à
 * l'épreuve sur des graines vierges.
 */
final readonly class OptimizerOutcome
{
    /**
     * @param list<EvaluatedCandidate> $generations le meilleur de chaque génération, dans l'ordre
     */
    public function __construct(
        public array $generations,
    ) {
        if ($this->generations === []) {
            // Un run sans génération n'a rien mesuré. Il LÈVE plutôt que de rendre un vecteur vide
            // que `WeightUpdater` écrirait en `measured` — c'est-à-dire un poids que personne n'a
            // réglé, sous l'étiquette qui certifie qu'on l'a réglé.
            throw new \InvalidArgumentException('An optimizer run produced no generation at all.');
        }
    }

    /**
     * Le meilleur vecteur du run — le mieux noté de tous, et **pas** celui de la dernière
     * génération.
     *
     * Les deux coïncident presque toujours grâce à l'élitisme
     * ({@see OptimizerSettings::DEFAULT_ELITES}), et « presque » est la raison de cette méthode :
     * l'aptitude est mesurée sur des graines qui **changent** d'une génération à l'autre
     * ({@see Service\GeneticOptimizer} `#graines-par-generation`), donc un vecteur peut voir son
     * taux baisser sans avoir changé. Prendre la dernière génération rendrait alors un vecteur que
     * le run a lui-même battu.
     */
    public function best(): EvaluatedCandidate
    {
        $best = $this->generations[0];
        foreach ($this->generations as $candidate) {
            if ($candidate->fitness() > $best->fitness()) {
                $best = $candidate;
            }
        }

        return $best;
    }
}
