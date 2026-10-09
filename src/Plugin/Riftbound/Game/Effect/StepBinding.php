<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Chain\ChainItem;

/**
 * **La liaison de pas — ce qu'un pas lit d'un pas ANTÉRIEUR qui n'est pas une cible** (task-191,
 * schéma 1.84, ADR 0120).
 *
 * ```
 * 355.10.c.  It is included only as part of a cost … (it is not a target).
 * 359.3.f.1. Some information used by abilities is referenced … from one or more targets of a spell or
 *            ability.
 * 388.1.     Reflexive Triggers can be recognized by the phrase "Do this:" …
 * ```
 *
 * Trois cartes d'UNL butaient sur le même manque : un pas qui lit ce qu'un pas antérieur a désigné ou
 * produit SANS que ce soit une cible figée à l'étape 2 (355.15) — l'unité épuisée pour PAYER
 * (`Forgotten Signpost`, 357.2), la carte RÉVÉLÉE par cette résolution (`Ivern, Nurturer`, 425.1), la
 * Might du tué NOTÉE avant le Kill (`Death from Below`, 359.3.f.4). La liaison est toujours la même
 * paire — **le rang source** et **ce qu'on y lit** —, et les trois se lisent ici, et nulle part ailleurs.
 *
 * <a id="le-rang-du-cout"></a>
 * ## Le coût a un rang : avant le premier pas
 *
 * Un coût se paie à l'étape 4 (357.2), après les choix et avant la résolution : son objet est celui
 * d'un « pas » antérieur à tous les autres. Il est rangé sous {@see self::PAID_COST}, un rang que la
 * table des désignations n'emploie jamais (les rangs d'instruction partent de zéro), donc toute
 * lecture par rang — la destination d'un Move (`EffectStep` `#la-ou-est-lobjet-designe`), une
 * exclusion ({@see \App\Plugin\Riftbound\Game\Play\TargetExclusion}) — le lit sans une ligne de plus.
 * Ce n'est PAS une cible (355.10.c) : la table des cibles figées ne le porte pas, seul ce lecteur
 * l'ajoute à celle qu'une résolution lit.
 */
final class StepBinding
{
    /** `#le-rang-du-cout` — le rang de l'objet qu'un coût a désigné en se payant (357.2). */
    public const PAID_COST = -1;

    /**
     * `#le-rang-du-cout` — la table des désignations d'une résolution, l'objet du coût compris.
     *
     * @param array<int, string|list<string>> $targets
     *
     * @return array<int, string|list<string>>
     */
    public static function designations(array $targets, ?ChainItem $item): array
    {
        $paid = $item?->paidDesignation();

        if ($paid === null || array_key_exists(self::PAID_COST, $targets)) {
            return $targets;
        }

        return [self::PAID_COST => $paid] + $targets;
    }

    /** 359.3.f.4 / 710 — la Might notée au rang `$rank` avant que son objet parte, ou `null`. */
    public static function notedMight(?ChainItem $item, int $rank): ?int
    {
        return $item?->notedMight($rank);
    }

    /** 425.1 / 388.1 — la carte que le rang `$rank` a révélée PAR CETTE résolution, ou `null`. */
    public static function revealedCard(?ChainItem $item, int $rank): ?string
    {
        return $item?->revealedAt($rank);
    }
}
