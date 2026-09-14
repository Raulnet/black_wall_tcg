<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Showdown;

/**
 * **Passer le Focus, toujours** — la politique de Showdown par défaut d'un siège CPU (347.2).
 *
 * <a id="aveu"></a>
 * ## Un aveu nommé, et il a changé de nature le 2026-09-14
 *
 * Elle avouait « *la machine ne sait pas quoi jouer dans un Showdown* » : {@see ShowdownPolicy}
 * `#deux-choix` ne portait pas de vue, donc il n'y avait rien à regarder et cette classe était la
 * **seule valeur exprimable**. Ce n'est plus vrai. La vue existe et
 * {@see FirstShowdownPlayPolicy} joue — donc ce que cette classe avoue désormais est **plus étroit
 * et plus honnête** : *ce siège rend le Focus sans regarder ce qu'il tient*.
 *
 * <a id="elle-reste-le-defaut"></a>
 * **Elle reste le défaut, et pour DEUX raisons qui ne sont pas la même** :
 *
 * - un défaut ne change que sur un **chiffre** — la règle de l'[ADR 0044](../../../../../../docs/adr/0044-le-defaut-de-main-phase-active.md),
 *   appliquée au ⚖️ n°4 de la task-74 et reconduite ici ;
 * - et surtout, *quoi* jouer dans une fenêtre est un produit du **plan de jeu et des simulations**,
 *   pas une politique écrite à la main ([ADR 0065](../../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md),
 *   recadrage Raulnet du 2026-09-14). Ce que la task-115 livre est que l'autre politique **existe**
 *   et se nomme, donc qu'une mesure puisse la faire jouer.
 *
 * <a id="ce-quelle-coute"></a>
 * ## Ce qu'elle fait perdre est MESURÉ, et ce n'est plus « rien »
 *
 * La version précédente écrivait : « *rien de mesurable, et c'est vérifiable […] aucune des douze
 * cartes exécutables du corpus ne porte `[Action]`* ». La phrase était datée du corpus de la
 * task-06 et a cessé d'être vraie : le corpus jouable a plus que doublé depuis, et la mesure
 * d'entrée de la task-115 compte **4 fenêtres sur 1 022** offrant autre chose que la passe sur la
 * paire de référence (`Falling Comet`, `Blast of Power` — deux `[Action]` qui infligent des dégâts)
 * et **15 sur 286** sur une paire à Showdowns fréquents (`Discipline` ×13). Ce qu'elle fait perdre
 * est donc un nombre, pas une opinion — et c'est un nombre **petit**, publié avec elle
 * (`docs/tasks/task-115-un-siege-cpu-qui-joue-dans-un-showdown.md#mesures`).
 */
final readonly class PassFocusAlwaysPolicy implements ShowdownPolicy
{
    public const NAME = 'pass_focus_always';

    public function name(): string
    {
        return self::NAME;
    }

    /**
     * Voir `#aveu` — 347.2, la seconde moitié de la fenêtre.
     *
     * **La vue est reçue et n'est pas lue**, et c'est ce qui fait de cette classe un aveu plutôt
     * qu'une stratégie : elle ne dit pas « j'ai regardé et rien ne valait la peine », elle dit
     * « je passe ». Le journal, lui, consigne ce qu'elle a **décliné** dans ses `alternatives`,
     * donc l'aveu reste chiffrable après coup.
     */
    public function choose(ShowdownView $view): ?string
    {
        return null;
    }
}
