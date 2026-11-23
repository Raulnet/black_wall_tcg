<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * 8.1.3.1.1 — the forms of three `when` events that say WHERE a card leaves from (the `from` of the event, schema 1.7):
 * which kind an event is (`kind()`), and what keeps it from being read (`gap()`). `ZoneEvents` opens them.
 *
 * <a id="les-trois-evenements"></a>
 * - **a Character removed from the field** (`left_field`: predicate `is`, verb `leave`, `from` the field): « When your
 *   {Straw Hat Crew} type Character is removed from the field by your opponent's effect ». The subject a Character of
 *   either side (`your`, `opponents`, none), its filters (`CardFilters`); the cause none (any removal: a K.O. in battle
 *   or by an effect, a return, a trash — FAQ `qa_op02`, OP02-027: « removed from the field » is K.O.'d, moved to the
 *   hand, the deck or the trash), or `card_effect` of `your` / `opponents` / either seat;
 * - **a card trashed from the hand by an effect** (`hand_trashed`: predicate `is`, verb `trash`, `from` the hand): « When
 *   a card is trashed from your hand by an effect »; the subject « a card », the hand `your` / `opponents` / either,
 *   the cause `card_effect`, of either seat or of one, and its `of` when written: the seat's Leader named (« by your
 *   [Marshall.D.Teach] Leader's effect »), judged on the card whose effect trashes;
 * - **a card removed from the Life** (`life_removed`: predicate `is`, verb `leave`, `from` the Life): « When a card is
 *   removed from your or your opponent's Life cards »; the subject « a card », the Life `your` / `opponents` / either,
 *   no cause — a damage (4.6.2), an effect, a cost.
 */
#[Draft]
final readonly class ZoneEventForms
{
    public const string LEFT_FIELD = 'left_field';
    public const string HAND_TRASHED = 'hand_trashed';
    public const string LIFE_REMOVED = 'life_removed';
    public const array KINDS = [self::LEFT_FIELD, self::HAND_TRASHED, self::LIFE_REMOVED];

    private const array EVENT = ['id', 'resolved', 'source', 'subject', 'predicate', 'verb', 'from', 'cause'];
    private const array SUBJECT = ['id', 'resolved', 'source', 'owner', 'categories', 'filters'];
    private const array FROM = ['zone', 'owner', 'source'];
    private const array SIDES = [null, 'your', 'opponents'];

    /** Which of the three events `$event` is, or null. */
    public static function kind(Node $event): ?string
    {
        if ('is' !== $event->string('predicate')) {
            return null;
        }

        return match ([$event->string('verb'), $event->node('from')?->string('zone')]) {
            ['leave', 'field'] => self::LEFT_FIELD,
            ['trash', 'hand_zone'] => self::HAND_TRASHED,
            ['leave', 'life_zone'] => self::LIFE_REMOVED,
            default => null,
        };
    }

    /** [Les trois événements](#les-trois-evenements) — what keeps `$event` from being read justly, or null. */
    public static function gap(Node $event): ?string
    {
        $kind = (string) self::kind($event);
        $subject = $event->node('subject');
        $from = $event->node('from');
        $plain = null !== $subject && null !== $from && [] === array_diff($event->filled(), self::EVENT)
            && [] === array_diff($subject->filled(), self::SUBJECT) && [] === array_diff($from->filled(), self::FROM)
            && in_array($subject->string('owner'), [null, 'indefinite', 'your', 'opponents'], true)
            && in_array($from->string('owner'), self::SIDES, true);
        $read = $plain && match ($kind) {
            self::LEFT_FIELD => self::character($subject) && null === $from->string('owner')
                && self::causeRead($event->node('cause'), false),
            self::HAND_TRASHED => self::anyCard($subject) && null !== $event->node('cause')
                && self::causeRead($event->node('cause'), true),
            default => self::anyCard($subject) && null === $event->node('cause'),
        };

        return $read ? null : sprintf('événement `%s` dont la forme n\'est pas lue', $kind);
    }

    /** Whether `$owner` (`your`, `opponents`, none) names `$of`'s side, `$seat` being the seat of the waiting effect. */
    public static function side(?string $owner, int $seat, int $of): bool
    {
        return match ($owner) {
            'your' => $of === $seat,
            'opponents' => $of !== $seat,
            default => true,
        };
    }

    /**
     * 10.2.1.3 — whether the cause `$cause` (none: any) is a removal by `$byEffectOf`'s effect (null: no effect, a
     * battle), `$seat` being the seat of the waiting effect.
     */
    public static function caused(?Node $cause, int $seat, ?int $byEffectOf): bool
    {
        if (null === $cause) {
            return true;
        }

        return null !== $byEffectOf && self::side($cause->string('owner'), $seat, $byEffectOf);
    }

    /** A Character, of the Character area: `character` or `character_card`, filters `CardFilters` judges. */
    private static function character(Node $subject): bool
    {
        if (!in_array($subject->strings('categories'), [['character'], ['character_card']], true)) {
            return false;
        }
        foreach ($subject->nodes('filters') as $filter) {
            if (null !== CardFilters::gap($filter)) {
                return false;
            }
        }

        return true;
    }

    /** « a card », any, no filter, no side of its own. */
    private static function anyCard(Node $subject): bool
    {
        return ['card'] === $subject->strings('categories') && [] === $subject->nodes('filters')
            && in_array($subject->string('owner'), [null, 'indefinite'], true);
    }

    /** None, or `card_effect` of a side or either; `$of`: its `of` may name the seat's Leader by name. */
    private static function causeRead(?Node $cause, bool $of): bool
    {
        if (null === $cause) {
            return true;
        }
        $leader = $cause->node('of');
        $plain = 'card_effect' === $cause->string('cause') && null === $cause->node('agent')
            && [] === array_diff($cause->filled(), ['cause', 'owner', 'source', 'of'])
            && in_array($cause->string('owner'), self::SIDES, true);

        return $plain && (null === $leader || ($of && self::leader($leader)));
    }

    /** « your [X] Leader »: the seat's Leader, filtered by `name` alone. */
    private static function leader(Node $of): bool
    {
        $filters = $of->nodes('filters');
        $named = [] !== $filters && [] === array_filter(
            $filters,
            static fn (Node $filter): bool => 'name' !== $filter->string('filter') || null !== CardFilters::gap($filter),
        );

        return $named && ['leader'] === $of->strings('categories') && 'your' === $of->string('owner')
            && [] === array_diff($of->filled(), ['id', 'resolved', 'source', 'owner', 'categories', 'filters']);
    }
}
