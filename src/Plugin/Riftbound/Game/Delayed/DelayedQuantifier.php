<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Delayed;

/**
 * **Combien de fois une capacité retardée s'applique dans sa fenêtre** (391).
 *
 * « *Units you play this turn enter ready* » s'applique à chacune (`each`) ; « *The next unit you
 * play this turn enters ready* » ne s'applique qu'une fois (`first`) et l'entrée **quitte le
 * plateau** dès qu'elle a servi.
 *
 * C'est la seule différence de cycle de vie entre deux entrées par ailleurs identiques, et c'est
 * pourquoi elle est portée par le plateau plutôt que relue : la fenêtre dit **quand** l'entrée
 * tombe, le quantificateur dit **si** elle est encore là.
 *
 * **`from()` LÈVE sur une valeur inconnue** — un « *the second time* » (383.1) se lirait comme un
 * « *the next* » et s'appliquerait une fois de trop.
 */
enum DelayedQuantifier: string
{
    /** Chaque fois que le fait se produit, tant que la fenêtre dure. */
    case Each = 'each';

    /** Une fois, puis l'entrée est retirée — « *the next …* ». */
    case First = 'first';
}
