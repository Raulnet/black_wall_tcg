<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 2.6 — the Leaders and Characters whose power the corpus does not print (`PrintedPower` returns null: « - »), and the
 * PROVISIONAL restriction that keeps them out of a battle while the question is open.
 *
 * <a id="restriction-provisoire"></a>
 * **PROVISIONAL, not a rule of the game**: a battle compares powers (7.1.4.1), and an unknown power cannot be compared
 * without a guess. So, until Raulnet decides what « - » is worth, such a card is NEITHER declared as an attacker NOR
 * chosen as a target (`AttackRights` leaves it out of both): it is never offered, and a fact naming it is refused.
 * This reading makes that restriction VISIBLE instead of silent — the report of what a game did not execute (fiche
 * 4.2) reads it beside the offer, as it reads `Play/UnknownCosts` — and nothing is added to the state.
 *
 * Unknown is not zero: the day « - » is decided, `PrintedPower::of()` changes and this list empties.
 */
#[Draft]
final readonly class UnknownPowers
{
    public const string REASON = 'power_not_printed';

    public function __construct(private PrintedPower $printed)
    {
    }

    public function isUnknown(CardInstance $card): bool
    {
        return null === $this->printed->of($card);
    }

    /**
     * The identities of the Leaders and Characters of both seats whose power is unknown, seat 0 first, zone order.
     *
     * @return list<string>
     */
    public function onField(GameState $state): array
    {
        $unknown = [];
        foreach ($state->seats as $seat) {
            foreach ([ZoneKind::Leader, ZoneKind::Character] as $zone) {
                foreach ($seat->zone($zone)->cards as $card) {
                    if ($this->isUnknown($card)) {
                        $unknown[] = $card->id;
                    }
                }
            }
        }

        return $unknown;
    }
}
