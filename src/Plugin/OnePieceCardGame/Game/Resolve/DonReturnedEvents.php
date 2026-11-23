<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.1.3.1.1 — the event « When a DON!! card on your field is returned to your DON!! deck » (predicate `is`, verb
 * `return`, the subject `don_card` of the `field`, `to` the DON!! deck): a `when` window opened each time DON!! of a
 * seat's field go back to its DON!! deck at the SAME TIME — one cost `DON!! −2` is one event, two costs `DON!! −1` two
 * (FAQ `qa_eb02`, `qa_op09`: « This effect only activates when 2 or more DON!! cards are returned to your DON!! deck at
 * the same time »; `qa_op02`: « DON!! −2 » gains +1000 power once).
 *
 * <a id="ce-qui-est-lu"></a>
 * **What is read**: the side — `your` (the effect's seat's DON!!), or none (« a DON!! card on the field »: either
 * seat's, FAQ `qa_op02`: it « include[s] when my opponent's DON!! card is returned to my opponent's DON!! deck »); the
 * number — one or more, or « 2 or more » (`exactly_n` `or_more`); the cause — none (an effect of either seat, FAQ
 * `qa_op06`, `qa_st-10`), or `card_effect` of `your` / `opponents` seat: a DON!! returned by a cost is returned by the
 * effect that cost activates, its payer's (FAQ `qa_op04`: a `[Trigger] DON!! −1` opens « by your effect »).
 *
 * <a id="ou-c-est-ouvert"></a>
 * **Where it opens**: a cost `DON!! −X` paid (`Cost/CostApplier`), and an instruction of an effect that returns DON!!
 * (`DonReturns`, opened by `ResolveEffects` once the instruction is applied, whoever performs it — the cause being the
 * effect's seat). The effects opened wait for the resolution in progress to end (8.6.3), like any other.
 */
#[Draft]
final readonly class DonReturnedEvents
{
    public const string KIND = 'don_returned';
    private const array SUBJECT = ['id', 'resolved', 'source', 'owner', 'quantity', 'categories', 'zone'];
    private const array EVENT = ['id', 'resolved', 'source', 'subject', 'predicate', 'verb', 'to', 'cause'];

    public function __construct(private CompiledTexts $texts)
    {
    }

    /** Whether the event is a DON!! returned to the DON!! deck. */
    public static function is(Node $event): bool
    {
        return 'is' === $event->string('predicate') && 'return' === $event->string('verb')
            && ['don_card'] === $event->node('subject')?->strings('categories')
            && 'don_deck_zone' === $event->node('to')?->string('zone');
    }

    /** [Ce qui est lu](#ce-qui-est-lu) — what keeps the event from being read, or null. */
    public static function gap(Node $event): ?string
    {
        $subject = $event->node('subject');
        $zone = $subject?->node('zone');
        $plain = null !== $subject && [] === array_diff($event->filled(), self::EVENT)
            && [] === array_diff($subject->filled(), self::SUBJECT)
            && in_array($subject->string('owner'), [null, 'indefinite'], true)
            && 'field' === $zone?->string('zone') && in_array($zone->string('owner'), [null, 'your'], true)
            && 'your' === $event->node('to')?->string('owner') && null !== self::least($subject);
        $cause = $event->node('cause');
        $caused = null === $cause || ('card_effect' === $cause->string('cause')
            && [] === array_diff($cause->filled(), ['cause', 'owner', 'source', 'resolved'])
            && in_array($cause->string('owner'), [null, 'your', 'opponents'], true));

        return $plain && $caused ? null : 'événement « DON!! renvoyée au deck DON!! » dont la forme n\'est pas lue';
    }

    /**
     * [Où c'est ouvert](#ou-c-est-ouvert) — `$count` DON!! of `$seat` returned to its DON!! deck at once, by an effect
     * (or the cost of one) of `$byEffectOf`: the `when` windows it satisfies join the queue (`EffectOrder::opening()`).
     */
    public function opened(GameState $state, int $seat, int $count, int $byEffectOf): GameState
    {
        $opened = [];
        foreach ($count > 0 ? $state->seats : [] as $side) {
            foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
                foreach ($side->zone($zone)->cards as $card) {
                    foreach ($this->texts->effects($card->cardNumber) as $effect) {
                        $event = WindowEvents::event($effect, self::KIND);
                        if (null !== $event && (null !== WindowEvents::effectGap($effect)
                            || self::happens($event, $side->seat, $seat, $count, $byEffectOf))) {
                            $opened[] = new QueuedEffect(
                                $side->seat,
                                $card->id,
                                $card->cardNumber,
                                $effect->id(),
                                WindowEvents::WHEN,
                            );
                        }
                    }
                }
            }
        }

        return EffectOrder::opening($state, $opened);
    }

    /**
     * The DON!! each seat has in its DON!! deck now — what `opened()` compares before and after an instruction.
     *
     * @return array{0: int, 1: int}
     */
    public static function decks(GameState $state): array
    {
        return [count($state->seat(0)->donsIn(DonState::Deck)), count($state->seat(1)->donsIn(DonState::Deck))];
    }

    /** `$waiting`'s effect waits for `$event`: `$count` DON!! of `$seat` returned, by an effect of `$byEffectOf`. */
    private static function happens(Node $event, int $waiting, int $seat, int $count, int $byEffectOf): bool
    {
        $subject = $event->node('subject');
        $mine = 'your' === $subject?->node('zone')?->string('owner');
        $owner = $event->node('cause')?->string('owner');
        $caused = match ($owner) {
            'your' => $byEffectOf === $waiting,
            'opponents' => $byEffectOf !== $waiting,
            default => true,
        };

        return (!$mine || $seat === $waiting) && $count >= (int) self::least($subject) && $caused;
    }

    /** How many DON!! the event asks at least: one, or the N of « N or more »; null for another number. */
    private static function least(?Node $subject): ?int
    {
        $quantity = $subject?->node('quantity');
        if (null === $quantity) {
            return 1;
        }

        return 'exactly_n' === $quantity->string('quantity') && 'or_more' === $quantity->string('comparator')
            ? $quantity->int('value')
            : null;
    }
}
