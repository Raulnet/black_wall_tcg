<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Ability\EffectKind;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\PrintedTargets;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\TargetForms;

/**
 * <a id="compter"></a>
 * The pieces a condition or a cost names, counted now — cyberpunk E8/2.20: « you control 2 or more Gigs with 8+
 * value »,
 * « a friendly d4 is a min Gig », « for each Unit in your trash ». The node is read as a target of the effect
 * resolving (or standing, {@see \App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Standing}): the same
 * {@see PrintedTargets} a choice offers, so a piece counted is a piece an instruction could choose.
 */
final class Counting
{
    /** What of this node the counting does not read, `null` when all of it is read. */
    public static function unread(mixed $node): ?string
    {
        if (!\is_array($node)) {
            return 'no piece named';
        }

        return TargetForms::unread(self::described($node), true);
    }

    /** @param array<mixed> $node the pieces described, as a target */
    public static function count(Resolving $context, array $node): int
    {
        return \count(self::pieces($context, $node));
    }

    /**
     * The designations of the pieces described, in the order of the areas.
     *
     * @param array<mixed> $node
     *
     * @return list<string>
     */
    public static function pieces(Resolving $context, array $node): array
    {
        $instruction = new Effect(EffectKind::Instruction, (string) ($node['text'] ?? ''), fields: [
            'target' => self::described($node),
        ]);

        return (new PrintedTargets($context->cards))->candidates(
            $context->state,
            Designated::asked($context, $instruction, $context->resolution->next),
            'target',
        )->designations;
    }

    /**
     * The node as a target: its quantifier and count say how many, not which (« 2 or more Gigs »).
     *
     * @param array<mixed> $node
     *
     * @return array<string, mixed>
     */
    private static function described(array $node): array
    {
        $described = [];
        foreach ($node as $key => $value) {
            if (!\in_array($key, ['quantifier', 'count'], true)) {
                $described[(string) $key] = $value;
            }
        }

        return $described;
    }
}
