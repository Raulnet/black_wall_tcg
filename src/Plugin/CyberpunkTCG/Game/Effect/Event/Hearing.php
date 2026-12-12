<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Event;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityTrigger;
use App\Plugin\CyberpunkTCG\Game\Ability\Bearer;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\EventCondition;
use App\Plugin\CyberpunkTCG\Game\Effect\Triggered;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\TurnMark;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="qui-entend"></a>
 * Who hears an event, and what it makes pending — cyberpunk E8/2.18, 10.16.1, 10.16.2: every line of a card whose
 * trigger written in words is met ([`EventMatch`](EventMatch.php#entendre)), at once.
 *
 * - **Where a trigger works**: a Unit or a Legend on the field, a face-up Legend in the Legends area, a Gear equipped
 *   there for a line its holder bears (11.9.4, 4.11.3) — never the hand, the deck, the trash, the Eddies, a face-down
 *   Legend (FAQ A178, A224, A127). The listeners are read on the state BEFORE the event when it moved a piece
 *   (10.10.1: « an ARASAKA Unit is defeated » heard by the Yorinobu that was defeated, FAQ A302), pending on the
 *   state after, controlled by the seat that controlled it there.
 * - **« The first time … each turn »** (`first_time_each_turn`) is a condition of the trigger (FAQ A101, A135): the
 *   first occurrence of the turn, read for EVERY copy of the game, in play or not, writes its
 *   [mark](../../State/Effect/TurnMark.php) — the corpus card, its line, the seat it is read for, the piece « this »
 *   names — and only an occurrence that writes it triggers, once (FAQ A127, A227, A228, A229, A299, A300, A303).
 * - **An event a condition looks back over this turn** (E8/2.23.2, « unless you played a Program this turn ») writes
 *   the same mark for every copy, and makes nothing pending.
 * - **The triggers effects created** (E8/2.23.3): « the next time … this turn » met becomes pending, and an event a
 *   created trigger's condition awaits since the resolution writes its mark ([`Awaited`](Awaited.php)) — before the
 *   lines of the cards, in the order they were created.
 * - **A moment of the turn** (« At the start of your turn », « At the end of your turn », 8.6.2.2, 8.16.1): each line
 *   of the turn player's pieces in play that waits for it, once.
 *
 * **A trigger whose words are not all read** ([`EventMatch::unread()`](EventMatch.php#ce-qui-n-est-pas-lu): a colour,
 * a verb the engine does not emit) is heard by no one: its line is neither pending nor counted skipped, and the
 * register names it.
 */
final class Hearing
{
    private EventMatch $match;

    private Awaited $awaited;

    /** @var array<string, list<array{AbilityLine, int}>> by printed card, its lines' triggers written in words */
    private array $worded = [];

    /** @var array<string, list<array{0: AbilityLine, 1: AbilityTrigger}>> by printed card, its conditions' events */
    private array $lookedBack = [];

    public function __construct(
        private readonly Abilities $abilities,
        private readonly CharacteristicsReader $reader,
        private readonly Triggered $triggered,
    ) {
        $this->match = new EventMatch($reader);
        $this->awaited = new Awaited($abilities);
    }

    /**
     * @return array{0: GameState, 1: int, 2: list<array{0: string, 1: string}>} the state with the effects pending and
     *     the marks written, how many, and each time a line not executed was met (its copy and its card)
     */
    public function heard(GameState $after, Occurrence $event, ?GameState $before = null): array
    {
        $read = $before ?? $after;
        $known = [];
        foreach ($after->effects->oncePerTurn as $mark) {
            $known[$mark->key()] = true;
        }
        $marks = [];
        $met = [];
        foreach ($this->listeners($read) as [$listener, $line, $index]) {
            $trigger = $line->ability?->triggers[$index] ?? null;
            if (null === $trigger || !\in_array($trigger->timing, EventMatch::EVENTS, true)) {
                continue;
            }
            $first = 'first_time_each_turn' === $trigger->timing;
            if (!$first && !$listener->inPlay) {
                continue;
            }
            $times = $this->match->times($trigger, $index, $event, $listener);
            if ([] !== $times && $first) {
                $mark = new TurnMark($listener->card, $line->index, $listener->seat, EventMatch::about(
                    $trigger,
                    $listener,
                ), $after->turn);
                if (isset($known[$mark->key()])) {
                    continue;
                }
                $marks[$mark->key()] = $mark;
                $times = [$times[0]];
            }
            if ($listener->inPlay) {
                foreach ($times as $bound) {
                    $met[] = [$listener, $line->index, $index, $bound];
                }
            }
        }
        $marks = [...$marks, ...$this->lookedBackMarks($read, $event, $after->turn, $known)];
        if ([] !== $marks) {
            $all = [...$after->effects->oncePerTurn, ...array_values($marks)];
            $after = $after->withEffects($after->effects->withOncePerTurn($all));
        }

        [$after, $awaited] = $this->awaited->heard($after, $event);
        [$after, $count, $left] = $this->pended($after, $met, null === $before ? null : $read);

        return [$after, $count + $awaited, $left];
    }

    /**
     * E8/2.23.2: the marks of the lines whose condition looks back over this turn and `$event` meets — written, never
     * pending —, those the turn already has left out.
     *
     * @param array<string, true> $known
     *
     * @return array<string, TurnMark>
     */
    private function lookedBackMarks(GameState $read, Occurrence $event, int $turn, array $known): array
    {
        $marks = [];
        foreach ($this->lookingBack($read) as [$listener, $line, $trigger]) {
            if ([] === $this->match->times($trigger, 0, $event, $listener)) {
                continue;
            }
            $about = EventMatch::about($trigger, $listener);
            $mark = new TurnMark($listener->card, $line->index, $listener->seat, $about, $turn);
            if (!isset($known[$mark->key()])) {
                $marks[$mark->key()] = $mark;
            }
        }

        return $marks;
    }

    /**
     * 8.6.2.2, 8.16.1: the lines of `$seat`'s pieces in play waiting for this moment of its turn, each pending once.
     *
     * @return array{0: GameState, 1: int, 2: list<array{0: string, 1: string}>}
     */
    public function moment(GameState $state, string $timing, int $seat): array
    {
        $met = [];
        foreach ($this->listeners($state) as [$listener, $line, $index]) {
            $trigger = $line->ability?->triggers[$index] ?? null;
            if ($listener->inPlay && $listener->seat === $seat && $timing === $trigger?->timing) {
                $met[] = [$listener, $line->index, $index, []];
            }
        }

        return $this->pended($state, $met, null);
    }

    /**
     * @param list<array{0: Listener, 1: int, 2: int, 3: list<\App\Plugin\CyberpunkTCG\Game\State\Effect\Binding>}> $met
     *
     * @return array{0: GameState, 1: int, 2: list<array{0: string, 1: string}>}
     */
    private function pended(GameState $state, array $met, ?GameState $read): array
    {
        $count = 0;
        $left = [];
        foreach ($met as [$listener, $line, $index, $bound]) {
            $power = null === $read ? null : Seen::of($read, $this->reader, $listener->id)?->power;
            $seat = null === $read ? null : $listener->seat;
            $pended = $this->triggered->line($state, $listener->id, $line, $index, $bound, $seat, $power);
            if (null === $pended) {
                $left[] = [$listener->id, $listener->card];
                continue;
            }
            $state = $pended;
            ++$count;
        }

        return [$state, $count, $left];
    }

    /**
     * Every copy of the game with a line whose trigger is written in words, with that line and the trigger's index.
     *
     * @return list<array{0: Listener, 1: AbilityLine, 2: int}>
     */
    private function listeners(GameState $state): array
    {
        $found = [];
        foreach ($state->seats as $seat) {
            foreach (ZoneKind::cases() as $zone) {
                if ($zone->holdsDice()) {
                    continue;
                }
                $area = $seat->cards($zone);
                foreach ($area as $card) {
                    foreach ($this->worded($card->card) as [$line, $index]) {
                        $found[] = [$this->listener($state, $seat->seat, $zone, $card, $line), $line, $index];
                    }
                }
            }
        }

        return $found;
    }

    private function listener(
        GameState $state,
        int $seat,
        ZoneKind $zone,
        CardInstance $card,
        AbilityLine $line,
    ): Listener {
        $type = $this->reader->characteristics($card->card)->type;
        $borne = CardType::Gear === $type && $line->bearer instanceof Bearer;
        $self = $borne ? $card->equippedTo : $card->id;
        $board = ZoneKind::Field === $zone || ZoneKind::Legends === $zone && $card->faceUp;
        $inPlay = $board && CardType::Program !== $type && (CardType::Gear !== $type || null !== $card->equippedTo);

        $controller = $state->controllerOf($card->id) ?? $seat;

        return new Listener($card->id, $card->card, $controller, $self ?? $card->id, $inPlay);
    }

    /**
     * E8/2.23.2: every copy of the game with a line whose condition looks back over this turn, with that line and the
     * event as the trigger that would wait for it
     * ([`EventCondition`](../Handler/EventCondition.php#un-evenement-de-ce-tour)).
     *
     * @return list<array{0: Listener, 1: AbilityLine, 2: AbilityTrigger}>
     */
    private function lookingBack(GameState $state): array
    {
        $found = [];
        foreach ($state->seats as $seat) {
            foreach (ZoneKind::cases() as $zone) {
                foreach ($zone->holdsDice() ? [] : $seat->cards($zone) as $card) {
                    foreach ($this->lookedBack($card->card) as [$line, $trigger]) {
                        $found[] = [$this->listener($state, $seat->seat, $zone, $card, $line), $line, $trigger];
                    }
                }
            }
        }

        return $found;
    }

    /** @return list<array{0: AbilityLine, 1: AbilityTrigger}> by printed card, read once */
    private function lookedBack(string $card): array
    {
        if (!isset($this->lookedBack[$card])) {
            $this->lookedBack[$card] = [];
            foreach ($this->abilities->abilities($card)->lines as $line) {
                foreach (EventCondition::lookedBack($line) as $trigger) {
                    $this->lookedBack[$card][] = [$line, $trigger];
                }
            }
        }

        return $this->lookedBack[$card];
    }

    /** @return list<array{0: AbilityLine, 1: int}> */
    private function worded(string $card): array
    {
        if (!isset($this->worded[$card])) {
            $lines = [];
            foreach ($this->abilities->abilities($card)->lines as $line) {
                if (LineGenre::Triggered !== $line->genre) {
                    continue;
                }
                foreach ($line->ability->triggers ?? [] as $index => $trigger) {
                    // a trigger whose words are not all read is heard by no one: the register names it (`form`)
                    $worded = null === $trigger->keyword && null !== $trigger->timing;
                    if ($worded && null === EventMatch::unread($trigger)) {
                        $lines[] = [$line, $index];
                    }
                }
            }
            $this->worded[$card] = $lines;
        }

        return $this->worded[$card];
    }
}
