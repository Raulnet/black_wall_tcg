<?php

declare(strict_types=1);

namespace App\Core\Deck\Legality;

/**
 * Une ligne de la checklist de légalité d'un deck (`getdesign.md` §12.3).
 *
 * Le point de tout le composant est dans le champ `rule` : un badge « Illegal » est un
 * statut sans sa cause, il oblige à deviner quelle contrainte est violée. Chaque ligne
 * porte donc **le numéro de règle exact** qui la fonde.
 *
 * `rule` est nullable, et c'est délibéré : `PROJECT_GUIDELINES.md` §2.3 veut qu'une
 * contrainte sans numéro de règle s'affiche **comme une hypothèse**. Une ligne sans `rule`
 * doit donc sortir en `OPEN`, jamais en `PASS` — sinon on présente une supposition comme une
 * vérification.
 *
 * **`OPEN` n'est pas une sévérité, et c'est la distinction qui fait tenir le reste.** Un
 * `severity` classerait les échecs entre eux, ce qui demande un seuil que rien ne fournit.
 * Ici il n'y a que trois états, et le troisième ne dit rien de la gravité : une règle est
 * respectée, violée, ou **non établie**. Le sideboard est le cas connu — les règles de base
 * n'en parlent nulle part, donc sa taille n'est ni bonne ni mauvaise, elle n'est adossée à
 * rien.
 *
 * `subject`, `actual` et `expected` existent parce que `label` est une phrase, et qu'une
 * phrase ne se relit pas. « Main deck 39 (≥ 40) » se lit très bien à l'écran et ne permet à
 * personne de comparer deux analyses, de trier des lignes ou de tracer un écart dans le
 * temps : le nombre y est enfermé dans du texte. Les trois champs portent la même
 * information sous une forme que le stockage et l'API peuvent relire ; `label` reste ce
 * qu'on affiche.
 *
 * `cardIds` répond à la question suivante, celle qu'un lecteur pose immédiatement après
 * « quelle contrainte ? » : **laquelle de mes cartes**. Une ligne qui l'a devient cliquable
 * et mène à la carte fautive ; une ligne qui ne peut pas nommer de coupable — un groupe de
 * la mauvaise taille n'accuse aucune carte en particulier — laisse la liste vide plutôt que
 * de désigner la première venue.
 */
final readonly class LegalityCheck
{
    public const PASS = 'pass';

    public const FAIL = 'fail';

    /**
     * Contrainte **non établie** : aucune règle du règlement ne la fixe.
     *
     * Se lit « ouverte », pas « inconnue » : ce n'est pas un défaut de vérification, c'est
     * l'absence de règle à vérifier. Une contrainte sans numéro sort ici, jamais en `FAIL` —
     * échouer contre une règle qu'on n'a pas serait inventer le numéro qu'on refuse d'écrire.
     */
    public const OPEN = 'open';

    /**
     * @param string          $label    la phrase affichée
     * @param string          $subject  ce que la ligne mesure, en un mot machine-lisible
     * @param int|string|null $actual   la valeur constatée, quand elle est chiffrable
     * @param int|string|null $expected ce que la règle demande — `null` quand aucune règle ne
     *                                  le fixe, ce qui est exactement le cas `OPEN`
     * @param list<int>       $cardIds  les cartes que cette ligne accuse, quand elle peut les nommer
     */
    public function __construct(
        public string $label,
        public string $status = self::PASS,
        public ?string $rule = null,
        public array $cardIds = [],
        public string $subject = '',
        public int|string|null $actual = null,
        public int|string|null $expected = null,
    ) {
    }
}
