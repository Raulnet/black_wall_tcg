<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Play\TargetController;

/**
 * <a id="la-capacite-accordee"></a>
 * **477.2.a — une passive qui ACCORDE une capacité activée** (task-171) : « *While you control this
 * battlefield, friendly legends have "[E]: Attach an Equipment you control to a unit you control"* »
 * (`Forge of the Fluft`).
 *
 * ```
 * 477.2.a. This layer deals with non-Copy effects that grant, remove, or replace the abilities or
 *          rules text of Game Objects.
 * 174.8.   … a Legend … can have activated abilities.
 * ```
 *
 * **Rien n'est posé ni stocké** : la passive se relit à chaque offre (363), comme une remise
 * (`CostModifier` `#derive-jamais-stocke`). L'offre de l'objet qui la reçoit ({@see RiftboundActivations}
 * `#accordees`) demande quelles passives du Board l'atteignent, et chacune rend la capacité écrite
 * entre guillemets, ADRESSÉE par la carte qui l'accorde et le rang de la passive — l'adresse d'une
 * capacité empruntée (`ChainItem` `#la-capacite-empruntee`), le texte n'étant pas sur l'objet qui
 * l'active. `compileAbility()` déballe le rang d'une telle passive en la capacité qu'elle accorde,
 * comme il déballe une Dependent Ability.
 *
 * **La forme lue est celle du corpus, et rien d'autre** : `each` sur un ou plusieurs types, le camp
 * ami (740.1.a, relatif au contrôleur de la source — un Battlefield se lit sur le lieu, 190.6.a),
 * une durée permanente, et la condition de la 190.6 (`ControlledBattlefieldShape`) ou aucune. Une
 * autre forme refuse par son nom, sous `static:grant_ability:activated:*`.
 */
final class GrantedActivationShape
{
    private const PREFIX = 'static:grant_ability:activated:';

    private const HERE = 'is_at_my_battlefield';

    /** @param array<string, mixed> $ability */
    public static function isGrant(array $ability): bool
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $granted = is_array($modifier['grantedAbility'] ?? null) ? $modifier['grantedAbility'] : [];

        return ($ability['kind'] ?? null) === 'static' && ($modifier['operation'] ?? null) === 'grant_ability'
            && ($granted['kind'] ?? null) === 'activated';
    }

    /**
     * La capacité accordée, telle que la grammaire l'écrit entre guillemets.
     *
     * @param array<string, mixed> $ability une passive pour laquelle `isGrant()` répond vrai
     *
     * @return array<string, mixed>
     */
    public static function grantedIn(array $ability): array
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];

        return is_array($modifier['grantedAbility'] ?? null) ? $modifier['grantedAbility'] : [];
    }

    /**
     * QUI reçoit la capacité, et sous quelle condition — ou un refus nommé.
     *
     * @param array<string, mixed> $ability une passive pour laquelle `isGrant()` répond vrai
     *
     * @throws EffectNotCompilable
     */
    public static function populationIn(array $ability): GrantedActivationPopulation
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $target = is_array($modifier['target'] ?? null) ? $modifier['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $duration = is_array($modifier['duration'] ?? null) ? $modifier['duration'] : [];

        if (($target['determiner'] ?? null) !== 'each') {
            throw self::refuse('target:'.(is_string($target['determiner'] ?? null) ? $target['determiner'] : 'none'));
        }

        foreach (['zone', 'reference', 'quantity', 'bindingId'] as $field) {
            if (($target[$field] ?? null) !== null) {
                throw self::refuse('target:'.$field);
            }
        }

        // 359.3.f.1 (task-187) — « *Units HERE have …* » (`Gardens of Becoming`) : le seul prédicat nommé lu
        // ({@see GrantedActivationPopulation} `#les-deux-camps`).
        $here = ($filter['namedConditions'] ?? null) === [self::HERE];

        foreach ($filter as $field => $value) {
            if ($field === 'namedConditions' && $here) {
                continue;
            }

            if (!in_array($field, ['cardTypeIds', 'controller'], true) && $value !== null && $value !== []) {
                throw self::refuse('target:filter:'.(is_string($field) ? $field : 'shape'));
            }
        }

        $types = array_values(array_map(strval(...), is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : []));
        $controller = $filter['controller'] ?? null;

        // 740.1.a — le camp ami, ou les deux camps quand la population ne nomme qu'un lieu (« *units
        // here* ») ; un camp ennemi garde son refus.
        if ($types === [] || !($controller === TargetController::Friendly->value || ($controller === null && $here))) {
            throw self::refuse('target:filter:'.($types === [] ? 'no_type' : 'controller'));
        }

        if (($duration['kind'] ?? null) !== 'permanent' || ($duration['condition'] ?? null) !== null) {
            throw self::refuse('duration');
        }

        foreach (['attribute', 'amount', 'grantedKeywordId'] as $field) {
            if (($modifier[$field] ?? null) !== null) {
                throw self::refuse($field);
            }
        }

        return new GrantedActivationPopulation(
            $types,
            self::conditionOf($ability['condition'] ?? null),
            anySide: $controller === null,
            here: $here,
        );
    }

    /** @throws EffectNotCompilable */
    private static function conditionOf(mixed $condition): ?BoardPredicate
    {
        if ($condition === null) {
            return null;
        }

        if (is_array($condition) && ControlledBattlefieldShape::reads($condition)) {
            return ControlledBattlefieldShape::read();
        }

        $kind = is_array($condition) ? ($condition['kind'] ?? null) : null;

        throw self::refuse('condition:'.(is_string($kind) ? $kind : 'shape'));
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX.$detail);
    }
}
