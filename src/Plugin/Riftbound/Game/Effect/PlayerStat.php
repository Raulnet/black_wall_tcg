<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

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
 * (740.1.a), jamais une caractéristique qu'une couche de la 477 calcule. C'est ce qui l'autorise
 * sur une PASSIVE sans relancer le point fixe de la 476 — ce que la 478-479 refuserait, elle, est
 * un montant qui lirait la Might d'un AUTRE objet (task-145, `#un-montant-derive`).
 *
 * **Une seule valeur**, et c'est mesuré : la grammaire écrit `stat: points` sur les deux Draven et
 * nulle part ailleurs. L'XP (729) n'y entre pas — aucune carte n'écrit « *equal to your XP* ».
 */
enum PlayerStat: string
{
    /** 194 — les points du contrôleur de la source. */
    case Points = 'points';

    /** La règle qui fonde cette lecture. */
    public function rule(): string
    {
        return match ($this) {
            self::Points => '194',
        };
    }
}
