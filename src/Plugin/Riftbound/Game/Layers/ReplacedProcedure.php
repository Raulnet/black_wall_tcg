<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **369.1 / 370.1.b — une procédure du jeu qu'une passive du Board REMPLACE** (task-195), en vocabulaire fermé.
 *
 * ```
 * 370.1.b. When a Replacement Effect applies, it replaces the qualifying event with one or more Game Actions
 *          or events, or the qualifying instruction with another instruction.
 * ```
 *
 * Une valeur par procédure dont le moteur possède le site, et pas une de plus : la tâche de la Channel Phase
 * (315.3.b, `RiftboundTurnEngine`) et le Score d'un Conquer ou d'un Hold (468.1 / 471.2, `ScoreHolds` et
 * `CombatProcess`). Une autre procédure remplacée garde le refus de sa carte, sous le nom de l'événement
 * qu'elle regarde.
 */
enum ReplacedProcedure: string
{
    /** 315.3.b — « *The Turn Player channels 2 runes* » : le NOMBRE de runes change. */
    case ChannelRunes = 'channel_runes';

    /** 468.1 / 471.2 — scorer 1 point d'un Conquer ou d'un Hold : le point devient une pioche. */
    case ScoreFromConquerOrHold = 'score_from_conquer_or_hold';

    public function rule(): string
    {
        return match ($this) {
            self::ChannelRunes => '315.3.b',
            self::ScoreFromConquerOrHold => '468.1',
        };
    }
}
