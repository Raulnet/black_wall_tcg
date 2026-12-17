<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Parity;

/**
 * What one request of the harness came to (cyberpunk E11/1.6): the bytes compared and equal, the route not migrated
 * yet (`501`, a named answer of the service, never an error), or a gap — compared and different, or an answer that
 * is none of the contract's (`422` where PHP accepted, an `error` form).
 */
enum ParityOutcome
{
    case Same;
    case NotMigrated;
    case Gap;
}
