<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Mulligan;

/**
 * Sets nothing aside — rule 117.1's "up to two" exercised at zero.
 *
 * Not a placeholder. It is the **control**, and it has two jobs no other policy can do.
 *
 * It is the only decision that reproduces the state setup produced when it stopped before rule
 * 117, so it is the non-regression guard for everything that existed before the mulligan did:
 * running it must leave the hand, both decks and their order exactly as rule 116 left them.
 *
 * And it is the baseline the others are read against. "This policy gains 6 points" is
 * meaningless without saying over what; over *keeping*, it means something, and it is the one
 * comparison every player actually faces.
 */
final class KeepHandPolicy implements MulliganPolicy
{
    public const NAME = 'keep';

    public function name(): string
    {
        return self::NAME;
    }

    public function decide(MulliganView $view): MulliganDecision
    {
        return new MulliganDecision(self::NAME, []);
    }
}
