<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * 5.3: a game area is « public » or « hidden ».
 *
 * A face-down card in a PUBLIC area is not publicly known either (5.3.1.2) — that is a fact of the card
 * (`CardInstance::$faceUp`), not of the area. Who may see what is the projection by seat (fiche 4.3), not the state.
 */
enum Visibility: string
{
    case Public = 'public';
    case Hidden = 'hidden';
}
