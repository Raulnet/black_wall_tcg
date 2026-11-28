<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Game\Turn\DonPhase;
use App\Plugin\OnePieceCardGame\Game\Turn\FirstTurn;

/**
 * The order of the start of a turn, written once and following the rule (one-piece E5/4.8) — the imposed step that
 * crosses the phases of a turn up to its Main phase. It answers null when the two states are not such a step.
 *
 * <a id="ordre"></a>
 * **The order**: `turn_start`; `phase` Refresh; **6.2.1** the effects « until the start of your next turn » of the
 * active seat that end (`expire`, one per `modifies`, E5/4.21); **6.2.3** the given DON!! back to the cost area rested,
 * card by card (`don` from `given` to `rested`, its holder named); **6.2.4** everything set active — `ready` for the
 * cards of the Leader, Character and Stage areas, in one batch, then the effects « … will not become active in your next
 * Refresh Phase » that end on them (`expire`, `next_refresh_phase`, ADR 0330), then `don` from `rested` to `active`;
 * `phase` Draw; **6.3.1** the
 * draw (`move` from the deck to the hand) or `no_draw` on the first turn of the first player; `phase` DON!!; **6.4.1**
 * the DON!! placed (`don` from `don_deck` to `active` — none when the DON!! deck is empty, 6.4.3); `phase` Main.
 *
 * <a id="enchainement"></a>
 * **A step that chains the end of a turn into the next** (ADR 0372) starts in the End phase: it serves `phase` End,
 * the effects « this turn » that end, the active seat's then the other's (`expire`, 6.6.1.2, 6.6.1.3,
 * [`TurnEndSteps`](TurnEndSteps.php), E5/4.9), then the whole order above. **A step that starts inside the turn** —
 * the first turn after the setup (its `turn_start` and `phase` Refresh were the setup's), or a start of turn cut by a
 * request (an effect « au début de votre tour ») — serves only the part it did, from the phase it starts in to the
 * phase it reaches, in the same order.
 *
 * What the moves name is read in the two states, never in the engine: the cards set active are those rested before and
 * active after, the draw is the top card of the deck before, the DON!! counts follow the rule. Whether that ends where
 * the state says is `StepTally`'s — anything else that moved (an `[End of Your Turn]` effect) makes the step
 * `partial`, as before.
 */
final class TurnSteps
{
    /** The phases of a turn up to the Main phase, in their order (6.1). */
    private const array ORDER = [Phase::Refresh, Phase::Draw, Phase::Don, Phase::Main];

    /** The areas whose rested cards 6.2.4 sets active — the cost area's DON!! are counted apart. */
    private const array UPRIGHT = [ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage];

    /** @return list<StepMove>|null */
    public static function imposed(GameState $before, GameState $after): ?array
    {
        $active = $after->activeSeat;
        if (0 === $before->turn || null === $active || null === $before->phase || null === $after->phase) {
            return null;
        }
        $to = array_search($after->phase, self::ORDER, true);
        if (false === $to) {
            return null;
        }
        $moves = [];
        if ($after->turn === $before->turn + 1 && Phase::End === $before->phase) {
            $moves = [
                StepMove::plain(StepMoveKind::Phase, ['phase' => Phase::End->value]),
                ...TurnEndSteps::expired($before, $after),
                self::start($before, $after, $active),
                StepMove::plain(StepMoveKind::Phase, ['phase' => Phase::Refresh->value]),
            ];
            $from = 0;
        } else {
            $from = array_search($before->phase, self::ORDER, true);
            if ($after->turn !== $before->turn || $active !== $before->activeSeat || false === $from || $from >= $to) {
                return null;
            }
        }
        for ($phase = $from; $phase < $to; ++$phase) {
            $moves = [...$moves, ...self::phase(self::ORDER[$phase], $before, $after, $active)];
            $moves[] = StepMove::plain(StepMoveKind::Phase, ['phase' => self::ORDER[$phase + 1]->value]);
        }

        return $moves;
    }

    /**
     * <a id="tour-supplementaire"></a>
     * `turn_start {turn, seat}` — and `extra: true`, written only when true, when the turn begun is the seat's that
     * just played one (a turn taken after its own, « take an extra turn after this one »): the active seat of the
     * turn that ends is the one of the turn that begins (E5/4.28).
     */
    public static function start(GameState $before, GameState $after, int $active): StepMove
    {
        $extra = 0 < $before->turn && $before->activeSeat === $active && $after->turn === $before->turn + 1;

        return StepMove::plain(
            StepMoveKind::TurnStart,
            ['turn' => $after->turn, 'seat' => $active, ...$extra ? ['extra' => true] : []],
        );
    }

    /** @return list<StepMove> what the phase `$phase` of `$active`'s turn does, before the next one is reached */
    private static function phase(Phase $phase, GameState $before, GameState $after, int $active): array
    {
        return match ($phase) {
            Phase::Refresh => self::refresh($before, $after, $active),
            Phase::Draw => self::draw($before, $after, $active),
            default => self::place($before, $after, $active),
        };
    }

