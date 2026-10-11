<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItem;

/**
 * **751 / 753 / 753.2 — ce qu'il reste à refaire sur un item dont les choix sont défaits**
 * (`NewChoicesInstruction` `#un-arret-par-rang`).
 *
 * `Game/` ne lit pas le corpus (§7.3) : les cibles qu'un item demande se recompilent de son
 * artefact, donc c'est le plugin qui répond. Une réponse unique est prise d'office (355.10.d.2), et
 * un item sans aucun choix légal reprend ses choix d'origine par cet appel même (753.2, niée).
 *
 * **Et la même lecture sert la 355.11.b** (task-175) : un groupe qui ne tient plus sa restriction
 * rechoisit, au même rang, un sous-ensemble de ses cibles d'origine — une question de cible sur un
 * item FINALISÉ, bornée à ces cibles ({@see self::settleSubset()}).
 */
interface NewChoicesReader
{
    /**
     * @param array<string, mixed> $former les clefs `target:*` et `mode:*` d'origine, reprises si l'instruction est
     *                                     niée (753.2)
     */
    public function settle(Boardgame $game, ChainItem $item, array $former): NewChoicesSettlement;

    /**
     * **355.11.b — le rang `$rank` de `$item`, défait, rechoisit parmi ses cibles d'origine** : les
     * réponses uniques sont prises d'office (« s'arrêter » quand plus rien ne tient), et la valeur
     * dit si une question reste.
     */
    public function settleSubset(Boardgame $game, ChainItem $item, int $rank): bool;
}
