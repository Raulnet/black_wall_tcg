<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\MulliganOutcome;
use App\Plugin\Riftbound\Game\Boardgame;

/**
 * What setup produced, and what it had to draw to produce it.
 *
 * The Boardgame alone cannot answer the second half. It holds the two Battlefields in play
 * and says nothing of the four that were removed (rule 487.5: the other two "will not be used
 * for this game"), and it holds a first player without saying it was drawn rather than
 * chosen. Both are the outcome of a random decision, and a state that records an outcome but
 * not that it was random is a state nobody can check.
 *
 * It is not part of the snapshot: the payload has the seed and the operation counts, so the
 * same draws are reproducible from it. This is the human-readable half, for the command's
 * output.
 */
final class RiftboundSetupResult
{
    /**
     * `$mulliganOutcomes` is empty when no policy was supplied — **nobody was asked**, and setup
     * stopped at rule 116. It is not the same thing as two outcomes that both kept: those name
     * the policy that decided, which is the difference between a hand nobody questioned and a
     * hand a named strategy chose to keep. `wentThroughMulligan()` is the question worth asking;
     * counting the array is not.
     *
     * @param array<int, string> $selectedBattlefields player index => origin id placed in the Battlefield Zone
     * @param array<int, list<string>> $removedBattlefields player index => origin ids removed for this game (rule 487.5)
     * @param array<int, MulliganOutcome> $mulliganOutcomes player index => what rule 117 did for that seat
     */
    public function __construct(
        public readonly Boardgame $game,
        public readonly int $firstPlayerIndex,
        public readonly array $selectedBattlefields,
        public readonly array $removedBattlefields,
        public readonly array $mulliganOutcomes = [],
    ) {
    }

    public function wentThroughMulligan(): bool
    {
        return $this->mulliganOutcomes !== [];
    }

    /** The rule this setup stopped before — the one thing its status alone cannot say. */
    public function stoppedBeforeRule(): string
    {
        return $this->wentThroughMulligan() ? '118' : '117';
    }
}
