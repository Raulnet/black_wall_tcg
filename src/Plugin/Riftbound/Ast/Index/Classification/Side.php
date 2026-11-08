<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

use App\Plugin\Riftbound\Ast\Index\InteractionIndexBuilder;

/**
 * **Le côté d'une action** — « *mes permanents ou les siens* » (`docs/etude/variables.md`, ch. 5). Il nomme ; il
 * ne classe aucune carte (E2 2.3).
 *
 * <a id="regle-du-builder"></a>
 * ## La règle est celle d'`InteractionIndexBuilder`, et `either` est une réponse
 *
 * Le côté se dérive de ce que le nœud ÉCRIT, jamais d'une supposition :
 *
 * - le **filtre de contrôleur de la cible** (`target.filter.controller`) — `friendly` → `self`, `enemy` →
 *   `opponent` ; la 355.9.b fait de « *enemy unit* » et « *unit you control* » des restrictions de cible, et le
 *   contrôle est la 188 ;
 * - le **propriétaire d'une zone nommée** (`zone.owner.role`) — `controller` → `self`, `all_opponents` →
 *   `opponent` ; le propriétaire est la 127 ;
 * - **tout le reste sort en `either`** : un filtre absent, `each_player`, un binding non résolu. Un côté qu'on ne
 *   sait pas nommer n'est pas le sien par défaut — **jamais `self` par défaut**.
 *
 * Les trois valeurs sont celles que le builder écrit déjà dans ses clefs de zone (`zone:self:trash`,
 * {@see InteractionIndexBuilder::SIDE_EITHER}) : un test le tient.
 *
 * <a id="ferme"></a>
 * ## Fermé
 *
 * Ajouter un cas (un côté « coéquipier » le jour d'un mode à plus de deux) est une **montée de version de l'index
 * général** (section `classification`, E2 1.5).
 */
enum Side: string
{
    /** Le joueur qui agit : `friendly`, `role: controller` — 188, 127. */
    case Own = 'self';

    /** Son adversaire : `enemy`, `role: all_opponents` — 188, 127. */
    case Opponent = 'opponent';

    /** Aucun côté écrit : l'un ou l'autre, jamais `self` par défaut — 355.9.b ne restreint rien. */
    case Either = 'either';

    /** La règle qui fonde le côté — un numéro de `document/RULES_INDEX.md`. */
    public function rule(): string
    {
        return match ($this) {
            self::Own, self::Opponent => '188',
            self::Either => '127',
        };
    }
}
