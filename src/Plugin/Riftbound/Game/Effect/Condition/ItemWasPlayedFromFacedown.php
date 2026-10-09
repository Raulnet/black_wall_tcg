<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * <a id="joue-depuis-la-face-cachee"></a>
 * **811 / 419.1.a — « *if … you played this from face down* »** (task-212, `The Waters' Wage`).
 *
 * ```
 * 419.1.a. By default, a player can only Play cards from their hand or their Chosen Champion zone.
 * 811.1.b. [Hidden] is functionally short for "… you may pay [A] to hide this facedown at a battlefield you control …"
 * ```
 *
 * L'origine d'un acte de jeu est déjà portée par l'item (`ChainItem::$origin`, schéma 1.51), et c'est elle que
 * « *from face down* » compare (`TriggerOrigin` `#une-zone-et-non-un-booleen`) : rien de neuf n'est stocké. La
 * question est posée à l'item qui RÉSOUT (`Boardgame::resolvingChainItem()`, `#litem-qui-resout`) — un sort lit
 * sa propre origine pendant sa résolution, l'item étant encore sur la Chain jusqu'à sa sortie (340.1). Un item de
 * capacité n'a pas d'origine de jeu (400) : il ne satisfait rien, la stance de `TriggerOrigin::admits()` sur `null`.
 *
 * **Un fait que rien ne change pendant la résolution** : aucune instruction ne réécrit d'où la carte a été jouée,
 * ce qui permet au compilateur de garder sur lui deux branches d'un « *instead* » (`RiftboundEffectCompiler`
 * `#une-branche-a-la-place`).
 */
final readonly class ItemWasPlayedFromFacedown implements BoardPredicate
{
    public function rule(): string
    {
        return '811';
    }

    public function label(): string
    {
        return 'was_played_from_facedown';
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        $item = $game->resolvingChainItem();

        return $item !== null && $item->kind !== ChainItemKind::Ability && $item->origin === ZoneId::FacedownZone;
    }
}
