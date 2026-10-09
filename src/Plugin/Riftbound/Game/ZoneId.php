<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

/**
 * Mirrors CardAst.schema.json's ZoneId enum exactly (same 13 values, same
 * names) - deliberately the SAME closed vocabulary on both sides rather than
 * two competing enumerations of the same rule concept (PROJECT_GUIDELINES.md
 * principle 2: "vocabulaire fermé, jamais de texte libre"). A CardAst
 * ZoneRefNode's zoneId string and a runtime Zone's id should always be
 * comparable without translation.
 *
 * Rule grounding (§4 of GameStructure.json, itself derived from the rules
 * text): each value corresponds to one of the zones listed there. 'board' is
 * the aggregate "on the board" concept (rule 107), not a zone a card
 * literally sits "in" on its own - included here because ZoneRefNode already
 * needed it as a target-zone value (e.g. "play area").
 */
enum ZoneId: string
{
    case Hand = 'hand';
    case MainDeck = 'main_deck';
    case RuneDeck = 'rune_deck';
    case Base = 'base';
    case BattlefieldZone = 'battlefield_zone';
    case Battlefield = 'battlefield';
    case FacedownZone = 'facedown_zone';
    case LegendZone = 'legend_zone';
    case Chain = 'chain';
    case Trash = 'trash';
    case ChampionZone = 'champion_zone';
    case Banishment = 'banishment';
    case Board = 'board';

    /**
     * The visibility split of rule 128 (Privacy), restated per zone (e.g.
     * rule 108.7.c for the Hand, 108.4.e for the Main Deck): whether the
     * zone's CONTENTS (not just its count) are visible to all players.
     * Hand is Private (contents hidden, count public); MainDeck/RuneDeck are
     * Secret (order hidden); FacedownZone is Private. Everything else is
     * Public Information per GameStructure.json's own per-zone
     * "visibility" field.
     */
    public function isPubliclyVisible(): bool
    {
        return match ($this) {
            self::Hand, self::MainDeck, self::RuneDeck, self::FacedownZone => false,
            default => true,
        };
    }

    /**
     * Rule 106's split, restated: is this zone part of **The Board** (107) or a **Non-Board Zone**
     * (108)?
     *
     * Read straight off the two rules rather than guessed, because several values sit where
     * intuition puts them on the wrong side: the **Champion Zone** is Non-Board (108.3) while the
     * **Legend Zone** is Board (107.4), and the **Chain** is Non-Board (328) even though a card
     * played from hand is very visibly "in play" while it is there.
     *
     * The distinction is not cosmetic — 124 makes a Game Object that crosses this line a **new
     * object**, clearing damage, counters and granted keywords (124.1), and 359.3.e.2 makes a
     * target that crossed it illegal. Anything that asks "is this still the thing I was pointed
     * at?" asks this question.
     */
    public function isOnBoard(): bool
    {
        return match ($this) {
            // 107.1 Bases, 107.2 Battlefield Zone, 107.3 Facedown Zones, 107.4 Legend Zone.
            self::Base, self::BattlefieldZone, self::Battlefield, self::FacedownZone, self::LegendZone => true,
            // 107 as the aggregate "on the board" concept this enum's docblock describes.
            self::Board => true,
            // 108.1 Chain, 108.2 Trashes, 108.3 Champion Zones, 108.4/108.5 the decks,
            // 108.6 Banishments, 108.7 the Hand.
            self::Chain, self::Trash, self::ChampionZone, self::MainDeck, self::RuneDeck,
            self::Banishment, self::Hand => false,
        };
    }

    /**
     * Whether this zone exists once per player (true) or once for the whole
     * Boardgame (false, e.g. the shared Battlefield Zone / Chain).
     */
    public function isPerPlayer(): bool
    {
        return match ($this) {
            self::BattlefieldZone, self::Chain, self::Board => false,
            default => true,
        };
    }
}
