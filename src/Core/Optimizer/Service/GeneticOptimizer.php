<?php

declare(strict_types=1);

namespace App\Core\Optimizer\Service;

use App\Core\Optimizer\CandidateEvaluator;
use App\Core\Optimizer\EvaluatedCandidate;
use App\Core\Optimizer\OptimizerOutcome;
use App\Core\Optimizer\OptimizerSettings;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * **L'algorithme de `.agent/ai.md`, écrit** — N individus, un taux de victoire, sélection,
 * croisement, mutation, G générations.
 *
 * <a id="deterministe"></a>
 * ## Deux runs de même graine sont le MÊME run, et c'est une propriété testée
 *
 * Tout le hasard vient d'un `Randomizer` **dérivé de la graine du run**, jamais de `random_int()`
 * ni de l'horloge. C'est l'idiome de `Boardgame::randomizerFor()` transposé : chaque génération tire
 * son propre flux (`deriveSeed(graine, "generation:{n}")`), donc reprendre un run à la cinquième
 * génération donnerait les mêmes tirages qu'à la première exécution — et surtout, **un résultat
 * publié se re-vérifie**.
 *
 * Sans ça, un run serait une anecdote : personne ne pourrait reproduire le vecteur qu'il annonce, et
 * `provenance: measured` certifierait un nombre que rien ne sait refaire.
 *
 * <a id="graines-par-generation"></a>
 * ## Les graines CHANGENT d'une génération à l'autre, et c'est délibéré
 *
 * Chaque génération joue sur son propre bloc de graines, dérivé du numéro de génération. Garder les
 * mêmes six graines de bout en bout ferait converger la population vers un vecteur qui gagne **ces
 * six parties-là** — un surapprentissage dont rien ne dirait qu'il en est un, puisque le run se
 * mesurerait lui-même sur son propre jeu d'essai.
 *
 * Le coût est nommé : le taux d'un individu **n'est pas comparable d'une génération à l'autre**,
 * seulement à l'intérieur de la sienne. C'est pourquoi {@see OptimizerOutcome::best()} reprend le
 * mieux noté de tous plutôt que le dernier, et pourquoi la confrontation finale se fait sur des
 * graines qu'aucune génération n'a vues.
 *
 * <a id="deux-individus-memes-graines"></a>
 * **À l'intérieur d'une génération, tous les individus jouent les MÊMES graines** — sans quoi
 * l'écart mesuré entre deux vecteurs serait celui du hasard. C'est la discipline des quatre blocs de
 * `riftbound:mulligan:measure`, faire varier une chose à la fois.
 *
 * <a id="rien-du-jeu"></a>
 * **Aucun nom de jeu, aucun numéro de règle, aucune feature nommée.** Le vocabulaire vient de
 * {@see CandidateEvaluator::features()} et les parties se jouent chez lui : ce fichier ne sait que
 * trier des nombres.
 */
