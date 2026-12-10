<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State\Effect;

/**
 * The moment within its duration an effect applies at (`while` of the CardAst): the ids of
 * `Resources/Dictionary/durations.json` of category `while` — while attacking (9.5), while fighting (11.4.2.1). A test
 * holds the cases equal to the dictionary's ids.
 */
enum EffectWhile: string
{
    case WhileAttacking = 'while_attacking';
    case WhileFighting = 'while_fighting';
}
