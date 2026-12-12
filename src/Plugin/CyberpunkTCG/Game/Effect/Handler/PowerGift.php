<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Effect\Lasting;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectWhile;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="donner-de-la-power"></a>
 * A power given for a while — cyberpunk E8/2.15, common to `give`, `gain_power` and `lose_power`: one effect with a
 * duration (`effects.lasting`, 10.23) naming the Units and Legends of the field and the Legends area the role
 * designates, **the cards fixed at its resolution** and **the amount frozen and signed there** (`countedAt:
 * resolution`, ADR 0574; FAQ A86, A130, A131). `Card\CurrentPower` reads it at each reading; `Effect\Lasting` ends it.
 *
 * The binding lists the cards given to — none, no binding (10.6.1) —, the view of the step serves `given`.
 */
final class PowerGift
{
    /** The duration of the node, `null` when it is none the engine ends ([`Lasting::ENDED`](../Lasting.php)). */
    public static function duration(Effect $node): ?EffectDuration
    {
        $duration = EffectDuration::tryFrom((string) ($node->fields['duration'] ?? ''));

        return \in_array($duration, Lasting::ENDED, true) ? $duration : null;
    }

    /**
     * @param list<string> $ids   the cards the role designates
     * @param ?EffectWhile $while when within its duration it applies (E8/2.23.2: « while fighting rival Units »)
     */
    public static function given(
        Resolving $context,
        Effect $node,
        string $at,
        array $ids,
        ?int $amount,
        ?EffectWhile $while = null,
    ): Resolved {
        $cards = array_values(array_filter($ids, static fn (string $id): bool => self::body($context, $id)));
        $duration = self::duration($node) ?? throw new \LogicException(sprintf('« %s »: no duration.', $node->text));
        if ([] === $cards || null === $amount) {
            return new Resolved($context->state, null);
        }
        $effect = $context->effect();
        $lasting = new LastingEffect(
            $effect->source,
            $effect->controller,
            $effect->line,
            $at,
            $cards,
            $amount,
            $duration,
            $while,
            $context->state->turn,
        );
        $effects = $context->state->effects;

        return new Resolved(
            $context->state->withEffects($effects->withLasting([...$effects->lasting, $lasting])),
            new Binding($at, $cards),
            ['given' => ['cards' => $cards, 'amount' => $amount, 'duration' => $duration->value]],
        );
    }

    /**
     * <a id="un-mot-clef-donne"></a>
     * E8/2.22: a keyword given for a while — the same effect with a duration, its `amount` `null`: what is given is
     * the keyword of the node at `at`, read by `Persistent\Persistents::hasKeyword()`. The view serves `given`.
     *
     * @param list<string> $ids the cards the role designates
     */
    public static function keyword(Resolving $context, Effect $node, string $at, array $ids): Resolved
    {
        return self::named($context, $node, $at, $ids, ['keyword' => (string) ($node->fields['keyword'] ?? '')]);
    }

    /**
     * E8/2.23.1: « A rival Unit steals 1 fewer Gig this turn » — the same effect with a duration, its `amount` `null`,
     * what is modified read from the node at `at` (`Persistent\StealsFewer`). The view serves `given.fewer`.
     *
     * @param list<string> $ids the cards the role designates
     */
    public static function fewer(Resolving $context, Effect $node, string $at, array $ids): Resolved
    {
        return self::named($context, $node, $at, $ids, ['fewer' => (int) ($node->fields['amount']['value'] ?? 0)]);
    }

    /**
     * @param list<string>         $ids
     * @param array<string, mixed> $what
     */
    private static function named(Resolving $context, Effect $node, string $at, array $ids, array $what): Resolved
    {
        $cards = array_values(array_filter($ids, static fn (string $id): bool => self::body($context, $id)));
        $duration = self::duration($node) ?? throw new \LogicException(sprintf('« %s »: no duration.', $node->text));
        if ([] === $cards) {
            return new Resolved($context->state, null);
        }
        $effect = $context->effect();
        $lasting = new LastingEffect(
            $effect->source,
            $effect->controller,
            $effect->line,
            $at,
            $cards,
            null,
            $duration,
            null,
            $context->state->turn,
        );
        $effects = $context->state->effects;

        return new Resolved(
            $context->state->withEffects($effects->withLasting([...$effects->lasting, $lasting])),
            new Binding($at, $cards),
            ['given' => ['cards' => $cards, ...$what, 'duration' => $duration->value]],
        );
    }

    /** A Unit or a Legend of the field or the Legends area: what has a power of its own to modify (3.17.2). */
    private static function body(Resolving $context, string $id): bool
    {
        foreach ($context->state->seats as $seat) {
            $zone = $seat->zoneOf($id);
            if (ZoneKind::Field !== $zone && ZoneKind::Legends !== $zone) {
                continue;
            }
            foreach ($seat->cards($zone) as $card) {
                if ($card->id === $id) {
                    $type = $context->cards->characteristics($card->card)->type;

                    return CardType::Unit === $type || CardType::Legend === $type;
                }
            }
        }

        return false;
    }
}
