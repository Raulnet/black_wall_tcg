<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * A search in the deck, APPLIED — the forms `SearchForms` accepts, on the player of the effect (8.4.4.3).
 *
 * <a id="la-recherche"></a>
 * - **`look_at`** (11.3.1, 11.3.2) — the N top cards of the player's deck, fewer when it holds fewer (1.3.2): they STAY
 *   in the deck, the state does not change, and the resolution keeps their identities (`ResolvingEffect::$designated`)
 *   for the instructions after it. Only the player of the effect looks (11.3.1): nothing is revealed.
 * - **`reveal`** (11.2.1, 8.4.4.4) — among the looked cards still in the deck, those the selector designates (its
 *   printed category and filters, `CardFilters`, read on the deck): the player chooses (a `target` request, « up to n »
 *   from 0 to n); the state does not change, the card is « unrevealed » again once the effect is resolved (11.2.2) — the
 *   fact `respond_to_effect` names it, what both seats saw.
 * - <a id="reveler-du-dessus"></a>**`reveal` of the top of a deck** (`SearchForms#reveler-du-dessus`, 11.2.1, 11.2.2) —
 *   the N top cards of the player's deck, or of the opponent's, by number: they stay, the resolution keeps them like
 *   cards looked at, and they are noted revealed since the last fact (`EffectResolution#revelees`): the state after the
 *   fact names them, both players having seen them; the next fact empties it (« non révélée » again).
 * - **`add` of the card revealed** — it leaves the deck for the hand (3.2.3, one by one).
 * - **`add` of cards looked at** (« … and add up to 1 card to your hand », a `quantity`) — chosen like a `reveal`
 *   among the looked cards still in the deck, then to the hand; moved from a secret zone to another, it is revealed
 *   (11.2.1): the fact names it.
 * - **`place` / `trash` the rest** — « the rest » is the looked cards still in the deck: looked MINUS moved. Several
 *   cards placed at once are put in the order their owner chooses (3.1.7): a `target` request with one answer per
 *   permutation (`Pick::inOrder()`), none for a single card. Placed one by one (3.2.3) in the order designated: at the
 *   BOTTOM of the deck the first designated ends above the next, the last designated is the bottom card; on the trash
 *   each goes on top (3.5.2), the last designated on top. The order at the bottom of the deck is hidden from the
 *   opponent (3.1.8): the projection of E6 hides it.
 * - <a id="dessus-ou-dessous"></a>**`place` at the top or the bottom, card by card** (ADR 0277, 0280, 0308) — « place
 *   them at the top or bottom of the deck in any order »: the looked cards still in the deck (« them », « the rest »),
 *   or N cards of the player's hand (« place 2 cards from your hand … »). ONE verified answer (`Pick::withSides()`,
 *   ADR 0301, ADR 0310) gives the cards in an order and how many go to the top (`TOP`, kept beside the designation):
 *   the first of those is the top card of the deck, the others go to the bottom, the last of them the bottom card. A
 *   single card still asks where.
 */
