<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * Why an effect moved ONE card, by the two zones of its owner it goes between ([`EffectCards`](EffectCards.php#raisons),
 * one-piece E5/4.20) — the closed list of the reasons the journal says (`Journal/EffectCardLines`).
 */
final class EffectCardReason
{
    public const string DRAW = 'draw';
    public const string SEARCH = 'search';
    public const string DISCARD = 'discard';
    public const string MILL = 'mill';
    public const string TO_HAND = 'to_hand';
    public const string TO_DECK = 'to_deck';
    public const string PLAY = 'play';
    public const string KO = 'ko';
    public const string TRASH = 'trash';
    public const string LIFE_ADD = 'life_add';
    public const string LIFE_TAKE = 'life_take';

    private const array FIELD = [ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage];

    /** The reason, or null for two zones no effect of this list moves a card between. */
    public static function of(ZoneKind $from, ZoneKind $to, string $card, EffectVerbs $verbs): ?string
    {
        $field = in_array($from, self::FIELD, true);

        return match (true) {
            ZoneKind::Deck === $from && ZoneKind::Hand === $to => $verbs->designates($card) ? self::SEARCH : self::DRAW,
            ZoneKind::Hand === $from && ZoneKind::Trash === $to => self::DISCARD,
            ZoneKind::Deck === $from && ZoneKind::Trash === $to => self::MILL,
            ZoneKind::Life === $from && ZoneKind::Trash === $to => self::TRASH,
            ZoneKind::Life === $from && ZoneKind::Hand === $to => self::LIFE_TAKE,
            ($field || ZoneKind::Trash === $from) && ZoneKind::Hand === $to => self::TO_HAND,
            $field && ZoneKind::Trash === $to => $verbs->which($card, [self::KO, self::TRASH]),
            ZoneKind::Deck === $to => self::TO_DECK,
            ZoneKind::Life === $to => self::LIFE_ADD,
            ZoneKind::Character === $to || ZoneKind::Stage === $to => self::PLAY,
            default => null,
        };
    }
}
