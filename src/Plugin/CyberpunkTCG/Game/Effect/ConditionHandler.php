<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

/**
 * <a id="une-condition"></a>
 * What checks ONE test of a condition — cyberpunk E8/2.12, registered in {@see Handlers} by its `test` (`compare`,
 * `control`, `is`…): a condition is checked when its part resolves (10.3.3, 10.15.1, 10.16.1.1), never stored.
 *
 * `unread()` names a form of the test it does not read (`null` when it reads this node whole), as
 * {@see VerbHandler::unread()} does; `holds()` reads the state and what the effect bound.
 */
interface ConditionHandler
{
    public function test(): string;

    /** @param array<string, mixed> $condition the CardAst node as is */
    public function unread(array $condition): ?string;

    /** @param array<string, mixed> $condition */
    public function holds(Resolving $context, array $condition): bool;
}
