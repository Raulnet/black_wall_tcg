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
 * (315.3.b, `RiftboundTurnEngine`), le Gain d'un Conquer ou d'un Hold (470.1 / 473.1, `ScoreHolds` et
 * `CombatProcess`) et la Draw Phase sautée (315.4 / 444, `RiftboundTurnEngine`, task-202). Une autre procédure remplacée garde le refus de sa carte, sous le nom de l'événement
 * qu'elle regarde.
 */
enum ReplacedProcedure: string
{
    /** 315.3.b — « *The Turn Player channels 2 runes* » : le NOMBRE de runes change. */
    case ChannelRunes = 'channel_runes';

    /**
     * 470.1 / 473.1 — le GAIN du point qu'un Scoring (Conquer ou Hold) apporterait devient une pioche ; le Scoring a
     * lieu quand même (470.1, RUP5 : « *Scoring is a distinct process from Gaining Points* »), donc le Battlefield est
     * scoré (472) et ses Hold ou Conquer Abilities partent (473.2, 383.4.d.2.b — task-225 `#scorer-nest-pas-gagner`).
     */
    case ScoreFromConquerOrHold = 'score_from_conquer_or_hold';

    /**
     * 315.4 / 444.1 (task-202) — la Draw Phase du joueur, remplacée par RIEN (444.2 : « *Skipped … replaced with
     * nothing* ») : la tâche 315.4.b n'est pas accomplie, et rien de ce qui se déclencherait dessus ne se
     * déclenche (444.2.a). `$amount` vaut 0.
     */
    case DrawPhase = 'draw_phase';

    public function rule(): string
    {
        return match ($this) {
            self::ChannelRunes => '315.3.b',
            self::ScoreFromConquerOrHold => '470.1',
            self::DrawPhase => '444.2',
        };
    }
}
