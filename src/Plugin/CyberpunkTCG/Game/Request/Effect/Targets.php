<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="le-port"></a>
 * The port a target choice reads its candidates by — cyberpunk E8/1.8: the pieces the node of a role (`actor`,
 * `target`, `object`) of the instruction asked about can designate in a state, IN THE ORDER WRITTEN.
 *
 * <a id="ordre"></a>
 * **The order written** (ADR 0698: `baseline` takes the first): the pieces of the effect's controller first, then its
 * rival's — the board read from the side of the player whose effect it is (10.1.6) —; within a seat, the areas in the
 * order the instruction names them (`from`, then the areas of the type, `ZoneKind` order), and within an area its own
 * order (`ZoneKind#ordre`: the top of a pile, the left-most Legend); pieces met by an earlier instruction (`source`)
 * in the order that instruction met them. A preference would be a strategy; this is only a reading order.
 *
 * {@see PrintedTargets} implements it on what it reads, and throws {@see UnreadTarget} on any other form: a fiche that
 * executes a verb (2.14 to 2.22) widens it for the targets of that verb, never by answering « none ».
 */
interface Targets
{
    public function candidates(GameState $state, Asked $asked, string $role): Candidates;
}
