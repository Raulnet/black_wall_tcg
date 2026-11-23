<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Turn;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Procedure\Procedure;
use App\Plugin\OnePieceCardGame\Game\Resolve\Prohibitions;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 6.2 — the Refresh phase of the active seat, in the order printed, then the Draw phase.
 *
 * 1. **6.2.1** the active seat's effects « jusqu'au début de votre prochain tour » end, and **6.2.2** the « au début
 *    de votre tour » effects activate — two named places (`TurnEffects`), the second empty until wave 3;
 * 2. **6.2.3** « Renvoyez épuisée à votre zone de Coût toute carte DON!! donnée à des cartes dans votre zone du
 *    Leader et votre zone de Personnage » — every DON!! of the active seat given to its Leader or a Character becomes
 *    rested in the cost area;
 * 3. **6.2.4** « Redressez toutes les cartes épuisées placées dans votre zone du Leader, zone de Personnage, zone de
 *    Lieu et zone de Coût » — so the DON!! returned rested by 6.2.3 are set active right after: the order is the
 *    rule's, and a test holds it. A card an effect in progress keeps rested (« … will not become active in your
 *    opponent's next Refresh Phase », ADR 0330, `Resolve/Prohibitions#ne-se-redresse-pas`) stays rested, and that
 *    effect ends on it there.
 *
 * Only the active seat's side changes (« votre »). It starts from a state in the Refresh phase with nothing pending.
 */
#[Draft]
final readonly class RefreshPhase implements Procedure
{
    /** The zones whose rested cards 6.2.4 sets active — the cost area is the DON!!'s, read separately. */
    private const array UPRIGHT = [ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage];

    public function __construct(private TurnEffects $effects)
    {
    }

    public function rule(): string
    {
        return '6.2';
    }

    public function next(GameState $state): ?GameState
    {
        $active = $state->activeSeat;
        if (Phase::Refresh !== $state->phase || null === $active || null !== $state->pending) {
            return null;
        }
        $state = $this->effects->startOfTurn($this->effects->untilYourNextTurnEnds($state));
        $kept = array_values(array_filter( // ADR 0330: « will not become active in … next Refresh Phase »
            array_map('strval', array_keys($state->seat($active)->cardsById())),
            static fn (string $id): bool => Prohibitions::setActiveForbidden($state, $id),
        ));
        $seat = self::setActive(self::returnGivenDon($state->seat($active)), $kept);
        $state = StateEffects::replaced($state, $state->effects->refreshed($kept));

        return $state->withSeat($seat)->withTurn($state->turn, $active, Phase::Draw);
    }

    /** 6.2.3 — the DON!! given to a card of the Leader or Character area return rested to the cost area. */
    public static function returnGivenDon(SeatState $seat): SeatState
    {
        $holders = [...$seat->zone(ZoneKind::Leader)->ids(), ...$seat->zone(ZoneKind::Character)->ids()];
        $dons = array_map(
            static fn (DonCard $don): DonCard => in_array($don->holder, $holders, true)
                ? $don->withState(DonState::Rested)
                : $don,
            $seat->dons,
        );

        return $seat->withDons($dons);
    }

    /**
     * 6.2.4 — every rested card of the Leader, Character, Stage and cost areas is set active, but `$kept`: the cards
     * an effect in progress keeps rested (`Resolve/Prohibitions#ne-se-redresse-pas`).
     *
     * @param list<string> $kept
     */
    public static function setActive(SeatState $seat, array $kept = []): SeatState
    {
        foreach (self::UPRIGHT as $kind) {
            $cards = array_map(
                static fn (CardInstance $card): CardInstance => Orientation::Rested === $card->orientation
                    && !in_array($card->id, $kept, true)
                    ? $card->withOrientation(Orientation::Active)
                    : $card,
                $seat->zone($kind)->cards,
            );
            $seat = $seat->withZone(new CardZone($kind, $cards));
        }

        return $seat->withDons(array_map(
            static fn (DonCard $don): DonCard => DonState::Rested === $don->state
                ? $don->withState(DonState::Active)
                : $don,
            $seat->dons,
        ));
    }
}
