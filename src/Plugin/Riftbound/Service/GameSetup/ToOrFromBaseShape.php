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
 * 421.1.   Moving is the act of a Game Object moving between two Locations on The Board.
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
        $target = $to['target'];

        if (($from['target'] ?? null) !== $target
            || ($to['fromZone'] ?? null) !== null
            || ($from['toZone'] ?? null) !== null
            || !self::isOwnBase($to['toZone'] ?? null, $target)
            || !self::isOwnBase($from['fromZone'] ?? null, $target)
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

    /**
     * « *its base* » — la Base du contrôleur de l'objet déplacé lui-même — ou « *your base* » quand
     * l'objet est AMI.
     *
     * <a id="your-base-dune-unite-amie"></a>
     * La galerie a réécrit `Unforgiven` le 2026-10-06 (task-188) : « *to or from **your** base* » au
     * lieu de « *its base* », et la grammaire n'y pose plus de liaison (`owner: {role: controller}`).
     * Une unité amie est une unité que VOUS contrôlez, donc votre Base est la sienne (144.4.a /
     * 144.4.b, « *their Base* ») : les deux textes désignent la même Base, et la carte reste ce
     * qu'elle était. Sur une cible qui n'est pas amie, « *your base* » n'est pas la sienne et le
     * nœud passe intact.
     *
     * @param array<string, mixed> $target
     */
    private static function isOwnBase(mixed $zone, array $target): bool
    {
        if (!is_array($zone) || ($zone['zoneId'] ?? null) !== self::BASE) {
            return false;
        }

        $owner = $zone['owner'] ?? null;
        $binding = $target['bindingId'] ?? null;

        if (is_array($owner) && ($owner['role'] ?? null) === 'controller') {
            return ($target['filter']['controller'] ?? null) === 'friendly';
        }

        return is_string($binding) && is_array($owner) && ($owner['role'] ?? null) === 'controller_of_binding'
            && ($owner['targetBindingId'] ?? null) === $binding;
    }
}
