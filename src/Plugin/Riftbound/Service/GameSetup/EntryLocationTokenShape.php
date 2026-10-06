<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **187.9 / 369.3 — « *As you play me, add the [NAME] battlefield token to the board if it's not
 * there already. If you do, I enter there* »** (task-184, `Baron Nashor`).
 *
 * ```
 * 187.9.  The Baron Pit battlefield token is a domainless battlefield token with "Units can move
 *         here from anywhere."
 * 186.    Tokens are Created on the board or the Chain and cannot exist elsewhere.
 * 369.3.  Replacement Effects that apply to a unit as it enters the Board can be identified by
 *         describing how the unit enters, or by describing a game action that occurs "as" a unit
 *         enters.
 * ```
 *
 * <a id="un-lieu-ajoute"></a>
 * ## Un Battlefield-jeton ajouté au Board, et l'unité qui y entre
 *
 * La grammaire écrit la capacité en Replacement d'ENTRÉE (`entered_board` / `self`) dont le corps
 * est la suite de deux pas qu'elle lisait déjà : créer le jeton NOMMÉ, une seule fois
 * (`onlyIfAbsent`), puis « *I enter there* ». Ce lecteur en tire le NOM du jeton, que le compilateur
 * résout en carte du corpus ({@see RiftboundTokenIdentity}) et que `PlayCard::enterTheBoard()`
 * applique : si aucun Battlefield du Board ne porte cette carte, il est ajouté (schéma 1.81,
 * [ADR 0116](../../../../../docs/adr/0116-schema-1-81-un-battlefield-ajoute-en-partie.md)) et l'unité
 * y entre au lieu de la Location choisie à l'étape 2.
 *
 * <a id="si-tu-le-fais"></a>
 * **« *If you do* » est lu à la lettre** : il porte sur l'ajout, donc une unité dont le jeton est déjà
 * sur le Board entre à la Location qu'elle a choisie (355.2.a), comme toute carte. La grammaire
 * avait écrit l'autre lecture (« le jeton est là de toute façon, l'unité y entre toujours ») en la
 * disant faute d'un nœud pour la garde ; la règle n'en tranche aucune, et la lecture retenue est
 * nommée comme écart de la task-184 plutôt que choisie en silence.
 *
 * Toute autre forme garde un refus par son nom (`replacement:entry_location_token:{détail}`).
 */
final class EntryLocationTokenShape
{
    public const PREFIX = 'replacement:entry_location_token:';

    /**
     * Cette capacité est-elle la forme « *add the X battlefield token … I enter there* » ?
     *
     * @param array<string, mixed> $ability
     */
    public static function isEntryLocationToken(array $ability): bool
    {
        $watched = is_array($ability['watchedEvent'] ?? null) ? $ability['watchedEvent'] : [];
        $replacement = is_array($ability['replacement'] ?? null) ? $ability['replacement'] : [];
        $steps = is_array($replacement['steps'] ?? null) ? $replacement['steps'] : [];

        return ($ability['kind'] ?? null) === 'replacement'
            && ($watched['events'] ?? null) === ['entered_board']
            && ($replacement['kind'] ?? null) === 'sequence'
            && is_array($steps[0] ?? null) && ($steps[0]['kind'] ?? null) === 'create_token'
            && (($steps[0]['token'] ?? [])['cardTypeIds'] ?? null) === ['battlefield'];
    }

    /**
     * Le NOM du jeton que la carte ajoute, ou un refus nommé.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function tokenNameOf(array $ability): string
    {
        $watched = is_array($ability['watchedEvent'] ?? null) ? $ability['watchedEvent'] : [];
        $steps = is_array($ability['replacement']['steps'] ?? null) ? $ability['replacement']['steps'] : [];

        if ((($watched['subject'] ?? [])['object'] ?? null) !== 'self' || ($watched['filters'] ?? []) !== []
            || ($ability['useRestriction'] ?? null) !== null
        ) {
            throw self::refuse('watched');
        }

        $create = is_array($steps[0] ?? null) ? $steps[0] : [];
        $move = is_array($steps[1] ?? null) ? $steps[1] : [];
        $name = ($create['token'] ?? [])['name'] ?? null;
        $binding = $create['bindingId'] ?? null;

        if (!is_string($name) || $name === '' || ($create['onlyIfAbsent'] ?? null) !== true || count($steps) !== 2) {
            throw self::refuse('token');
        }

        $location = (($move['toZone'] ?? [])['location'] ?? [])['reference'] ?? [];

        if (($move['effectId'] ?? null) !== 'move'
            || ((($move['target'] ?? [])['reference'] ?? [])['role'] ?? null) !== 'self'
            || ($location['role'] ?? null) !== 'target_binding'
            || ($location['targetBindingId'] ?? null) !== $binding
        ) {
            throw self::refuse('enter');
        }

        return $name;
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . $detail);
    }
}
