<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

/**
 * Named steps within a Phase (rule 315-317) - only Beginning and Ending
 * Phases have named steps per GameStructure.json; every other phase's
 * Boardgame::$currentStep is null while that phase is active.
 */
enum Step: string
{
    case Beginning = 'beginning_step';
    case Scoring = 'scoring_step';
    case Ending = 'ending_step';
    case Expiration = 'expiration_step';
}
