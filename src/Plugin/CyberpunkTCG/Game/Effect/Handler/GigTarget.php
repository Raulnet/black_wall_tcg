<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\GigValues;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\TargetSpan;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;

/**
 * <a id="un-gig"></a>
 * The ONE Gig a role of a verb of the Gigs designates — cyberpunk E8/2.16: a die the seat chooses (« a Gig », « a
 * friendly Gig », « another Gig » — one, a `TargetSpan` of 1) or the die an antecedent's binding names (« increase
 * it », `ref`). Any other form is named unread — « a player's Gig » (Padre: Man of the Cross), whose CardAst carries no
 * quantifier and no count, so that how many it designates is not written.
 */
final class GigTarget
{
    private const array REFS = ['it', 'that', 'them'];

    public static function unread(Effect $node, string $role): ?string
    {
        $target = Designated::role($node, $role);
        if (null === $target) {
            return sprintf('%s: its %s', $node->verb, $role);
        }
        if (isset($target['ref'])) {
            return \in_array($target['ref'], self::REFS, true)
                ? null
                : sprintf('%s: its %s « %s »', $node->verb, $role, (string) ($target['text'] ?? '?'));
        }
        $span = TargetSpan::of($target);
        if (['gig'] !== ($target['types'] ?? null) || null === $span || 1 !== $span->max) {
            return sprintf('%s: its %s « %s », not one Gig', $node->verb, $role, (string) ($target['text'] ?? '?'));
        }

        return null;
    }

    /** @return array{0: int, 1: GigDie}|null the seat whose Gig area holds the die, and the die; `null` for none */
    public static function die(Resolving $context, Effect $node, string $at, string $role): ?array
    {
        $chosen = GigValues::chosen(Designated::asked($context, $node, $at), $role);

        return null === $chosen ? null : GigValues::located($context->state, $chosen);
    }
}
