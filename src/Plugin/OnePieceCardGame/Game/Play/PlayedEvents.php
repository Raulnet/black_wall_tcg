<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Resolve\CardFilters;
use App\Plugin\OnePieceCardGame\Game\Resolve\WindowEvents;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 3.7.3, 8.1.3.1, 8.1.3.1.1 — « when your opponent plays a Character … »: a Character card is « jouée » when it is
 * PLACED in the Character area (3.7.3), and an automatic effect activates once when its event happens (8.1.3.1). The
 * event happens at the one place a card is placed, `Placement`, which the action of the Main phase (6.5.3) and the
 * `play` of an effect (`Resolve/PlayByEffect`) share; this class says which `when` windows of the cards IN PLAY it
 * opens — both fields' Leader, Character and Stage areas, the card played aside.
 *
 * <a id="l-evenement-play"></a>
 * **The event read** (`gap()`): the verb `play`, no predicate; its subject the player `opponent_player` (« your
 * opponent plays », the side of the waiting effect's seat); its object a Character (`character`, « a Character »,
 * `indefinite`), its filters judged on the card just placed by the one reading of the filters (`CardFilters`: a
 * `base_cost` is the BASE, `CurrentCost::base()` — the printed number unless an effect fixes it, 4.9.2; a card played
 * by an effect pays nothing and keeps its printed cost); its cause, when written, an effect of a card of a printed
 * CATEGORY (`card_effect` with `of`, « using a Character's effect », 2.2.2, 8.1.1: an effect is an order induced by
 * the text of a card). The cause is the card whose effect is resolving when the card is placed — on the field
 * (8.4.3), in no zone for a [Déclenchement] (10.1.5.3), in the trash for an `[En cas de KO]` (10.2.17.2) —, judged
 * by what it IS (2.2), never by where it is; a card played from the hand by the action has no cause. The subject
 * `self_player` (« when you play a Character ») is the side of the waiting effect's seat; the card played never opens
 * its own window (it is aside), and the three cards of the corpus that print it are Leaders, which a play never places.
 *
 * <a id="depuis"></a>
 * **Where it is played from** (`from`, schema 1.7): « When you play a Character with no base effect from your hand »,
 * « When a {Land of Wano} type Character card is played from your trash » — the zone the card left to be placed
 * (`Placement`: the hand for the action of 6.5.3, the zone a `play` instruction names), the hand or the trash, of the
 * waiting effect's seat (`your`). The passive form (predicate `is`, the card as the subject, no object) is read only
 * with a `from`, which says whose card it is.
 *
 * <a id="ou"></a>
 * **Two events linked by `or`** (`WindowEvents::operands()`): the window opens when one of them happens; when both
 * hold for the same card placed, it opens ONCE — one event, one activation (8.1.3.1).
 */
