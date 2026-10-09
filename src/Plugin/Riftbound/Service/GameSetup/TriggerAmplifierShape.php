<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\TriggerAmplifier;

/**
 * **383.1 — « *… trigger an additional time* »**, la passive qui compte un départ de plus.
 *
 * ```
 * 383.1.    A Triggered Ability will trigger once for each time its condition is met.
 * 808.1.c.  [Deathknell] is functionally short for "When I die, [Effect]."
 * 359.3.f.1 "here" refers to the location of the source.
 * 363.      Passive Abilities are Abilities that apply as long as their source is on the board.
 * ```
 *
 * <a id="le-mot-clef-est-devenu-un-fait"></a>
 * ## La grammaire a déjà traduit la FAMILLE en ÉVÉNEMENT, et c'est ce qui borne ce lecteur
 *
 * `StaticAbilityParser` écrit `eventId` à partir de la catégorie imprimée — `deathknell` →
 * `permanent_killed`, `hold` → `held`, `conquer` → `conquered` —, donc ce qui arrive ici est un
 * fait du moteur et non un mot-clef. **Trois** identifiants sont lus, chacun avec le critère que sa
 * règle impose ({@see TriggerAmplifier} `#deux-criteres-une-regle-chacun`) ; tout autre refuse par
 * son nom, la stance d'{@see OptionalPlayShape}.
 *
 * <a id="le-deathknell-se-derive-du-fait"></a>
 * **Le critère de `Karthus, Eternal` se DÉRIVE du fait et non d'un champ** : la 808.1.d dit « *this
 * **and similar effects that trigger on their source's death*** », donc ce qui est amplifié est une
 * capacité dont le fait nomme la SOURCE. Une carte qui écrirait « *your [Deathknell] effects* » en
 * portant le mot-clef aurait produit le même nœud au byte près — la grammaire ne garde pas le
 * mot —, et le lire ainsi applique exactement ce que la règle décrit plutôt qu'un mot perdu.
 *
 * <a id="rien-nest-stocke"></a>
 * **Rien n'est stocké** : ce qui est rendu se relit de l'artefact à chaque détection (363), donc
 * **aucun schéma ne monte**.
 */
final class TriggerAmplifierShape
{
    /** Le préfixe de refus de cette famille — celui que la couverture portait déjà d'un mot. */
    public const PREFIX = 'static:trigger_amplifier:';

    /** 359.3.f.1 — le seul `locationScope` que la grammaire écrive, avec `null`. */
    private const HERE = 'here';

    /**
     * **Les trois faits que ce lecteur amplifie**, chacun avec sa règle.
     *
     * `beginning_phase_started` (la quatrième catégorie que la grammaire sait traduire, pour un
     * `[Temporary]`) n'a **aucun occupant au corpus** et n'entre donc pas : une valeur listée ici
     * promet un critère que le détecteur applique réellement.
     */
    private const READ = [
        // 808.1.c/d — un `[Deathknell]`, c'est-à-dire une capacité dont le fait nomme la source.
        'permanent_killed' => GameEvent::PermanentKilled,
        // 471.2 — le Hold, crié à un Battlefield NOMMÉ.
        'held' => GameEvent::Held,
        // 471.1 — le Conquer, idem.
        'conquered' => GameEvent::Conquered,
    ];

    /**
     * Cette capacité amplifie-t-elle des déclenchements ? — sinon, l'appelant garde sa route
     * habituelle. Elle ne LÈVE pas, la stance d'{@see ExistenceConditionShape::reads()}.
     *
     * @param array<string, mixed> $ability
     */
    public static function isAmplifier(array $ability): bool
    {
        $modifier = $ability['modifier'] ?? null;

        return is_array($modifier) && ($modifier['kind'] ?? null) === 'trigger_amplifier';
    }

    /**
     * **383.1 — ce que cette passive ajoute au compte des départs**, ou un refus qui nomme le
     * chantier.
     *
     * @param array<string, mixed> $ability
     *
     * @return list<TriggerAmplifier>
     *
     * @throws EffectNotCompilable
     */
    public static function amplifiersIn(array $ability): array
    {
        // 363 — une passive n'a pas de durée, elle a une condition ; et aucune de ces trois n'en
        // porte. L'ignorer amplifierait en permanence ce que la carte conditionne.
        if (($ability['condition'] ?? null) !== null) {
            $id = is_array($ability['condition']) ? ($ability['condition']['conditionId'] ?? null) : null;

            throw self::refuse('condition:'.(is_string($id) ? $id : 'shape'));
        }

        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $eventId = $modifier['eventId'] ?? null;
        $event = is_string($eventId) ? (self::READ[$eventId] ?? null) : null;

        if ($event === null) {
            // Un fait qu'aucun critère ne sait borner : l'amplifier ferait partir deux fois une
            // capacité que la carte ne nomme pas (`#le-mot-clef-est-devenu-un-fait`).
            throw self::refuse('event:'.(is_string($eventId) ? $eventId : 'none'));
        }

        $scope = $modifier['locationScope'] ?? null;

        if ($scope !== null && $scope !== self::HERE) {
            // 359.3.f.1 — « *here* » est la seule Location qu'une passive puisse nommer sans un
            // référent que ce lecteur ne reçoit pas.
            throw self::refuse('location_scope:'.(is_string($scope) ? $scope : 'shape'));
        }

        $times = $modifier['additionalTimes'] ?? null;

        if (!is_int($times) || $times < 1) {
            throw self::refuse('additional_times:'.(is_int($times) ? (string) $times : 'none'));
        }

        return [new TriggerAmplifier(
            $event,
            atSourceLocation: $scope === self::HERE,
            // `#le-deathknell-se-derive-du-fait` — la 808.1.d, lue sur le fait.
            onTheDeadObject: $event === GameEvent::PermanentKilled,
            additionalTimes: $times,
        )];
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX.$detail);
    }
}
