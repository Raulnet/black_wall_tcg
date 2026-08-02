<?php

declare(strict_types=1);

namespace App\Core\Health;

/**
 * Une ligne de « Santé du pipeline » de l'écran d'accueil (`getdesign.md` §8.4).
 *
 * Générique : un libellé, une valeur, une sévérité, et de quoi agir. Ce qui est mesuré est
 * l'affaire du plugin — le Core ne sait pas ce qu'est un CardAst.
 *
 * Deux exigences de §8.4 sont portées par la structure elle-même, pas par la bonne volonté
 * du template :
 *
 * - **`status` est un vocabulaire fermé**, parce que §17.2 interdit la couleur seule : le
 *   libellé et la valeur restent lisibles sans elle.
 * - **`url` ou `command`.** « Chaque chiffre affiché est cliquable vers sa source » ; quand
 *   la source n'est pas un écran mais un artefact absent, §14.3 impose d'afficher la
 *   commande exacte plutôt qu'une page vide.
 */
final readonly class HealthCheck
{
    public const OK = 'ok';

    public const WARNING = 'warning';

    public const ERROR = 'error';

    public function __construct(
        public string $label,
        public string $value,
        public string $status = self::OK,
        public ?string $url = null,
        public ?string $command = null,
    ) {
    }
}
