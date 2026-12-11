<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Effects;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectSource;

/**
 * What contract 1.5 (fiche E8/1.7) adds to the state must hold, whatever step wrote it — called by
 * `GameStateInvariants::violations()`. It reports, it does not repair: one line per broken invariant, with its rule.
 *
 * - **no effect before the first turn** (7.4: the pre-game setup plays no card), the count of effects at 0;
 * - **the queue in its order of arrival**: ids increasing, each at most the count of effects, none twice, the effect
 *   under resolution none of the pending ones (10.11.3);
 * - **a source is a card of the game**, the same card with the same owner (1.7.3), and every card a binding or a
 *   lasting effect names is in the game;
 * - **no action of the turn asked while an effect is pending or resolving** (10.11.1, 10.18.1): `roll_in`,
 *   `main_phase`, `react`, `steal`;
 * - **a duration does not outlive its bound** (10.23.1): `this_turn`, `turn_played`, `next_time_this_turn` within the
 *   turn it began, `next_turn` one turn more, `until_your_next_turn` two — and none begun after the current turn; a
 *   created trigger within its deadline, « this turn » or « your turn » (8.16.1);
 * - **a first time past is this turn's**, once per card, line, seat and piece.
 */
final class EffectInvariants
{
    private const array TURN_ACTIONS = [
        RequestKind::RollIn,
        RequestKind::MainPhase,
        RequestKind::React,
        RequestKind::Steal,
    ];

    /** @return list<string> */
    public static function violations(GameState $state): array
    {
        $effects = $state->effects;
        if (0 === $state->turn) {
            $none = $effects->toArray() === Effects::none()->toArray();

            return $none ? [] : ['No effect exists before the first turn (7.4).'];
        }

        return [
            ...self::queue($effects),
            ...self::pieces($state),
            ...self::actions($state),
            ...self::durations($state),
            ...self::marks($state),
        ];
    }

    /** @return list<string> */
    private static function queue(Effects $effects): array
    {
        $violations = [];
        $last = 0;
        foreach ($effects->pending as $effect) {
            if ($effect->id <= $last) {
                $violations[] = sprintf('Pending effect %d arrives after %d (10.11).', $effect->id, $last);
            }
            $last = max($last, $effect->id);
        }
        $ids = array_map(static fn (EffectInstance $effect): int => $effect->id, $effects->instances());
        if (count($ids) !== count(array_unique($ids))) {
            $violations[] = 'An effect resolving is no longer pending (10.11.3).';
        }
        if ([] !== $ids && max($ids) > $effects->sequence) {
            $violations[] = sprintf('An effect is ranked beyond the %d counted.', $effects->sequence);
        }
        if (null !== $effects->resolver && !$effects->busy()) {
            $violations[] = 'A seat resolves its pending effects while none is pending nor resolving (10.14.1).';
        }

        return $violations;
    }

    /** @return list<string> */
    private static function pieces(GameState $state): array
    {
        $cards = HeldCards::of($state); // E8/2.17, 4.14.2: a Program being played, held by its effects
        foreach ($state->seats as $seat) {
            foreach ($seat->allCards() as $card) {
                $cards[$card->id] = $card;
            }
        }
        $effects = $state->effects;
        $sources = [];
        $named = [];
        foreach ($effects->instances() as $one) {
            $sources[] = $one->source;
            array_push($named, ...self::bound($one->bound));
        }
        foreach ([...$effects->lasting, ...$effects->delayed] as $one) {
            $sources[] = $one->source;
        }
        foreach ($effects->lasting as $lasting) {
            array_push($named, ...$lasting->cards);
        }
        foreach ($effects->delayed as $delayed) {
            array_push($named, ...self::bound($delayed->bound));
        }
        array_push($named, ...self::bound($effects->resolving->done ?? []));
        array_push($named, ...self::bound($effects->suspended->done ?? [])); // E8/2.21, 10.25
        foreach ($effects->replaced as $replaced) {
            array_push($named, $replaced->card, ...$replaced->cards);
        }
        foreach ($effects->oncePerTurn as $mark) {
            if (null !== $mark->about) {
                $named[] = $mark->about;
            }
        }

        return [...self::sources($sources, $cards), ...self::named($named, $cards)];
    }

    /**
     * @param list<EffectSource>          $sources
     * @param array<string, CardInstance> $cards
     *
     * @return list<string>
     */
    private static function sources(array $sources, array $cards): array
    {
        $violations = [];
        foreach ($sources as $source) {
            $card = $cards[$source->id] ?? null;
            if (null === $card || $card->card !== $source->card || $card->owner !== $source->owner) {
                $violations[] = sprintf(
                    'The source %s is not that card of that owner in the game (1.7.3).',
                    $source->id,
                );
            }
        }

        return $violations;
    }

    /**
     * @param list<string>                $named
     * @param array<string, CardInstance> $cards
     *
     * @return list<string>
     */
    private static function named(array $named, array $cards): array
    {
        $violations = [];
        foreach (array_unique($named) as $id) {
            if (!isset($cards[$id])) {
                $violations[] = sprintf('An effect names %s, no card of the game (10.10.1).', $id);
            }
        }

        return $violations;
    }

    /**
     * @param list<Binding> $bindings
     *
     * @return list<string>
     */
    private static function bound(array $bindings): array
    {
        return array_merge([], ...array_map(static fn (Binding $binding): array => $binding->cards, $bindings));
    }

    /** @return list<string> */
    private static function actions(GameState $state): array
    {
        $kind = $state->request?->kind;
        if (null === $kind || !$state->effects->busy() || !in_array($kind, self::TURN_ACTIONS, true)) {
            return [];
        }

        return [sprintf('`%s` is asked while an effect is pending or resolving (10.11.1).', $kind->value)];
    }

    /** @return list<string> */
    private static function durations(GameState $state): array
    {
        $violations = [];
        foreach ($state->effects->lasting as $lasting) {
            $most = $lasting->duration->turnsAtMost();
            if ($lasting->turn > $state->turn || null !== $most && $state->turn - $lasting->turn > $most) {
                $violations[] = sprintf(
                    'An effect `%s` begun on turn %d applies on turn %d (10.23.1).',
                    $lasting->duration->value,
                    $lasting->turn,
                    $state->turn,
                );
            }
        }
        foreach ($state->effects->delayed as $delayed) {
            $most = $delayed->timing->turnsAtMost();
            if ($delayed->turn > $state->turn || $state->turn - $delayed->turn > $most) {
                $violations[] = sprintf(
                    'A trigger `%s` created on turn %d waits on turn %d (8.16.1).',
                    $delayed->timing->value,
                    $delayed->turn,
                    $state->turn,
                );
            }
        }

        return $violations;
    }

    /** @return list<string> */
    private static function marks(GameState $state): array
    {
        $violations = [];
        $seen = [];
        foreach ($state->effects->oncePerTurn as $mark) {
            if ($mark->turn !== $state->turn || isset($seen[$mark->key()])) {
                $violations[] = sprintf(
                    'The first time of %s line %d is marked twice or not this turn.',
                    $mark->card,
                    $mark->line,
                );
            }
            $seen[$mark->key()] = true;
        }

        return $violations;
    }
}
