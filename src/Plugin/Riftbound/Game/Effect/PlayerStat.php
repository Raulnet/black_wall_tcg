<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Boardgame;

/**
 * <a id="pourquoi"></a>
 * **Une ressource du JOUEUR qu'un montant lit** — la cinquième forme de {@see DerivedAmount}, et la
 * seule dont la valeur ne vit sur AUCUN objet.
 *
 * ```
 * 194.   Players win Riftbound games primarily through gaining points.
 * 194.4. Players cannot have less than 0 points.
 * ```
 *
 * « *My Might is increased by your points* » (`Draven, Showboat`, ogn-028-298 et ven-172-166) lit
 * `Player::$points` exactement comme `[Level N]` lit l'XP (824.1.b) : une ressource du contrôleur
 * (740.1.a), jamais une caractéristique qu'une couche de la 479 calcule. C'est ce qui l'autorise
 * sur une PASSIVE sans relancer le point fixe de la 478 — ce que la 480-481 refuserait, elle, est
 * un montant qui lirait la Might d'un AUTRE objet (task-145, `#un-montant-derive`).
 *
 * **Une seule valeur**, et c'est mesuré : la grammaire écrit `stat: points` sur les deux Draven et
 * nulle part ailleurs. L'XP (729) n'y entre pas — aucune carte n'écrit « *equal to your XP* ».
 */
enum PlayerStat: string
{
    /** 194 — les points du contrôleur de la source. */
    case Points = 'points';

    /**
     * <a id="les-autres-battlefields"></a>
     * **190.2 — « *draw 1 for each OTHER battlefield you or allies control* »** (`Seat of Power`,
     * task-171) : un Battlefield est une CASE du Board et non un objet posé dessus (141.1.a.1), donc
     * aucun balayage de population ne le compte (`OpponentControlsABattlefield`
     * `#pourquoi-pas-un-comptage`) ; c'est un fait du JOUEUR — les lieux qu'il contrôle —, lu ici,
     * hors la source. « *or allies* » n'a aucun référent en Duel (487, pas d'équipe) : le compte est
     * celui du seul contrôleur.
     */
    case OtherBattlefieldsControlled = 'other_battlefields_controlled';

    /**
     * <a id="tous-les-battlefields"></a>
     * **190.2 — « *draw 1 for each battlefield you or allies control* »** (`Right of Conquest`,
     * task-179) : la lecture de `#les-autres-battlefields` sans exclure la source — un sort n'est
     * pas un lieu. « *or allies* » sans référent en Duel, la lecture de la 171.
     */
    case BattlefieldsControlled = 'battlefields_controlled';

    /**
     * <a id="le-compte-dempower"></a>
     * **442.1.c.1 — « *I have +2 [M] for each time I'm [Empowered]* »** (`Kayle, Justified`,
     * task-200) : combien de fois la SOURCE a été Empowered. Ce n'est pas un fait du joueur mais un
     * état de l'objet (`CardInstance` `#un-compte-sous-permission`) ; il est ici pour la raison qui
     * y met les points : aucune couche de la 479 ne le calcule, donc une PASSIVE le lit sans la
     * 480-481. Le référent est la source (« *I'm* »), jamais un autre objet.
     */
    case Empowerments = 'empowered';

    /** La règle qui fonde cette lecture. */
    public function rule(): string
    {
        return match ($this) {
            self::Points => '194',
            self::OtherBattlefieldsControlled, self::BattlefieldsControlled => '190.2',
            self::Empowerments => '442.1.c.1',
        };
    }

    /**
     * La valeur de cette ressource pour ce siège, relue maintenant (359.3.f.4) — `$sourceInstanceId`
     * est la source de la capacité, que « *other* » exclut.
     */
    public function valueFor(Boardgame $game, int $seatIndex, ?string $sourceInstanceId): int
    {
        if ($this === self::Points) {
            return $game->player($seatIndex)->points();
        }

        if ($this === self::Empowerments) {
            // `#le-compte-dempower` — une source qui a quitté le Board ne compte rien (442.2).
            return $sourceInstanceId === null ? 0 : ($game->findCard($sourceInstanceId)?->empowermentCount() ?? 0);
        }

        $count = 0;

        foreach ($game->battlefields() as $battlefield) {
            $excluded = $this === self::OtherBattlefieldsControlled
                && $battlefield->card->instanceId === $sourceInstanceId;

            if ($battlefield->controllerIndex() === $seatIndex && !$excluded) {
                ++$count;
            }
        }

        return $count;
    }
}
