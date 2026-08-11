<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Zone;

/**
 * Rule 415 — Readying, and rule 315.1.b's use of it: "The Turn Player readies all Game Objects
 * they control that are able to be readied."
 *
 * **"On the board" is the whole difficulty of this class, and the rules do not spell it out per
 * zone.** 415.1 says Readying marks a non-spell Game Object *on the board*; a card in a hand, a
 * deck or a trash has no orientation to rotate, so it is not a candidate — not because it is
 * "excluded", but because the state does not exist for it. The on-board zones a player owns are
 * therefore the three this class walks (Base, Legend Zone, Champion Zone), plus the Battlefields
 * they Control, which are Game Objects too (a Battlefield IS a card, per GameStructure.json).
 * Hand/Main Deck/Rune Deck/Trash/Banishment are left alone deliberately.
 *
 * **415.1.c makes this idempotent by rule**: "If a Unit is instructed to be Readied while it is
 * already Ready, nothing additional happens." So the filter on `isExhausted()` is not an
 * optimisation — it is what makes the returned list mean "what this actually changed", which is
 * what a snapshot's reader and the turn's narration both need. Readying everything blindly would
 * report a full board every turn and say nothing.
 */
final class ReadyAll
{
    /**
     * @return list<string> the instanceIds actually readied, in zone order — empty is the normal
     *                      answer on a board where nothing was exhausted
     */
    public function controlledBy(Boardgame $game, int $playerIndex): array
    {
        $player = $game->player($playerIndex);
        $readied = [];

        foreach ([$player->base, $player->legendZone, $player->championZone] as $zone) {
            /* @var Zone $zone */
            foreach ($zone->cards() as $card) {
                $readied = [...$readied, ...$this->ready($card)];
            }
        }

        // Rule 188/190: Control, not ownership — a Battlefield readies for whoever controls it
        // now, which combat will change and ownership never does.
        foreach ($game->battlefields() as $battlefield) {
            if ($battlefield->controllerIndex() === $playerIndex) {
                $readied = [...$readied, ...$this->ready($battlefield->card)];
            }
        }

        return $readied;
    }

    /**
     * @return list<string>
     */
    private function ready(CardInstance $card): array
    {
        if (!$card->isExhausted()) {
            return [];
        }

        $card->setExhausted(false);

        return [$card->instanceId];
    }
}
