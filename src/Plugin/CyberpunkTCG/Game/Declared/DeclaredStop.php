<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Declared;

/** Why a declared game stopped where it did — cyberpunk E8/2.4. */
enum DeclaredStop: string
{
    /**
     * Nothing is imposed and no answer the engine plays is asked: the Main Phase is open (8.8) and nothing more is
     * declared for it — only some of its actions are played (E8/2.7, `Turn\TurnAnswers::playsAny()`) —, or the game is
     * over.
     */
    case Reached = 'reached';
    /** A seat is asked and its declared answers are spent: the POSITION a declaration writes when it stops early. */
    case Waiting = 'waiting';
    /** A declared answer is not in the offer: the rule refused it, as it refuses a human's. */
    case Refused = 'refused';
}
