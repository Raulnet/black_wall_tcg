<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;

/**
 * <a id="un-verbe"></a>
 * What executes ONE verb of an instruction — cyberpunk E8/2.12, registered in {@see Handlers}: the register of the
 * engine declares the verb executed because a handler for it is registered (`Coverage\EngineCapabilities::declared()`).
 *
 * - `unread()` — `null` when it reads every field of this node, else what it does not read, named: the register keeps
 *   a line with such a node executed only if it reads it (`Handlers::unread()`), the guard test sweeps the corpus;
 * - `roles()` — the roles of the node (`actor`, `target`, `object`) the seat CHOOSES before it resolves, in that order
 *   (10.32): the executor asks each `choose_targets` (1.8) and writes the answer at `{at}.{role}`;
 * - `resolve()` — the instruction at `$at` done: the state it leaves, the binding it writes at its own place when it
 *   took place (an instruction that did nothing writes none, `if_you_do` reads that absence), what it showed.
 */
interface VerbHandler
{
    public function verb(): string;

    public function unread(Effect $node): ?string;

    /** @return list<string> */
    public function roles(Effect $node): array;

    public function resolve(Resolving $context, Effect $node, string $at): Resolved;
}
