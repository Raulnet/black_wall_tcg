<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **« *Move a friendly unit to or from its base* »** (`Unforgiven`, ogn-259-298, task-160) — deux
 * modes à la grammaire, une seule instruction au moteur.
 *
 * ```
 * 144.4.a. Units may move from their Base to a Battlefield.
 * 144.4.b. Units may move from a Battlefield to their Base.
 * 420.1.   Moving is the act of a Game Object moving between two Locations on The Board.
 * ```
 *
 * <a id="une-branche-par-letat"></a>
 * ## La direction découle de la position, et ce n'est pas une question de la 355.3
 *
 * La grammaire écrit un `choice` de deux `move` qui désignent la **même** liaison : l'un vers la
 * Base du contrôleur de l'unité, l'autre depuis elle, sans destination. Une unité est à sa Base ou
 * à un Battlefield, jamais aux deux : « vers la Base » ne se fait que depuis un Battlefield et
 * « depuis la Base » que depuis la Base. Demander un mode avant l'unité ferait donc choisir ce que
 * la position décide déjà — la forme de `Solari Chief` (« *If it is stunned, kill it. Otherwise,
 * stun it* », task-157), une branche par l'ÉTAT. Un seul choix reste au siège : l'unité (355.5).
 *
 * Ce lecteur fond les deux modes en UN `move` marqué ({@see self::MARKER}), et le compilateur en
 * fait le pas `EffectStep` `#vers-ou-depuis-sa-base`. Toute autre paire de modes passe intacte.
 * **Aucun schéma** : le marqueur est recompilé, jamais stocké.
 */
final class ToOrFromBaseShape
{
    /** La clef SYNTHÉTISÉE sur le `move` fondu — le compilateur la lit, l'artefact ne la porte jamais. */
    public const MARKER = '_toOrFromBase';

    private const BASE = 'base';

    /**
     * Le `move` fondu quand le nœud est ce `choice`-là, le nœud intact sinon.
     */
    public static function merge(mixed $node): mixed
    {
        if (!is_array($node) || ($node['kind'] ?? null) !== 'choice' || isset($node['modeRestriction'])) {
            return $node;
        }

        $modes = is_array($node['modes'] ?? null) ? array_values($node['modes']) : [];

        if (count($modes) !== 2 || !self::isMove($modes[0]) || !self::isMove($modes[1])) {
            return $node;
        }

        [$to, $from] = $modes;
        $binding = $to['target']['bindingId'] ?? null;

        if (!is_string($binding)
            || ($from['target'] ?? null) !== ($to['target'] ?? null)
            || ($to['fromZone'] ?? null) !== null
            || ($from['toZone'] ?? null) !== null
            || !self::isOwnBase($to['toZone'] ?? null, $binding)
            || !self::isOwnBase($from['fromZone'] ?? null, $binding)
        ) {
            return $node;
        }

        return [...$to, 'toZone' => null, self::MARKER => true];
    }

    private static function isMove(mixed $mode): bool
    {
        return is_array($mode) && ($mode['kind'] ?? null) === 'action' && ($mode['effectId'] ?? null) === 'move'
            && is_array($mode['target'] ?? null) && ($mode['target']['reference'] ?? null) === null;
    }

    /** « *its base* » — la Base du contrôleur de l'objet déplacé lui-même. */
    private static function isOwnBase(mixed $zone, string $binding): bool
    {
        if (!is_array($zone) || ($zone['zoneId'] ?? null) !== self::BASE) {
            return false;
        }

        $owner = $zone['owner'] ?? null;

        return is_array($owner) && ($owner['role'] ?? null) === 'controller_of_binding'
            && ($owner['targetBindingId'] ?? null) === $binding;
    }
}
