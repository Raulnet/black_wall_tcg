<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;

/**
 * **« *Your [Temporary] effects at my battlefield don't trigger* »** (`LeBlanc, Everywhere at Once`,
 * task-182) — une passive qui RETIRE le déclenchement d'un mot-clef déclenché aux permanents de son
 * contrôleur, à la Location de la source.
 *
 * ```
 * 816.1.b. [Temporary] is functionally short for "At the start of this permanent's controller's
 *          Beginning Phase, before scoring, kill this."
 * 816.1.c. The Trigger Condition is the controller of the permanent's Beginning Phase starting.
 * 359.3.f.1. "Here" … the location of the source.
 * ```
 *
 * <a id="le-mot-clef-par-son-fait"></a>
 * ## Le mot-clef se lit par le FAIT qui le déclenche
 *
 * La grammaire écrit le nœud `trigger_suppressor` par l'événement de la catégorie (`eventId`), le
 * jumeau de {@see TriggerAmplifierShape} : `beginning_phase_started` est la Trigger Condition de
 * `[Temporary]` (816.1.c), et c'est le seul mot-clef déclenché dont le corpus écrive la suppression.
 * Tout autre fait, une autre portée que « *at my battlefield* » ou une condition refusent par leur nom.
 *
 * **Rien n'est stocké** : `RiftboundTriggerDetector` relit l'artefact à chaque Beginning Phase (363),
 * par `RiftboundEffectCompiler::suppressedKeywordsOf()`.
 */
final class TriggerSuppressorShape
{
    public const PREFIX = 'static:trigger_suppressor:';

    private const HERE = 'here';

    /** 816.1.c — la Trigger Condition de chaque mot-clef déclenché que ce lecteur sait retirer. */
    private const READ = [
        'beginning_phase_started' => TriggeredKeyword::Temporary,
    ];

    /** @param array<string, mixed> $ability */
    public static function isSuppressor(array $ability): bool
    {
        $modifier = $ability['modifier'] ?? null;

        return is_array($modifier) && ($modifier['kind'] ?? null) === 'trigger_suppressor';
    }

    /**
     * Le mot-clef dont la capacité ne part pas à la Location de la source, ou un refus nommé.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function suppressedIn(array $ability): TriggeredKeyword
    {
        if (($ability['condition'] ?? null) !== null) {
            throw self::refuse('condition');
        }

        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $eventId = $modifier['eventId'] ?? null;
        $keyword = is_string($eventId) ? (self::READ[$eventId] ?? null) : null;

        if ($keyword === null) {
            throw self::refuse('event:' . (is_string($eventId) ? $eventId : 'none'));
        }

        // 359.3.f.1 — « *at my battlefield* » est la seule portée que le corpus écrive ; une
        // suppression sans portée retirerait le mot-clef partout, plus que la carte.
        if (($modifier['locationScope'] ?? null) !== self::HERE) {
            $scope = $modifier['locationScope'] ?? null;

            throw self::refuse('location_scope:' . (is_string($scope) ? $scope : 'none'));
        }

        return $keyword;
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . $detail);
    }
}
