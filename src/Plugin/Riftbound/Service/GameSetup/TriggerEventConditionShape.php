<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **383.2.a.1 — le « *if* » qui suit immédiatement la Condition FAIT PARTIE de la Condition**, et
 * la grammaire l'écrit dans l'EFFET.
 *
 * ```
 * 383.2.a.1. Any additional conditional statement immediately after the Condition must be true in
 *            order for the Condition to be fulfilled. Such a conditional statement is part of the
 *            Trigger Condition and not the Effect.
 * ```
 *
 * <a id="pourquoi-un-relevement"></a>
 * ## Pourquoi RELEVER, et pourquoi seulement ici
 *
 * `Might of Demacia - Starter` (ogs-023-024) écrit « *When you conquer, if you have 4+ units at
 * that battlefield, draw 2* » : la 383.2.a.1 en fait une **Condition de déclenchement**, et la
 * grammaire en fait un nœud `conditional` au sommet de l'effet. Les deux lectures ne donnent pas le
 * même plateau — sous la première la capacité **ne part pas**, sous la seconde elle part et ne fait
 * rien —, et c'est la règle qui tranche.
 *
 * **Le relèvement est BORNÉ aux conditions qui parlent du FAIT**, et la borne est une impossibilité
 * plutôt qu'un goût : « *that battlefield* » (`reference.role: event_param`) ne se lit qu'à
 * l'instant où le fait est sous la main ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector}
 * `#la-condition-dune-declenchee`), donc elle n'a **aucune** lecture possible à la résolution —
 * `eventInstanceId` (schéma 1.52) ne nomme pas un Battlefield. Toutes les autres conditions de tête
 * gardent la place que la grammaire leur donne : elles se lisent à la résolution (359.3.d), la
 * différence n'a aucun occupant mesuré, et les déplacer changerait le moment où un autre écouteur
 * voit le Chain Item.
 *
 * <a id="deux-consommateurs"></a>
 * ## Deux consommateurs, un seul prédicat
 *
 * | Qui | Ce qu'il en fait |
 * |---|---|
 * | `RiftboundEffectCompiler::assertTriggerable()` | lit la condition relevée vers `TriggerListener` |
 * | `RiftboundEffectCompiler::triggeredBaseCost()` | compile le `then` à la place du `conditional` |
 *
 * Les deux appellent {@see self::hoistable()}, donc l'oreille et l'effet ne peuvent pas diverger —
 * `#jamais-deux-listes` posé sur une lecture de forme.
 */
final class TriggerEventConditionShape
{
    /** 359.3.f.1 — le rôle qui nomme le Battlefield du FAIT, et non celui de la source. */
    private const EVENT_PARAM = 'event_param';

    /** 356.4.f.1 — « *if you paid the additional cost* » (`#le-cout-paye`). */
    public const PAID_ADDITIONAL_COST = 'paid_additional_cost';

    /**
     * **Le `conditional` de tête à RELEVER dans la Condition**, ou `null`.
     *
     * Quatre conditions, et chacune écarte une forme que le relèvement rendrait fausse :
     * la capacité ne porte **aucune** condition à elle (383.2.a.1 n'en met qu'une), le nœud est un
     * `conditional` (jamais une `sequence` — le « *if* » doit être *immédiatement* après la
     * Condition), il n'a **aucun `else`** (une branche alternative n'aurait plus de moment où
     * s'exécuter si la capacité ne part pas), et sa condition nomme le Battlefield du **fait**
     * (`#pourquoi-un-relevement`).
     *
     * @param array<string, mixed> $ability
     *
     * @return array<string, mixed>|null
     */
    public static function hoistable(array $ability): ?array
    {
        if (($ability['condition'] ?? null) !== null) {
            return null;
        }

        $effect = $ability['effect'] ?? null;

        if (!is_array($effect) || ($effect['kind'] ?? null) !== 'conditional'
            || ($effect['else'] ?? null) !== null
        ) {
            return null;
        }

        return self::namesTheEventsBattlefield($effect['condition'] ?? null)
            || self::readsThePaidAdditionalCost($effect['condition'] ?? null)
            || self::readsTheExcessDamage($effect['condition'] ?? null) ? $effect : null;
    }

    /**
     * <a id="lexcedent-assigne"></a>
     * **383.2.a.1 / 465.2.c.4 — « *When I conquer after an attack, IF YOU ASSIGNED 5 OR MORE EXCESS
     * DAMAGE to enemy units, …* »** (`Sivir, Ambitious`, task-170) : la TROISIÈME condition qui parle du
     * FAIT — l'excédent que l'assignation a noté sur le Conquer (`EventFact::ExcessDamage`). Relevée,
     * elle laisse « *an enemy unit* » se choisir à la mise sur la Chain (355.8), comme `#le-cout-paye`.
     */
    private static function readsTheExcessDamage(mixed $condition): bool
    {
        return is_array($condition) && ($condition['kind'] ?? null) === 'comparison'
            && is_array($condition['left'] ?? null) && ($condition['left']['kind'] ?? null) === 'excess_damage_assigned';
    }

    /**
     * <a id="le-cout-paye"></a>
     * **383.2.a.1 / 356.4.f.1 — « *When you play me, IF YOU PAID THE ADDITIONAL COST, …* »**
     * (`Blast Corps Cadet`, task-164) : la seconde condition qui parle du FAIT — la décision de
     * l'étape 2, que le cri `card_played` porte ({@see \App\Plugin\Riftbound\Game\Effect\Condition\AdditionalCostWasPaid}
     * `#pourquoi-un-fait`). Relevée dans la Condition, elle cesse d'enfermer l'effet dans une branche,
     * et un effet qui CIBLE se choisit à la mise sur la Chain comme n'importe lequel : le refus
     * `conditional:then:{effet}` tombe pour tous les effets déjà écrits d'un coup.
     */
    private static function readsThePaidAdditionalCost(mixed $condition): bool
    {
        return is_array($condition) && ($condition['kind'] ?? null) === 'named'
            && ($condition['conditionId'] ?? null) === self::PAID_ADDITIONAL_COST;
    }

    /**
     * La condition parle-t-elle du Battlefield que le FAIT a nommé ?
     *
     * Elle ne LÈVE pas : « ce relèvement a-t-il quelque chose à dire » et « la forme est-elle
     * lisible » sont deux questions, et les confondre ferait refuser sous ce nom une condition qui
     * a déjà le sien ({@see ExistenceConditionShape} `#la-location-dun-evenement`).
     */
    private static function namesTheEventsBattlefield(mixed $condition): bool
    {
        if (!is_array($condition)) {
            return false;
        }

        $target = $condition['target'] ?? null;
        $zone = is_array($target) ? ($target['zone'] ?? null) : null;
        $location = is_array($zone) ? ($zone['location'] ?? null) : null;
        $reference = is_array($location) ? ($location['reference'] ?? null) : null;

        return is_array($reference) && ($reference['role'] ?? null) === self::EVENT_PARAM;
    }
}
