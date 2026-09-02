<?php

declare(strict_types=1);

namespace App\Core\Optimizer;

/**
 * **Un individu et ce qu'il a valu** — le vecteur, son taux de victoire, et la longueur qui ne pèse
 * pas.
 *
 * <a id="l-aptitude-est-un-taux"></a>
 * ## `fitness` EST le taux de victoire, et rien ne s'y ajoute
 *
 * ⚖️ n°3 de la task-36 (Raulnet, 2026-08-25, option A). La tentation permanente est d'y mêler la
 * longueur — « *une victoire plus courte vaut plus* » — et c'est une **opinion** que rien n'a
 * mesurée : elle suppose qu'un plan rapide soit meilleur, ce qui est vrai de certains decks et faux
 * d'autres (`.agent/mesures.md#duree-cpu-16` mesure exactement l'inverse sur une paire à retrait).
 *
 * `averageTurns` voyage donc **à côté** et n'entre dans aucun tri, comme `.agent/moteur.md` publie
 * ses demi-tours à côté de ses victoires depuis la task-07. Le jour où quelqu'un voudra les
 * combiner, il faudra une mesure qui dise avec quel poids — c'est-à-dire un second optimiseur.
 *
 * <a id="wins-et-matches"></a>
 * **`wins` et `matches` sont portés à côté du ratio**, et ce n'est pas une redondance : un 3/6 et un
 * 30/60 rendent le même `fitness` et ne disent pas la même chose. C'est la forme que
 * `app:deck:position` impose depuis toujours — « *un rang et son dénominateur, jamais une note* ».
 */
final readonly class EvaluatedCandidate
{
    /**
     * @param array<string, float> $weights   le vecteur, clefé par des identifiants que seul le
     *                                        plugin nomme
     * @param int                  $wins      les parties gagnées par le siège optimisé
     * @param int                  $matches   les parties jouées — le dénominateur (`#wins-et-matches`)
     * @param float                $averageTurns la longueur moyenne, PUBLIÉE et jamais pesée
     * @param list<int>            $seeds     les graines jouées — recopiées parce que deux
     *                                        générations ne jouent pas les mêmes, donc deux taux
     *                                        ne se comparent pas sans elles
     *                                        ({@see Entity\HeuristicSnapshot} `#le-taux-nest-pas-comparable`)
     */
    public function __construct(
        public array $weights,
        public int $wins,
        public int $matches,
        public float $averageTurns,
        public array $seeds = [],
    ) {
    }

    /** Le taux de victoire, et c'est toute l'aptitude (`#l-aptitude-est-un-taux`). */
    public function fitness(): float
    {
        return $this->matches === 0 ? 0.0 : $this->wins / $this->matches;
    }
}
