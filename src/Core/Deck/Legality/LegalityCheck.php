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
 * doit donc sortir en `UNKNOWN`, jamais en `PASS` — sinon on présente une supposition
 * comme une vérification.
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

    /** Contrainte non vérifiable : sa règle n'existe pas (encore) dans le règlement. */
    public const UNKNOWN = 'unknown';

    /**
     * @param list<int> $cardIds les cartes que cette ligne accuse, quand elle peut les nommer
     */
    public function __construct(
        public string $label,
        public string $status = self::PASS,
        public ?string $rule = null,
        public array $cardIds = [],
    ) {
    }
}
