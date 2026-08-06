<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Mulligan;

use App\Plugin\Riftbound\Exception\MulliganPolicyViolationException;

/**
 * A Mulligan decision **and the name of what decided it**, which is why the two are one object.
 *
 * A simulated value whose strategy cannot be named is comparable to nothing: two runs reporting
 * different numbers would be indistinguishable from two runs of the same policy on different
 * seeds. Carrying the name inside the decision makes forgetting it impossible rather than
 * merely discouraged.
 *
 * Rule 117.1 caps the choice at two cards, and "up to" is the whole decision — 0, 1 or 2. The
 * cap is enforced here rather than trusted, because a policy is the one piece of this design
 * meant to be replaced often.
 *
 * **Range against the actual hand is not checked here**, deliberately: this object knows what
 * was decided, not what the hand held. Whoever applies it holds the hand and owes that check.
 */
final readonly class MulliganDecision
{
    /** Rule 117.1 — "A player may choose up to two cards in their hand." */
    public const MAX_SET_ASIDE = 2;

    /**
     * @param list<int> $handIndices positions in the hand, as the deciding policy saw it
     */
    public function __construct(
        public string $policyName,
        public array $handIndices,
    ) {
        if ($this->policyName === '') {
            throw new MulliganPolicyViolationException(
                'A mulligan decision must name the policy that produced it.',
                '117',
            );
        }

        $this->assertWithinCap();
        $this->assertNoRepeatAndNoNegative();
    }

    public function count(): int
    {
        return count($this->handIndices);
    }

    public function isKeep(): bool
    {
        return $this->handIndices === [];
    }

    private function assertWithinCap(): void
    {
        if (count($this->handIndices) <= self::MAX_SET_ASIDE) {
            return;
        }

        throw new MulliganPolicyViolationException(
            sprintf(
                'Policy "%s" set aside %d cards, and rule 117.1 allows up to %d.',
                $this->policyName,
                count($this->handIndices),
                self::MAX_SET_ASIDE,
            ),
            '117.1',
            $this->policyName,
        );
    }

    private function assertNoRepeatAndNoNegative(): void
    {
        if (count(array_unique($this->handIndices)) !== count($this->handIndices)) {
            throw new MulliganPolicyViolationException(
                sprintf('Policy "%s" set aside the same card twice.', $this->policyName),
                '117.1',
                $this->policyName,
            );
        }

        foreach ($this->handIndices as $index) {
            if ($index < 0) {
                throw new MulliganPolicyViolationException(
                    sprintf('Policy "%s" returned a negative hand index (%d).', $this->policyName, $index),
                    '117.1',
                    $this->policyName,
                );
            }
        }
    }
}
