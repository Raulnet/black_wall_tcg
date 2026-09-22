<?php

declare(strict_types=1);

namespace App\Core\Simulation;

/**
 * **Ce qu'une partie simulée rend** — l'issue, la longueur, et rien d'autre.
 *
 * <a id="quatre-champs"></a>
 * ## Quatre champs, et le refus d'en écrire un cinquième
 *
 * ⚖️ n°3 de la task-36 (Raulnet, 2026-08-25, option A) : l'aptitude d'un individu est le **taux de
 * victoire seul**. La longueur est une seconde opinion — « une victoire plus courte vaut plus » est
 * un jugement que rien n'a mesuré —, donc elle est **portée** ici et **jamais pesée** par
 * l'optimiseur : elle se publie à côté du résultat, comme `.agent/moteur.md` publie ses demi-tours
 * à côté de ses victoires depuis la task-07.
 *
 * `steps` est le nombre de pas qu'il a fallu, c'est-à-dire ce qui rend une mesure de débit
 * lisible ; `finished` distingue une partie **gagnée** d'une partie que le moteur a laissée en
 * plan, ce que `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#long-etait-vert-sur-un-gel` a payé une fois — un parcours qui ne
 * séparait pas les deux a publié un chiffre faux pendant huit jours.
 *
 * <a id="pas-de-journal"></a>
 * ## Ce qu'il ne porte PAS, et c'est ce qui borne le simulateur
 *
 * Ni snapshots, ni décisions, ni `Boardgame`. Une partie simulée **n'a pas d'histoire** : c'est
 * exactement ce qui la distingue de `riftbound:game:measure`, qui écrit ~800 snapshots par partie
 * pour qu'on puisse les relire (⚖️ n°1, option A — les deux existent, et le second reste la mesure
 * **publiée**). Rendre le plateau final ici ouvrirait la porte à un appelant qui s'en servirait
 * pour juger, et l'aptitude cesserait d'être un taux de victoire.
 *
 * **Aucun nom de jeu** : un index de siège, un entier de tours, un entier de pas, un booléen. Un
 * second jeu rend le même objet sans qu'une ligne bouge.
 */
final readonly class SimulatedMatch
{
    /**
     * @param int|null $winnerIndex l'index du siège gagnant, `null` quand personne n'a gagné —
     *                              une partie que le plafond a coupée, ou qu'un moteur a laissée
     *                              en plan. Ce n'est pas un match nul : rien dans ce projet n'en
     *                              produit, et l'appeler ainsi serait affirmer une issue
     * @param int      $turns       le numéro de tour atteint (315+)
     * @param int      $steps       combien de pas le moteur a joués — la grandeur qui rend un
     *                              débit lisible, jamais une aptitude
     * @param bool     $finished    la partie a-t-elle réellement conclu (472), par opposition à
     *                              « le moteur n'a plus rien à faire »
     */
    public function __construct(
        public ?int $winnerIndex,
        public int $turns,
        public int $steps,
        public bool $finished,
    ) {
    }

    /** Ce siège a-t-il gagné cette partie — la seule question que l'aptitude pose (⚖️ n°3). */
    public function wonBy(int $seatIndex): bool
    {
        return $this->winnerIndex === $seatIndex;
    }
}
