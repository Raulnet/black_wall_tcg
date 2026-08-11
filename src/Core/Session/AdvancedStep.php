<?php

declare(strict_types=1);

namespace App\Core\Session;

use App\Core\Session\Entity\GameSnapshot;

/**
 * **Un** pas de partie que le moteur a fait tout seul — ce que `GameSessionPlayInterface::
 * advance()` rend, et ce que l'écran anime avant d'en redemander un.
 *
 * <a id="un-pas"></a>
 * **Un seul, et c'est tout le protocole.** La méthode bouclait autrefois jusqu'à ce que la partie
 * attende quelqu'un, si bien qu'une réponse portait plusieurs décisions déjà prises et que
 * l'interface ne pouvait montrer que leur résultat cumulé. Un pas par appel inverse la charge :
 * le navigateur redemande, et **c'est lui qui rythme** sans jamais décider — il ne choisit pas ce
 * qui se passe, seulement quand le montrer. C'est la répartition de `docs/getdesign.md` §12.12
 * poussée jusqu'au bout, et la raison pour laquelle il n'y a pas d'`events[]` : la suite des
 * snapshots **est** le flux, donc le replay n'aura pas une seconde structure à rejouer.
 *
 * **Tout y est opaque au Core sauf le snapshot.** `actionId`, `kind`, `rule` et `decidedBy` sont
 * le vocabulaire fermé du plugin, même contrat que `RecordedDecision` — `315.3.b` est un numéro
 * Riftbound, un autre jeu numérotera autrement.
 *
 * **`decidedBy` sépare les deux natures de pas**, et c'est la seule distinction qu'un appelant ait
 * besoin de faire : `null` veut dire que personne n'a décidé — les règles imposaient la tâche, il
 * n'y avait pas d'alternative, et rien n'est consigné au journal des décisions. Une valeur nomme
 * la stratégie qui a répondu pour un siège CPU, et cette ligne-là est bien au journal.
 */
final readonly class AdvancedStep
{
    /**
     * @param GameSnapshot        $snapshot  l'état que ce pas a produit — un pas en écrit toujours
     *                                       un, ne serait-ce que parce qu'il déplace la phase
     * @param string              $actionId  ce qui a été fait (`channel:runes`, `pass`, `declared:0,2`)
     * @param string              $kind      de quelle nature (`turn_task`, `mulligan`, `discretionary`)
     * @param string              $rule      le numéro de règle qui le fonde
     * @param int                 $seatIndex le siège concerné
     * @param ?string             $decidedBy la stratégie qui a répondu, ou `null` si personne n'a
     *                                       eu à décider
     * @param array<string,mixed> $detail    ce que le pas a fait, dans la forme du plugin
     * @param bool                $endsTurn  ce pas a rendu la main au siège suivant — le signal qui
     *                                       dit à l'écran d'arrêter sa boucle
     */
    public function __construct(
        public GameSnapshot $snapshot,
        public string $actionId,
        public string $kind,
        public string $rule,
        public int $seatIndex,
        public ?string $decidedBy = null,
        public array $detail = [],
        public bool $endsTurn = false,
    ) {
    }
}
