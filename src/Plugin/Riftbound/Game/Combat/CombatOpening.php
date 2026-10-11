<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Combat;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **466.1 — les DEUX voies d'ouverture d'un Combat, un seul fait** (task-225, ⚖️ n°1 tranché en A).
 *
 * ```
 * 466.1.  Combat will open in one of two ways: when a Combat and Showdown are staged at the same
 *         Battlefield and the turn player initiates the Showdown; or when the turn is in a Showdown
 *         Open State and a Combat is staged at the Battlefield where the current Showdown is ongoing.
 * 466.2.c.1. The Attacker is the player whose unit(s) applied the Contested status.
 * 466.2.c.2. The Defender is the player who did not apply the Contested status.
 * ```
 *
 * La première voie est `CombatProcess::open()`, la seconde la promotion du Cleanup (323.13,
 * `Cleanup::showdownBecomesCombat()`). Un `combat_opened` qui se tairait pour une voie sur deux serait
 * un fait à moitié vrai, d'où cet émetteur partagé : la **source** est le carton du Battlefield (107.2),
 * les **participants** sont les unités présentes relues au moment de l'ouverture, le **siège** est celui
 * qui conteste (190.3.a.1) — l'Attacker de la 466.2.c.1.
 *
 * Ni stateful ni service : ce que les deux voies partagent est une lecture du plateau et un cri, et
 * le Cleanup ne peut pas dépendre de `CombatProcess`, qui dépend de lui.
 */
final class CombatOpening
{
    /**
     * 466.2.c.2 — le Defender : le siège présent qui n'a pas appliqué Contested, `null` s'il n'y en a
     * aucun (la 463.2 rend ce cas réel entre le staging et l'ouverture).
     */
    public static function defenderOf(Battlefield $battlefield, int $contester, ?PrintedCharacteristics $printed): ?int
    {
        foreach ($battlefield->occupyingSeats($printed) as $seat) {
            if ($seat !== $contester) {
                return $seat;
            }
        }

        return null;
    }

    /**
     * 344 / 466.1 — crie l'ouverture : `combat_opened` pour un Combat, `showdown_started` pour un
     * Non-Combat Showdown (la 343.1 les met dans le même Showdown State, la 344 les distingue par leur
     * cause).
     */
    public static function announce(Boardgame $game, Battlefield $battlefield, int $contester, bool $asCombat): void
    {
        $game->emit(new EmittedEvent(
            $asCombat ? GameEvent::CombatOpened : GameEvent::ShowdownStarted,
            $contester,
            $battlefield->card->instanceId,
            array_map(
                static fn (CardInstance $unit): string => $unit->instanceId,
                $battlefield->units->cards(),
            ),
        ));
    }
}
