<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **355.9.a — QUEL joueur une cible de joueur peut être.**
 *
 * ```
 * 355.9.a.  A target is a valid choice if it meets all of the following requirements … It is a
 *           permanent or rune on the board, a spell or ability on the chain, A PLAYER or zone, or
 *           specified explicitly or implicitly as being in some other zone.
 * 740.2.a.  An opponent is any player that is not you or your teammate.
 * ```
 *
 * <a id="deux-valeurs"></a>
 * ## Deux valeurs, parce que le corpus écrit deux phrases et qu'elles ne disent pas la même chose
 *
 * « *Choose a player* » (`Bewitching Spirit`, `Blade Twirler`) laisse le contrôleur se désigner
 * lui-même ; « *Choose an opponent* » (dix autres impressions) le lui interdit. Rien d'autre ne les
 * distingue : un joueur n'a ni classification ni Location, donc le filtre d'une cible est vide dans
 * les deux cas — c'est pourquoi le CardAst porte la distinction en propre depuis le schéma 2.160
 * ({@see TargetRequirement} `#le-huitieme`) au lieu de la laisser deviner.
 *
 * <a id="une-reponse-unique"></a>
 * ## En Duel, `Opponent` a une réponse unique — et ce n'est PAS une propriété de cet enum
 *
 * La 355.10.d.2 fait de « *un seul choix légal* » une question qu'on ne pose pas, et c'est le
 * moteur qui la lit sur le PLATEAU (`GameMode::playerCount()` vaut 2 en Duel). Écrire ici « cette
 * valeur ne demande rien » serait vrai du seul mode monté aujourd'hui, et faux d'un 2v2 où un
 * joueur a deux adversaires — la même faute que borner le Standard Move dans la famille plutôt que
 * dans la règle.
 */
enum TargetPlayerRole: string
{
    /** 740.2.a — tout joueur sauf le contrôleur de la capacité. */
    case Opponent = 'opponent';

    /** 355.9.a — n'importe quel joueur, le contrôleur compris. */
    case Any = 'any';

    /**
     * Ce siège est-il un choix légal pour ce contrôleur ?
     *
     * Le seul prédicat de cet enum, et il est **relatif à la source** (740.1.a) comme celui d'une
     * cible d'objet ({@see TargetController::admits()}) : ce qu'il compare est un siège au
     * contrôleur de la capacité, jamais au siège dont l'action a produit quoi que ce soit.
     */
    public function admits(int $seatIndex, int $controllerIndex): bool
    {
        return match ($this) {
            self::Opponent => $seatIndex !== $controllerIndex,
            self::Any => true,
        };
    }
}
