<?php

declare(strict_types=1);

namespace App\Core\Optimizer;

/**
 * **Faire jouer un vecteur, et rendre ce qu'il a valu** — la seule chose que l'optimiseur ne sache
 * pas faire lui-même.
 *
 * <a id="la-frontiere"></a>
 * ## Elle porte TOUT ce qui est spécifique à un jeu, et c'est la frontière du Core
 *
 * {@see Service\GeneticOptimizer} ne connaît que des vecteurs de nombres : il en croise, il en mute,
 * il les trie par aptitude. Ce qu'il ne peut pas savoir est **comment un vecteur devient une partie
 * jouée** — quel siège il occupe, contre quel deck, sous quel nom de `behaviour`, et par quel chemin
 * les poids atteignent la politique qui décide. Les quatre sont des phrases de Riftbound.
 *
 * C'est le même partage que `FeatureScorerInterface` : l'arithmétique au Core, la lecture au plugin.
 * Et c'est ce qui rend l'optimiseur réutilisable sans qu'un second jeu ait à réécrire une sélection.
 *
 * <a id="features"></a>
 * ## `features()` dit ce qu'un vecteur PEUT porter
 *
 * L'optimiseur ne doit pas inventer une clef : muter `might` sur un jeu qui n'a pas de Might
 * produirait un poids que rien ne lit, et le run tournerait pour rien. Le vocabulaire vient donc du
 * plugin, fermé, et l'optimiseur ne fait que le peupler.
 */
interface CandidateEvaluator
{
    /**
     * Les lectures qu'un vecteur peut pondérer, dans un ordre **stable**.
     *
     * L'ordre compte pour le déterminisme : un croisement tire ses décisions dans cet ordre, donc
     * une liste réordonnée changerait le résultat d'un run à graine égale
     * ({@see Service\GeneticOptimizer} `#deterministe`).
     *
     * @return list<string>
     */
    public function features(): array;

    /**
     * Fait jouer ce vecteur sur les graines demandées, et rend ce qu'il a valu.
     *
     * **Les graines sont IMPOSÉES par l'appelant**, jamais tirées ici : deux individus d'une même
     * génération doivent être comparés sur les **mêmes** parties, sans quoi l'écart mesuré serait
     * celui du hasard. C'est la discipline des quatre blocs de `riftbound:mulligan:measure` — faire
     * varier une chose à la fois.
     *
     * @param array<string, float> $weights
     * @param list<int>            $seeds
     */
    public function evaluate(array $weights, array $seeds): EvaluatedCandidate;
}
