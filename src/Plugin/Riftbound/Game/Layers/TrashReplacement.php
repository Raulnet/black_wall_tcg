<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\ZoneId;

/**
 * <a id="le-trash-remplace"></a>
 * **369.1 / 370.1.b — ce qu'une capacité du Board fait d'une carte qui IRAIT au Trash de son contrôleur**
 * (task-202), relu à chaque arrivée au Trash : rien n'est stocké.
 *
 * ```
 * 369.1.   A Replacement Effect can usually be identified by the presence of the terms "as," "would," or "instead."
 * 370.1.b. When a Replacement Effect applies, it replaces the qualifying event with one or more Game Actions
 *          or events, or the qualifying instruction with another instruction.
 * 427.1.   Banishing is the action of placing a card from any other zone into Banishment.
 * ```
 *
 * | Champ | Ce qu'il dit | Occupant |
 * |---|---|---|
 * | `$exceptFrom` | les zones d'ORIGINE que le remplacement n'atteint pas | `Endless Riches` — « *from anywhere other than your Main Deck* » : `[MainDeck]` |
 *
 * **La destination est toujours le Bannissement** (427) : c'est la seule que le corpus écrit (« *banish it
 * instead* »), et une autre garderait le refus de sa carte sous le nom de sa forme. **« *your trash* »** est le
 * Trash du PROPRIÉTAIRE de la carte (127.1, 359.3.d), donc la source doit être contrôlée par lui — c'est
 * `ZoneTransfer` `#vers-le-trash` qui le relit, au seul point où une carte arrive au Trash.
 */
final readonly class TrashReplacement
{
    /** @param list<ZoneId> $exceptFrom */
    public function __construct(
        public array $exceptFrom = [],
    ) {
    }

    /** 370.1 — l'arrivée depuis cette zone qualifie-t-elle ? */
    public function qualifies(ZoneId $from): bool
    {
        return !in_array($from, $this->exceptFrom, true);
    }
}
