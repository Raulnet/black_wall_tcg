<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Declared;

use App\Plugin\CyberpunkTCG\Game\Chance\DeclaredDraws;
use App\Plugin\CyberpunkTCG\Game\Chance\DeclaredOrder;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * A declaration translated into ranks — cyberpunk E8/2.4, read by `DeclaredChance` (fiche 2.1) at
 * `GameState::$randomDraws`. A declaration never writes a rank ([what it fixes](DeclaredPile.php)); this class is the
 * only place that knows the [order of the draws](../Setup/SetupSteps.php#l-ordre-des-tirages), and it leans on it as
 * little as it can:
 *
 * - **the throws come first** (7.5 before 7.6): two ranks per throw, the d20 of seat 0 then of seat 1 (ADR 0670);
 * - **then four shuffles**, the two main decks and the two sets of Legends (7.6.1, 7.7.1), each recognised by its
 *   cards ([`PileOrder`](PileOrder.php#par-le-contenu)) — their order between seats and between piles is not read;
 * - **then up to two mulligans** (7.9.2: one per player at most), each recognised by its cards too — which seat goes
 *   first is not read either.
 *
 * Past that, nothing more of the setup is declared (`null`), and `DeclaredChance` would throw. **A draw of the turn**
 * (the state at turn 1 or later) is a « roll in », read by [`DeclaredGigRolls`](DeclaredGigRolls.php#le-jet) from the
 * state and not from its rank (E8/2.6).
 */
final readonly class DeclaredSetupDraws implements DeclaredDraws
{
    private const int SETUP_SHUFFLES = 4;
    private const int MULLIGANS = 2;

    /** @var list<int> */
    private array $rolls;

    private PileOrder $setup;

    private PileOrder $mulligan;

    private DeclaredGigRolls $gigs;

    public function __construct(Declaration $declaration, DeclaredTops $tops)
    {
        $rolls = [];
        foreach ($declaration->rolls as [$seatZero, $seatOne]) {
            $rolls[] = $seatZero;
            $rolls[] = $seatOne;
        }
        $this->rolls = $rolls;
        $this->setup = new PileOrder($tops, false);
        $this->mulligan = new PileOrder($tops, true);
        $this->gigs = new DeclaredGigRolls($declaration->gigs);
    }

    public function at(GameState $state): DeclaredOrder|int|null
    {
        if ($state->turn > 0) {
            return $this->gigs->at($state);
        }
        $rank = $state->randomDraws;
        $shuffle = $rank - count($this->rolls);

        return match (true) {
            $rank < 0 => null,
            $shuffle < 0 => $this->rolls[$rank],
            $shuffle < self::SETUP_SHUFFLES => $this->setup,
            $shuffle < self::SETUP_SHUFFLES + self::MULLIGANS => $this->mulligan,
            default => null,
        };
    }
}
