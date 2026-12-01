<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Setup;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Draws;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Move\Draw;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\SeededDraws;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The two decisions of the setup, applied (`FactApplier`): `choose_turn_order` (5.2.1.5) and `mulligan` (5.2.1.6).
 *
 * - **5.2.1.5** — « il annonce s'il jouera en premier ou en second » : `first` makes the announcing seat the first
 *   player, `second` the other one. The request is answered; drawing the hands is the next imposed step.
 * - **5.2.1.6.1** — « Le joueur renvoie toutes les cartes de sa main à son deck, remélange ce dernier, puis repioche 5
 *   cartes » : `redraw` puts the whole hand back on the deck, shuffles it (`Chance`) and draws five; `keep` changes
 *   nothing. A seat redraws once at most: it is asked once.
 * - **5.2.1.6** — « commençant par le joueur jouant en premier » : the first player's answer opens the SECOND
 *   player's request at once — the next choice follows with no imposed step between, so the transition that reaches
 *   it writes it. The second player's answer closes the requests of the setup.
 *
 * It refuses (`\DomainException`) a fact that answers no request pending for its seat.
 */
#[Draft]
final readonly class SetupApplier implements FactApplier
{
    /** @param Draws $draws where the redraw draws (5.2.1.6.1): the seed, or a declaration (ADR 0495) */
    public function __construct(private Draws $draws = new SeededDraws())
    {
    }

    public function kinds(): array
    {
        return [FactKind::ChooseTurnOrder, FactKind::Mulligan];
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        return match ($fact->kind) {
            FactKind::ChooseTurnOrder => $this->chooseTurnOrder(
                $this->asked($state, $fact, RequestKind::FirstOrSecond),
                $fact,
            ),
            FactKind::Mulligan => $this->mulligan($this->asked($state, $fact, RequestKind::Mulligan), $fact),
            default => throw new \LogicException(sprintf('The setup does not apply a %s fact.', $fact->kind->value)),
        };
    }

    private function asked(GameState $state, Fact $fact, RequestKind $kind): GameState
    {
        $pending = $state->pending;
        if (null === $pending || $pending->kind !== $kind || $pending->seat !== $fact->seat) {
            throw new \DomainException(sprintf(
                'Seat %d is not asked the `%s` request (%s).',
                $fact->seat,
                $kind->value,
                $kind->rule(),
            ));
        }

        return $state->withPending(null);
    }

    private function chooseTurnOrder(GameState $state, Fact $fact): GameState
    {
        return $state->withFirstPlayer('first' === $fact->option ? $fact->seat : 1 - $fact->seat);
    }

    private function mulligan(GameState $state, Fact $fact): GameState
    {
        if ('redraw' === $fact->option) {
            $seat = $state->seat($fact->seat);
            $returned = [...$seat->zone(ZoneKind::Deck)->cards, ...$seat->zone(ZoneKind::Hand)->cards];
            [$state, $deck] = $this->draws->shuffle($state, $returned);
            $state = $state->withSeat(Draw::cards(self::refilled($seat, $deck), OpeningHands::SIZE));
        }

        return $fact->seat === $state->firstPlayer
            ? $state->withPending(new PendingRequest(1 - $fact->seat, RequestKind::Mulligan))
            : $state;
    }

    /** @param list<CardInstance> $deck */
    private static function refilled(SeatState $seat, array $deck): SeatState
    {
        return $seat->withZone(new CardZone(ZoneKind::Hand))->withZone(new CardZone(ZoneKind::Deck, $deck));
    }
}
