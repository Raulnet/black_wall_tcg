<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * <a id="une-zone-vide"></a>
 * **108.2 / 108.4 / 108.5 / 108.7 — « *if your Rune Deck is empty* »** (`Cosmic Vista`, task-215) : une zone que
 * le contrôleur de l'item possède ne porte aucune carte.
 *
 * ```
 * 108.5. Rune Deck Zones
 * ```
 *
 * Le jumeau de {@see ChampionZoneIsEmpty} (108.3), écrit pour X : la grammaire produit la même existence NIÉE
 * (`zone.owner: controller`) pour toute zone qu'un joueur possède, et le compilateur rend ce prédicat pour les
 * quatre qui ne sont pas la Champion Zone. **Sans sujet**, comme son jumeau : la zone est celle du siège qui
 * résout (« *your* », 190.6.d), jamais celle d'un objet visé.
 */
final readonly class OwnZoneIsEmpty implements BoardPredicate
{
    /** Les zones qu'un joueur possède en propre et que ce prédicat sait compter, avec leur règle. */
    public const ZONES = [
        'trash' => '108.2',
        'main_deck' => '108.4',
        'rune_deck' => '108.5',
        'hand' => '108.7',
    ];

    public function __construct(public ZoneId $zone)
    {
        if (!isset(self::ZONES[$zone->value])) {
            throw new \LogicException(sprintf('Rule 108: zone "%s" is not one a player owns here.', $zone->value));
        }
    }

    public function rule(): string
    {
        return self::ZONES[$this->zone->value] ?? '108';
    }

    public function label(): string
    {
        return $this->zone->value.'_empty';
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        $player = $game->player($seatIndex);

        return match ($this->zone) {
            ZoneId::Trash => $player->trash->count() === 0,
            ZoneId::MainDeck => $player->mainDeck->count() === 0,
            ZoneId::RuneDeck => $player->runeDeck->count() === 0,
            default => $player->hand->count() === 0,
        };
    }
}
