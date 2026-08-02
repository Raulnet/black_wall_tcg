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
 */
final readonly class LegalityCheck
{
    public const PASS = 'pass';

    public const FAIL = 'fail';

    /** Contrainte non vérifiable : sa règle n'existe pas (encore) dans le règlement. */
    public const UNKNOWN = 'unknown';

    public function __construct(
        public string $label,
        public string $status = self::PASS,
        public ?string $rule = null,
    ) {
    }
}
