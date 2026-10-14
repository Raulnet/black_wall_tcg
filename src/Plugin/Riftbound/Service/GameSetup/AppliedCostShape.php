<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\AppliedMoveCost;
use App\Plugin\Riftbound\Game\Play\CardCost;

/**
 * **204.4 — un COÛT APPLIQUÉ à une Game Action** (task-184, `Mageseeker Investigator` ; task-229, `Gravity Field`).
 *
 * ```
 * 204.4.   Applied Costs: These Costs are applied to one or more Game Actions, and typically take
 *          the form of a passive ability with a Cost within Instructions preceded by "must."
 * 204.4.b. Applied Costs are paid as the Game Action is performed. …
 * 204.4.c. If a player can't pay or chooses not to pay the Applied Cost, they cannot perform the
 *          associated Game Action.
 * 144.3.   Players may perform multiple Units' standard move simultaneously. This is treated as
 *          one game action performed on multiple Units.
 * ```
 *
 * <a id="deux-consommateurs"></a>
 * ## Deux consommateurs, une lecture
 *
 * | Qui | Ce qu'il en fait |
 * |---|---|
 * | `RiftboundEffectCompiler` | accepte la carte, ou refuse **par le nom** ({@see self::assertReadable()}) |
 * | `RiftboundPrintedCharacteristics::appliedMoveCosts()` | rend le coût au registre, à chaque Move ({@see self::read()}) |
 *
 * <a id="une-action-que-le-moteur-noffre-pas"></a>
 * ## Le Move SIMULTANÉ est offert depuis la task-232, et son coût se paie à son site
 *
 * Le coût est LIÉ à son action (204.4.a) : il n'est dû que lorsque cette action est accomplie. Le **Move SIMULTANÉ**
 * de la 144.3 (`Mageseeker Investigator`, « *for each unit beyond the first … at the same time* ») est offert par
 * `StandardMove` (`#le-move-simultane`) depuis la task-232 : ce lecteur rend un {@see AppliedMoveCost} à
 * `perUnitBeyondFirst`, dû une fois par unité au-delà de la première d'un Move groupé, et rien pour un Move d'une seule
 * unité. Ce qu'il ne voit toujours pas : un Move de plusieurs unités causé par un EFFET (451, « *move any number of
 * your units* », `Bard, Mercurial`) déplace chaque unité par sa propre instruction (`StandardMove`
 * `#la-meme-machinerie`), donc ce coût n'y est jamais dû — moins que la carte, nommé.
 *
 * <a id="le-move-simple-taxe"></a>
 * ## Le Move SIMPLE, lui, ce moteur l'offre — et depuis la task-229 il le TAXE
 *
 * « *Opponents must pay [1][A] to move one or more units to this battlefield* » (`Gravity Field`) taxe chaque Move
 * vers le Battlefield de la source, quel que soit le nombre d'unités qu'il porte (`perUnitBeyondFirst: false`,
 * `simultaneous: false`) : ce lecteur rend un {@see AppliedMoveCost} que `StandardMove` paie à l'offre, au geste et
 * au Move par effet (`StandardMove` `#la-taxe`). Payeur : les adversaires (740.1.b) ; destination : la Location de la
 * source (830.1.b.1) ; coût : des ressources du Rune Pool (445.1), une entrée par symbole imprimé.
 *
 * **Tout autre coût appliqué garde un refus nommé** — `static:applied_cost:{action}`, `:move:payer:{rôle}`,
 * `:move:destination`, `:move:cost:{genre}`, `:condition` : le taire laisserait jouer gratuitement ce que la carte
 * taxe.
 */
final class AppliedCostShape
{
    public const PREFIX = 'static:applied_cost:';

    /** @param array<string, mixed> $ability */
    public static function isAppliedCost(array $ability): bool
    {
        $modifier = $ability['modifier'] ?? null;

        return is_array($modifier) && ($modifier['kind'] ?? null) === 'applied_cost';
    }

    /**
     * Vérifie que ce moteur sait taire ou payer ce coût, ou refuse par son nom.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function assertReadable(array $ability): void
    {
        self::read($ability);
    }

    /**
     * **Le coût d'un Move taxé** — simple (`#le-move-simple-taxe`) ou simultané, par unité au-delà de la première
     * (`#une-action-que-le-moteur-noffre-pas`) —, ou un refus nommé.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function read(array $ability): AppliedMoveCost
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $action = is_array($modifier['action'] ?? null) ? $modifier['action'] : [];
        $kind = is_string($action['kind'] ?? null) ? $action['kind'] : 'none';

        if ($kind !== 'move') {
            throw self::refuse($kind);
        }

        if (($ability['condition'] ?? null) !== null) {
            throw self::refuse('condition');
        }

        // 144.3 (task-232) — « *to move multiple units … at the same time* » : par unité au-delà de la première, et
        // seulement elle ; un coût par unité sur un Move simple, ou un coût simultané qui ne compte pas les unités,
        // garde son refus nommé.
        $simultaneous = ($action['simultaneous'] ?? null) === true;
        $perUnit = $modifier['perUnitBeyondFirst'] ?? null;

        if ($perUnit !== $simultaneous) {
            throw self::refuse($simultaneous ? 'move:simultaneous:shape' : 'move:single:per_unit');
        }

        $payer = is_array($modifier['payer'] ?? null) ? ($modifier['payer']['role'] ?? null) : null;

        if ($payer !== 'all_opponents') {
            throw self::refuse('move:payer:'.(is_string($payer) ? $payer : 'shape'));
        }

        $destination = is_array($action['destination'] ?? null) ? $action['destination'] : [];

        if (($destination['zoneId'] ?? null) !== 'battlefield'
            || ($destination['location']['reference']['role'] ?? null) !== 'self'
            || ($action['objectFilter']['cardTypeIds'] ?? null) !== ['unit']
        ) {
            throw self::refuse('move:destination');
        }

        return new AppliedMoveCost(self::costOf($modifier['costs'] ?? null), $simultaneous);
    }

    /**
     * 445.1 — `[N]` d'Energy, `[A]` d'un domaine quelconque, une rune de domaine ; tout autre genre refuse.
     *
     * @throws EffectNotCompilable
     */
    private static function costOf(mixed $costs): CardCost
    {
        [$energy, $power, $anyPower, $domains] = [0, 0, 0, []];

        foreach (is_array($costs) && $costs !== [] ? $costs : [null] as $part) {
            $amount = is_array($part) && is_int($part['amount'] ?? null) ? $part['amount'] : null;
            $resource = is_array($part) ? ($part['resource'] ?? null) : null;
            $domain = is_array($part) && is_string($part['domain'] ?? null) ? $part['domain'] : null;

            if (!is_array($part) || ($part['kind'] ?? null) !== 'resource' || $amount === null) {
                throw self::refuse('move:cost:'.(is_array($part) && is_string($part['kind'] ?? null) ? $part['kind'] : 'shape'));
            }

            if ($resource === 'energy' && $domain === null) {
                $energy += $amount;
            } elseif ($resource === 'power' && $domain === null) {
                $anyPower += $amount;
            } elseif ($resource === 'power') {
                $power += $amount;
                $domains = array_values(array_unique([...$domains, $domain]));
            } else {
                throw self::refuse('move:cost:'.(is_string($resource) ? $resource : 'shape'));
            }
        }

        return new CardCost($energy, $power, $domains, $anyPower);
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . $detail);
    }
}
