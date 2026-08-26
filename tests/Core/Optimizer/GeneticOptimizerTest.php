<?php

declare(strict_types=1);

namespace App\Tests\Core\Optimizer;

use App\Core\Optimizer\CandidateEvaluator;
use App\Core\Optimizer\EvaluatedCandidate;
use App\Core\Optimizer\OptimizerSettings;
use App\Core\Optimizer\Service\GeneticOptimizer;
use PHPUnit\Framework\TestCase;

/**
 * **L'algorithme, sans une seule partie jouée** — l'évaluateur est un mensonge contrôlé, et c'est
 * ce qui rend ces tests possibles.
 *
 * <a id="pourquoi-un-faux-evaluateur"></a>
 * ## Ce que la frontière du Core achète, mesuré ici
 *
 * {@see CandidateEvaluator} `#la-frontiere` sépare « trier des nombres » de « faire jouer une
 * partie ». La conséquence se lit dans ce fichier : les quatre propriétés qui comptent — le
 * déterminisme, l'élitisme, le point de départ uniforme, le vocabulaire fermé — s'éprouvent en
 * quelques millisecondes sur un évaluateur qui rend une fonction connue, là où les vérifier sur de
 * vraies parties coûterait des minutes et mélangerait deux questions.
 */
final class GeneticOptimizerTest extends TestCase
{
    /**
     * **Deux runs de même graine sont le MÊME run** — la propriété sans laquelle
     * `provenance: measured` certifierait un nombre que personne ne sait refaire
     * ({@see GeneticOptimizer} `#deterministe`).
     */
    public function test_two_runs_of_the_same_seed_are_the_same_run(): void
    {
        $settings = new OptimizerSettings(population: 6, generations: 4, seedsPerCandidate: 3, elites: 2, seed: 4212);

        $first = (new GeneticOptimizer($this->evaluator()))->run($settings);
        $second = (new GeneticOptimizer($this->evaluator()))->run($settings);

        self::assertSame($first->best()->weights, $second->best()->weights);
        self::assertSame($first->best()->fitness(), $second->best()->fitness());
        self::assertCount(4, $first->generations);
    }

    /**
     * **Une graine différente explore un espace différent** — le contrôle qui rend le test précédent
     * autre chose qu'une tautologie : un optimiseur qui ignorerait sa graine passerait le premier et
     * échouerait ici.
     *
     * <a id="pourquoi-pas-le-meilleur"></a>
     * **Il compare les vecteurs ÉVALUÉS et non le meilleur, et la première rédaction s'est trompée
     * là-dessus.** Une aptitude est un nombre de victoires sur N parties, donc elle ne prend que
     * `N + 1` valeurs : à six graines, sept valeurs pour douze individus, c'est-à-dire des ex æquo
     * partout. Les départager par l'ordre de l'offre ({@see GeneticOptimizer} `#deterministe`) fait
     * alors remonter le **premier** individu, qui est `uniform` — donc deux graines rendent
     * volontiers le même meilleur vecteur sans rien avoir en commun de leur exploration.
     *
     * Ce n'est pas un défaut du test mais une propriété de l'algorithme, et elle est nommée là où
     * elle compte ({@see OptimizerSettings::DEFAULT_SEEDS}).
     */
    public function test_a_different_seed_explores_a_different_space(): void
    {
        $first = [];
        $second = [];

        (new GeneticOptimizer($this->evaluator(static function (array $w) use (&$first): void {
            $first[] = $w;
        })))->run(new OptimizerSettings(population: 6, generations: 3, seedsPerCandidate: 3, elites: 2, seed: 1));

        (new GeneticOptimizer($this->evaluator(static function (array $w) use (&$second): void {
            $second[] = $w;
        })))->run(new OptimizerSettings(population: 6, generations: 3, seedsPerCandidate: 3, elites: 2, seed: 2));

        self::assertNotSame($first, $second);
        // Le PREMIER individu est `uniform` des deux côtés, et c'est ce qui borne l'assertion : ce
        // qui doit différer est ce que la graine tire, jamais le point de départ.
        self::assertSame($first[0], $second[0]);
    }

