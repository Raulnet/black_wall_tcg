<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Declared;

/** Why a declared game stopped where it did — cyberpunk E8/2.4. */
enum DeclaredStop: string
{
    /** Nothing is imposed and nobody is asked: the setup is over, the first turn begun (8.2.1). */
    case Reached = 'reached';
    /** A seat is asked and its declared answers are spent: the POSITION a declaration writes when it stops early. */
    case Waiting = 'waiting';
    /** A declared answer is not in the offer: the rule refused it, as it refuses a human's. */
    case Refused = 'refused';
}
