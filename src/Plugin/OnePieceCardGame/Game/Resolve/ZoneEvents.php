<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.1.3.1.1 — the `when` windows of a card LEAVING a zone (`ZoneEventForms`: a Character removed from the field, a
 * card trashed from the hand by an effect, a card removed from the Life), opened by comparing the state before and
 * after one step that moves cards: what was there and is no more is what left, each card one event.
 *
 * <a id="ou-c-est-ouvert"></a>
 * **Where it opens** — every step that can move such a card, with its cause:
 * - an instruction of an effect (`ResolveEffects`), by the effect's seat, its card the source;
 * - a cost paid (`Cost/CostApplier`), by the seat paying, the card of the effect it activates the source (a card
 *   removed or trashed by a cost is so by that effect, as a DON!! returned by one, `DonReturnedEvents`);
 * - the answer to a replacement (`EffectAnswerApplier`): a K.O. or a return declined happens by its own cause, what the
 *   replacement's action moves by the replacing seat; a damage replaced, by that seat;
 * - the Damage step (`Battle/DamageStep`): a Character K.O.'d in battle, a Life card taken by a damage — no effect;
 * - the answer to a `[Déclenchement]` (`Battle/TriggerApplier`): the Life card leaves then — no effect.
 * A Character trashed for a sixth one never comes here: « un traitement lié aux règles, et aucun effet ne peut y être
 * appliqué » (3.7.6.1.1; FAQ `qa_op16`: it does not open « removed from the field »). Nor does a card
 * played — an Event placed in the trash is played, not trashed (4.7.1): `$playing` leaves the hand out.
 *
 * The same comparison opens « When this Character becomes rested » (`RestedEvents#ou-c-est-ouvert`): its windows join
 * the same group, one event having opened them all.
 *
 * The windows wait on the cards in play AFTER the step (a card that left with the others waits for nothing,
 * 8.1.3.1.3); the subject is read on the card as it was in its zone BEFORE it. One whose form is not read opens at
 * every such step and is skipped, named.
 */
