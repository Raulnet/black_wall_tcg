<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **Le MOMENT qu'une poche fléchée borne** — la troisième sorte de borne, à côté de l'action et
 * des types (schéma CardAst 2.161, [ADR 0062](../../../../../docs/adr/0062-schema-cardast-2-161-une-representation-pour-deux-grammaires.md)).
 *
 * ```
 * 308.  Showdown
 * ```
 *
 * Une seule valeur, celle que le corpus imprime : `Scorn of the Moon` (unl-197-219 ×3) écrit
 * « *Spend this Energy only **during showdowns*** ». Un vocabulaire fermé d'une valeur plutôt
 * qu'un booléen, pour la raison de `ActivationRestriction` : une seconde fenêtre (un Combat, une
 * phase) se nommerait ici sans qu'aucun lecteur change de forme.
 *
 * **La relecture d'un snapshot LÈVE sur un identifiant inconnu** (`from()`), la stance de
 * `RestrictedPermission` et de `SuspensionStage` : une poche qu'un moteur plus récent sait borner
 * ne doit jamais se relire comme une poche libre — ce serait de l'Energy dépensable que la carte
 * interdit.
 */
enum PurposeWindow: string
{
    case Showdown = 'showdown';
}
