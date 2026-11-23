<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\Play\Placement;
use App\Plugin\OnePieceCardGame\Game\Play\PlayEffects;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The instruction `play` of an effect, APPLIED (its forms are `PlayForms`'): the card designated is PLACED in the
 * Character or the Stage area WITHOUT paying its cost (ADR 0252) — no DON!! rested nor returned, the payment buffer
 * untouched, no fact of its own: it is written with the activation of the effect. It is not the action of 6.5.3.
 *
 * <a id="jouer-par-un-effet"></a>
 * - **What it designates** (8.4.4, 4.8.1): the player of the effect chooses — a `target` request, « up to 1 » from 0 to
 *   1 — among the cards of the zone the selector designates there (`CardFilters::candidates()`, the one reading of
 *   the filters); « this card » is the card of the effect, where its window left it — in no zone for a
 *   [Déclenchement] (10.1.5.3), in the zone the instruction names otherwise. A card that is not there is no
 *   candidate (1.3.2: what cannot be done is not done); a selector of the category `card` keeps an Event too.
 * - **An Event designated** (ADR 0254) is not placed: it is ACTIVATED (2.7.3, 4.7.1) — moved from its zone to the top
 *   of the trash, its cost unpaid (ADR 0252) — and `Play/PlayEffects::playedByEffect()` opens the effect whose window
 *   is met then. The `EffectCheck` of the effect that PLAYS does not depend on the Event's effect: the card is not
 *   known before it is designated; the Event's effect is checked when it resolves, executed in full or skipped with
 *   its cause.
 * - **The card is « jouée »** (3.7.3, 3.8.3): placed by `Play/Placement`, the writing the action of the Main phase
 *   shares — active, or rested when the instruction says so (3.7.5); with its turn of arrival (3.7.4: it does not
 *   attack this turn, unless [Initiative]); its `[Jouée]` effects open (10.2.6.1: « quand la carte est jouée », with
 *   no distinction of how) and resolve once the effect that played it is resolved (8.6.3). A Character placed carries
 *   its CAUSE to `Placement`: the number of the card of the effect resolving (8.1.1), which « … plays a Character
 *   using a Character's effect » reads by its printed category (`Play/PlayedEvents`).
 * - **The limit** (3.7.6.1): at five Characters, the player who chose to play it discards one first — the
 *   `discard_character` request the action poses; `waiting()` says the instruction is not done yet, and the executor
 *   applies it again once the discard is made.
 * - <a id="plusieurs"></a>**Several cards** (`PlayForms#plusieurs`, ADR 0343): placed one after the other in the order
 *   they were selected. When one finds five Characters, the loop STOPS on it: the `discard_character` request is posed
 *   in the middle of the instruction, which does not advance (`waiting()`); once the discard is made, the executor
 *   applies the instruction again with the same designation — the cards already placed are no longer in their zone
 *   and are passed over (1.3.2), the card the request was about is placed, and the ones after it follow, each judged
 *   against the limit in turn.
 * - **From a secret zone**: a card of the hand goes to an open zone, where both players see it; 11.2.1 reveals a card
 *   moved from a secret zone to another, which is not this move. The `respond_to_effect` fact names it when it was
 *   chosen.
 */
#[Draft]
final readonly class PlayByEffect
{
    public function __construct(
        private CardFilters $filters,
        private PrintedCards $cards,
        private Placement $placement,
        private PlayEffects $effects,
    ) {
    }

    /** The `play` of an effect waits for the discard of 3.7.6.1: the executor goes on with it once it is made. */
    public static function waiting(GameState $state): bool
    {
        return RequestKind::DiscardCharacter === $state->pending?->kind;
    }

    public function pick(GameState $state, ResolvingEffect $current, Node $instruction): Pick
    {
        $target = $instruction->node('target');
        $from = PlayForms::from($instruction);
        $seat = $current->effect->seat;
        $alternative = ZoneAlternatives::is($instruction, 'from');
        if ((false === $from && !$alternative) || null === $target) {
            return Pick::exactly(0, [], false);
        }
        if ('this' === $target->string('owner') && !$alternative) {
            $card = self::located($state, $seat, $current->effect->card, $from ?: null);
            $placeable = null !== $card && OnePieceCardCategory::Event !== $this->category($card)
                && null !== $this->category($card) && !$this->forbidden($state, $seat, $card);

            return Pick::exactly(1, $placeable ? [$card->id] : [], false);
        }
        $zones = self::zones($instruction);
        if ([] === $zones) {
            return Pick::exactly(0, [], false);
        }
        $candidates = []; // ZoneAlternatives#zone-alternative: one selection over the cards of every branch
        foreach ($zones as $zone) {
            array_push($candidates, ...$this->candidates($state, $current, $target, $zone));
        }
        $value = (int) ($target->node('quantity')?->int('value') ?? 1);
        $pick = 'up_to_n' === $target->node('quantity')?->string('quantity')
            ? Pick::upTo($value, $candidates, false)
            : Pick::exactly($value, $candidates, false);

        return $value > 1 ? $pick->inSelectionOrder() : $pick; // #plusieurs: placed in the order of the selection
    }

    /** @param list<string> $ids the card designated — none, or one (`PlayForms`) */
    public function apply(GameState $state, ResolvingEffect $current, Node $instruction, array $ids): GameState
    {
        $printed = PlayForms::from($instruction);
        $alternative = ZoneAlternatives::is($instruction, 'from');
        if (false === $printed && !$alternative) {
            return $state;
        }
        $from = false === $printed ? null : $printed;
        $seat = $current->effect->seat;
        $arrives = 'rested' === $instruction->string('state') ? Orientation::Rested : Orientation::Active;
        $cause = $current->effect->number; // 8.1.1: the card whose text induces the effect that plays it
        foreach ($ids as $id) {
            if ($alternative) { // ZoneAlternatives#zone-alternative: from the zone it is in
                $from = ZoneAlternatives::holding($state, $seat, $id, self::zones($instruction));
                if (null === $from) {
                    continue; // it left the zones since it was designated, and is not played (1.3.2)
                }
            }
            $category = $this->category(self::located($state, $seat, $id, $from));
            if (OnePieceCardCategory::Character === $category) {
                $state = $this->placement->character($state, $seat, $id, $from, $arrives, $cause);
                if (self::waiting($state)) {
                    return $state; // #plusieurs: the discard first, then the cards left (ADR 0343)
                }
            } elseif (OnePieceCardCategory::Stage === $category) {
                $state = $this->placement->stage($state, $seat, $id, $from, $arrives);
            } elseif (OnePieceCardCategory::Event === $category && null !== $from) {
                $moved = MoveCard::to($state->seat($seat), $id, $from, ZoneKind::Trash, $state->turn);
                $state = $this->effects->playedByEffect($state->withSeat($moved), $seat, $id);
            } // else: it left its zone since it was designated, and is not played (1.3.2)
        }

        return $state;
    }

    /**
     * The zones the cards are designated in: the instruction's, or each branch's of an alternative of zones; none when
     * the card is in no zone (« play this card », 10.1.5.3).
     *
     * @return list<ZoneKind>
     */
    private static function zones(Node $instruction): array
    {
        $zones = [];
        foreach (ZoneAlternatives::branches($instruction, 'from') as $branch) {
            $zone = PlayForms::from($branch);
            if ($zone instanceof ZoneKind) {
                $zones[] = $zone;
            }
        }

        return $zones;
    }

    /**
     * 8.4.4 — the cards of `$zone` the selector designates and that can be played now; an anaphora (`refersTo`) keeps
     * only the cards it names (`PlayForms#la-carte-revelee`).
     *
     * @return list<string>
     */
    private function candidates(GameState $state, ResolvingEffect $current, Node $target, ZoneKind $zone): array
    {
        $seat = $current->effect->seat;
        $referred = $current->designated[(string) $target->string('refersTo')] ?? null; // PlayForms#la-carte-revelee

        return array_values(array_filter(
            $this->filters->candidates($state, $seat, $zone, PlayForms::selector($target), $current->effect->card),
            fn (string $id): bool => null !== $this->category(self::located($state, $seat, $id, $zone))
                && !$this->forbidden($state, $seat, self::located($state, $seat, $id, $zone))
                && (null === $referred || in_array($id, $referred, true)),
        ));
    }

    /** The card where the instruction plays it from: a zone of the seat, or no zone (10.1.5.3). */
    private static function located(GameState $state, int $seat, string $cardId, ?ZoneKind $from): ?CardInstance
    {
        $cards = null === $from ? $state->resolution->outside : $state->seat($seat)->zone($from)->cards;
        foreach ($cards as $card) {
            if ($card->id === $cardId) {
                return $card;
            }
        }

        return null;
    }

    /** `PlayerProhibitions#les-formes` — a Character card the seat may not play now (1.3.3, FAQ `qa_op14_eb04`). */
    private function forbidden(GameState $state, int $seat, ?CardInstance $card): bool
    {
        return OnePieceCardCategory::Character === $this->category($card)
            && PlayerProhibitions::forbids($state, $seat, PlayerProhibitions::PLAY_CHARACTER);
    }

    /**
     * Character or Stage — placed in a zone (3.7.3, 3.8.3) — or Event — activated (2.7.3, ADR 0254); null for no card.
     * « This card » is a Character or a Stage only: no form of the decks plays an Event's own card.
     */
    private function category(?CardInstance $card): ?OnePieceCardCategory
    {
        $category = null === $card ? null : $this->cards->card($card->cardNumber)->category;
        $played = [OnePieceCardCategory::Character, OnePieceCardCategory::Stage, OnePieceCardCategory::Event];

        return in_array($category, $played, true) ? $category : null;
    }
}
