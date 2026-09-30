<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItem;

/**
 * **751 / 753.2 — ce qu'il reste à refaire sur un item dont les cibles sont défaites**
 * (`NewChoicesInstruction` `#un-arret-par-rang`).
 *
 * `Game/` ne lit pas le corpus (§7.3) : les cibles qu'un item demande se recompilent de son
 * artefact, donc c'est le plugin qui répond. Un rang sans autre candidate légale est GARDÉ sans
 * question (753.2) par cet appel même.
 *
 * **Et la même lecture sert la 355.11.b** (task-175) : un groupe qui ne tient plus sa restriction
 * rechoisit, au même rang, un sous-ensemble de ses cibles d'origine — une question de cible sur un
 * item FINALISÉ, bornée à ces cibles ({@see self::settleSubset()}).
 */
interface NewChoicesReader
{
    /**
     * @param array<string, mixed> $former les clefs `target:*` d'origine (753)
     *
     * @return bool `true` quand une question reste à poser au contrôleur de `$item`
     */
    public function settle(Boardgame $game, ChainItem $item, array $former): bool;

    /**
     * **355.11.b — le rang `$rank` de `$item`, défait, rechoisit parmi ses cibles d'origine** : les
     * réponses uniques sont prises d'office (« s'arrêter » quand plus rien ne tient), et la valeur
     * dit si une question reste.
     */
    public function settleSubset(Boardgame $game, ChainItem $item, int $rank): bool;
}