final readonly class GeneticOptimizer
{
    public function __construct(
        private CandidateEvaluator $evaluator,
    ) {
    }

    /**
     * Le run entier — G générations, et le meilleur de chacune.
     *
     * `$onGeneration` est appelé après chaque génération, pour qu'une commande puisse afficher une
     * courbe pendant que le run tourne : ⚖️ n°2 (option A) le veut **synchrone**, donc des heures
     * possibles, et une barre de progression muette pendant six minutes est un run qu'on croit
     * planté.
     *
     * @param callable(int, EvaluatedCandidate): void|null $onGeneration
     */
    public function run(OptimizerSettings $settings, ?callable $onGeneration = null): OptimizerOutcome
    {
        $features = $this->evaluator->features();
        $population = $this->seedPopulation($settings, $features);

        $bests = [];
        for ($generation = 0; $generation < $settings->generations; ++$generation) {
            $seeds = $this->seedsFor($settings, $generation);

            $scored = [];
            foreach ($population as $weights) {
                $scored[] = $this->evaluator->evaluate($weights, $seeds);
            }

            // Le tri est STABLE par construction : `usort` ne l'est pas, donc l'aptitude est
            // départagée par le rang d'origine — deux individus de même taux gardent l'ordre où la
            // génération les a produits, et un run reste reproductible (`#deterministe`).
            $order = array_keys($scored);
            usort($order, static function (int $a, int $b) use ($scored): int {
                return $scored[$b]->fitness() <=> $scored[$a]->fitness() ?: $a <=> $b;
            });
            $ranked = array_map(static fn (int $index): EvaluatedCandidate => $scored[$index], $order);

            $bests[] = $ranked[0];
            if ($onGeneration !== null) {
                $onGeneration($generation, $ranked[0]);
            }

            $population = $this->nextGeneration($settings, $features, $ranked, $generation);
        }

        return new OptimizerOutcome($bests);
    }

    /**
     * La population de départ — **le vecteur uniforme d'abord**, puis des mutations de lui.
     *
     * Le premier individu est exactement `uniform` (tous les poids à 1), et ce n'est pas un détail
     * de commodité : c'est le seul vecteur que ce dépôt ait le droit d'écrire sans mesure
     * ({@see \App\Core\AI\WeightProvenance} `#pourquoi-une-colonne`), donc c'est le seul point de
     * départ qui ne soit pas déjà une opinion. Un tirage entièrement aléatoire aurait fait dépendre
     * le résultat d'un hasard que personne n'a choisi non plus, mais dont on ne pourrait rien dire.
     *
     * **Il est aussi le TÉMOIN** : `uniform` traverse la première génération, donc un run dont le
     * meilleur reste à son taux n'a rien trouvé, et le dit.
     *
     * @param list<string> $features
     *
     * @return list<array<string, float>>
     */
    private function seedPopulation(OptimizerSettings $settings, array $features): array
    {
        $uniform = [];
        foreach ($features as $feature) {
            $uniform[$feature] = 1.0;
        }

        $population = [$uniform];
        $randomizer = $this->randomizerFor($settings, 'seed-population');
        for ($i = 1; $i < $settings->population; ++$i) {
            $population[] = $this->mutate($uniform, $features, $settings->mutation, $randomizer);
        }

        return $population;
    }

    /**
     * Les élites, puis des enfants de croisement mutés.
     *
     * **Les parents sont tirés parmi les élites et jamais dans toute la population** : avec douze
     * individus dont quatre survivent, croiser un élite avec un vecteur que la génération vient de
     * classer dernier n'apporte rien qu'une mutation n'apporterait mieux.
     *
     * @param list<string>             $features
     * @param list<EvaluatedCandidate> $ranked   trié du meilleur au pire
     *
     * @return list<array<string, float>>
     */
    private function nextGeneration(
        OptimizerSettings $settings,
        array $features,
        array $ranked,
        int $generation,
    ): array {
        $elites = array_slice($ranked, 0, $settings->elites);

        $next = array_map(
            static fn (EvaluatedCandidate $candidate): array => $candidate->weights,
            $elites,
        );

        $randomizer = $this->randomizerFor($settings, sprintf('breed:%d', $generation));
        while (count($next) < $settings->population) {
            $mother = $elites[$randomizer->getInt(0, count($elites) - 1)]->weights;
            $father = $elites[$randomizer->getInt(0, count($elites) - 1)]->weights;

            $next[] = $this->mutate(
                $this->cross($mother, $father, $features, $randomizer),
                $features,
                $settings->mutation,
                $randomizer,
            );
        }

        return $next;
    }

    /**
     * Un croisement **uniforme** : chaque lecture vient de l'un ou de l'autre parent, tirée à pile
     * ou face.
     *
     * Le croisement à un point (« les trois premières du père, les quatre dernières de la mère »)
     * aurait donné un sens à l'**ordre** des features, qui n'en a aucun : `might` n'est pas plus
     * proche d'`enemy_controlled` que d'`energy_cost`, et rien dans le règlement ne les range.
     *
     * @param array<string, float> $mother
     * @param array<string, float> $father
     * @param list<string>         $features
     *
     * @return array<string, float>
     */
    private function cross(array $mother, array $father, array $features, Randomizer $randomizer): array
    {
        $child = [];
        foreach ($features as $feature) {
            $child[$feature] = $randomizer->getInt(0, 1) === 0
                ? ($mother[$feature] ?? 0.0)
                : ($father[$feature] ?? 0.0);
        }

        return $child;
    }

    /**
     * Une perturbation gaussienne de **chaque** lecture, jamais d'une seule tirée au sort.
     *
     * Un vecteur est une combinaison : déplacer un poids seul explore une droite, les déplacer tous
     * explore l'espace. Et le bruit est **additif et signé**, ce qui est ce qui permet à un poids de
     * traverser zéro — une pénalité explique un choix autant qu'une récompense
     * ({@see \App\Core\AI\Entity\HeuristicWeight} `$weight`), et c'est exactement ce qu'un poids
     * borné à zéro n'aurait jamais pu exprimer.
     *
     * @param array<string, float> $weights
     * @param list<string>         $features
     *
     * @return array<string, float>
     */
    private function mutate(array $weights, array $features, float $sigma, Randomizer $randomizer): array
    {
        $mutated = [];
        foreach ($features as $feature) {
            $mutated[$feature] = round(($weights[$feature] ?? 0.0) + $this->gaussian($randomizer) * $sigma, 4);
        }

        return $mutated;
    }

    /**
     * Box-Muller, à partir de deux uniformes du `Randomizer` — parce qu'il n'en fournit pas de
     * gaussien et qu'une transformation fermée reste **déterministe**, ce qu'un rejet en boucle
     * serait aussi mais avec un nombre de tirages variable.
     */
    private function gaussian(Randomizer $randomizer): float
    {
        $u = max($randomizer->getInt(1, 1_000_000) / 1_000_000, 1.0e-9);
        $v = $randomizer->getInt(0, 999_999) / 1_000_000;

        return sqrt(-2.0 * log($u)) * cos(2.0 * M_PI * $v);
    }

    /**
     * Les graines de cette génération (`#graines-par-generation`).
     *
     * Elles sont **positives et distinctes** parce qu'une graine est un identifiant de partie chez
     * l'appelant, et deux graines égales dans un même bloc feraient jouer deux fois la même manche
     * en la comptant deux fois.
     *
     * @return list<int>
     */
    private function seedsFor(OptimizerSettings $settings, int $generation): array
    {
        $randomizer = $this->randomizerFor($settings, sprintf('seeds:%d', $generation));

        $seeds = [];
        while (count($seeds) < $settings->seedsPerCandidate) {
            $seed = $randomizer->getInt(1, 1_000_000_000);
            if (!in_array($seed, $seeds, true)) {
                $seeds[] = $seed;
            }
        }

        return $seeds;
    }

    /**
     * Un flux par opération NOMMÉE, dérivé de la graine du run — l'idiome de
     * `Boardgame::randomizerFor()`, et pour la même raison : personne n'a à compter combien de
     * hasard une étape a consommé pour que la suivante soit reproductible.
     *
     * `crc32` parce que les mêmes octets donnent le même nombre sur toute plateforme et toute
     * version de PHP, ce qu'un `hash()` tronqué ne garantit pas et qu'un `spl_object_id` ne
     * garantirait pas du tout.
     */
    private function randomizerFor(OptimizerSettings $settings, string $operation): Randomizer
    {
        return new Randomizer(new Mt19937((int) crc32($settings->seed . ':' . $operation)));
    }
}
