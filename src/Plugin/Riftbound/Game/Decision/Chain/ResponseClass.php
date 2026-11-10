<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **La classe de l'audit de réponse** (porte 4) — guideline §7.1 et `12-9-17` §8 (b) : trois degrés disent **combien**
 * l'adversaire peut répondre, et `uncertain` dit qu'on **ne sait pas s'il peut**. Ce n'est pas un degré de plus mais
 * un **aveu** : aucune rune prête, mais la plage porte des cartes à coût nul lisibles dans la classification (case
 * `opponent_decklist`), ou notre séquence déclenche un effet public adverse. L'audit lui-même est la 2.13.
 */
enum ResponseClass: string
{
    /** Aucune réponse possible sur les ressources publiques adverses. */
    case None = 'none';

    /** Une réponse possible, mais limitée. */
    case Limited = 'limited';

    /** Une réponse ouverte. */
    case Open = 'open';

    /** L'aveu : on ne sait pas s'il peut répondre — il se dit, il ne bloque pas. */
    case Uncertain = 'uncertain';
}
