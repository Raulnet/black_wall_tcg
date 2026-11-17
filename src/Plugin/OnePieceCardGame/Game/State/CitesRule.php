<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * A closed vocabulary value that says which rule of the Règles complètes founds it.
 *
 * Every enum of the engine implements it, and `RuleCitationTest` reads the rulebook through the plugin's own parser to
 * check that each number cited exists — a number is written WITH DOTS (ADR 0183), never the PDF's dashes.
 */
#[Draft]
interface CitesRule
{
    /** The number of the rule this value comes from, dotted, as the rulebook prints it (`3.7`, `4.4.1.1`). */
    public function rule(): string;
}
