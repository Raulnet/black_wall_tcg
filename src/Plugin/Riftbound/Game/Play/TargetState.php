<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\CardInstance;

/**
 * **Un ÉTAT que la candidate doit porter** — le sixième critère de {@see TargetRequirement}.
 *
 * <a id="un-etat-nest-pas-une-caracteristique"></a>
 * ## Pourquoi un enum et pas un booléen par état
 *
 * Le corpus écrit « *a stunned enemy unit* » (423.1.a) et « *an exhausted unit* » (414.1) dans le
 * **même** champ `filter.namedConditions`, avec la même grammaire, et un lecteur qui porterait un
 * booléen par nom en aurait autant que le dictionnaire en contient — dont vingt qu'aucune carte ne
 * pose sur un filtre de cible. Une valeur par occupant **mesuré**, et pas une de plus : c'est la
 * discipline de {@see TargetTag} `#minuscule` et de {@see TargetController} `#absence`.
 *
 * <a id="ce-quil-ny-a-pas"></a>
 * ## Les trois voisins NOMMÉS et non ajoutés
 *
 * `is_buffed` (704), `is_empowered` (441) et `is_token` (179) sont des états binaires du même
 * genre, **stockés sur `CardInstance` comme ces deux-là**, et chacun a déjà un lecteur écrit
 * ailleurs (`.agent/plateau.md#unite-blessee`). Aucun n'occupe un filtre de **cible** aujourd'hui
 * — ils vivent sur un filtre de passive (`is_buffed` ×2 sur `Lee Sin, Centered`, `is_token` ×1 sur
 * `Soul Shepherd`), que cette classe ne sert pas. Les ajouter ici écrirait un champ que rien ne
 * remplit ; ils restent refusés **par leur nom** (`filter:namedConditions:is_buffed`), ce qui les
 * garde comptés.
 *
 * <a id="binaire-des-deux-cotes"></a>
 * ## Les deux valeurs sont des états STOCKÉS, jamais dérivés
 *
 * La 423.1.a écrit « *Stunned is a binary state* » et la 414.1 fait de l'épuisement la même chose :
 * les deux sont des champs de {@see CardInstance}, posés et retirés par un geste nommé, et aucune
 * couche de la 477 ne les recalcule. C'est ce qui rend {@see admits()} sûre — elle **lit**, elle ne
 * résout rien, donc elle ne peut pas se retrouver dans le point fixe de la 476.
 */
enum TargetState: string
{
    /** 423.1.a — « *Stunned is a binary state. A Unit is Stunned or it isn't.* » */
    case Stunned = 'is_stunned';

    /** 414.1 — l'objet est Exhausted (couché), l'autre binaire que le plateau stocke. */
    case Exhausted = 'is_exhausted';

    /** La règle qui fonde cet état comme critère de désignation. */
    public function rule(): string
    {
        return match ($this) {
            self::Stunned => '423.1.a',
            self::Exhausted => '414.1',
        };
    }

    /**
     * Cette candidate porte-t-elle l'état ?
     *
     * **La lecture est celle du plateau COURANT** : ni l'un ni l'autre n'est snapshotté, donc une
     * unité qui cesse d'être Stunned entre l'offre et la résolution cesse d'être une candidate —
     * la stance de `CostModifier` `#derive-jamais-stocke`, appliquée à un critère de cible.
     */
    public function admits(CardInstance $instance): bool
    {
        return match ($this) {
            self::Stunned => $instance->isStunned(),
            self::Exhausted => $instance->isExhausted(),
        };
    }
}
