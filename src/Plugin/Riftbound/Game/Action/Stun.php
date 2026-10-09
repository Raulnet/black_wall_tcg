<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **424 — Stun**, la Game Action qui pose le statut Stunned sur une Unit du Board.
 *
 * ```
 * 424.1.     Stunning is the act of selecting one or more Units on the Board and rendering them
 *            Stunned.
 * 424.1.a.   Stunned is a binary state. A Unit is Stunned or it isn't.
 * 424.1.a.1. A Stunned Unit can not be Stunned again. Example: Eclipse Herald has the ability
 *            "When you stun an enemy unit, ready me and give me +1 [M] this turn." Its controller
 *            plays a spell that reads "Stun a unit." They may choose a unit that's already
 *            stunned, but if they do, Eclipse Herald will not trigger.
 * 424.2.     Stunning is a Limited Action.
 * 424.2.a.   Players may only Stun Units when directed to by Game Effects.
 * ```
 *
 * <a id="lexemple-tranche-tout"></a>
 * ## L'exemple de la 424.1.a.1 tranche les DEUX moitiés du geste, ce qu'aucune autre n'a fait
 *
 * `Buff::place()` a dû ARGUMENTER son booléen depuis un exemple, `Empower::perform()` en composant
 * deux sous-règles (442.1.c + 442.2.a). Ici la règle écrit les deux réponses dans une seule phrase,
 * et elles vont dans des sens opposés :
 *
 * | La question | Ce que l'exemple répond |
 * |---|---|
 * | peut-on **désigner** une unité déjà Stunned ? | **oui** — « *they may choose a unit that's already stunned* » |
 * | l'événement part-il ? | **non** — « *Eclipse Herald will not trigger* » |
 *
 * C'est le quatrième geste de ce moteur dont le fait ne se produit pas à chaque fois qu'on le
 * demande, après `Buff::place()` (427.1.b.1), `Buff::spend()` (702.2.b.1) et `Empower::perform()`
 * (442.1.c) — et le premier dont le règlement **nomme la carte** que la distinction change.
 *
 * <a id="pas-de-refus-non-plus"></a>
 * ## Elle ne lève JAMAIS, et la 424.2.a est le seul contrôle
 *
 * « *Players may only Stun Units when directed to by Game Effects* » : c'est l'appelant qui est le
 * Game Effect, donc il n'y a rien à vérifier ici. Rien dans la 424 ne borne le Stun aux unités
 * qu'on contrôle — les filtres `enemy` et `friendly` du corpus vivent dans la `TargetRequirement`
 * de l'instruction, pas dans ce geste —, et l'inventer refuserait `Sanguine Bolt` (ven-102-166,
 * « *stun a friendly unit* ») que le règlement autorise.
 *
 * **Le contrôle de zone est fait par l'appelant** (`EffectExecutor` `#ignorees`), comme pour toutes
 * les autres Game Actions : la 424.1 stunne des Units « *on the Board* », et une cible qui l'a
 * quittée est une instruction que la 359.3.e.5 laisse tomber.
 *
 * <a id="qui-stunne"></a>
 * ## Le siège est celui qui EXÉCUTE, jamais le contrôleur de l'unité
 *
 * 424.2.a nomme le joueur que le Game Effect dirige, c'est-à-dire le contrôleur de l'item qui
 * résout — ce que `EffectExecutor::execute()` reçoit et transmet. C'est la stance d'`Empower`
 * `#qui-empower` et de `Buff` `#qui-buffe`, et **ici elle décide de quelque chose de réel** : la
 * 412.4 fait du « *When **you** stun* » d'`Eclipse Herald` une lecture de ce siège-là, et six
 * cartes du corpus écrivent cette phrase.
 *
 * @see \App\Plugin\Riftbound\Game\CardInstance::stun()             l'état, et ce que son retour dit
 * @see \App\Plugin\Riftbound\Game\Trigger\GameEvent::UnitStunned   le cri, et sa condition
 */
final readonly class Stun
{
    /**
     * **424.1** — poser le statut, puis crier **si** on l'a posé (`#lexemple-tranche-tout`).
     *
     * L'événement part **après**, comme celui d'un Empower (442.2.a) et d'un Buff (427), et à
     * l'inverse de celui d'une mort (808.1.d.2) : rien dans la 424 ne demande d'annoncer avant, et
     * l'unité ne bouge pas — il n'y a donc aucune note à prendre au sens de la 808.1.d.3, d'où un
     * `GameEvent::UnitStunned` qui ne regarde pas en arrière.
     *
     * @param int $seatIndex le siège qui **exécute** l'action (`#qui-stunne`)
     *
     * @return bool `true` si le statut a été posé, `false` si l'unité le portait déjà — l'issue que
     *              la 424.1.a.1 décrit, et qui n'annonce rien
     */
    public function perform(Boardgame $game, int $seatIndex, CardInstance $unit): bool
    {
        if (!$unit->stun()) {
            return false;
        }

        // 424.1.a.1 — l'événement porte l'unité qui vient de le devenir, pour la raison de tous les
        // autres : `Eclipse Herald` dit « *When you stun an **enemy** unit* », donc le déclenchement
        // a besoin de savoir laquelle pour lire son filtre (383.4.a, `EmittedEvent` `#a-quoi`).
        // 383.4.a (task-181, schéma 1.79) — et le LIEU où il lui est arrivé : « *you may move me to
        // THAT battlefield* » (`Vex, Mocking`) le relit à la résolution, quand l'unité a pu mourir
        // ou bouger (`EventFact` `#la-ou-le-fait-est-arrive`).
        $where = $game->locationOf($unit->instanceId);
        $game->emit(new EmittedEvent(
            GameEvent::UnitStunned,
            $seatIndex,
            $unit->instanceId,
            facts: $where === null ? EventFacts::none() : EventFacts::none()->with(EventFact::At, $where),
        ));

        return true;
    }
}
