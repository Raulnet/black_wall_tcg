<?php

declare(strict_types=1);

namespace App\Core\Session\Entity;

/**
 * Where a session is in its life, as opposed to where the *game* is — which is
 * a question only the snapshots answer, and only the plugin can read.
 *
 * Three states and no more, because these are the only three the Core can tell
 * apart without interpreting a payload it does not own: a session that has been
 * set up but never played, one being played, one that ended. Anything finer
 * (which phase, whose turn) is in `GameSnapshot::$state` and belongs to the
 * game plugin.
 */
enum SessionStatus: string
{
    /**
     * Setup ran and produced snapshot 0; no turn has been taken.
     *
     * This is the terminal state of the current work: `riftbound:game:init`
     * stops after rule 116 (each player draws 4) and deliberately before rule
     * 117's Mulligan, which is a player decision and has nothing yet to make
     * it. A session sitting here is complete for what it claims to be, not
     * half-written.
     */
    case Setup = 'setup';

    case InProgress = 'in_progress';

    case Finished = 'finished';
}