#[Draft]
final readonly class Search
{
    /** The suffix of the designation that keeps the cards placed at the TOP ([above](#dessus-ou-dessous)). */
    public const string TOP = '.top';

    public function __construct(private CardFilters $filters)
    {
    }

    public function pick(GameState $state, ResolvingEffect $current, Node $instruction): Pick
    {
        $seat = $current->effect->seat;
        $target = $instruction->node('target');
        $deck = $state->seat($seat)->zone(ZoneKind::Deck)->ids();
        $referred = $current->designated[(string) $target?->string('refersTo')] ?? [];
        $quantity = $target?->node('quantity');
        $value = (int) $quantity?->int('value');
        $top = TopReveals::revealedFromTop($instruction);
        if (null !== $top) { // SearchForms#reveler-du-dessus: the top cards of that deck, by number
            $owner = 'your' === $top ? $seat : 1 - $seat;

            return Pick::exactly($value, $state->seat($owner)->zone(ZoneKind::Deck)->ids(), true);
        }
        $chosen = 'reveal' === $instruction->string('verb') || null !== $quantity; // an `add` of the looked cards
        if (SearchForms::wholeDeck($instruction) && null !== $target) { // SearchForms#tout-le-deck
            $cards = $this->filters->candidates($state, $seat, ZoneKind::Deck, $target);

            return self::reveal($value, self::upTo($quantity), $cards);
        }

        $held = SearchForms::anaphoraOfTheChosen($instruction) ? self::inHands($state, $referred) : [];
        if ([] !== $held) {
            return Pick::exactly(count($held), array_keys($held), false); // SearchForms#le-choisi: no choice
        }
        $zone = SearchForms::bottomZone($instruction);
        if (null !== $zone && null !== $target) { // SearchForms#au-dessous: the order of the selection (3.1.7)
            $cards = ZoneKind::Hand === $zone
                ? $state->seat($seat)->zone($zone)->ids()
                : $this->filters->candidates($state, $seat, $zone, $target);

            return Pick::exactly($value, $cards, false)->inSelectionOrder();
        }
        if (SearchForms::handTop($instruction)) { // SearchForms#une-carte-de-la-main: no end to choose
            return Pick::exactly($value, $state->seat($seat)->zone(ZoneKind::Hand)->ids(), false);
        }
        if ('place' === $instruction->string('verb') && SearchForms::fromHand($instruction)) {
            return Pick::exactly($value, $state->seat($seat)->zone(ZoneKind::Hand)->ids(), false)->withSides();
        }
        $rest = Pick::inOrder(array_values(array_intersect($referred, $deck)));

        return match (true) {
            'look_at' === $instruction->string('verb') => Pick::exactly($value, $deck, true),
            $chosen => self::reveal($value, self::upTo($quantity), array_values(
                array_intersect($referred, null === $target ? [] : $this->filters->candidates(
                    $state,
                    $seat,
                    ZoneKind::Deck,
                    $target,
                )),
            )),
            'add' === $instruction->string('verb')
                => Pick::exactly(count($referred), array_values(array_intersect($referred, $deck)), false),
            default => TopReveals::sided($instruction) ? $rest->withSides() : $rest,
        };
    }

    /** @param list<string> $ids what the instruction designates, chosen or the one possible */
    public function apply(GameState $state, ResolvingEffect $current, Node $instruction, array $ids): GameState
    {
        $seat = $current->effect->seat;
        $held = SearchForms::anaphoraOfTheChosen($instruction) ? self::inHands($state, $ids) : [];
        if ([] !== $held) {
            foreach ('trash' === $instruction->string('verb') ? $held : [] as $id => $owner) { // SearchForms#le-choisi
                $state = MoveCard::inGame($state, $owner, $id, ZoneKind::Hand, ZoneKind::Trash);
            }

            return $state;
        }
        $zone = SearchForms::bottomZone($instruction);
        if (null !== $zone) { // SearchForms#au-dessous: each to the bottom, the last selected the bottom card
            foreach ($ids as $id) {
                $state = MoveCard::inGame($state, $seat, $id, $zone, ZoneKind::Deck);
            }

            return $state;
        }

        if (SearchForms::handTop($instruction)) { // SearchForms#une-carte-de-la-main
            return self::onTop($state, $seat, $ids);
        }
        if (null !== TopReveals::revealedFromTop($instruction)) { // #reveler-du-dessus: seen by both, nothing moves
            return StateResolution::replaced($state, $state->resolution->revealing($ids));
        }

        return match ($instruction->string('verb')) {
            'look_at', 'reveal' => $state,
            'add' => self::moved($state, $seat, $ids, ZoneKind::Hand),
            'trash' => self::moved($state, $seat, $ids, ZoneKind::Trash),
            default => TopReveals::sided($instruction)
                ? self::placed($state, $current, $instruction, $ids)
                : self::underneath($state, $seat, $ids),
        };
    }

    /**
     * [Above](#dessus-ou-dessous) — the cards to the top and the bottom of the deck, from the deck or the hand.
     *
     * @param list<string> $ids in the order chosen, the top ones first
     */
    private static function placed(
        GameState $state,
        ResolvingEffect $current,
        Node $instruction,
        array $ids,
    ): GameState {
        $seat = $current->effect->seat;
        $top = $current->designated[Verbs::selector($instruction) . self::TOP] ?? [];
        if (SearchForms::fromHand($instruction)) {
            foreach ($ids as $id) {
                $state = MoveCard::inGame($state, $seat, $id, ZoneKind::Hand, ZoneKind::Deck);
            }
        }
        $side = $state->seat($seat);
        $deck = $side->zone(ZoneKind::Deck)->cards;
        $byId = [];
        foreach ($deck as $card) {
            $byId[$card->id] = $card;
        }
        $kept = array_values(array_filter(
            $deck,
            static fn (CardInstance $card): bool => !in_array($card->id, $ids, true),
        ));
        $card = static fn (string $id): CardInstance => $byId[$id];
        $bottom = array_values(array_diff($ids, $top));
        $placed = [...array_map($card, $top), ...$kept, ...array_map($card, $bottom)];

        return $state->withSeat($side->withZone(new CardZone(ZoneKind::Deck, $placed)));
    }

    /**
     * `SearchForms#une-carte-de-la-main` — the cards of the hand to the top of the deck, the first one on top.
     *
     * @param list<string> $ids
     */
    private static function onTop(GameState $state, int $seat, array $ids): GameState
    {
        foreach ($ids as $id) {
            $state = MoveCard::inGame($state, $seat, $id, ZoneKind::Hand, ZoneKind::Deck);
        }
        $side = $state->seat($seat);
        $deck = $side->zone(ZoneKind::Deck)->cards;
        $placed = static fn (CardInstance $card): bool => in_array($card->id, $ids, true);
        $moved = array_values(array_filter($deck, $placed));
        $kept = array_values(array_filter($deck, static fn (CardInstance $card): bool => !$placed($card)));

        return $state->withSeat($side->withZone(new CardZone(ZoneKind::Deck, [...$moved, ...$kept])));
    }

    /**
     * @param list<string> $ids
     *
     * @return array<string, int> the cards of `$ids` that are in a hand, each with the seat whose hand holds it
     */
    private static function inHands(GameState $state, array $ids): array
    {
        $held = [];
        foreach ($ids as $id) {
            foreach ($state->seats as $side) {
                if (in_array($id, $side->zone(ZoneKind::Hand)->ids(), true)) {
                    $held[$id] = $side->seat;
                }
            }
        }

        return $held;
    }

    /** « up to N », or « up to a total of N » over several descriptions (`SearchForms#au-total`). */
    private static function upTo(?Node $quantity): bool
    {
        return in_array($quantity?->string('quantity'), ['up_to_n', 'up_to_total_n'], true);
    }

    /** @param list<string> $candidates */
    private static function reveal(int $value, bool $upTo, array $candidates): Pick
    {
        return $upTo ? Pick::upTo($value, $candidates, false) : Pick::exactly($value, $candidates, false);
    }

    /** @param list<string> $ids one by one, in the order designated (3.2.3) */
    private static function moved(GameState $state, int $seat, array $ids, ZoneKind $to): GameState
    {
        foreach ($ids as $id) {
            $state = MoveCard::inGame($state, $seat, $id, ZoneKind::Deck, $to);
        }

        return $state;
    }

    /** @param list<string> $ids to the bottom of the deck, the last designated at the very bottom */
    private static function underneath(GameState $state, int $seat, array $ids): GameState
    {
        $side = $state->seat($seat);
        $deck = $side->zone(ZoneKind::Deck)->cards;
        $kept = array_values(array_filter($deck, static fn (CardInstance $card): bool => !in_array($card->id, $ids, true)));
        $byId = [];
        foreach ($deck as $card) {
            $byId[$card->id] = $card;
        }
        $placed = array_map(static fn (string $id): CardInstance => $byId[$id], $ids);

        return $state->withSeat($side->withZone(new CardZone(ZoneKind::Deck, [...$kept, ...$placed])));
    }
}
