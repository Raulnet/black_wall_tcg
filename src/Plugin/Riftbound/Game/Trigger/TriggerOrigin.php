<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **420.1.a / 811 — D'OÙ la carte est partie, lu comme une CIRCONSTANCE d'un déclenchement.**
 *
 * ```
 * 420.1.a.  By default, a player can only Play cards from their hand or their Chosen Champion zone.
 * 811.1.b.  … Beginning on the next turn, this gains [Reaction] and you may play this, ignoring its
 *           base cost.
 * 383.2.a.  The Trigger Condition … may include restrictions.
 * ```
 *
 * <a id="deux-mots-un-fait"></a>
 * ## `facedown` et `hidden` sont DEUX IMPRESSIONS DU MÊME FAIT, et elles ne fusionnent pas ici
 *
 * `Gold Rush` (sfd-121-221) imprime « *When you play a card **from face down*** » et
 * `Ravenous Flock` (ogn-167-298) « *When you play a card **from [Hidden]*** » : deux façons
 * d'écrire une seule zone (811), que la grammaire garde séparées **exprès** — le `$comment` du
 * schéma le dit, collapser deux impressions en une valeur ferait perdre quelle tournure un Set
 * emploie. Le moteur, lui, répond à la **règle** : les deux cases ci-dessous admettent exactement
 * la `FacedownZone`, et c'est `admits()` qui porte cette égalité plutôt que le vocabulaire.
 *
 * <a id="not-hand-nest-pas-une-union"></a>
 * ## `not_hand` n'est PAS l'union des deux autres
 *
 * « *When you play a card from anywhere other than your hand* » (`Heart of the Tempest`,
 * ven-197-166 et ven-155-166) est écrit **en négatif**, et les quatre origines que ce moteur sait
 * produire y répondent toutes sauf une : le Trash (829, task-65), la Champion Zone (108.3.d), le
 * Bannissement (428, task-94) et la face cachée (811). La lire comme « facedown ou hidden » ferait
 * taire une Legend sur un `[Flow]`, c'est-à-dire **moins** que la carte.
 *
 * <a id="une-zone-et-non-un-booleen"></a>
 * ## Ce qui est comparé est une `ZoneId`, jamais un drapeau
 *
 * L'origine d'un acte de jeu est déjà un vocabulaire fermé — `ChainItem::$origin` (420.1.a), que la
 * 1.51 porte à cinq valeurs —, donc la circonstance se lit sur elle. Un booléen `fromFacedown` posé
 * à côté aurait fait deux champs pour une question, ce que le ⚖️ n°2 de la task-135 écarte
 * nommément.
 */
enum TriggerOrigin: string
{
    /** 811 — « *from face down* » (`Gold Rush`, `Edge of Night`, `Katarina, Reckless`…). */
    case Facedown = 'facedown';

    /** 811 — « *from [Hidden]* », la même zone sous l'autre impression (`#deux-mots-un-fait`). */
    case Hidden = 'hidden';

    /** 420.1.a — « *from anywhere other than your hand* » (`#not-hand-nest-pas-une-union`). */
    case NotHand = 'not_hand';

    /**
     * **Cette origine-là satisfait-elle la restriction ?**
     *
     * `null` ne satisfait rien, et c'est la 359.3.e.6 sous une autre forme (la stance de
     * `EmittedEvent::concerns()`) : un fait dont on ne sait pas nommer l'origine ne remplit aucune
     * circonstance plus précise qu'« aucune ». Le cas n'a **aucun occupant** — tout item de carte
     * porte son origine (420.1.a) —, et il est écrit pour le jour où un cri de `card_played`
     * viendrait d'ailleurs.
     */
    public function admits(?ZoneId $origin): bool
    {
        if ($origin === null) {
            return false;
        }

        return match ($this) {
            self::Facedown, self::Hidden => $origin === ZoneId::FacedownZone,
            self::NotHand => $origin !== ZoneId::Hand,
        };
    }
}
