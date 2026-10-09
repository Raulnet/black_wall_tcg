<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Layers\RestrictedPermission;

/**
 * **426 — Counter** : nier l'exécution d'un sort posé sur la Chain (task-72).
 *
 * ```
 * 426.1.     Countering is the act of negating the execution, activation, or otherwise playing of
 *            a card or ability by a player.
 * 426.1.a.   A card or ability that is Countered does nothing and is cleared from the chain.
 * 426.1.a.1. Cards that are cleared from the chain in this way are placed in the trash.
 * 426.1.b.   A card that is Countered is not considered to have been played for abilities that
 *            trigger on cards being played.
 * 426.1.c.   Countering does not refund any costs paid to play a card, activate an ability, or
 *            trigger an ability.
 * 426.2.     Countering is a Limited Action.
 * ```
 *
 * <a id="trois-choses-quil-ne-fait-pas"></a>
 * ## Ce que la règle lui demande de NE PAS faire, et qui est gratuit ici
 *
 * | Ce que la règle dit | Pourquoi rien n'est écrit pour ça |
 * |---|---|
 * | 426.1.b — le sort n'a pas été « joué » | un sort ne crie `card_played` qu'à sa **résolution** (420.4.a), et un item contré ne résout pas : rien n'a été crié (`PlayCard` `#419-4-a`) |
 * | 426.1.c — les coûts ne sont pas rendus | rien ne les rend jamais : la seule reprise est `unplay:` (445.2.a), qui défait un item **Pending** |
 * | ses cibles et ses choix sont oubliés | ils vivent dans `ChainItem::$choices` (355.15), et l'item quitte la Chain avec eux |
 *
 * <a id="un-item-pending-ne-se-contre-pas"></a>
 * **Un item PENDING n'est pas contrable**, et ce n'est pas une prudence : la 337.1 le décrit comme
 * « *being finished being played by its controller* », donc il n'a pas fini d'être joué. C'est
 * aussi ce qui écarte la source elle-même par un second chemin que la 355.9.c (`RiftboundTargetView`
 * `#sur-la-chain`).
 *
 * **Une cible disparue est IGNORÉE et jamais une erreur** (359.3.e.6) : entre l'étape 2 qui l'a
 * figée (355.15) et la résolution, l'item visé peut avoir résolu. Le geste rend `false` et
 * l'exécution continue, la stance de toutes les cibles de ce moteur depuis la task-16.
 *
 * <a id="un-droit-retire"></a>
 * ## 054.1 — « *This can't be countered* », et le refus sort par le MÊME `false`
 *
 * `Decree of Rage` (ven-015-166) retire à son propre item le droit de la 426.1, sous la forme d'un
 * `ActiveEffect` ({@see \App\Plugin\Riftbound\Game\Layers\RestrictedPermission} `#une-seule-valeur`,
 * schéma 1.43). L'item **reste** sur la Chain et le contre « *does nothing* » (359.3.e.6) : c'est
 * exactement la sortie d'une cible disparue, et elle est écrite au même endroit parce que c'est le
 * même contrat — un geste qui n'a pas eu lieu.
 *
 * ⚠️ **AUCUNE CARTE DU CORPUS NE POSE CET EFFET À UN INSTANT OÙ IL SERVE**, et c'est nommé plutôt
 * que promis : la grammaire écrit le « *can't be countered* » de `Decree of Rage` comme un **pas de
 * sa résolution**, donc l'effet ne se pose qu'une fois le sort résolu — à ce moment l'item a quitté
 * la Chain (359.3.d) et plus personne ne peut le contrer. Ce qui rendrait la protection réelle est
 * une lecture **statique** du texte à la finalisation, qu'aucun site n'a. Le lecteur est écrit ici
 * parce que le droit existe et qu'un plateau peut le porter ; le producteur qui le rendrait
 * observable en partie ne l'est pas.
 *
 * <a id="une-passive-qui-protege"></a>
 * ## « *Your spells and abilities can't be countered* » — le même droit, porté par une PASSIVE (task-207)
 *
 * `Mel, Newly Awakened` le retire, sous `[Empowered]`, à tous les items que son contrôleur contrôle
 * ({@see \App\Plugin\Riftbound\Game\Layers\PassivePermission} `#ne-pas-etre-contre`). La question se pose ICI,
 * à la résolution du contre, et nulle part à l'offre : la 426.1 ne fait pas d'un sort protégé une cible
 * illégale (355.9.b ne nomme que les restrictions de CIBLAGE), donc le contre se joue, se paie et se résout —
 * et son instruction est ignorée (359.3.e.6), l'item protégé restant sur la Chain. Aucun fait n'est crié : une
 * instruction ignorée n'a pas d'événement (`#trois-choses-quil-ne-fait-pas`), et le journal des décisions garde
 * le contre JOUÉ, la Chain d'après dit qu'il n'a rien fait. La condition est relue au même instant : un Mel
 * qui a quitté le Board, ou perdu l'Empowered (443), ne protège plus rien.
 */
final readonly class Counter
{
    public function __construct(
        private LeaveChain $leaveChain,
        // 054.1 — l'unique lecteur d'`ActiveEffect::$permission` (`PermissionRestrictions`
        // `#le-lecteur-unique-des-effets`), partagé avec le Move et le ciblage.
        private PermissionRestrictions $restrictions,
    ) {
    }

    /**
     * Rend `false` quand plus rien de contrable ne porte cet identifiant (359.3.e.6).
     *
     * <a id="une-capacite"></a>
     * **426.1.a — « *A card or ability that is Countered does nothing and is cleared from the
     * chain* »** (task-165, `Not So Fast`) : `$includesAbilities` ouvre les CAPACITÉS, que la clause
     * désigne par leur SOURCE (`TargetRequirement` `#un-sort-ou-une-capacite`). Aucune carte ne va au
     * Trash (426.1.a.1 ne parle que des cartes) — `LeaveChain` ne trouve rien sur la Chain à déplacer.
     * **Deux capacités d'une même source sur la Chain** se désignent par le même identifiant : la
     * plus haute est contrée, un écart nommé (zéro occupant mesuré).
     */
    public function perform(Boardgame $game, string $instanceId, bool $includesAbilities = false): bool
    {
        foreach (array_reverse($game->chain()->items()) as $item) {
            if ($item->instanceId !== $instanceId
                || $item->status() !== ChainItemStatus::Finalized
                || ($item->kind === ChainItemKind::Ability && !$includesAbilities)
            ) {
                continue;
            }

            // 054.1 / 426.1 — voir `#un-droit-retire` : l'item reste, et le contre ne fait rien.
            if ($this->restrictions->forbiddenByEffect($game, $instanceId, RestrictedPermission::BeCountered)) {
                return false;
            }

            // 054.1 / 426.1 / 359.3.e.6 (task-207) — `#une-passive-qui-protege` : la même sortie, lue sur une
            // passive du Board qui protège les items de son contrôleur.
            if ($this->restrictions->forbidsCountering($game, $item) !== null) {
                return false;
            }

            // 426.1.a — « *cleared from the chain* », puis la 426.1.a.1 dit où va la carte : le
            // site unique de la sortie de Chain, celui-là même que la résolution emprunte.
            $game->removeChainItem($item);
            $this->leaveChain->perform($game, $item);

            return true;
        }

        return false;
    }
}
