<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\BottomDeckHandler;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\HeldCards;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="un-program-joue"></a>
 * A Program being played — cyberpunk E8/2.17, 4.14.2: « *After you pay a Program's cost, the card is considered
 * outside of your hand, field, trash, or any other game area until you finish resolving its effects* ». **No area
 * holds it**: its effects do, each pending or resolving with the card as its source in no area (`EffectSource::$seat`
 * and `$zone` `null`, which the contract 1.7 already carries) — a card that is in no area of either seat and is the
 * source of such an effect is in the game (1.7.3), face up, revealed to the Rival (4.14.1).
 *
 * **It enters its owner's trash, on top (5.9.4), once its last effect has finished** (« *After you resolve the program,
 * it enters your trash* »): `finish_effect` puts it there and serves `program` (`{card, printed, to}`).
 * **« Bottom-deck it after you play it »** (11.15.3, the link `after`, E8/2.23.5) sends it under its owner's deck
 * instead, face down: the effect lasting this turn that names it, written by that instruction
 * ([`BottomDeckHandler`](Handler/BottomDeckHandler.php#apres-l-avoir-joue)), is read here and ends with it; the step
 * serves `program.to` `bottom`.
 */
final class Held
{
    /** @return array<string, CardInstance> the cards no area holds ([`HeldCards`](../State/HeldCards.php)) */
    public static function cards(GameState $state): array
    {
        return HeldCards::of($state);
    }

    /**
     * 10.11.3: the effect resolving stops; 10.14.1: nobody resolves once nothing is pending; 4.14.2: a Program held by
     * no area and by no other effect enters its owner's trash.
     *
     * @return array{GameState, array<string, mixed>} the state, and what the step shows of the Program
     */
    public static function finished(GameState $state, ?Abilities $abilities = null): array
    {
        $before = self::cards($state);
        $effects = $state->effects->queued(self::remembered($state), null);
        $state = $state->withEffects([] === $effects->pending ? $effects->resolvedBy(null) : $effects);
        $after = self::cards($state);
        foreach (array_diff_key($before, $after) as $card) {
            $owner = $state->seat($card->owner);
            $lasting = $state->effects->lasting;
            $bottom = null === $abilities ? null : self::afterPlayed($lasting, $card->id, $abilities);
            if (null !== $bottom) { // 11.15.3, E8/2.23.5: « Bottom-deck it after you play it »
                unset($lasting[$bottom]);
                $state = $state->withEffects($state->effects->withLasting(array_values($lasting)))->withSeat(
                    $owner->withCards(ZoneKind::Deck, [...$owner->cards(ZoneKind::Deck), $card->withFaceUp(false)]),
                );

                return [$state, ['program' => ['card' => $card->id, 'printed' => $card->card, 'to' => 'bottom']]];
            }
            $state = $state->withSeat($owner->withCards(ZoneKind::Trash, [$card, ...$owner->cards(ZoneKind::Trash)]));

            return [$state, ['program' => ['card' => $card->id, 'printed' => $card->card, 'to' => 'trash']]];
        }

        return [$state, []];
    }

    /**
     * The rank of the effect lasting this turn that « Bottom-deck it after you play it » wrote for `$card`
     * ([`BottomDeckHandler`](Handler/BottomDeckHandler.php#apres-l-avoir-joue)), `null` when none names it.
     *
     * @param list<LastingEffect> $lasting
     */
    private static function afterPlayed(array $lasting, string $card, Abilities $abilities): ?int
    {
        foreach ($lasting as $rank => $one) {
            if (!\in_array($card, $one->cards, true)) {
                continue;
            }
            foreach ($abilities->abilities($one->source->card)->lines as $line) {
                $ability = $line->index === $one->line ? $line->ability : null;
                $node = null === $ability ? null : Paths::node($ability, $one->at);
                if (null !== $node && BottomDeckHandler::afterPlay($node)) {
                    return $rank;
                }
            }
        }

        return null;
    }

    /**
     * <a id="la-memoire-d-un-program"></a>
     * E8/2.23.1: the lines of ONE Program played are effects of their own, pending together (4.14, E8/2.17) — « Each
     * player discards their hand … If the total number of discarded cards equals … » (Shattered Memories) reads, in
     * its second line, what the first did. The effect of a Program held by no area that finishes gives what it bound
     * to the pending effects of the same card, each place prefixed by its line (`lines.0.effects.0`), with what it had
     * itself received.
     *
     * @return list<EffectInstance> the pending effects, those of the same Program given what this one bound
     */
    private static function remembered(GameState $state): array
    {
        $resolving = $state->effects->resolving;
        $source = $resolving?->effect->source;
        if (null === $resolving || null === $source || null !== $source->zone) {
            return $state->effects->pending;
        }
        $given = array_values(array_filter(
            $resolving->effect->bound,
            static fn (Binding $b): bool => str_starts_with($b->at, 'lines.'),
        ));
        foreach ($resolving->done as $b) {
            $at = 'lines.' . $resolving->effect->line . '.' . $b->at;
            $given[] = new Binding($at, $b->cards, $b->dice, $b->seats, $b->amount, $b->option);
        }
        $pending = [];
        foreach ($state->effects->pending as $e) {
            $same = $e->source->id === $source->id && null === $e->source->zone;
            $pending[] = $same
                ? new EffectInstance($e->id, $e->controller, $e->source, $e->line, $e->trigger, $e->node, [
                    ...$e->bound,
                    ...$given,
                ])
                : $e;
        }

        return $pending;
    }
}
