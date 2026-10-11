<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\GrantedPermission;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **427 — Buff**, la Game Action qui pose un compteur sur une Unit.
 *
 * ```
 * 427.1.   Buffing is the action of placing a Buff counter on a Unit.
 * 427.1.a. A Buff is also an object.
 * 427.1.b. To Buff a unit, place a Buff Counter on it if it does not have one already
 * 427.1.b.1. If the unit already has a Buff Counter on it, it does not get another one.
 * 427.2.   Buffing is a Limited Action.
 * 427.2.a. Players may only Buff units when Game Effects direct them to do so.
 * 703.     Each Buff individually contributes +1 Might to a Unit.
 * ```
 *
 * <a id="rien-est-un-fait"></a>
 * ## « Ne rien faire » est une ISSUE de la règle, pas un cas de bord
 *
 * ```
 * 427.1.c. Units with Buff Counters can still be chosen for actions that Buff units, but will
 *          not be Buffed as part of the execution. Example: A unit reads "When you buff me, ready
 *          me." If that unit is chosen for a game effect that would buff it and it is already
 *          buffed, its ability will not trigger.
 * ```
 *
 * La règle prend soin de distinguer **choisir** de **Buffer** : une unité déjà buffée reste une
 * cible légale que la 355.9 offre, et l'exécution ne la Buffe pas. Ce qui rend la distinction
 * observable est ce que la 427.1.c décrit en toutes lettres — **le déclenchement ne part pas**.
 *
 * D'où la forme de cette classe : elle rend un booléen, et **l'événement suit ce booléen**. Un cri
 * inconditionnel ferait partir un « *when you buff me* » sur un compteur qui n'a pas été posé,
 * c'est-à-dire exactement l'exemple que la règle donne pour dire l'inverse. C'est le pendant strict
 * de la 423.4 du côté du Discard (« *further discard instructions are negated* ») : une instruction
 * qu'on ne peut pas suivre pour une autre raison qu'une cible illégale est NIÉE (359.3.e.6, RUP5), et
 * la nier **en silence** est ici la bonne réponse plutôt qu'un refus.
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
 * 427.2.a : « *Players may only Buff units when Game Effects direct them to do so* » — c'est donc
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
    public function __construct(
        /**
         * <a id="plusieurs"></a>
         * **427.1.b.2 — la permission d'être Buffé plusieurs fois** (`Lee Sin, Ascetic`, task-148),
         * relue à chaque pose (363) sur les passives du Board. `null` est une DÉCLARATION — « ce
         * plateau n'accorde rien » —, la stance de `Kill::$replacements` : la borne de la 702.3.
         */
        private ?PermissionGrants $grants = null,
    ) {
    }

    /**
     * **427.1.b** — poser le compteur, puis crier **si** on l'a posé (`#rien-est-un-fait`).
     *
     * L'événement part **après**, comme celui d'une défausse (423.1.b) et à l'inverse de celui
     * d'une mort (808.1.d.2) : rien dans la 427 ne demande d'annoncer avant, et l'unité ne bouge
     * pas — il n'y a donc aucune note à prendre au sens de la 808.1.d.3, d'où un
     * `GameEvent::UnitBuffed` qui ne regarde pas en arrière.
     *
     * @param int $seatIndex le siège qui **exécute** l'action (`#qui-buffe`)
     *
     * @return bool `true` si le compteur a été posé, `false` si l'unité en portait déjà un — ce que
     *              la 427.1.c fait observer par l'absence du déclenchement
     */
    public function place(Boardgame $game, int $seatIndex, CardInstance $unit): bool
    {
        $mayHaveSeveral = $this->grants?->grants($game, $unit, GrantedPermission::MultipleBuffs) === true;

        if (!$unit->placeBuff($mayHaveSeveral)) {
            return false;
        }

        // 427 — l'événement porte l'objet buffé pour la raison de tous les autres : un
        // déclenchement qui dit « quand tu ME buffes » a besoin de savoir laquelle (383.4.a).
        $game->emit(new EmittedEvent(GameEvent::UnitBuffed, $seatIndex, $unit->instanceId));

        return true;
    }

    /**
     * **702.2.b — DÉPENSER le compteur**, puis crier **si** on l'a retiré.
     *
     * ```
     * 702.2.   Buffs can be added or spent.
     * 702.2.b. Spending a Buff removes a single Buff counter from a Unit.
     * 702.2.b.1. A buff cannot be spent from a Unit that does not have a buff.
     * 702.2.b.2. A player can only spend buffs on units they control.
     * ```
     *
     * <a id="le-miroir-de-place"></a>
     * ## Le miroir de `place()`, à un refus près
     *
     * Tout ce que `#rien-est-un-fait` dit du Buff vaut ici mot pour mot dans l'autre sens : le
     * booléen **est** un fait de la partie, et `buff_spent` suit ce booléen. Une unité sans
     * compteur ne fait rien et ne crie rien — la 702.2.b.1 écrit « *cannot* », donc c'est une
     * instruction qu'on ne peut pas suivre (359.3.e.6) et non une faute.
     *
     * <a id="un-refus-et-pas-une-issue"></a>
     * ## La 702.2.b.2 est un REFUS, et c'est la seule asymétrie des deux gestes
     *
     * `place()` ne lève jamais (`#pas-de-refus`) parce que la 427.2.a laisse un Game Effect buffer
     * n'importe quelle unité — le siège qui exécute et le contrôleur de la cible n'ont aucune
     * raison de coïncider. La 702.2.b.2 dit l'inverse en toutes lettres : « *only spend buffs on
     * units **they control*** ». Les deux règles portent sur le même compteur et ne se lisent pas
     * pareil, donc les uniformiser ferait dépenser le compteur d'en face.
     *
     * **Le contrôle est vérifié AVANT le compteur**, et l'ordre décide : une unité adverse **sans**
     * compteur doit se faire refuser pour ce qu'elle est et non passer pour un no-op de la
     * 702.2.b.1. Un refus qui dépendrait de la présence du compteur serait un refus qu'un joueur ne
     * pourrait pas prédire.
     *
     * <a id="hors-effectexecutor"></a>
     * ## Elle n'est appelée par aucun handler d'effet, et c'est mesuré
     *
     * `spend_buff` **n'est pas** une `ExecutableEffect` : sa règle est la 702.2.b, qui ne fait pas
     * partie des « *Types of Actions* » de la 413 (414-445) — le contrat qu'`ExecutableEffectTest`
     * vérifie sur chaque handler. Et `EffectDictionary.json` lui donne `targeting.required: false`,
     * ce que la 704.1 fonde (« *Buffs are counters, and thus are **not targeted** by spells and
     * abilities* », que la 355.10.c.1 redit du côté du ciblage), donc un `EffectStep` de cet
     * `effectId` ne pourrait porter **aucune** unité et ce handler serait aveugle.
     *
     * Ce qui l'appellera est le **coût** de la 357.2 (12 cartes du corpus, `docs/tasks/task-29`),
     * où le payeur nomme l'unité — le ⚖️ n°1 de la task-26 a tranché d'écrire le geste maintenant
     * pour que ce coût-là se branche sur une Game Action qui existe. En attendant, ce cri part et
     * personne ne l'entend, exactement comme le handler `discard` entre la 7b et la task-23.
     *
     * @param int $seatIndex le siège qui **exécute** l'action, et qui doit contrôler l'unité
     *
     * @return bool `true` si le compteur a été retiré, `false` si l'unité n'en portait pas —
     *              l'issue que la 702.2.b.1 décrit, et qui n'annonce rien
     *
     * @throws TurnRuleViolationException 702.2.b.2 — ce siège ne contrôle pas cette unité
     */
    public function spend(Boardgame $game, int $seatIndex, CardInstance $unit): bool
    {
        if ($unit->controllerIndex() !== $seatIndex) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 702.2.b.2: seat %d does not control unit "%s", so it cannot spend its buff.',
                $seatIndex,
                $unit->instanceId,
            ), '702.2.b.2', RefusalCode::UnitNotControlled);
        }

        if (!$unit->spendBuff()) {
            return false;
        }

        // 702.2.b — l'événement porte l'objet dépossédé, pour la raison qui le fait porter à
        // `unit_buffed` : un déclenchement qui dit « quand tu dépenses un buff » a besoin de
        // savoir sur laquelle (383.4.a, `EmittedEvent` `#a-quoi`).
        $game->emit(new EmittedEvent(GameEvent::BuffSpent, $seatIndex, $unit->instanceId));

        return true;
    }
}
