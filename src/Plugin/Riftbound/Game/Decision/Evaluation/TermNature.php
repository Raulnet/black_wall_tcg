<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

/**
 * **Les trois natures d'un terme** — guideline §6.1 : « *Trois natures, et une frontière : une feature est une lecture,
 * un poids est une opinion* » (RFT-IA-004). La nature dit d'où un terme tire sa valeur, et donc ce qu'il a le droit de
 * lire ({@see EvaluationTerm::inputs()}).
 */
enum TermNature: string
{
    /**
     * Une lecture d'état fondée sur une règle, en différence « moi moins lui », exacte
     * ({@see \App\Plugin\Riftbound\Game\Decision\Scoring\StateReading}).
     */
    case Stock = 'stock';

    /** La variation d'un stock entre deux états de l'historique sur une fenêtre, en classes ({@see Flow}). */
    case Flow = 'flow';

    /** Un terme dérivé par l'évaluateur depuis les lectures, la plage et le Playbook, en classes. */
    case System = 'system';
}
