<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **426 — Buff**, la Game Action qui pose un compteur sur une Unit.
 *
 * ```
 * 426.1.   Buffing is the action of placing a Buff counter on a Unit.
 * 426.1.a. A Buff is also an object.
 * 426.1.b. To Buff a unit, place a Buff Counter on it if it does not have one already
 * 426.1.b.1. If the unit already has a Buff Counter on it, it does not get another one.
 * 426.2.   Buffing is a Limited Action.
 * 426.2.a. Players may only Buff units when Game Effects direct them to do so.
 * 703.     Each Buff individually contributes +1 Might to a Unit.
 * ```
 *
 * <a id="rien-est-un-fait"></a>
 * ## « Ne rien faire » est une ISSUE de la règle, pas un cas de bord
 *
 * ```
 * 426.1.c. Units with Buff Counters can still be chosen for actions that Buff units, but will
 *          not be Buffed as part of the execution. Example: A unit reads "When you buff me, ready
 *          me." If that unit is chosen for a game effect that would buff it and it is already
 *          buffed, its ability will not trigger.
 * ```
 *
 * La règle prend soin de distinguer **choisir** de **Buffer** : une unité déjà buffée reste une
 * cible légale que la 355.9 offre, et l'exécution ne la Buffe pas. Ce qui rend la distinction
 * observable est ce que la 426.1.c décrit en toutes lettres — **le déclenchement ne part pas**.
 *
 * D'où la forme de cette classe : elle rend un booléen, et **l'événement suit ce booléen**. Un cri
 * inconditionnel ferait partir un « *when you buff me* » sur un compteur qui n'a pas été posé,
 * c'est-à-dire exactement l'exemple que la règle donne pour dire l'inverse. C'est le pendant strict
 * de la 422.4 du côté du Discard (« *further discard instructions are ignored* ») : une instruction
 * qu'on ne peut pas suivre est ignorée (359.3.e.6), et l'ignorer **en silence** est ici la bonne
 * réponse plutôt qu'un refus.
 *
 * <a id="pas-de-refus"></a>
 * ## Elle ne lève JAMAIS, à la différence de `Discard`
 *
 * `Discard::fromHand()` refuse une carte qui n'est pas dans la main du siège — quelqu'un a désigné
 * ce qu'il ne tient pas. Ici il n'y a rien d'équivalent : la cible vient de la `TargetRequirement`
 * que le compilateur a posée (`cardTypeIds: [unit]`, 355.9.a.1) et que `POST /action` a revérifiée,
 * donc « ce n'est pas une Unit » est refusé **avant**, à l'étape 2 du Process of Play, et
 * `EffectExecutor` a déjà écarté une cible qui a quitté le Board (359.3.e.2). Ajouter une seconde
 * garde ici serait une seconde façon de répondre à la même question.
 *
 * <a id="qui-buffe"></a>
 * ## Le siège est celui qui EXÉCUTE, jamais le contrôleur de l'unité
 *
 * 426.2.a : « *Players may only Buff units when Game Effects direct them to do so* » — c'est donc
 * le contrôleur de l'item qui résout, ce que `EffectExecutor::execute()` reçoit et transmet. Un
 * déclenchement qui dit « *when **you** buff a friendly unit* » compare ce siège-là (383,
 * `EmittedEvent` `#a-quoi`), et prendre le contrôleur de la cible ferait partir la capacité du
 * mauvais côté quand un effet buffe une unité adverse.
 *
 * @see \App\Plugin\Riftbound\Game\CardInstance::placeBuff()   le compteur, et ce que son retour dit
 * @see \App\Plugin\Riftbound\Game\Layers\LayersResolver       ce qui en lit le +1 (`#buff`)
 */
final readonly class Buff
{
    /**
     * **426.1.b** — poser le compteur, puis crier **si** on l'a posé (`#rien-est-un-fait`).
     *
     * L'événement part **après**, comme celui d'une défausse (422.1.b) et à l'inverse de celui
     * d'une mort (808.1.d.2) : rien dans la 426 ne demande d'annoncer avant, et l'unité ne bouge
     * pas — il n'y a donc aucune note à prendre au sens de la 808.1.d.3, d'où un
     * `GameEvent::UnitBuffed` qui ne regarde pas en arrière.
     *
     * @param int $seatIndex le siège qui **exécute** l'action (`#qui-buffe`)
     *
     * @return bool `true` si le compteur a été posé, `false` si l'unité en portait déjà un — ce que
     *              la 426.1.c fait observer par l'absence du déclenchement
     */
    public function place(Boardgame $game, int $seatIndex, CardInstance $unit): bool
    {
        if (!$unit->placeBuff()) {
            return false;
        }

        // 426 — l'événement porte l'objet buffé pour la raison de tous les autres : un
        // déclenchement qui dit « quand tu ME buffes » a besoin de savoir laquelle (383.4.a).
        $game->emit(new EmittedEvent(GameEvent::UnitBuffed, $seatIndex, $unit->instanceId));

        return true;
    }
}
