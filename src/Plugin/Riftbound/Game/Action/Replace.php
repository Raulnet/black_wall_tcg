<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **439 — Replace, et son extension le Swap Back** (task-179, schéma 1.76, ADR 0110).
 *
 * ```
 * 439.1.   Replacing is the act of Creating a token in the place of another card or token without
 *          playing it while inheriting all effects or statuses of the game object it replaced.
 * 439.1.a. The replacing token is treated as the same Game Object as the card or token it replaced
 *          for the purposes of Game Effects that target or reference that game object.
 * 439.4.   Replacing is not a subset of Banishing.
 * 439.5.   The card or token that is Replaced is placed in Banishment.
 * 439.5.a. While it resides in Banishment, it is considered to have been Replaced and not Banished.
 * 439.6.   If a token is Replaced it will stop existing once it begins its occupancy in Banishment.
 * 439.7.b. To Swap Back, the token stops existing and the original card is returned to the space
 *          that the token just occupied, inheriting all current effects and statuses.
 * 439.7.c. If there is nothing in Banishment to swap back to then this object can never swap back.
 * ```
 *
 * <a id="le-meme-objet"></a>
 * ## Le jeton GARDE l'identifiant d'instance du remplacé
 *
 * C'est toute la lecture de la 439.1.a : ce qui visait le lieu le vise encore — une cible figée,
 * un effet actif, le « *here* » d'une capacité déjà sur la Chain (l'exemple de la règle, `Navori
 * Fighting Pit`). Le moteur adresse un objet par son instance ; garder l'instance EST « le même
 * Game Object », et l'héritage des effets (439.1, 439.7.b) devient vrai sans une ligne. Ce qui
 * change est la CARTE — donc les capacités qu'on lit sur elle — et le Battlefield garde tout le
 * reste ({@see \App\Plugin\Riftbound\Game\Battlefield} `#le-meme-objet`).
 *
 * La carte remplacée part au Bannissement de son propriétaire (127.1) sous une instance NEUVE,
 * marquée `replacedBy` (`CardInstance` `#remplace-par`) : deux objets ne portent jamais la même
 * instance, et c'est cette marque — pas un banissement (439.4) — qui dit où elle reviendra.
 *
 * **Seul un BATTLEFIELD se remplace ici**, et c'est mesuré : les quatre impressions du corpus qui
 * écrivent la 439 (`Green Father` ×3, `Brush`) remplacent un lieu. Un objet du Board demanderait
 * de dire ce qui hérite d'une Location, ce qu'aucune carte ne pose ; l'instruction est ignorée
 * (359.3.e.6) sur tout ce qui n'est pas un lieu.
 */
final readonly class Replace
{
    /**
     * **439.3 — « *Replace [X] with [Y]* »** : le lieu dont la carte porte `$instanceId` est remplacé
     * par un jeton de `$tokenCardId`, créé par `$seatIndex` (440.4).
     *
     * @return bool `false` quand `$instanceId` ne désigne aucun Battlefield (359.3.e.6)
     */
    public function replace(Boardgame $game, int $seatIndex, string $instanceId, string $tokenCardId): bool
    {
        $index = $this->battlefieldIndexOf($game, $instanceId);

        if ($index === null) {
            return false;
        }

        $battlefield = $game->battlefieldAt($index);
        $replaced = $battlefield->card;

        // 439.6 — un JETON remplacé cesse d'exister en arrivant au Bannissement : il n'y a rien à y
        // poser, et donc rien vers quoi revenir (439.7.c).
        if (!$replaced->isToken) {
            $banished = new CardInstance(
                CreateToken::instanceIdFor($game->nextTokenOrdinal(), $replaced->cardId),
                $replaced->cardId,
                $replaced->ownerIndex(),
                $replaced->controllerIndex(),
                ZoneId::Banishment,
            );
            $banished->markReplacedBy($replaced->instanceId);
            $game->player($replaced->ownerIndex())->banishment->add($banished);
        }

        $token = new CardInstance($replaced->instanceId, $tokenCardId, $seatIndex, $seatIndex, ZoneId::BattlefieldZone, isToken: true);
        $this->swapCard($game, $index, $token);

        return true;
    }

    /**
     * **439.7.b — le Swap Back** : le jeton dont l'instance est `$instanceId` cesse d'exister, et la
     * carte qu'il avait remplacée revient à sa place, sous la MÊME instance — elle hérite donc de ce
     * que le jeton portait.
     *
     * @return bool `false` quand rien n'est à échanger — ce n'est pas un jeton de Battlefield, ou le
     *              Bannissement ne porte aucune carte qu'il a remplacée (439.7.c)
     */
    public function swapBack(Boardgame $game, string $instanceId): bool
    {
        $index = $this->battlefieldIndexOf($game, $instanceId);

        if ($index === null || !$game->battlefieldAt($index)->card->isToken) {
            return false;
        }

        foreach ($game->players() as $player) {
            foreach ($player->banishment->cards() as $card) {
                if ($card->replacedBy() !== $instanceId) {
                    continue;
                }

                $player->banishment->remove($card->instanceId);
                $original = new CardInstance(
                    $instanceId,
                    $card->cardId,
                    $card->ownerIndex(),
                    $card->controllerIndex(),
                    ZoneId::BattlefieldZone,
                );
                $this->swapCard($game, $index, $original);

                return true;
            }
        }

        return false;
    }

    private function swapCard(Boardgame $game, int $index, CardInstance $card): void
    {
        $battlefields = $game->battlefields();
        $battlefields[$index] = $battlefields[$index]->withCard($card);
        $game->setBattlefields($battlefields);
    }

    private function battlefieldIndexOf(Boardgame $game, string $instanceId): ?int
    {
        foreach ($game->battlefields() as $index => $battlefield) {
            if ($battlefield->card->instanceId === $instanceId) {
                return (int) $index;
            }
        }

        return null;
    }
}
