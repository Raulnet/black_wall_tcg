<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Mulligan;

/**
 * What one seat may consult when deciding its Mulligan (rule 117) — and nothing else.
 *
 * **The rule this class enforces: a policy sees what a player can see.** Its own hand, and the
 * *composition* of its own piles, because everyone knows their own deck list. **Never an
 * order**, because an order is the shuffle and nobody knows that.
 *
 * The constraint is real rather than theoretical, and it comes from running the simulation on
 * the game's own services: a policy handed a `Player` can call `Zone::cards()` and get the
 * ordered list of both decks — the entire match. Nothing in the code prevents that, and nothing
 * would report it afterwards. So the policy is not handed a `Player`.
 *
 * **The simulation is the referee and sees everything; the policy is a player and sees the
 * masked projection.** The same masking the HTTP layer will owe a browser, which is why this
 * must eventually become that one definition rather than a second one beside it — two
 * definitions would drift, and the drift would be silent: the day the HTTP masking tightens
 * without this following, the AI cheats and no test says so.
 *
 * It is deliberately named for rule 117 and not for "player view" in general. The general
 * per-seat projection is a bigger object than a mulligan needs, and claiming to be it while
 * carrying four fields would be the kind of promise this project pays for later.
 *
 * What is **absent** is as designed as what is present: no deck order, no rune order, no
 * opponent hand contents, and no `rngSeed` — which is not merely private but predictive, since
 * `Boardgame::deriveSeed()` is public and static, so a seat holding the seed replays every
 * shuffle still to come.
 */
final readonly class MulliganView
{
    /**
     * Rule 315.3.b — the Turn Player channels 2 Runes in their Channel Phase. No Rune is
     * channelled at rule 117 (the Channel Phase belongs to a turn, and turns start at 118), so
     * a policy reasoning about turn 1 is **predicting**, never observing.
     */
    public const RUNES_PER_CHANNEL_PHASE = 2;

    /**
     * Rule 487.7 — the player going second channels one extra Rune in their first Channel
     * Phase, which is why the two seats do not forecast turn 1 alike.
     */
    public const EXTRA_RUNE_ON_THE_DRAW = 1;

    /**
     * @param list<MulliganCardView> $hand       in the order its holder sees it — their own hand is not hidden from them
     * @param array<string, int>     $runeSupply own Rune Deck as a composition, Domain => count, never an order
     */
    public function __construct(
        public int $seatIndex,
        public array $hand,
        public array $runeSupply,
        public int $runesAtTurnOne,
        public int $opponentHandCount,
    ) {
    }

    public function handSize(): int
    {
        return count($this->hand);
    }

    /**
     * How many Runes of a card's Domains the seat's own Rune Deck can supply at all.
     *
     * A ceiling read off the deck list, not a probability: whether those Runes are channelled
     * in time is exactly the thing rule 117 cannot know. It answers "could my deck ever pay
     * this", which is the question a player actually asks while looking at an opening hand.
     *
     * @param list<string> $domainIds
     */
    public function runeSupplyFor(array $domainIds): int
    {
        $available = 0;
        foreach ($domainIds as $domainId) {
            $available += $this->runeSupply[$domainId] ?? 0;
        }

        return $available;
    }
}
