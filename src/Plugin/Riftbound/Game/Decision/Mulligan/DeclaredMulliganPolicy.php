<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Mulligan;

/**
 * The human decision, entering as a **declared input** rather than an interactive prompt.
 *
 * This is the AI-vs-Human configuration, and the shape is forced by what a simulation is: it
 * must replay identically from its seed. A prompt cannot be replayed — the same run would ask
 * again and could be answered differently — so a "human" policy is a list of hand indices
 * supplied by the caller, on exactly the same footing as `extraDrawsByTurn`: an assumption the
 * caller states and owns, which the layer below refuses to invent.
 *
 * Keyed by seat, because the two players do not decide alike and rule 117 has them decide in
 * turn order. A seat with no entry keeps its hand — the absence of an instruction is "no
 * mulligan", never "decide something for me".
 */
final class DeclaredMulliganPolicy implements MulliganPolicy
{
    public const NAME = 'declared';

    /**
     * Declared as `array<int, int>` per seat and not `list<int>`, because that is what a caller
     * can actually hand over: these indices come from a CLI option or a stored payload, and both
     * produce gapped keys as easily as a list. `decide()` normalises rather than trusting — the
     * annotation now says what the code does instead of what would have been convenient.
     *
     * @param array<int, array<int, int>> $handIndicesBySeat seat index => positions that seat sets aside
     */
    public function __construct(
        private readonly array $handIndicesBySeat,
    ) {
    }

    public function name(): string
    {
        return self::NAME;
    }

    public function decide(MulliganView $view): MulliganDecision
    {
        $indices = $this->handIndicesBySeat[$view->seatIndex] ?? [];

        return new MulliganDecision(self::NAME, array_values($indices));
    }
}
