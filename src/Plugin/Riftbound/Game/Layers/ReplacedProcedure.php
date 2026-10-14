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
 * `CombatProcess`), la Draw Phase sautée (315.4 / 444, `RiftboundTurnEngine`, task-202) et tout Channel du contrôleur
 * (431, `Channel`, task-232). Une autre procédure remplacée garde le refus de sa carte, sous le nom de l'événement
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

    /**
     * <a id="channeler-plus"></a>
     * 431 / 370.1.b (task-232) — TOUT Channel du contrôleur de la source (431.4.a la phase, 431.4.b un effet) : « *channel
     * that many runes plus N exhausted rune(s) instead* » (`Seraphic Wyvern`). `$amount` vaut N, les runes de plus qui
     * entrent épuisées (431.2) APRÈS celles du Channel remplacé (`Channel` `#le-point-dinterception`).
     */
    case Channel = 'channel';

    public function rule(): string
    {
        return match ($this) {
            self::ChannelRunes => '315.3.b',
            self::ScoreFromConquerOrHold => '470.1',
            self::DrawPhase => '444.2',
            self::Channel => '431.1',
        };
    }
}