    /** @return list<StepMove> 6.2.3 then 6.2.4 */
    private static function refresh(GameState $before, GameState $after, int $active): array
    {
        $seat = $before->seat($active);
        $ended = TurnEndSteps::ended($before, $after);
        $field = TurnEndSteps::field($before);
        $moves = TurnEndSteps::expires(array_values(array_filter($ended, static fn (ActiveEffect $effect): bool
            => EffectDuration::UntilStartOfYourNextTurn === $effect->duration)), $active, $field);
        $returned = 0;
        $holders = [...$seat->zone(ZoneKind::Leader)->ids(), ...$seat->zone(ZoneKind::Character)->ids()];
        foreach ($holders as $holder) {
            $count = count($seat->donsGivenTo($holder));
            if (0 < $count) {
                $moves[] = self::don($active, $count, DonState::Given, DonState::Rested, $holder);
                $returned += $count;
            }
        }
        $ready = self::setActive($seat, $after->seat($active));
        if ([] !== $ready) {
            $moves[] = StepMove::plain(StepMoveKind::Ready, ['seat' => $active, 'cards' => $ready]);
        }
        $moves = [...$moves, ...self::refreshed($before, $after, $active)];
        $rested = count($seat->donsIn(DonState::Rested)) + $returned;
        if (0 < $rested) {
            $moves[] = self::don($active, $rested, DonState::Rested, DonState::Active, null);
        }

        return $moves;
    }

    /**
     * [Above](#ordre) — 6.2.4, ADR 0330: the effects lasting `next_refresh_phase` that no longer apply to `$active`'s
     * cards, one `expire` per seat of the effect and `modifies`, on the cards they left.
     *
     * @return list<StepMove>
     */
    private static function refreshed(GameState $before, GameState $after, int $active): array
    {
        $prefix = 's' . $active . '-';
        $still = [];
        foreach ($after->effects->effects as $effect) {
            foreach (EffectDuration::NextRefreshPhase === $effect->duration ? $effect->cards : [] as $card) {
                $still[$card . '|' . json_encode($effect->modification->toArray())] = true;
            }
        }
        $left = [];
        foreach ($before->effects->effects as $effect) {
            $cards = array_values(array_filter($effect->cards, static fn (string $card): bool
                => str_starts_with($card, $prefix)
                && !isset($still[$card . '|' . json_encode($effect->modification->toArray())])));
            if (EffectDuration::NextRefreshPhase === $effect->duration && [] !== $cards) {
                $left[] = new ActiveEffect($effect->seat, $effect->modification, $cards, $effect->duration);
            }
        }
        $field = TurnEndSteps::field($before);

        return [...TurnEndSteps::expires($left, $active, $field), ...TurnEndSteps::expires($left, 1 - $active, $field)];
    }

    /** @return list<string> the cards of the Leader, Character and Stage areas rested before and active after */
    private static function setActive(SeatState $before, SeatState $after): array
    {
        $now = $after->cardsById();
        $ready = [];
        foreach (self::UPRIGHT as $kind) {
            foreach ($before->zone($kind)->cards as $card) {
                if (Orientation::Rested === $card->orientation
                    && Orientation::Active === ($now[$card->id] ?? null)?->orientation) {
                    $ready[] = $card->id;
                }
            }
        }

        return $ready;
    }

    /** @return list<StepMove> 6.3.1 — the top card of the deck to the hand, or none on the first player's first turn */
    private static function draw(GameState $before, GameState $after, int $active): array
    {
        if (FirstTurn::ofTheFirstPlayer($after)) {
            return [StepMove::plain(StepMoveKind::NoDraw, ['seat' => $active])];
        }
        $top = $before->seat($active)->zone(ZoneKind::Deck)->ids()[0] ?? null;
        if (null === $top) {
            return [];
        }
        $where = ['seat' => $active, 'zone' => ZoneKind::Deck->value];
        $whence = ['seat' => $active, 'zone' => ZoneKind::Hand->value];

        return [StepMove::card($top, $where, $whence, false, $before, $after)];
    }

    /** @return list<StepMove> 6.4.1 → 6.4.3 — two DON!! (one on the first player's first turn), as many as left */
    private static function place(GameState $before, GameState $after, int $active): array
    {
        $wanted = FirstTurn::ofTheFirstPlayer($after) ? 1 : DonPhase::PER_TURN;
        $count = min($wanted, count($before->seat($active)->donsIn(DonState::Deck)));

        return 0 < $count ? [self::don($active, $count, DonState::Deck, DonState::Active, null)] : [];
    }

    private static function don(int $seat, int $count, DonState $from, DonState $to, ?string $card): StepMove
    {
        return StepMove::plain(StepMoveKind::Don, [
            'seat' => $seat,
            'count' => $count,
            'from' => StepTally::place($from),
            'to' => StepTally::place($to),
            'card' => $card,
        ]);
    }
}
