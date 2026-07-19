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
 * the aggregate "on the board" concept (rule 171/478.4), not a zone a card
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
     * Rule 189-ish visibility split used throughout the rules text (e.g.
     * rule 478.3-area zone descriptions in GameStructure.json): whether the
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
