<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * <a id="le-joueur-qui-choisit-controle"></a>
 * **190.6.c — la capacité d'un Battlefield dont le texte nomme le joueur qui CHOISIT** (task-187).
 *
 * ```
 * 190.6.c. If an Ability of a Battlefield indicates that a specific player makes a choice, that player
 *          is the Ability's controller. They take responsibility for adding it to the chain if
 *          applicable and make all choices required by the ability. They and only they control the
 *          ability, regardless of who controls the Battlefield.
 * ```
 *
 * La 171 a écrit le cas « *you* » (190.6.a / 190.6.d, {@see ControlledBattlefieldShape}) ; celui-ci est
 * le cas « *the player who …* » : « *When a player plays a spell, THEY MAY give a unit THEY CONTROL here
 * +1 [M]* » (`Abandoned Hall`, que la règle cite), « *… THAT PLAYER MAY pay [1] …* » (`Ripper's Bay`),
 * « *… THEY MAY move another unit THEY CONTROL here …* » (`Star Spring`), « *… THEY MAY pay [1] to
 * [Buff] it* » (`Valley of Idols`). Le joueur nommé est celui qui a produit le FAIT (412.1).
 *
 * <a id="ce-qui-indique-un-choix"></a>
 * **Ce qui « indique qu'un joueur précis fait un choix » est lu sur la forme, une fois** : la capacité
 * est déclenchée, son effet OUVRE sur un « *may* » (383.3.a — un `optional`, ou un `cost_gated`
 * optionnel), et le joueur de ce « *may* » est celui du fait — le déclencheur dit « *a player* »
 * (`reference.role: any_player`) ou l'effet le nomme (`source` = `any_player` ou un paramètre de siège
 * de l'événement). Une capacité sans choix (« *… they draw 1* », `The Dreaming Tree` ; « *that player
 * gains 1 point* ») garde le contrôleur de la 190.6.a / 190.6.b : la règle parle d'un CHOIX.
 *
 * <a id="ils-controlent"></a>
 * **« *they control* » devient « *friendly* »** : le contrôleur de la capacité EST ce joueur, et la
 * 740.1.a lit « *friendly* » relativement à lui. La grammaire l'écrit `controllerRef: {role:
 * any_player}` (un contrôleur relatif au joueur nommé), qu'aucun lecteur de cible ne sait comparer à un
 * rang ; réécrit ici, la question de cible part au bon siège et n'admet que ses unités.
 *
 * **La réécriture n'est posée que sur un Battlefield** (le compilateur le vérifie, 190.6) : sur un
 * permanent ordinaire, le contrôleur de la capacité reste celui de la carte, et « *they control* » ne
 * dirait pas « *friendly* ». Zéro occupant au corpus hors des lieux (mesuré : `Otterpus` est la seule
 * autre carte qui écrive `any_player`, et c'est un remplacement).
 */
final class ChooserControlsShape
{
    /** La clef posée sur une capacité réécrite, lue par {@see RiftboundEffectCompiler::assertTriggerable()}. */
    public const MARK = 'controlledByPlayerOfEvent';

    private const ANY_PLAYER = 'any_player';

    private const SEAT_PARAMS = ['controller', 'chooser', 'player'];

    /**
     * @param array<string, mixed> $artifact
     *
     * @return array<string, mixed>
     */
    public static function rewrite(array $artifact): array
    {
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        foreach ($abilities as $rank => $ability) {
            if (!is_array($ability)) {
                continue;
            }

            if (self::indicatesTheChooser($ability)) {
                $ability['effect'] = self::theyAreFriendly($ability['effect']);
                $ability[self::MARK] = true;
            }

            if (self::namesEachPlayer($ability)) {
                $ability = self::eachPlayerControls($ability);
            }

            if (($ability['kind'] ?? null) === 'triggered') {
                $ability['effect'] = self::anotherThanTheEventObject($ability['effect'] ?? null);
            }

            $abilities[$rank] = $ability;
        }

        $artifact['abilities'] = $abilities;

        return $artifact;
    }

    /**
     * <a id="pour-chaque-joueur"></a>
     * **190.6.c (task-215) — « *For each player, the first time …, they …* »** (`Rakelstake`, `Black Rose
     * Sanctum`) : la capacité NOMME chaque joueur, donc celui dont le fait la déclenche la contrôle,
     * quel que soit le contrôleur du lieu — et sur un lieu non contrôlé aussi (190.6.b ne s'applique
     * pas : la capacité « *indicates a player* »). La grammaire le dit par `forEachPlayer`
     * (`ForEachPlayerFirstTime` `#pour-chaque-joueur`, CardAst 2.184) ; le joueur du fait est celui de
     * l'ÉMISSION (`any_player`) : le joueur qui a joué la carte, le contrôleur de l'unité morte
     * (`Kill::announce()`). Le rang de la 383.1 se compte alors par ce siège
     * (`RiftboundTriggerDetector` `#le-nieme-objet-filtre`).
     *
     * @param array<string, mixed> $ability
     */
    public static function namesEachPlayer(array $ability): bool
    {
        return ($ability['kind'] ?? null) === 'triggered' && ($ability['forEachPlayer'] ?? false) === true;
    }

    /**
     * @param array<string, mixed> $ability
     *
     * @return array<string, mixed>
     */
    private static function eachPlayerControls(array $ability): array
    {
        if (is_array($ability['trigger'] ?? null)) {
            $ability['trigger']['reference'] = ['role' => self::ANY_PLAYER];
        }

        $ability[self::MARK] = true;

        return $ability;
    }

    /** @param array<string, mixed> $ability */
    public static function indicatesTheChooser(array $ability): bool
    {
        $effect = is_array($ability['effect'] ?? null) ? $ability['effect'] : [];
        $kind = $effect['kind'] ?? null;

        if (($ability['kind'] ?? null) !== 'triggered'
            || !($kind === 'optional' || ($kind === 'cost_gated' && ($effect['optional'] ?? false) === true))
        ) {
            return false;
        }

        return ($ability['trigger']['reference']['role'] ?? null) === self::ANY_PLAYER
            || self::namesTheSeatOfTheFact($kind === 'optional' ? ($effect['effect'] ?? null) : ($effect['then'] ?? null));
    }

    private static function namesTheSeatOfTheFact(mixed $node): bool
    {
        $source = is_array($node) && is_array($node['source'] ?? null) ? $node['source'] : [];

        return ($source['role'] ?? null) === self::ANY_PLAYER
            || (($source['role'] ?? null) === 'event_param' && in_array($source['eventParam'] ?? null, self::SEAT_PARAMS, true));
    }

    /**
     * <a id="un-autre-que-lobjet-du-fait"></a>
     * **383.4.a — « *move ANOTHER unit they control here* »** (`Star Spring`) : la grammaire écrit
     * « *another* » `excludes: {role: self}`, la source. Sur un Battlefield, la source n'est jamais une
     * unité (199.1) : la seule unité que la phrase a déjà nommée est l'OBJET du fait (l'unité jouée), et
     * c'est elle que « *another* » met dehors (`TargetExclusion` `#lobjet-du-fait`). Réécrit sur une
     * cible d'UNITÉS seulement.
     */
    private static function anotherThanTheEventObject(mixed $node): mixed
    {
        if (!is_array($node)) {
            return $node;
        }

        if (($node['excludes'] ?? null) === ['role' => 'self'] && ($node['cardTypeIds'] ?? null) === ['unit']) {
            $node['excludes'] = ['role' => 'event_param', 'eventParam' => 'card'];
        }

        foreach ($node as $key => $value) {
            $node[$key] = self::anotherThanTheEventObject($value);
        }

        return $node;
    }

    /** `#ils-controlent` — chaque `controllerRef: {role: any_player}` de l'effet devient `controller: friendly`. */
    private static function theyAreFriendly(mixed $node): mixed
    {
        if (!is_array($node)) {
            return $node;
        }

        if (($node['controllerRef'] ?? null) === ['role' => self::ANY_PLAYER] && ($node['controller'] ?? null) === null) {
            unset($node['controllerRef']);
            $node['controller'] = 'friendly';
        }

        foreach ($node as $key => $value) {
            $node[$key] = self::theyAreFriendly($value);
        }

        return $node;
    }
}