#[Draft]
final readonly class PlayedEvents
{
    public const string PLAY = 'play';

    private const array SUBJECT = ['id', 'resolved', 'source', 'categories'];
    private const array PLAYED = ['id', 'resolved', 'source', 'owner', 'categories', 'filters'];
    private const array EVENT = ['id', 'resolved', 'source', 'subject', 'predicate', 'verb', 'object', 'cause', 'from'];

    /** The zones a `from` may name, `your` (the waiting effect's seat's). */
    private const array FROM = ['hand_zone' => ZoneKind::Hand, 'trash_zone' => ZoneKind::Trash];
    private const array OBJECT = ['id', 'resolved', 'source', 'owner', 'categories', 'filters'];
    private const array OF = ['id', 'resolved', 'source', 'owner', 'categories'];
    private const array CAUSE = ['cause', 'source', 'of'];

    /** 2.2.2 — the printed categories a cause `of` may name. */
    private const array CATEGORIES = [
        'character' => OnePieceCardCategory::Character,
        'leader' => OnePieceCardCategory::Leader,
        'event' => OnePieceCardCategory::Event,
        'stage' => OnePieceCardCategory::Stage,
    ];

    public function __construct(private CompiledTexts $texts, private PrintedCards $cards, private CardFilters $filters)
    {
    }

    /** What keeps this class from reading one `play` event justly, or null. */
    public static function gap(Node $event): ?string
    {
        if ([] !== array_diff($event->filled(), self::EVENT) || false === self::from($event)) {
            return 'champ `from` d\'un événement `play`';
        }
        if (self::passive($event)) {
            return self::playedGap($event);
        }
        $subject = $event->node('subject');
        $plain = null !== $subject && [] === array_diff($subject->filled(), self::SUBJECT);
        if (!$plain || !in_array($subject->strings('categories'), [['opponent_player'], ['self_player']], true)) {
            $categories = implode('`, `', $subject?->strings('categories') ?? []);

            return sprintf('sujet `%s` d\'un événement `play`', $categories);
        }
        $object = $event->node('object');
        if (null === $object || [] !== array_diff($object->filled(), self::OBJECT)
            || ['character'] !== $object->strings('categories')
            || !in_array($object->string('owner'), [null, 'indefinite'], true)) {
            return 'objet d\'un événement `play`';
        }
        foreach ($object->nodes('filters') as $filter) {
            $gap = CardFilters::gap($filter);
            if (null !== $gap) {
                return sprintf('%s sur un événement `play`', $gap);
            }
        }

        return self::causeGap($event->node('cause'));
    }

    /**
     * 8.1.3.1.1 — `$cardId`, just placed by `$seat` in the Character area, by the effect of the card `$cause` (a card
     * number) or by the action (null): the `when` windows of the other cards in play whose event it is, in seat, zone
     * and card order; one this engine cannot read justly is opened and skipped by the executor, named.
     *
     * @return list<QueuedEffect>
     */
    public function opened(GameState $state, int $seat, string $cardId, ?string $cause, ?ZoneKind $from = null): array
    {
        $card = $state->seat($seat)->cardsById()[$cardId] ?? null;
        if (null === $card || !in_array($cardId, $state->seat($seat)->zone(ZoneKind::Character)->ids(), true)) {
            return [];
        }
        $opened = [];
        foreach ($state->seats as $side) {
            foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
                foreach ($side->zone($zone)->cards as $other) {
                    foreach ($other->id === $cardId ? [] : $this->texts->effects($other->cardNumber) as $effect) {
                        $event = WindowEvents::event($effect, self::PLAY);
                        if (null !== $event && (null !== WindowEvents::effectGap($effect)
                            || $this->happens($state, $side->seat, $event, [$seat, $card, $cause, $from]))) {
                            $opened[] = new QueuedEffect(
                                $side->seat,
                                $other->id,
                                $other->cardNumber,
                                $effect->id(),
                                WindowEvents::WHEN,
                            );
                        }
                    }
                }
            }
        }

        return $opened;
    }

    /**
     * Whether one of the events `$event` links (`or`) is this placing — a single opening when several are.
     *
     * @param array{0: int, 1: CardInstance, 2: string|null, 3: ZoneKind|null} $placed the seat that played, the card,
     *                                                                                its cause, the zone it left
     */
    private function happens(GameState $state, int $waiting, Node $event, array $placed): bool
    {
        foreach (WindowEvents::operands($event) as $operand) {
            if ($this->holds($state, $waiting, $operand, $placed)) {
                return true;
            }
        }

        return false;
    }

    /** @param array{0: int, 1: CardInstance, 2: string|null, 3: ZoneKind|null} $placed */
    private function holds(GameState $state, int $waiting, Node $event, array $placed): bool
    {
        [$seat, $card, $cause, $left] = $placed;
        $from = self::from($event);
        $mine = self::passive($event) || ['self_player'] === $event->node('subject')?->strings('categories');
        if (($seat === $waiting) !== $mine || (null !== $from && $from !== $left)) { // #depuis
            return false;
        }
        $played = self::passive($event) ? $event->node('subject') : $event->node('object');
        if (!$this->filters->hold($state, $seat, $card, $played?->nodes('filters') ?? [])) {
            return false;
        }
        $of = $event->node('cause')?->node('of');
        if (null === $of) {
            return true;
        }
        $category = self::CATEGORIES[implode(',', $of->strings('categories'))] ?? null;

        return null !== $cause && $this->cards->card($cause)->category === $category;
    }

    /**
     * [Depuis](#depuis) — the zone of the waiting seat a `from` names; null without one, false for any other form.
     */
    private static function from(Node $event): ZoneKind|false|null
    {
        $from = $event->node('from');
        if (null === $from) {
            return null;
        }
        $plain = [] === array_diff($from->filled(), ['zone', 'owner', 'source']) && 'your' === $from->string('owner');

        return $plain ? self::FROM[(string) $from->string('zone')] ?? false : false;
    }

    /** « a Character card is played from your trash »: the card as the subject, predicate `is`, a `from`. */
    private static function passive(Node $event): bool
    {
        return 'is' === $event->string('predicate');
    }

    /** [Depuis](#depuis) — the passive form: a Character, filters `CardFilters` judges, a `from`, no object. */
    private static function playedGap(Node $event): ?string
    {
        $subject = $event->node('subject');
        $plain = null !== $subject && null !== self::from($event) && null === $event->node('object')
            && [] === array_diff($subject->filled(), self::PLAYED)
            && in_array($subject->strings('categories'), [['character'], ['character_card']], true)
            && in_array($subject->string('owner'), [null, 'indefinite'], true);
        if (!$plain) {
            return 'sujet d\'un événement `play` au passif';
        }
        foreach ($subject->nodes('filters') as $filter) {
            $gap = CardFilters::gap($filter);
            if (null !== $gap) {
                return sprintf('%s sur un événement `play`', $gap);
            }
        }

        return self::causeGap($event->node('cause'));
    }

    /** No cause, or an effect of a card of one printed category, whoever's: `card_effect`, its `of`, nothing else. */
    private static function causeGap(?Node $cause): ?string
    {
        if (null === $cause) {
            return null;
        }
        $of = $cause->node('of');
        $plain = 'card_effect' === $cause->string('cause') && [] === array_diff($cause->filled(), self::CAUSE)
            && null !== $of && [] === array_diff($of->filled(), self::OF)
            && in_array($of->string('owner'), [null, 'indefinite'], true)
            && isset(self::CATEGORIES[implode(',', $of->strings('categories'))]);

        return $plain ? null : 'cause d\'un événement `play`';
    }
}
