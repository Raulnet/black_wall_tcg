<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.1.3.1.1 — the `when` window « When you activate an Event » (verb `activate`, no predicate, the subject the player
 * `self_player`, the object « an Event », no filter): opened when the player of the waiting card ACTIVATES an Event
 * — from the hand in the Main phase (6.5.3.1, 2.7.3, `Play/PlayEffects::eventActivated()`), as a [Contre] (7.1.3.1.2,
 * `Battle/CounterApplier`), or [played by an effect](#joue-par-un-effet).
 *
 * <a id="apres-l-evenement"></a>
 * **The Event's effect first** (FAQ `qa_op11`, on « When your opponent activates an Event »: « The Event's effect
 * will be resolved before this card's effect »): the window's effects join the queue AFTER the Event's own effect, in a group of their own — never with it,
 * so that no `order` request lets the player put them first. The Event's effect and these windows being the same
 * player's, the queue resolves them in the order they opened (8.6.1). An Event activated whose « you may » is declined
 * is still activated (FAQ `qa_op10`).
 *
 * <a id="ce-qui-n-ouvre-pas"></a>
 * <a id="joue-par-un-effet"></a>
 * **An Event PLAYED by an effect** (« play up to 1 card … », `Resolve/PlayByEffect`, ADR 0254) is activated (ADR 0349,
 * 2.7.3, 4.7.1): the windows open after its effect, as from the hand (`Play/PlayEffects::playedByEffect()`).
 *
 * **What does not open it**: a [Déclenchement] of an Event (FAQ `qa_op04`, `qa_op10`: « Activating a [Trigger] is not
 * the same as activating an Event »).
 *
 * <a id="le-bloqueur-adverse"></a>
 * **« When your opponent activates [Blocker] »** (10.1.4.1, 7.1.2.1) — the subject the opponent of the waiting card,
 * the object the keyword: opened on the attacking seat's field when the attacked seat activates a [Bloqueur], with the
 * blocker's [En bloquant] (`Battle/BattleEffects::whenBlocking()`); the active player's effect resolves first (8.6.1).
 * A condition of the effect is read when it resolves, before the [En bloquant] (FAQ `qa_op09`).
 *
 * <a id="l-evenement-adverse"></a>
 * **« When your opponent activates an Event »** stays a gap (`gap()`): both cards print it under [Your Turn], so the
 * Event is the non-active player's and the waiting effect the active player's — 8.6.1 resolves the active player's
 * effect first, the opposite of what the FAQ asks (`qa_op11`). The queue does not guarantee that order.
 */
#[Draft]
final readonly class EventActivations
{
    public const string KIND = 'activate_event';
    public const string BLOCKER = 'activate_blocker';

    private const array EVENT = ['id', 'resolved', 'source', 'subject', 'verb', 'object'];
    private const array PLAYER = ['id', 'resolved', 'source', 'categories'];
    private const array OBJECT = ['id', 'resolved', 'source', 'owner', 'categories'];

    public function __construct(private CompiledTexts $texts)
    {
    }

    /** Whether `$event` is « When your opponent activates [Blocker] » ([Le Bloqueur adverse](#le-bloqueur-adverse)). */
    public static function blocker(Node $event): bool
    {
        return 'activate' === $event->string('verb') && null === $event->string('predicate')
            && 'blocker' === $event->node('object')?->string('keyword');
    }

    /** [Le Bloqueur adverse](#le-bloqueur-adverse) — what keeps it from being read justly, or null. */
    public static function blockerGap(Node $event): ?string
    {
        $object = $event->node('object');
        $subject = $event->node('subject');
        $read = [] === array_diff($event->filled(), self::EVENT) && null !== $subject
            && ['opponent_player'] === $subject->strings('categories')
            && [] === array_diff($subject->filled(), self::PLAYER)
            && null !== $object && [] === array_diff($object->filled(), ['id', 'resolved', 'source', 'keyword']);

        return $read ? null : 'fenêtre `when` sur un `[Bloqueur]` activé dont la forme n\'est pas lue';
    }

    /**
     * [Le Bloqueur adverse](#le-bloqueur-adverse) — the windows of the attacking seat's cards in play, `$blocked` being
     * the seat that activated a [Bloqueur]: they join the queue with its [En bloquant] (`Battle/BattleEffects`).
     *
     * @return list<QueuedEffect>
     */
    public function blocked(GameState $state, int $blocked): array
    {
        $opened = [];
        $seat = 1 - $blocked;
        $side = $state->seat($seat);
        foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
            foreach ($side->zone($zone)->cards as $card) {
                foreach ($this->texts->effects($card->cardNumber) as $effect) {
                    $queued = new QueuedEffect($seat, $card->id, $card->cardNumber, $effect->id(), WindowEvents::WHEN);
                    $opened = null === WindowEvents::event($effect, self::BLOCKER) ? $opened : [...$opened, $queued];
                }
            }
        }

        return $opened;
    }

    /** Whether `$event` is « … activate(s) an Event ». */
    public static function is(Node $event): bool
    {
        return 'activate' === $event->string('verb') && null === $event->string('predicate')
            && ['event'] === $event->node('object')?->strings('categories');
    }

    /** What keeps « When you activate an Event » from being read justly, or null. */
    public static function gap(Node $event): ?string
    {
        $subject = $event->node('subject');
        $object = $event->node('object');
        $plain = null !== $subject && null !== $object && [] === array_diff($event->filled(), self::EVENT)
            && [] === array_diff($subject->filled(), self::PLAYER) && [] === array_diff($object->filled(), self::OBJECT)
            && in_array($object->string('owner'), [null, 'indefinite'], true);
        if ($plain && ['opponent_player'] === $subject->strings('categories')) {
            return 'fenêtre `when` sur un Événement adverse activé : la file ne garantit pas l\'ordre de la FAQ';
        }

        return $plain && ['self_player'] === $subject->strings('categories')
            ? null
            : 'fenêtre `when` sur l\'activation d\'un Événement dont la forme n\'est pas lue';
    }

    /**
     * [Après l'Événement](#apres-l-evenement) — `$seat` activated an Event whose effect is already queued: the windows
     * of `$seat`'s cards in play that wait for it join the queue after it (one whose form is not read, to be skipped).
     */
    public function opened(GameState $state, int $seat): GameState
    {
        $opened = [];
        $side = $state->seat($seat);
        foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
            foreach ($side->zone($zone)->cards as $card) {
                foreach ($this->texts->effects($card->cardNumber) as $effect) {
                    $event = WindowEvents::event($effect, self::KIND);
                    $mine = null !== $event && ['self_player'] === $event->node('subject')?->strings('categories');
                    $queued = new QueuedEffect($seat, $card->id, $card->cardNumber, $effect->id(), WindowEvents::WHEN);
                    $opened = $mine ? [...$opened, $queued] : $opened;
                }
            }
        }

        return EffectOrder::opening($state, $opened);
    }
}
