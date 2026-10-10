<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * <a id="deux-adresses"></a>
 * **479.3.a — l'adresse d'une capacité ACCORDÉE, et ses deux formes** (task-218).
 *
 * ```
 * 479.3.a. Some effects grant abilities to objects …
 * 391.2.   Delayed Triggered Abilities …
 * ```
 *
 * Une capacité accordée n'a pas de texte à elle : il se relit sur la carte qui l'accorde
 * (`AbilitySection::Granted`), au rang du pas qui l'accorde. Jusqu'à la task-218 ce rang était celui d'un pas de
 * l'effet de la CARTE (un sort, `Relentless Pursuit`) — un entier nu, que `ActiveEffect::$grantedIndex` et l'adresse
 * d'un Chain Item portent tels quels depuis le schéma qui les a créés.
 *
 * `Boy Who Shattered Time` accorde « *Kill me at end of turn* » depuis l'effet d'une capacité RETARDÉE (391.2),
 * posée par une capacité ACTIVÉE : le pas qui accorde vit au rang `r` de l'effet retardé, lui-même inscrit au rang
 * `s` de l'effet de la capacité `a`. Trois rangs, et un seul entier pour les porter — sans quoi le contrat d'état
 * (`ActiveEffect`, `ChainItem`) changerait de forme pour une seule carte. Le codage est DÉCIMAL et lisible :
 *
 * | Forme | Index |
 * |---|---|
 * | pas `r` de l'effet de la carte | `r` (< 10 000, inchangé) |
 * | pas `r` de l'effet retardé inscrit au rang `s` de la capacité `a` (`a` absent : de la carte) | `10 000 + (a + 1) × 1 000 + s × 10 + r` |
 *
 * Les bornes (`a` < 9, `s` < 100, `r` < 10) sont vérifiées et LÈVENT : un index qui ne se relirait pas ferait
 * écouter une autre capacité que celle accordée.
 */
final class GrantedAbilityIndex
{
    private const DELAYED = 10_000;

    public static function ofDelayedStep(?int $abilityIndex, int $delayedStep, int $rank): int
    {
        $ability = $abilityIndex === null ? 0 : $abilityIndex + 1;

        if ($ability > 9 || $delayedStep < 0 || $delayedStep > 99 || $rank < 0 || $rank > 9) {
            throw new \LogicException(sprintf(
                'Rule 479.3.a: a granted ability at ability %s, delayed step %d, rank %d has no address.',
                $abilityIndex ?? 'card',
                $delayedStep,
                $rank,
            ));
        }

        return self::DELAYED + $ability * 1_000 + $delayedStep * 10 + $rank;
    }

    /**
     * `null` pour un pas de l'effet de la carte (l'index EST son rang) ; sinon les trois rangs.
     *
     * @return array{abilityIndex: int|null, delayedStep: int, rank: int}|null
     */
    public static function delayedStepOf(int $index): ?array
    {
        if ($index < self::DELAYED) {
            return null;
        }

        $rest = $index - self::DELAYED;
        $ability = intdiv($rest, 1_000);

        return [
            'abilityIndex' => $ability === 0 ? null : $ability - 1,
            'delayedStep' => intdiv($rest % 1_000, 10),
            'rank' => $rest % 10,
        ];
    }
}