    /**
     * **La première génération contient `uniform` tel quel**, donc un run porte son propre témoin
     * ({@see GeneticOptimizer::seedPopulation()}).
     *
     * Sans lui, un run dont le meilleur vecteur vaut exactement ce que vaut `uniform` serait
     * indistinguable d'un run qui n'a rien trouvé.
     */
    public function test_the_first_generation_carries_the_uniform_vector_untouched(): void
    {
        $seen = [];
        $evaluator = $this->evaluator(static function (array $weights) use (&$seen): void {
            $seen[] = $weights;
        });

        (new GeneticOptimizer($evaluator))->run(
            new OptimizerSettings(population: 4, generations: 1, seedsPerCandidate: 1, elites: 2, seed: 9),
        );

        self::assertSame(['a' => 1.0, 'b' => 1.0, 'c' => 1.0], $seen[0]);
    }

    /**
     * **L'élitisme fait monter la courbe** : avec une aptitude déterministe et des graines qui ne
     * bougent pas la fonction évaluée, le meilleur d'une génération n'est jamais pire que celui de
     * la précédente.
     *
     * C'est la propriété que `OptimizerSettings::DEFAULT_ELITES` existe pour donner — sans elle,
     * une mutation malheureuse effacerait un résultat déjà obtenu, et le run rendrait un vecteur
     * qu'il avait lui-même battu.
     */
    public function test_elitism_never_lets_a_generation_be_worse_than_the_last(): void
    {
        $outcome = (new GeneticOptimizer($this->evaluator()))->run(
            new OptimizerSettings(population: 8, generations: 6, seedsPerCandidate: 4, elites: 3, seed: 77),
        );

        $previous = null;
        foreach ($outcome->generations as $generation) {
            if ($previous !== null) {
                self::assertGreaterThanOrEqual($previous, $generation->fitness());
            }
            $previous = $generation->fitness();
        }
    }

    /**
     * **Aucune clef inventée** : le vecteur ne porte que ce que l'évaluateur déclare
     * ({@see CandidateEvaluator::features()} `#features`).
     *
     * Un poids sur une lecture que rien ne lit ferait tourner un run pour rien, et il serait écrit
     * en base sous `measured` — un nombre certifié mesuré qu'aucune partie n'a jamais consulté.
     */
    public function test_a_vector_carries_exactly_the_declared_features(): void
    {
        $outcome = (new GeneticOptimizer($this->evaluator()))->run(
            new OptimizerSettings(population: 4, generations: 2, seedsPerCandidate: 2, elites: 2, seed: 3),
        );

        self::assertSame(['a', 'b', 'c'], array_keys($outcome->best()->weights));
    }

    /**
     * Un évaluateur **déterministe** dont l'optimum est connu : l'aptitude monte quand `a` monte et
     * que `b` descend, et `c` ne compte pas.
     *
     * Il ne joue aucune partie, et c'est le point (`#pourquoi-un-faux-evaluateur`) — ce que ces
     * tests éprouvent est la recherche, jamais le jeu.
     *
     * @param (callable(array<string, float>): void)|null $spy
     */
    private function evaluator(?callable $spy = null): CandidateEvaluator
    {
        return new class ($spy) implements CandidateEvaluator {
            /** @param (callable(array<string, float>): void)|null $spy */
            public function __construct(private $spy)
            {
            }

            public function features(): array
            {
                return ['a', 'b', 'c'];
            }

            public function evaluate(array $weights, array $seeds): EvaluatedCandidate
            {
                if ($this->spy !== null) {
                    ($this->spy)($weights);
                }

                // Une aptitude bornée à [0, 1] comme un vrai taux de victoire, et monotone en
                // `a - b` : le meilleur vecteur est donc connu d'avance, ce qu'aucune vraie partie
                // ne permettrait.
                $score = 1 / (1 + exp(-(($weights['a'] ?? 0.0) - ($weights['b'] ?? 0.0))));
                $matches = count($seeds);

                return new EvaluatedCandidate(
                    weights: $weights,
                    wins: (int) round($score * $matches),
                    matches: $matches,
                    averageTurns: 20.0,
                    seeds: $seeds,
                );
            }
        };
    }
}
