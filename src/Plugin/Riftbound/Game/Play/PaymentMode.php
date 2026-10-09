<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * Comment on paie le coût d'une capacité `[Add]` pour en tirer des ressources — vocabulaire fermé
 * sur les deux coûts que `AddAbilities` sait honorer.
 *
 * | Mode | Ce qu'on paie | Règle |
 * |---|---|---|
 * | `Exhaust` | épuiser la carte | 164.2.a pour une rune, le texte de la carte pour un Gear |
 * | `Recycle` | la carte elle-même, au fond du Rune Deck | 164.2.b, 417.1.b |
 *
 * **Les valeurs sont celles des verbes déjà employés** par `RiftboundTurnActions` (`add:exhaust:…`,
 * `add:recycle:…`), pour qu'un journal de partie n'ait pas deux mots pour le même geste selon
 * qu'il a été fait à la main ou en payant une carte.
 */
enum PaymentMode: string
{
    /** 164.2.a / 416.1 — la carte doit être prête, et elle ne le sera plus. */
    case Exhaust = 'exhaust';

    /** 164.2.b / 417.1.b — la rune quitte le plateau pour le fond de son Rune Deck. */
    case Recycle = 'recycle';
}
