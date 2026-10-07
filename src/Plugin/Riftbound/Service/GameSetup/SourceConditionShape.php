<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Effect\Condition\SourceDamagedThisTurn;
use App\Plugin\Riftbound\Game\Effect\Condition\SourceIsAtABattlefield;
use App\Plugin\Riftbound\Game\Effect\Condition\SourceIsInShowdown;
use App\Plugin\Riftbound\Game\Effect\Condition\SourceWasPlayedFromHand;
use App\Plugin\Riftbound\Game\Effect\Condition\SubjectHasState;
use App\Plugin\Riftbound\Game\Play\TargetState;

/**
 * **« *While I'm at a battlefield…* »** — une condition NOMMÉE qui interroge la SOURCE, lue une
 * fois pour ses trois appelants.
 *
 * <a id="deux-sujets"></a>
 * ## Ce qui la sépare d'{@see ExistenceConditionShape}, et c'est le SUJET
 *
 * ```
 * 359.3.f.1. Some information used by abilities is referenced from the source of those abilities…
 *            This can usually be recognized by the presence of words like "here," "my," or "its."
 * ```
 *
 * Une existence interroge le **Board** — « que contient-il, et combien ? » — quand celle-ci
 * interroge **un objet**, celui qui porte la capacité : « *suis-je* à un Battlefield ? », « *suis-je*
 * dans un Showdown ? ». Deux sujets, donc deux lecteurs, et c'est ce qui explique que la portée
 * (`of.reference.role`) soit vérifiée ici et nulle part dans l'autre.
 *
 * <a id="trois-appelants"></a>
 * ## Le dictionnaire vivait dans {@see CostModifierShape}, et il a maintenant trois lecteurs
 *
 * `is_at_battlefield` et ses deux voisines étaient lues pour un modificateur de coût seul (task-59).
 * La task-84 les rend lisibles pour un `conditional` d'effet (`Rally the Ranks`) et pour une passive
 * (`static:condition:named:is_at_battlefield`, 3 cartes) — la même forme, les mêmes prédicats, trois
 * noms de refus. Les recopier aurait fait trois dictionnaires à tenir d'accord ; c'est
 * `#jamais-deux-listes` posé sur une table de noms.
 *
 * <a id="letat-est-le-quatrieme"></a>
 * ## La QUATRIÈME famille est un ÉTAT du plateau (task-118)
 *
 * « *If I'm [Empowered]* » (`Rage Amplifier`, ven-018-166) pose exactement la question de ce
 * dictionnaire — « *suis-je* … ? » — sur un champ que la partie stocke plutôt que sur une
 * Location. Le dictionnaire des états est {@see TargetState} lui-même, **consulté et jamais
 * recopié** : ce qu'une cible sait exiger est ce qu'une condition sait demander, et une seconde
 * liste aurait divergé au premier état de plus ({@see ConditionalAmountShape} `#trois-noms` tient
 * la même ligne pour un montant).
 *
 * **Aucun des six états ne lit une Might**, et c'est ce qui autorise une PASSIVE à porter celui-ci
 * sans relancer le point fixe de la 476 : `TargetState::admits()` ne lit que des champs stockés —
 * l'orientation (414.1 / 415.1.a), le Stun (423.1.a), le compteur (704), le statut Empowered
 * (441.2) et la désignation que le Cleanup repose (323.2).
 *
 * <a id="le-nom-dabord"></a>
 * ## Le NOM d'abord, la portée ensuite
 *
 * Une condition que ce dictionnaire ne connaît pas se compte **sous son nom** — c'est lui qui dit
 * ce qu'il faudrait écrire — et jamais sous le sujet qu'elle décrit par ailleurs.
 * `has_played_card_this_turn` est les deux à la fois (un compteur de tour ET une portée
 * « contrôleur »), et c'est son nom qui est la ligne utile du backlog.
 */
final class SourceConditionShape
{
    /** 417.1 (task-194) — `SourceDamagedThisTurn`, la source a reçu des dégâts ce tour. */
    private const DAMAGED_THIS_TURN = 'has_been_dealt_damage_this_turn';

    /**
     * Ce lecteur connaît-il ce nom ? — sinon, l'appelant garde son refus habituel.
     *
     * @param array<string, mixed>|null $condition
     */
    public static function reads(?array $condition): bool
    {
        if (!is_array($condition) || ($condition['kind'] ?? null) !== 'named') {
            return false;
        }

        $named = $condition['conditionId'] ?? null;

        if (!is_string($named)) {
            return false;
        }

        // task-118 — {@see TargetState} EST le dictionnaire des états binaires du plateau, consulté
        // et jamais recopié (`#letat-est-le-quatrieme`).
        return in_array($named, ['is_at_battlefield', 'is_in_showdown', 'is_in_combat', 'was_played_from_hand', self::DAMAGED_THIS_TURN], true)
            || TargetState::tryFrom($named) !== null;
    }

    /**
     * Le prédicat, ou un {@see UnreadableExistence} qui nomme la forme.
     *
     * ⚠️ **Elle réemploie l'exception de l'existence**, alors qu'elle ne lit pas une existence :
     * ce que les deux lecteurs partagent n'est pas la grammaire mais le **contrat de refus** — un
     * détail nu que chaque appelant préfixe de sa propre famille
     * ({@see UnreadableExistence} `#pourquoi-pas-effectnotcompilable`). Une seconde exception au
     * même contrat aurait fait deux `catch` par appelant pour une seule façon de refuser.
     *
     * @param array<string, mixed> $condition
     *
     * @throws UnreadableExistence
     */
    public static function read(array $condition): BoardPredicate
    {
        $named = $condition['conditionId'] ?? null;

        $state = is_string($named) ? TargetState::tryFrom($named) : null;

        $predicate = match (true) {
            $named === 'is_at_battlefield' => new SourceIsAtABattlefield(),
            $named === 'is_in_showdown' => new SourceIsInShowdown(),
            $named === 'is_in_combat' => new SourceIsInShowdown(combatOnly: true),
            // 419.1.a / 811.3 (task-180) — la zone d'où le sort qui résout est parti (`Back Off`).
            $named === 'was_played_from_hand' => new SourceWasPlayedFromHand(),
            // 417.1 (task-194) — « *if I haven't been dealt damage this turn* », au registre du tour.
            $named === self::DAMAGED_THIS_TURN => new SourceDamagedThisTurn(),
            // task-118 — voir `#letat-est-le-quatrieme`.
            $state !== null => new SubjectHasState($state),
            default => throw new UnreadableExistence('named:' . (is_string($named) ? $named : 'none')),
        };

        // 359.3.f.1 — les trois prédicats interrogent la SOURCE ; une portée qui désigne
        // autre chose poserait la question sur un objet que ce lecteur ne sait pas nommer.
        if (($condition['of']['reference']['role'] ?? null) !== 'self') {
            throw new UnreadableExistence('subject');
        }

        return $predicate;
    }
}
