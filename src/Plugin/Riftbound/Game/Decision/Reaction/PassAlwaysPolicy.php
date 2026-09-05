<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Reaction;

/**
 * **Passer, toujours** — la politique de Reaction par défaut d'un siège CPU (338.1.b).
 *
 * <a id="aveu"></a>
 * ## Un aveu nommé, et il a changé de nature le 2026-09-05
 *
 * Elle avouait « *la machine ne sait pas répondre* » : {@see ReactionPolicy} `#deux-choix` ne
 * portait pas de vue, donc il n'y avait rien à regarder et cette classe était la **seule valeur
 * exprimable**. Ce n'est plus vrai. La vue existe, {@see FirstReactionPolicy} joue, et
 * `BestScoreReactionPolicy` note — donc ce que cette classe avoue désormais est **plus étroit et
 * plus honnête** : *ce siège rend la parole sans regarder ce qu'il tient*.
 *
 * **Elle reste le défaut, et sur un chiffre** (⚖️ n°4 de la task-74) : ce dépôt ne change un défaut
 * que lorsqu'une politique qui joue bat l'aveu sur les **deux** paires de mesure, la règle de
 * l'[ADR 0044](../../../../../../docs/adr/0044-le-defaut-de-main-phase-active.md). La mesure est
 * publiée dans `docs/tasks/task-74-un-siege-cpu-qui-reagit.md#mesures`, et le défaut n'a pas bougé.
 *
 * <a id="ce-quelle-ne-fait-pas-perdre"></a>
 * ## Ce qu'elle fait perdre est MESURÉ, et ce n'était pas « rien »
 *
 * La version précédente écrivait : « *rien, aujourd'hui […] les trois sorts jouables du corpus
 * n'ont aucun effet qui vaille la peine d'être joué en réponse — ils piochent* ». La phrase était
 * datée du corpus de la task-12 et a cessé d'être vraie : **huit** cartes `[Reaction]` compilent, et
 * `Discipline` (ogn-058-298) donne `+2 [M]` **puis** pioche, ce qui est exactement un geste qu'on
 * préfère prendre en réponse.
 *
 * Ce qu'elle fait perdre est donc un nombre, pas une opinion — et c'est un nombre **petit** : sur la
 * paire de mesure, 3 fenêtres sur 632 offrent autre chose que la passe. C'est le dénominateur de la
 * task-74, publié avec elle.
 *
 * **Le jour où un `counter` (351.2) sera exécutable** — il l'est depuis la task-72 —, passer devient
 * un vrai choix. Il l'est : `Wind Wall` (ogn-064-298) est jouable, et **aucune liste du corpus ne la
 * porte**, donc aucun siège CPU du corpus ne contre. C'est une borne du corpus, pas du moteur.
 */
final readonly class PassAlwaysPolicy implements ReactionPolicy
{
    public const NAME = 'pass_always';

    public function name(): string
    {
        return self::NAME;
    }

    /**
     * Voir `#aveu` — 338.1.b, la seconde moitié de l'étape Execute.
     *
     * **La vue est reçue et n'est pas lue**, et c'est ce qui fait de cette classe un aveu plutôt
     * qu'une stratégie : elle ne dit pas « j'ai regardé et rien ne valait la peine », elle dit
     * « je passe ». Le journal, lui, consigne ce qu'elle a **décliné** dans ses `alternatives`,
     * donc l'aveu reste chiffrable après coup.
     */
    public function choose(ReactionView $view): ?string
    {
        return null;
    }
}
