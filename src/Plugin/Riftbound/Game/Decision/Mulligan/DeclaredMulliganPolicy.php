<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Mulligan;

/**
 * The human decision, entering as a **declared input** rather than an interactive prompt.
 *
 * This is the AI-vs-Human configuration, and the shape is forced by what a simulation is: it must
 * replay identically from its seed. A prompt cannot be replayed — the same run would ask again and
 * could be answered differently — so a "human" policy is a list of hand positions supplied by the
 * caller, on exactly the same footing as `extraDrawsByTurn`: an assumption the caller states and
 * owns, which the layer below refuses to invent.
 *
 * **Its name carries the positions, and that is not decoration.** `declared` alone would give two
 * genuinely different strategies one label, so two measurements taken under `0,2` and under `1,3`
 * would be compared as though they answered the same question. A simulated value whose strategy
 * cannot be named is comparable to nothing, and "declared" names a family rather than a strategy.
 * `MulliganInformationRuleTest` is what caught that: the catalogue could not read `declared` back.
 *
 * **It knows no seat**, deliberately. It used to be keyed by one, and every caller built it with a
 * single entry — the setup already keys policies by seat, so carrying that inside was the
 * generality that produced the naming defect in the first place.
 */
final class DeclaredMulliganPolicy implements MulliganPolicy
{
    public const NAME = 'declared';

    /** What `name()` renders when nothing is set aside: a declared keep, not an absent decision. */
    public const NONE = 'none';

    /** @var list<int> */
    private readonly array $handIndices;

    /**
     * Declared as `array<int, int>` and not `list<int>` because that is what a caller can actually
     * hand over: these positions come from a CLI option or a stored payload, and both produce
     * gapped keys as easily as a list. Normalised here rather than trusted.
     *
     * @param array<int, int> $handIndices positions in the hand this seat sets aside
     */
    public function __construct(array $handIndices)
    {
        $this->handIndices = array_values($handIndices);
    }

    public function name(): string
    {
        return self::NAME.':'.($this->handIndices === [] ? self::NONE : implode(',', $this->handIndices));
    }

    public function decide(MulliganView $view): MulliganDecision
    {
        return new MulliganDecision($this->name(), $this->handIndices);
    }
}
