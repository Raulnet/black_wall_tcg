<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The effects a rank opened and what became of them (one-piece E5/4.19, ADR 0365) — read in the two states and the
 * fact, never in the engine: `resolution.outcomes` and `resolution.current` say it all.
 *
 * <a id="neuves"></a>
 * **The outcomes NEW to a rank**: `outcomes` is emptied before each FACT (`Procedure/AdvancingRules`), so a fact's rank
 * owns every outcome of the state after; an imposed rank ADDS to the ones the state before carried, and owns the ones
 * that follow them. Each serves `effect {seat, card, effect, window, outcome}`, `outcome` its status — a `skipped` one
 * with its `cause` and `missing` too. An outcome is written when the effect is TAKEN from the queue: an `executed`
 * effect may stay `current` for its requests, served once, at its taking.
 *
 * <a id="attend"></a>
 * **An effect that waits for its cost** (8.3.1.4: taken with no outcome, `current`, a `choice` posed) serves
 * `outcome: null` at the rank it becomes `current`; the fact that answers serves it again with what it became. An
 * effect waiting in the queue is not served: its window is open, nothing of it is read yet.
 *
 * <a id="ordre"></a>
 * **Its place in the rank** (`placed()`): after the move of its card ARRIVING on the field in the rank, if there is one
 * — « [Jouée] after its arrival »; else before the moves of the rank, after a `phase` End that opens it — so an
 * `[En cas de KO]`, activated on the field, before its card's departure (10.2.17.1), and an End phase's effects before
 * its `expire` and the next `turn_start` (6.6.1.1, 6.6.1.2).
 *
 * <a id="seul"></a>
 * **A rank the effects say in full** (`idle()`): imposed, at least one effect, every effect OVER — none resolving,
 * none queued —, the state after equal to the state before but for `resolution` and `pending`, no K.O. waiting, no card
 * revealed, `outside` unchanged. Its moves are its effects, and each `executed` one changed nothing (`effect.nothing`,
 * 4.10.1: a failed condition is part of an execution). An Event whose effect applies nothing (E5/4.25) is that rank.
 * Any other rank of an effect stays `partial`, its effects served all the same: one that opens and waits — a target to
 * choose, cards to look at — leaves what it asks to its request (E5/4.23).
 */
final class EffectSteps
{
    /** The zones a card ARRIVES in when it is placed — a move there is the arrival an `[On Play]` follows. */
    private const array FIELD = [ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage];

    /** @return list<StepMove> [above](#neuves) — the effects of the rank, in the order the state wrote them */
    public static function of(GameState $before, GameState $after, ?StepFact $fact): array
    {
        $outcomes = $after->resolution->outcomes;
        $new = null === $fact ? array_slice($outcomes, count($before->resolution->outcomes)) : $outcomes;
        $moves = array_map(static fn (EffectOutcome $outcome): StepMove => StepMove::effect(
            self::fields($outcome->seat, $outcome->card, $outcome->effect, $outcome->window, $outcome),
            $after,
        ), $new);
        $current = $after->resolution->current?->effect;
        if (null === $current || self::same($current, $before->resolution->current?->effect)) {
            return $moves;
        }
        foreach ($new as $outcome) {
            if ($outcome->card === $current->card && $outcome->effect === $current->effect) {
                return $moves;
            }
        }

        return [...$moves, StepMove::effect(
            self::fields($current->seat, $current->card, $current->effect, $current->window, null),
            $after,
        )];
    }

    /**
     * [Above](#seul) — the effects as the whole of an imposed rank they say in full, else null.
     *
     * @param list<StepMove> $effects
     *
     * @return list<StepMove>|null
     */
    public static function idle(GameState $before, GameState $after, array $effects): ?array
    {
        [$was, $is] = [$before->resolution, $after->resolution];
        if ([] === $effects || null !== $is->current || [] !== $is->queue || null !== $was->knockOut
            || null !== $is->knockOut || [] !== $is->revealed || $was->outside != $is->outside
            || self::still($before) !== self::still($after)) {
            return null;
        }

        return array_map(
            static fn (StepMove $move): StepMove => EffectOutcome::EXECUTED === $move->fields['outcome']
                ? $move->withNothing() : $move,
            $effects,
        );
    }

    /**
     * [Above](#ordre) — `$effects` put among `$moves`.
     *
     * @param list<StepMove> $moves
     * @param list<StepMove> $effects
     *
     * @return list<StepMove>
     */
    public static function placed(array $moves, array $effects): array
    {
        $start = 0;
        while (StepMoveKind::Phase === ($moves[$start] ?? null)?->kind && Phase::End->value === $moves[$start]
            ->fields['phase']) {
            ++$start;
        }
        $before = [];
        foreach ($effects as $effect) {
            $arrival = self::arrival($moves, (string) $effect->fields['card']);
            if (null === $arrival) {
                $before[] = $effect;
                continue;
            }
            array_splice($moves, $arrival + 1, 0, [$effect]);
        }
        array_splice($moves, $start, 0, $before);

        return $moves;
    }

    /**
     * @param list<StepMove> $moves
     *
     * @return int|null the position of the last move of `$card` that places it on the field
     */
    private static function arrival(array $moves, string $card): ?int
    {
        $field = array_map(static fn (ZoneKind $zone): string => $zone->value, self::FIELD);
        $found = null;
        foreach ($moves as $position => $move) {
            if ($card === $move->card && in_array($move->fields['to']['zone'] ?? null, $field, true)) {
                $found = $position;
            }
        }

        return $found;
    }

    /** @return array<string, int|string|null> the fields of the move, a skip's `cause` and `missing` too */
    private static function fields(int $seat, string $card, string $effect, string $window, ?EffectOutcome $of): array
    {
        $fields = ['seat' => $seat, 'card' => $card, 'effect' => $effect, 'window' => $window,
            'outcome' => $of?->status];
        if (EffectOutcome::SKIPPED === $of?->status) {
            $fields += ['cause' => $of->cause, 'missing' => $of->missing];
        }

        return $fields;
    }

    private static function same(QueuedEffect $one, ?QueuedEffect $other): bool
    {
        return $one->toArray() === $other?->toArray();
    }

    /** @return array<string, mixed> `$state` but for its resolution and its request: what an effect alone leaves */
    private static function still(GameState $state): array
    {
        return array_diff_key($state->toArray(), ['resolution' => true, 'pending' => true]);
    }
}
