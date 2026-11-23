<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\NoZone;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 3.7.3, 3.8.3 — a card « jouée »: PLACED in the Character or the Stage area, the one writing the two ways of playing
 * share — the action of the Main phase, paid (6.5.3, `PlayApplier`), and the instruction `play` of an effect, not paid
 * (ADR 0252, `Resolve/PlayByEffect`). This class checks no cost: the caller has judged what is played and whether it
 * was paid.
 *
 * <a id="placer"></a>
 * - **Where from**: a card zone of the seat (the hand, the trash), or NO zone (`null`) — the card of a [Déclenchement]
 *   held in no zone while it resolves (10.1.5.3: « Play this card » is its « indication contraire »).
 * - **How**: active (3.7.5, 3.8.4 « sauf indication contraire »), rested when the instruction says so; with its turn of
 *   arrival, which 3.7.4 reads (`MoveCard`).
 * - **The limit** (3.7.6, 3.7.6.1): at five Characters already, the card is NOT placed — it stays where it is and the
 *   `discard_character` request is posed, about it; `discarded()` is that rule processing (3.7.6.1.1: no effect
 *   applies to it, it is no K.O.), and the card is placed after it.
 * - **A Stage** (3.8.5.1): the Stage in place, if any, goes to the trash, then the new one is placed.
 * - **Its windows** (10.2.6.1, 8.1.3.1.1): once placed, its `[Jouée]` effects open (`PlayEffects::played()`) — « quand
 *   la carte est jouée », however it was played —, and the `when` windows of the cards in play that wait for a card
 *   played (`PlayedEvents`). The CAUSE travels with the placing: the number of the card whose effect plays it (a
 *   `play` instruction, `Resolve/PlayByEffect`, which knows the effect resolving), null for the action of 6.5.3;
 *   nothing of it is kept in the state, the event being judged when it happens.
 */
#[Draft]
final readonly class Placement
{
    public function __construct(private PlayEffects $effects)
    {
    }

    /** 3.7.3, 3.7.6.1 — placed in the Character area, or, at five Characters already, the discard asked first. */
    public function character(
        GameState $state,
        int $seat,
        string $cardId,
        ?ZoneKind $from,
        Orientation $arrives = Orientation::Active,
        ?string $cause = null,
    ): GameState {
        if ($state->seat($seat)->zone(ZoneKind::Character)->count() < 5) {
            return $this->placed($state, $seat, $cardId, $from, ZoneKind::Character, $arrives, $cause);
        }

        return $state->withPending(new PendingRequest($seat, RequestKind::DiscardCharacter, [$cardId]));
    }

    /** 3.8.3, 3.8.5.1 — the Stage already in place, if any, goes to the trash, then the new one is placed. */
    public function stage(
        GameState $state,
        int $seat,
        string $cardId,
        ?ZoneKind $from,
        Orientation $arrives = Orientation::Active,
    ): GameState {
        $current = $state->seat($seat)->zone(ZoneKind::Stage)->cards[0] ?? null;
        if (null !== $current) {
            $state = MoveCard::inGame($state, $seat, $current->id, ZoneKind::Stage, ZoneKind::Trash);
        }

        return $this->placed($state, $seat, $cardId, $from, ZoneKind::Stage, $arrives);
    }

    /** 3.7.6.1, 3.7.6.1.1 — one of the five Characters goes to the trash: a rule processing, not a K.O. (10.2.1.3). */
    public static function discarded(GameState $state, int $seat, string $cardId): GameState
    {
        return MoveCard::inGame($state, $seat, $cardId, ZoneKind::Character, ZoneKind::Trash);
    }

    /**
     * The card lands in `$zone` — from a zone of the seat, or from no zone — and its windows open, `$cause` the number
     * of the card whose effect played it (null: the action of 6.5.3).
     */
    public function placed(
        GameState $state,
        int $seat,
        string $cardId,
        ?ZoneKind $from,
        ZoneKind $zone,
        Orientation $arrives = Orientation::Active,
        ?string $cause = null,
    ): GameState {
        if (null !== $from) {
            $side = MoveCard::to($state->seat($seat), $cardId, $from, $zone, $state->turn, $arrives);

            return $this->effects->played($state->withSeat($side), $seat, $cardId, $cause, $from);
        }
        $card = self::outside($state, $cardId);
        $state = NoZone::released($state, $cardId);
        $side = MoveCard::landed($state->seat($seat), $card, $zone, $state->turn, $arrives);

        return $this->effects->played($state->withSeat($side), $seat, $cardId, $cause);
    }

    private static function outside(GameState $state, string $cardId): CardInstance
    {
        foreach ($state->resolution->outside as $card) {
            if ($card->id === $cardId) {
                return $card;
            }
        }

        throw new \LogicException(sprintf('Card %s is held in no zone (10.1.5.3) only while it resolves.', $cardId));
    }
}
