<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * <a id="a-la-fin-du-combat"></a>
 * **« At the end of a battle in which this Character battles your opponent's Character [with a cost of 5 or less],
 * … »** (`at_end_of_battle`, 7.1.5.2: « Les effets "à la fin de ce combat" ou "si ce … combat" s'activent ») — the
 * window event (`windows[].event`, predicate `battles`) is read in ONE form: the subject the card of the effect
 * (`this`, a Leader or a Character, 8.4.4.3), the object the opponent's Characters, filtered or not. It opens at the
 * End of the battle (`Battle/EndOfBattle`) when the card of the effect is one of the two cards of that battle — the
 * attacker, or the card attacked (the blocker once it blocked, 7.1.2.2) —, is still on the field (the FAQ,
 * `qa_st-08`: K.O.'d in that battle, « No, you cannot » activate it), and the other card is one of the opponent's
 * Characters that holds the filters where it is now (`CardFilters`, one reading of the field and of the trash). The
 * active seat's first, then the other's (8.6.1), each seat's ordered by it (8.6.1.1).
 *
 * The battle stays in progress while they resolve (`State/Battle#fin`), so that « the opponent's Character you
 * battled with » names its card (`BattleCards#carte-du-combat`). An effect of this window whose event is of another
 * form is opened and skipped, named (`effectGap()`).
 */
#[Draft]
final readonly class EndOfBattleEvents
{
    public const string WINDOW = 'at_end_of_battle';

    private const array EVENT = ['id', 'resolved', 'source', 'subject', 'predicate', 'object'];
    private const array SELECTOR = ['id', 'resolved', 'source', 'owner', 'categories', 'filters'];

    public function __construct(private CompiledTexts $texts, private CardFilters $filters)
    {
    }

    /** The event of the effect's window `at_end_of_battle`, or null. */
    public static function event(CompiledEffect $effect): ?Node
    {
        foreach ($effect->node->nodes('windows') as $window) {
            if (self::WINDOW === $window->string('window')) {
                return $window->node('event');
            }
        }

        return null;
    }

    /** What keeps the event of the effect from being read in [its one form](#a-la-fin-du-combat), or null. */
    public static function effectGap(CompiledEffect $effect): ?Gap
    {
        $event = self::event($effect);
        $subject = $event?->node('subject');
        $object = $event?->node('object');
        $read = null !== $event && null !== $subject && null !== $object
            && [] === array_diff($event->filled(), self::EVENT)
            && BattledCondition::PREDICATE === $event->string('predicate')
            && 'this' === $subject->string('owner') && [] === array_diff($subject->filled(), self::SELECTOR)
            && [] === $subject->nodes('filters') && 1 === count($subject->strings('categories'))
            && in_array($subject->strings('categories')[0], ['leader', 'character'], true)
            && 'opponents' === $object->string('owner') && ['character'] === $object->strings('categories')
            && [] === array_diff($object->filled(), self::SELECTOR);
        $filters = null;
        foreach ($object?->nodes('filters') ?? [] as $filter) {
            $filters ??= CardFilters::gap($filter, null, true);
        }

        return $read && null === $filters ? null : Gap::engine(sprintf(
            'événement de la fenêtre `%s` hors de la forme lue',
            self::WINDOW,
        ), $event?->id() ?? $effect->id());
    }

    /** 7.1.5.2 — the effects of the battle's two cards whose window this end opens: the active seat's first. */
    public function opening(GameState $state): GameState
    {
        $battle = $state->battle;
        $active = $state->activeSeat;
        if (null === $battle || null === $active || null === $battle->target) {
            return $state;
        }
        $cards = [$active => [$battle->attacker, $battle->target], 1 - $active => [$battle->target, $battle->attacker]];
        foreach ([$active, 1 - $active] as $seat) {
            [$own, $other] = $cards[$seat];
            $state = EffectOrder::opening($state, $this->opened($state, $seat, $own, $other));
        }

        return $state;
    }

    /** @return list<QueuedEffect> */
    private function opened(GameState $state, int $seat, string $own, string $other): array
    {
        $card = null;
        foreach ([ZoneKind::Leader, ZoneKind::Character] as $zone) {
            foreach ($state->seat($seat)->zone($zone)->cards as $held) {
                $card = $held->id === $own ? $held : $card;
            }
        }
        if (null === $card) {
            return []; // the FAQ (`qa_st-08`): no longer on the field, nothing activates
        }
        $opened = [];
        foreach ($this->texts->effects($card->cardNumber) as $effect) {
            $event = CompiledEffect::TEXT === $effect->section ? self::event($effect) : null;
            if (null === $event) {
                continue;
            }
            if (null !== self::effectGap($effect) || $this->battledHeld($state, 1 - $seat, $other, $event, $own)) {
                $opened[] = new QueuedEffect($seat, $card->id, $card->cardNumber, $effect->id(), self::WINDOW);
            }
        }

        return $opened;
    }

    /** Whether the other card of the battle is one of the opponent's Characters holding the object's filters. */
    private function battledHeld(GameState $state, int $owner, string $other, Node $event, string $source): bool
    {
        $card = $state->seat($owner)->cardsById()[$other] ?? null;
        $object = $event->node('object');
        if (null === $card || null === $object) {
            return false;
        }
        $wasCharacter = !in_array($other, $state->seat($owner)->zone(ZoneKind::Leader)->ids(), true);

        return $wasCharacter && $this->filters->hold($state, $owner, $card, $object->nodes('filters'), $source);
    }
}
