<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * <a id="rangees-par-leur-proprietaire"></a>
 * **Several cards placed at the bottom of their OWNER's deck, that may be the opponent's** (3.1.7) — « Place all
 * Characters with a cost of 3 or less at the bottom of the owner's deck », « Place up to 2 of your opponent's
 * Characters … at the bottom of the owner's deck in any order of the owner's choosing »: the player of the effect
 * designates them (8.4.4), then EACH OWNER orders their own cards among them, the player whose turn it is first, then
 * their opponent (the FAQ, `qa_op05`; `qa_op06`: the owner decides the order).
 *
 * The order of one owner is a second designation of the same instruction (`asked()`), under the key
 * `{target}#owner{seat}`, posed to that owner (`seat()`) as one verified answer (`Pick::inOrder()`, ADR 0301, 0310),
 * only when that owner has at least two of the cards. Once answered, the designation of the target is rewritten in the
 * order placed (`designating()`): the turn player's cards first, each owner's in the order given — each lands at the
 * bottom of its owner's deck in that order (`FieldVerbs#renvoyer`).
 *
 * Of the player's OWN cards only (`your`, `this`), the order of the selection is the order
 * (`FieldVerbForms::ordered()`, ADR 0302): no second question. An anaphora (`refersTo`) is not this form.
 */
#[Draft]
final class OwnersOrder
{
    private const string KEY = '#owner';

    /** Whether `$instruction` places several cards of the field, possibly the opponent's, at the bottom of a deck. */
    public static function handles(Node $instruction): bool
    {
        $target = $instruction->node('target');
        if (null === $target || null !== $target->string('refersTo')
            || !in_array($instruction->string('verb'), [FieldVerbForms::RETURN, FieldVerbForms::PLACE], true)) {
            return false;
        }
        $quantity = $target->node('quantity');

        return ZoneKind::Deck === FieldVerbForms::destination($instruction)
            && !in_array($target->string('owner'), ['your', 'this'], true)
            && ('all' === $quantity?->string('quantity') || (int) $quantity?->int('value') > 1);
    }

    /**
     * The order still to ask once the target is designated — the key of the first owner, the turn player first, who
     * has two cards or more among them and has not ordered them — or null.
     */
    public static function asked(GameState $state, ResolvingEffect $current, Node $instruction): ?string
    {
        $target = (string) $instruction->node('target')?->id();
        $ids = $current->designated[$target] ?? null;
        if (null === $ids || !self::handles($instruction)) {
            return null;
        }
        foreach ([(int) $state->activeSeat, 1 - (int) $state->activeSeat] as $owner) {
            $key = $target . self::KEY . $owner;
            if (!isset($current->designated[$key]) && count(self::owned($state, $owner, $ids)) >= 2) {
                return $key;
            }
        }

        return null;
    }

    /** The owner asked to order, when `$asked` is the key of an order. */
    public static function seat(?string $asked): ?int
    {
        $at = null === $asked ? false : strrpos($asked, self::KEY);

        return false === $at ? null : (int) substr((string) $asked, $at + strlen(self::KEY));
    }

    /** All of the owner's cards among the designated ones, in the order they choose. */
    public static function pick(GameState $state, ResolvingEffect $current, Node $instruction, string $asked): Pick
    {
        $ids = $current->designated[(string) $instruction->node('target')?->id()] ?? [];

        return Pick::inOrder(self::owned($state, (int) self::seat($asked), $ids));
    }

    /**
     * The order of one owner kept, and the designation of the target rewritten in the order placed: each owner's cards
     * in the order given (the rest as designated), the turn player's first.
     *
     * @param list<string> $ids
     */
    public static function designating(
        GameState $state,
        ResolvingEffect $current,
        Node $instruction,
        string $asked,
        array $ids,
    ): ResolvingEffect {
        $current = $current->designating($asked, $ids);
        $target = (string) $instruction->node('target')?->id();
        $designated = $current->designated[$target] ?? [];
        $placed = [];
        foreach ([(int) $state->activeSeat, 1 - (int) $state->activeSeat] as $owner) {
            $own = self::owned($state, $owner, $designated);
            $order = $current->designated[$target . self::KEY . $owner] ?? [];
            array_push($placed, ...$order, ...array_values(array_diff($own, $order)));
        }

        return $current->designating($target, $placed);
    }

    /**
     * @param list<string> $ids
     *
     * @return list<string> those of `$ids` in `$owner`'s Character or Stage area, in the order of `$ids`
     */
    private static function owned(GameState $state, int $owner, array $ids): array
    {
        $side = $state->seat($owner);
        $field = [...$side->zone(ZoneKind::Character)->ids(), ...$side->zone(ZoneKind::Stage)->ids()];

        return array_values(array_intersect($ids, $field));
    }
}
