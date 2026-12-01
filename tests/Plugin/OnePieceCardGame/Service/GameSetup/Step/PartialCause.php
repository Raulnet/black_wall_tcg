<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\Battle;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepPlaces;

/**
 * WHY a rank stays `partial` (one-piece E5/5.2), read in the two states and the fact as `StepGenre` reads its genre:
 * what the rank changed that no step of the vocabulary says — the cause a task would serve — and the card that does it.
 *
 * <a id="cause"></a>
 * **A cause is the genre and what came with it**, the first of, in this order: a replacement waiting (`replacement`),
 * a `[Trigger]` card outside any zone or its request (`trigger`) — in a battle whose replacement of the damage is
 * settled too (one-piece E5/5.2.6: what happens in the rank before what was answered earlier) —, a replacement
 * settled (`replacement`), an effect that opens and waits for
 * its request (`effect_opens`), one that closes (`effect_closes`), a value an effect posed (`value`), an outcome written
 * or the queue changed (`outcome`), nothing of an effect (`alone`); then `+cards` when a card changed place, and for
 * the genre `imposed:request` the fact whose rank came before (`after give_don`).
 *
 * <a id="carte"></a>
 * **The card** is the number of the effect's card when an effect is at work, else of the battle's attacker, else of
 * the fact's first card, else `-`.
 *
 * <a id="famille"></a>
 * **A family groups the causes one task would serve**, with the fiche that framed them (`FICHES`): a replacement
 * whatever its genre, an Event's effect applied in its fact's rank, the request posed alone, the battle's step
 * crossed, a `[Trigger]`, the game's end, the end of a battle, the Damage step.
 */
final class PartialCause
{
    /** The fiche of E5 that framed each family and left it `partial`; `4.6` when none did but the admission itself. */
    public const array FICHES = [
        'request' => '4.6', 'battle_step' => '4.13', 'battle_end' => '4.16', 'event' => '4.25',
        'replacement' => '4.27', 'damage' => '4.16', 'trigger' => '4.26', 'game_over' => '4.28', 'other' => '4.6',
    ];

    /**
     * @param string|null $previous the kind of the last fact of the game before this rank
     *
     * @return array{string, string, string} the family, the cause, the number of its card
     */
    public static function of(DraftRank $rank, ?string $previous = null): array
    {
        [$before, $after] = [$rank->before, $rank->after];
        $with = self::with($before, $after);
        $moved = [] !== StepPlaces::difference($before, $after);
        $genre = StepGenre::of($before, $after, $rank->fact);

        $cause = $genre . ' · ' . $with . ($moved ? ' +cards' : '')
            . ('imposed:request' === $genre ? ' after ' . ($previous ?? '-') : '');

        return [self::family($genre, $with), $cause, self::card($before, $after, $rank)];
    }

    private static function family(string $genre, string $with): string
    {
        return match (true) {
            'replacement' === $with => 'replacement',
            in_array($genre, ['fact:counter', 'fact:play_card'], true) => 'event',
            'imposed:request' === $genre => 'request',
            'imposed:battle_step' === $genre => 'battle_step',
            'trigger' === $with => 'trigger',
            in_array($genre, ['imposed:game_over', 'imposed:battle_end', 'imposed:damage'], true) => substr($genre, 8),
            default => 'other',
        };
    }

    private static function with(GameState $before, GameState $after): string
    {
        [$was, $is] = [$before->resolution, $after->resolution];
        $current = static fn (GameState $state): ?string => null === $state->resolution->current ? null
            : $state->resolution->current->effect->card . '/' . $state->resolution->current->effect->effect;

        $replacement = [$before->battle?->replacement, $after->battle?->replacement];

        return match (true) {
            in_array(Battle::ASKED, $replacement, true) || null !== $was->knockOut || null !== $is->knockOut
                => 'replacement',
            [] !== $was->outside || [] !== $is->outside || 'trigger' === $after->pending?->kind->value => 'trigger',
            in_array(Battle::SETTLED, $replacement, true) => 'replacement',
            null !== $current($after) && $current($after) !== $current($before) => 'effect_opens',
            null !== $current($before) && $current($after) !== $current($before) => 'effect_closes',
            $before->effects->toArray() !== $after->effects->toArray() => 'value',
            count($is->outcomes) !== count($was->outcomes) || $is->queue !== $was->queue => 'outcome',
            default => 'alone',
        };
    }

    private static function card(GameState $before, GameState $after, DraftRank $rank): string
    {
        $effect = ($after->resolution->current ?? $before->resolution->current)?->effect;
        if (null !== $effect) {
            return $effect->number;
        }
        $outcomes = array_slice($after->resolution->outcomes, null === $rank->fact
            ? count($before->resolution->outcomes) : 0);
        if ([] !== $outcomes) {
            return $outcomes[0]->number;
        }
        $battle = $before->battle ?? $after->battle;
        $id = null !== $battle ? $battle->attacker : ($rank->fact->cards[0] ?? null);

        return is_string($id) ? self::number($before, $after, $id) : '-';
    }

    private static function number(GameState $before, GameState $after, string $id): string
    {
        foreach ([$before, $after] as $state) {
            foreach ($state->seats as $seat) {
                $card = $seat->cardsById()[$id] ?? null;
                if (null !== $card) {
                    return $card->cardNumber;
                }
            }
        }

        return $id;
    }
}
