<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\PlayerProhibitions;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 6.5.3.1 — one source of `main`: « Jouer cette carte » (`play_card:{card}`) for each card of the asked seat's hand
 * that the Main phase may play (`PlayableCards`) and whose current cost (`CurrentCost`) its active DON!! of the cost
 * area cover (2.7.2 → 2.7.4, 4.7.2). A card it cannot pay for is NOT offered: 8.3.1.3 makes a cost that cannot be
 * paid in full unpayable, and the offer is the only definition of legal. A sixth Character is offered: 3.7.6.1 lets
 * it be played, by discarding one. A cost printed « - » is 0 (`PrintedCost`, ADR 0253). An Event whose `[Principale]`
 * prints a cost with no « You may » owes it with its own (ADR 0255): it is offered only when both can be paid in full
 * (`EventMainCost`).
 *
 * Every payable card, in the order of the offer (the identifiers'), never a preference (ADR 0065).
 */
#[Draft]
final readonly class PlayCardSource implements LegalActionSource
{
    public function __construct(
        private PlayableCards $playable,
        private CurrentCost $cost,
        private EventMainCost $mains,
    ) {
    }

    public function answers(): RequestKind
    {
        return RequestKind::Main;
    }

    public function actions(LiveGame $game): array
    {
        $state = $game->state;
        $seat = $state->pending?->seat;
        if (null === $seat) {
            return [];
        }
        $active = count($state->seat($seat)->donsIn(DonState::Active));
        $actions = [];
        foreach ($state->seat($seat)->zone(ZoneKind::Hand)->cards as $card) {
            if (!$this->playable->isPlayable($card->cardNumber) || $this->forbidden($state, $seat, $card->cardNumber)) {
                continue;
            }
            $payable = $this->mains->owes($state, $seat, $card)
                ? null !== $this->mains->parts($state, $seat, $card)
                : $this->cost->of($state, $card) <= $active;
            if ($payable) { // ADR 0309: an Event whose `[Principale]` « si » is false is offered, and said idle
                $actions[] = new LegalAction(ActionKind::PlayCard, [$card->id], null, $this->mains->idle(
                    $state,
                    $seat,
                    $card,
                ));
            }
        }

        return $actions;
    }

    /** `Resolve/PlayerProhibitions#les-formes` — a Character card the seat may not play now (1.3.3). */
    private function forbidden(GameState $state, int $seat, string $number): bool
    {
        return OnePieceCardCategory::Character === $this->playable->category($number)
            && PlayerProhibitions::forbids($state, $seat, PlayerProhibitions::PLAY_CHARACTER);
    }
}
