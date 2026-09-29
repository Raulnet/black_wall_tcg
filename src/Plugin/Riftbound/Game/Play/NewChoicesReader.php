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
 */
interface NewChoicesReader
{
    /**
     * @param array<string, mixed> $former les clefs `target:*` d'origine (753)
     *
     * @return bool `true` quand une question reste à poser au contrôleur de `$item`
     */
    public function settle(Boardgame $game, ChainItem $item, array $former): bool;
}
