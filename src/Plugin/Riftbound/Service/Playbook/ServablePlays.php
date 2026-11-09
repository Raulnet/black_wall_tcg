<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Play;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStatus;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayReference;

/**
 * **Ce que le magasin sert à un Playbook, et pourquoi le reste ne sert pas** (task E2/3.2, ⚖️ E2-6) — rendu par
 * {@see PlayStore::servableFor()}.
 *
 * <a id="trois-vides"></a>
 * ## Trois réponses vides qui ne se remplacent pas
 *
 * `plays === []` se lit de trois façons qui disent le contraire l'une de l'autre, la stance « `null` ≠ `[]` » des
 * contrats optionnels (`DeckChainsService`, `.agent/plugin.md`) : **le magasin ne porte aucun Play**
 * (`$emptyStore`), **le Playbook n'en référence aucun** (`$noneReferenced`, toute v1), ou **il en référence qui ne
 * servent pas** (`$notServable`, chacun avec son statut). Les deux drapeaux sont **indépendants** : un Playbook v1
 * devant un magasin vide les lève tous deux, et aucun n'implique l'autre.
 */
final readonly class ServablePlays
{
    /**
     * @param bool                                                       $emptyStore     aucun Play dans le magasin
     * @param bool                                                       $noneReferenced aucune référence
     * @param list<array{reference: PlayReference, status: ?PlayStatus}> $notServable    référencé mais absent à sa
     *                                                                                   version (`status` `null`),
     *                                                                                   ou présent sans servir
     * @param list<Play>                                                 $plays          ceux qui servent, dans
     *                                                                                   l'ordre des références
     */
    public function __construct(
        public bool $emptyStore,
        public bool $noneReferenced,
        public array $notServable,
        public array $plays,
    ) {
    }

    /** Aucun Play ne sert — pour l'une des trois raisons ci-dessus, qu'il faut lire pour savoir laquelle. */
    public function isEmpty(): bool
    {
        return $this->plays === [];
    }
}
