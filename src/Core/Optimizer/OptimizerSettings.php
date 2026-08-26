<?php

declare(strict_types=1);

namespace App\Core\Optimizer;

/**
 * **Les paramètres d'un run, et l'aveu qu'ils sont des CHOIX.**
 *
 * <a id="design-et-pas-mesure"></a>
 * ## Ce fichier est le seul du dossier à porter des nombres non mesurés
 *
 * `docs/PROJECT_GUIDELINES.md` interdit le seuil choisi, et `resources/deck-baseline/` en donne la
 * forme licite : un rang dans une distribution, jamais une note. Une taille de population et un
 * taux de mutation ne sont ni l'un ni l'autre — ce sont les réglages d'un **algorithme de
 * recherche**, pas des affirmations sur le jeu.
 *
 * Ils entrent donc **étiquetés**, exactement comme les quatre profils de `.agent/ai.md` entrent en
 * `design` ({@see \App\Core\AI\WeightProvenance} `#pourquoi-une-colonne`) : les taire les aurait
 * perdus, les écrire sans le dire les aurait fait passer pour des mesures. La différence avec un
 * poids est qu'ils ne **décident d'aucun coup** — ils décident de combien de parties on joue avant
 * de conclure, et leur effet se publie plutôt que se suppose.
 *
 * **Aucun n'a de valeur par défaut cachée** : la commande les expose tous en options, donc un run
 * publie ses réglages avec son résultat, et deux runs se comparent.
 *
 * <a id="pourquoi-ces-valeurs"></a>
 * ## D'où viennent les défauts, et ce qu'ils coûtent
 *
 * Ils sont bornés par le DÉBIT et par rien d'autre, ce qui est la seule contrainte honnête
 * disponible : un run coûte `population × generations × seeds` parties, et le simulateur en déroule
 * ~1,5 par seconde ({@see \App\Core\Contract\GameSimulatorInterface}). Les défauts choisis
 * (12 × 8 × 6 = 576 parties, ~6 min) tiennent dans une session de travail — c'est un budget, pas
 * une opinion sur la convergence.
 *
 * **Ce qu'un budget aussi petit ne peut pas faire est nommé** : il n'explore pas un espace à sept
 * dimensions, il en descend une pente locale. Un run qui rendrait « aucun vecteur ne bat l'aveu »
 * dit donc « pas avec ce budget-là », et c'est ce que la mesure publie.
 */
final readonly class OptimizerSettings
{
    /** Douze individus par génération — voir `#pourquoi-ces-valeurs`. */
    public const DEFAULT_POPULATION = 12;

    /** Huit générations. */
    public const DEFAULT_GENERATIONS = 8;

    /**
     * Six graines par individu, et c'est le paramètre le plus dangereux des cinq.
     *
     * Une aptitude est un taux de victoire sur ces graines (⚖️ n°3), donc trop peu de graines rend
     * l'aptitude BRUYANTE — un individu médiocre qui tire six graines favorables bat un bon. C'est
     * la limite à connaître avant de lire un résultat, et c'est ce que la confrontation sur des
     * **graines vierges** existe pour attraper (tranche 3).
     *
     * <a id="les-ex-aequo"></a>
     * **Et il y a une seconde conséquence, moins évidente et mesurée en écrivant les tests** : une
     * aptitude sur N parties ne prend que `N + 1` valeurs. À six graines, c'est **sept** valeurs
     * pour douze individus — donc des ex æquo à chaque génération, départagés par l'ordre de
     * l'offre, c'est-à-dire par le rang où la génération les a produits.
     *
     * Le premier de cet ordre est `uniform` à la première génération, puis l'élite de la
     * précédente : un run où rien ne discrimine **garde donc son point de départ** et le dit, ce qui
     * est le bon comportement. Mais un run qui augmenterait ce nombre discriminerait plus finement,
     * et c'est le premier réglage à monter si une courbe reste plate.
     */
    public const DEFAULT_SEEDS = 6;

    /**
     * Les quatre meilleurs survivent tels quels (élitisme), les huit autres naissent d'un
     * croisement suivi d'une mutation.
     *
     * L'élitisme est ce qui garantit qu'une génération ne peut pas être **pire** que la
     * précédente sur les mêmes graines : le meilleur vecteur voyage intact. Sans lui, une mutation
     * malheureuse effacerait un résultat déjà obtenu, et le run rendrait un vecteur qu'il avait
     * lui-même battu.
     */
    public const DEFAULT_ELITES = 4;

    /**
     * L'écart-type de la mutation gaussienne, en unités de poids.
     *
     * <a id="franchir-zero"></a>
     * **⚠️ Il DÉCIDE de ce que la recherche peut atteindre, et le premier run réel l'a montré**
     * (task-36, tranche 3). La population part d'`uniform`, c'est-à-dire de poids à **+1** ; une
     * mutation à 0,35 ne franchit zéro qu'à ~3σ, donc un poids **négatif** — le seul qui exprime
     * « poser avant bouger », la connaissance que `ORDER = [Play, Move]` code en dur — est
     * pratiquement hors d'atteinte.
     *
     * Mesuré : huit générations à 0,35 rendent `uniform` inchangé, courbe plate. Ce n'était pas un
     * manque de générations mais un **pas trop court**, et c'est pourquoi la commande expose ce
     * réglage plutôt que de le garder pour elle.
     */
    public const DEFAULT_MUTATION = 0.35;

    public function __construct(
        public int $population = self::DEFAULT_POPULATION,
        public int $generations = self::DEFAULT_GENERATIONS,
        public int $seedsPerCandidate = self::DEFAULT_SEEDS,
        public int $elites = self::DEFAULT_ELITES,
        public float $mutation = self::DEFAULT_MUTATION,
        public int $seed = 1,
    ) {
        if ($this->population < 2) {
            // Un croisement demande deux parents. Le refus est bruyant plutôt qu'un repli à 2 :
            // un run qui corrigerait ses propres réglages publierait autre chose que ce qu'on lui
            // a demandé.
            throw new \InvalidArgumentException('A population needs at least two individuals to cross.');
        }

        if ($this->elites < 1 || $this->elites >= $this->population) {
            throw new \InvalidArgumentException('Elites must be at least one and leave room for offspring.');
        }

        if ($this->generations < 1 || $this->seedsPerCandidate < 1) {
            throw new \InvalidArgumentException('A run needs at least one generation and one seed.');
        }
    }

    /** Combien de parties ce run coûtera — publié AVANT de le lancer, jamais après. */
    public function matches(): int
    {
        return $this->population * $this->generations * $this->seedsPerCandidate;
    }
}
