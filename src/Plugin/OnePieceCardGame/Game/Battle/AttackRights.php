<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Game\Turn\FirstTurn;

/**
 * 7.1 — WHO may attack and WHO may be attacked, written once: what the offer shows and what the applier checks.
 *
 * <a id="qui-attaque"></a>
 * **The attackers** (7.1, 7.1.1.1): in the Main phase of the active seat, its Leader if ACTIVE, and each of its
 * Characters if ACTIVE — none at all during that seat's own first turn (6.5.6.1, `FirstTurn::isFirstTurnOf()`), and
 * no Character that arrived in its area this turn (3.7.4, `CardInstance::$arrivedOnTurn`).
 *
 * 3.7.4 is read literally: « Les cartes JOUÉES ne peuvent pas attaquer durant le tour où elles ont été jouées » sits in
 * the rule of the Character area (3.7) and speaks of cards played. A Leader is never played — it is in its area from
 * the setup on (5.2.1.3) — so 3.7.4 never applies to it; its first turn is barred by 6.5.6.1 alone. The only way a
 * Character enters its area today is being played (fiche 2.3), so « arrived this turn » is « played this turn »; a
 * Character an effect places without playing it is a doubt left to wave 3.
 *
 * <a id="qui-est-attaque"></a>
 * **The targets** (7.1.1.2): the opponent's Leader, or one of the opponent's RESTED Characters. An active Character is
 * never a legal target.
 *
 * <a id="puissance-inconnue"></a>
 * **A PROVISIONAL restriction, not a rule of the game**: a Leader or a Character whose power the corpus does not print
 * (« - », `UnknownPowers`) is neither an attacker nor a target while what « - » is worth is an open question (2.6):
 * a battle compares powers (7.1.4.1), and an unknown power is never guessed. It goes the day the question is decided.
 *
 * Both return identities in zone order (Leader first); `Offer` sorts them. No preference (ADR 0065).
 */
#[Draft]
final readonly class AttackRights
{
    public function __construct(private UnknownPowers $unknown)
    {
    }

    /** @return list<string> the cards of the active seat that may declare an attack now (7.1.1.1) */
    public function attackers(GameState $state): array
    {
        $active = $state->activeSeat;
        if (Phase::Main !== $state->phase || null === $active || null !== $state->battle
            || FirstTurn::isFirstTurnOf($state, $active)) {
            return [];
        }
        $seat = $state->seat($active);
        $leaders = array_filter(
            $seat->zone(ZoneKind::Leader)->cards,
            static fn (CardInstance $card): bool => Orientation::Active === $card->orientation,
        );
        $characters = array_filter(
            $seat->zone(ZoneKind::Character)->cards,
            static fn (CardInstance $card): bool => Orientation::Active === $card->orientation
                && $card->arrivedOnTurn !== $state->turn,
        );

        return $this->known([...$leaders, ...$characters]);
    }

    /** @return list<string> the opponent's cards the attack may target (7.1.1.2) */
    public function targets(GameState $state): array
    {
        $active = $state->activeSeat;
        if (null === $active) {
            return [];
        }
        $opponent = $state->seat(1 - $active);
        $rested = array_filter(
            $opponent->zone(ZoneKind::Character)->cards,
            static fn (CardInstance $card): bool => Orientation::Rested === $card->orientation,
        );

        return $this->known([...$opponent->zone(ZoneKind::Leader)->cards, ...$rested]);
    }

    /**
     * @param array<CardInstance> $cards
     *
     * @return list<string>
     */
    private function known(array $cards): array
    {
        $known = array_filter($cards, fn (CardInstance $card): bool => !$this->unknown->isUnknown($card));

        return array_values(array_map(static fn (CardInstance $card): string => $card->id, $known));
    }
}
