<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * A stored state the engine does not read: a contract version it does not know, or a payload that is not one of that
 * version ([`GameStateVersion::read()`](GameStateVersion.php#relecture)). One exception for every refusal, so that the
 * caller that resumes a game names it without knowing which class of the state refused.
 */
final class UnreadableState extends \UnexpectedValueException
{
}
