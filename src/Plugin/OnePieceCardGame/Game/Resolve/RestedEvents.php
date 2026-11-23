<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.1.3.1.1 — the `when` window « When this Character becomes rested » (predicate `becomes`, object the state
 * `rested`, subject `this` Character), opened when the card of the effect goes from ACTIVE to RESTED on the field (4.4.1:
 * « épuisée », turned sideways) — a card that arrives rested did not become so, and is not this event.
 *
 * <a id="ou-c-est-ouvert"></a>
 * **Where it opens** — every step that can rest a Character:
 * - the declaration of an attack (7.1.1.1: the attacker is rested), with the attacker's [En attaquant], at their place
 *   (7.1.1.3, `Battle/BattleEffects::whenAttacking()`): two effects of ONE player opened together, ordered by that
 *   player (8.6.1.1, ADR 0296, 0310, `EffectOrder`) — no cause, an attack is no effect;
 * - the activation of a [Bloqueur] (10.1.4.1: the blocker is rested), with its [En bloquant]
 *   (`Battle/BattleEffects::whenBlocking()`) — no cause;
 * - a cost paid and an instruction applied (`ZoneEvents::opened()`, which compares the state before and after the
 *   step, as for a card leaving a zone): by the seat of the effect, its card the source.
 *
 * <a id="la-cause"></a>
 * **Its cause** (`cause`): none — whatever rested it; or `card_effect` of a Character of one side (« … becomes rested
 * by your opponent's Character's effect »): the effect's seat is that side and its card is printed a Character (2.2).
 *
 * The windows of a card that left the field in the same step wait for nothing (8.1.3.1.3): only the cards still on
 * the field AFTER the step are read.
 */
#[Draft]
final readonly class RestedEvents
{
    private const array EVENT = ['id', 'resolved', 'source', 'subject', 'predicate', 'object', 'cause'];
    private const array SUBJECT = ['id', 'resolved', 'source', 'owner', 'categories'];
    private const array CAUSE = ['cause', 'source', 'of'];
    private const array OF = ['id', 'resolved', 'source', 'owner', 'categories'];

    public function __construct(private CompiledTexts $texts, private PrintedCards $cards)
    {
    }

    /** Whether `$event` is « … becomes rested ». */
    public static function is(Node $event): bool
    {
        $object = $event->node('object');

        return 'becomes' === $event->string('predicate') && null === $event->string('verb')
            && 'state' === $object?->string('filter') && 'rested' === $object->node('value')?->string('state');
    }

    /** What keeps « … becomes rested » from being read justly, or null. */
    public static function gap(Node $event): ?string
    {
        $subject = $event->node('subject');
        $read = null !== $subject && [] === array_diff($event->filled(), self::EVENT)
            && [] === array_diff($subject->filled(), self::SUBJECT) && 'this' === $subject->string('owner')
            && ['character'] === $subject->strings('categories') && self::causeRead($event->node('cause'));

        return $read ? null : 'événement `becomes rested` dont la forme n\'est pas lue';
    }

    /**
     * [Où c'est ouvert](#ou-c-est-ouvert) — the windows of `$card`, of `$seat`, rested by an attack or a block: no
     * cause.
     *
     * @return list<QueuedEffect>
     */
    public function ofCard(int $seat, CardInstance $card): array
    {
        return $this->waiting($seat, $card, null, null);
    }

    /**
     * [Où c'est ouvert](#ou-c-est-ouvert) — the windows of the Characters active in `$before` and rested in `$after`,
     * `$byEffectOf` the seat whose effect rested them (null: none), `$source` that effect's card.
     *
     * @return list<QueuedEffect>
     */
    public function between(GameState $before, GameState $after, ?int $byEffectOf, ?string $source): array
    {
        $opened = [];
        foreach ($after->seats as $side) {
            $was = [];
            foreach ($before->seat($side->seat)->zone(ZoneKind::Character)->cards as $card) {
                $was[$card->id] = $card->orientation;
            }
            foreach ($side->zone(ZoneKind::Character)->cards as $card) {
                $became = Orientation::Active === ($was[$card->id] ?? null)
                    && Orientation::Rested === $card->orientation;
                $category = $became ? $this->category($before, $byEffectOf, $source) : null;
                $opened = $became ? [...$opened, ...$this->waiting($side->seat, $card, $byEffectOf, $category)]
                    : $opened;
            }
        }

        return $opened;
    }

    /**
     * @return list<QueuedEffect> the `becomes rested` windows of `$card` its cause satisfies — one this engine cannot
     *                            read is opened, to be skipped, named
     */
    private function waiting(int $seat, CardInstance $card, ?int $by, ?OnePieceCardCategory $sourceCategory): array
    {
        $opened = [];
        foreach ($this->texts->effects($card->cardNumber) as $effect) {
            $event = WindowEvents::event($effect, WindowEvents::BECOMES_RESTED);
            if (null === $event) {
                continue;
            }
            $read = null === WindowEvents::effectGap($effect);
            if (!$read || self::caused($event->node('cause'), $seat, $by, $sourceCategory)) {
                $opened[] = new QueuedEffect($seat, $card->id, $card->cardNumber, $effect->id(), WindowEvents::WHEN);
            }
        }

        return $opened;
    }

    /** [La cause](#la-cause) — whether the rest, by `$by`'s effect of a card of `$category`, is the one awaited. */
    private static function caused(?Node $cause, int $seat, ?int $by, ?OnePieceCardCategory $category): bool
    {
        if (null === $cause) {
            return true;
        }
        $owner = $cause->node('of')?->string('owner');
        $side = match ($owner) {
            'your' => $by === $seat,
            'opponents' => null !== $by && $by !== $seat,
            default => null !== $by,
        };

        return $side && (null === $cause->node('of') || OnePieceCardCategory::Character === $category);
    }

    private static function causeRead(?Node $cause): bool
    {
        if (null === $cause) {
            return true;
        }
        $of = $cause->node('of');

        return 'card_effect' === $cause->string('cause') && [] === array_diff($cause->filled(), self::CAUSE)
            && (null === $of || ([] === array_diff($of->filled(), self::OF)
                && ['character'] === $of->strings('categories')));
    }

    /** The printed category of the card whose effect rests, found on `$by`'s side before the step. */
    private function category(GameState $before, ?int $by, ?string $source): ?OnePieceCardCategory
    {
        if (null === $by || null === $source) {
            return null;
        }
        foreach ($before->seat($by)->zones as $zone) {
            foreach ($zone->cards as $card) {
                if ($card->id === $source) {
                    return $this->cards->card($card->cardNumber)->category;
                }
            }
        }

        return null;
    }
}