#[Draft]
final readonly class ZoneEvents
{
    public function __construct(
        private CompiledTexts $texts,
        private CardFilters $filters,
        private ?RestedEvents $rested = null,
    ) {
    }

    /**
     * [Où c'est ouvert](#ou-c-est-ouvert) — the windows the moves between `$before` and `$after` satisfy, joining the
     * queue (`EffectOrder::opening()`); `$byEffectOf` the seat whose effect moved them (null: none), `$source` that
     * effect's card, `$causes` a cause of its own for some cards (`id => seat|null`).
     *
     * @param array<string, int|null> $causes
     */
    public function opened(
        GameState $before,
        GameState $after,
        ?int $byEffectOf,
        ?string $source = null,
        array $causes = [],
        bool $playing = false,
    ): GameState {
        $moves = self::moves($before, $after, $playing);
        $opened = $this->rested?->between($before, $after, $byEffectOf, $source) ?? []; // RestedEvents#ou-c-est-ouvert
        if ([] === array_filter($moves)) {
            return EffectOrder::opening($after, $opened);
        }
        foreach ($after->seats as $side) {
            foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
                foreach ($side->zone($zone)->cards as $card) {
                    $cause = [$byEffectOf, $source, $causes];
                    $opened = [...$opened, ...$this->waiting($before, $side->seat, $card, $moves, $cause)];
                }
            }
        }

        return EffectOrder::opening($after, $opened);
    }

    /**
     * The windows of `$card`, of `$seat`, that the moves open — one per move it waits for; one whose form is not read
     * once, to be skipped.
     *
     * @param array<string, list<array{0: int, 1: CardInstance}>>         $moves
     * @param array{0: int|null, 1: string|null, 2: array<string, int|null>} $cause
     *
     * @return list<QueuedEffect>
     */
    private function waiting(GameState $before, int $seat, CardInstance $card, array $moves, array $cause): array
    {
        $opened = [];
        foreach ($this->texts->effects($card->cardNumber) as $effect) {
            foreach (ZoneEventForms::KINDS as $kind) {
                $event = WindowEvents::event($effect, $kind);
                if (null === $event || [] === $moves[$kind]) {
                    continue;
                }
                $count = null !== WindowEvents::effectGap($effect)
                    ? 1
                    : $this->count($before, $seat, $event, $moves[$kind], $cause);
                for ($n = 0; $n < $count; ++$n) {
                    $opened[] = new QueuedEffect($seat, $card->id, $card->cardNumber, $effect->id(), WindowEvents::WHEN);
                }
            }
        }

        return $opened;
    }

    /**
     * How many of the moves `$event` waits for, `$waiting` the seat of its effect.
     *
     * @param list<array{0: int, 1: CardInstance}>                          $moves
     * @param array{0: int|null, 1: string|null, 2: array<string, int|null>} $cause
     */
    private function count(GameState $before, int $waiting, Node $event, array $moves, array $cause): int
    {
        [$byEffectOf, $source, $causes] = $cause;
        $count = 0;
        foreach ($moves as [$seat, $card]) {
            $by = array_key_exists($card->id, $causes) ? $causes[$card->id] : $byEffectOf;
            $from = array_key_exists($card->id, $causes) ? null : $source;
            if ($this->happens($before, $waiting, $event, [$seat, $card, $by, $from])) {
                ++$count;
            }
        }

        return $count;
    }

    /** @param array{0: int, 1: CardInstance, 2: int|null, 3: string|null} $move */
    private function happens(GameState $before, int $waiting, Node $event, array $move): bool
    {
        [$seat, $card, $by, $source] = $move;
        $subject = $event->node('subject');
        $cause = $event->node('cause');
        if (ZoneEventForms::LEFT_FIELD === ZoneEventForms::kind($event)) {
            return ZoneEventForms::side($subject?->string('owner'), $waiting, $seat)
                && $this->filters->hold($before, $seat, $card, $subject?->nodes('filters') ?? [])
                && ZoneEventForms::caused($cause, $waiting, $by);
        }
        $side = ZoneEventForms::side($event->node('from')?->string('owner'), $waiting, $seat);
        if (ZoneEventForms::LIFE_REMOVED === ZoneEventForms::kind($event)) {
            return $side;
        }
        $of = $cause?->node('of');

        return $side && null !== $by && ZoneEventForms::caused($cause, $waiting, $by)
            && (null === $of || $this->leader($before, $waiting, $of, $source));
    }

    /** « by your [X] Leader's effect » — the effect's card is `$waiting`'s Leader, and it is named so. */
    private function leader(GameState $before, int $waiting, Node $of, ?string $source): bool
    {
        foreach ($before->seat($waiting)->zone(ZoneKind::Leader)->cards as $leader) {
            if ($leader->id === $source) {
                return $this->filters->hold($before, $waiting, $leader, $of->nodes('filters'));
            }
        }

        return false;
    }

    /**
     * The cards that left, by kind: a Character no longer in its seat's Character area; a card of a hand now in that
     * seat's trash (none while `$playing`); a card no longer in its seat's Life.
     *
     * @return array<string, list<array{0: int, 1: CardInstance}>>
     */
    private static function moves(GameState $before, GameState $after, bool $playing): array
    {
        $moves = array_fill_keys(ZoneEventForms::KINDS, []);
        foreach ($before->seats as $side) {
            $now = $after->seat($side->seat);
            $trash = $now->zone(ZoneKind::Trash)->ids();
            $kinds = [
                ZoneEventForms::LEFT_FIELD => [ZoneKind::Character, $now->zone(ZoneKind::Character)->ids(), false],
                ZoneEventForms::HAND_TRASHED => [ZoneKind::Hand, $playing ? [] : $trash, true],
                ZoneEventForms::LIFE_REMOVED => [ZoneKind::Life, $now->zone(ZoneKind::Life)->ids(), false],
            ];
            foreach ($kinds as $kind => [$zone, $ids, $into]) {
                foreach ($side->zone($zone)->cards as $card) {
                    if (in_array($card->id, $ids, true) === $into) {
                        $moves[$kind][] = [$side->seat, $card];
                    }
                }
            }
        }

        return $moves;
    }
}
