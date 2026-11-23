<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * <a id="regarder-la-vie"></a>
 * **« Look at up to 1 card from the top of your or your opponent's Life cards and place it at the top or bottom of the
 * Life cards »** — two instructions, read together:
 *
 * - the `look_at` of the TOP card of a Life (3.10.2: the top card, « sauf indication contraire »), printed « your or
 *   your opponent's » — the artefact writes no owner —, so the player of the effect chooses the card among the top
 *   card of each Life, « up to 1 » letting them look at none (4.8.1). Looking moves nothing, and a Life card keeps
 *   its face (3.10.3); the card is kept in the resolution like a card looked at;
 * - the `place` of that card (`refersTo`) `to` the TOP OR BOTTOM of the Life it is in: one card, the player says where
 *   (`Pick::withSides()`, ADR 0277 — the answer carries how many go to the top, `Search::TOP`), and it stays in the
 *   same Life, its face unchanged (3.10.3).
 *
 * One `look_at` from a single named Life, or more than one card, is a gap named here.
 */
#[Draft]
final class LifeLooks
{
    private const array INSTRUCTION = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'verb', 'target'];

    /** Whether the instruction is one of the two this class reads: a `look_at` of a Life, or the `place` back. */
    public static function handles(Node $instruction): bool
    {
        $verb = $instruction->string('verb');

        return ('look_at' === $verb && 'life_zone' === $instruction->node('from')?->string('zone'))
            || ('place' === $verb && 'life_zone' === $instruction->node('to')?->string('zone')
                && null !== $instruction->node('target')?->string('refersTo'));
    }

    /** @param list<Node> $earlier the instructions of the same effect before this one */
    public static function gap(Node $instruction, array $earlier): ?string
    {
        $extra = array_values(array_diff($instruction->filled(), [...self::INSTRUCTION, 'from', 'to']));
        if ([] !== $extra) {
            return sprintf('champ `%s` sur `%s`', implode('`, `', $extra), (string) $instruction->string('verb'));
        }
        if ('look_at' === $instruction->string('verb')) {
            $from = $instruction->node('from');
            $quantity = $instruction->node('target')?->node('quantity');
            $read = null === $from?->string('owner') && 'top' === $from?->string('position')
                && null === $from->string('order') && null === $instruction->node('to')
                && ['card'] === $instruction->node('target')?->strings('categories')
                && 'up_to_n' === $quantity?->string('quantity') && 1 === $quantity->int('value');

            return $read ? null : '`look_at` de `life_zone` d\'une autre forme que « your or your opponent\'s »';
        }
        $to = $instruction->node('to');
        $referent = $instruction->node('target')?->string('refersTo');
        $looked = array_filter(
            $earlier,
            static fn (Node $node): bool => 'look_at' === $node->string('verb') && self::handles($node)
                && $node->node('target')?->id() === $referent,
        );

        return [] !== $looked && 'top_or_bottom' === $to?->string('position') && null === $to->string('order')
            && null === $to->string('owner') && null === $instruction->node('from')
            ? null : '`place` vers `life_zone` d\'une autre forme';
    }

    /** The top card of each Life, for the `look_at`; the card looked at, still in a Life, for the `place`. */
    public static function pick(GameState $state, ResolvingEffect $current, Node $instruction): Pick
    {
        if ('look_at' === $instruction->string('verb')) {
            $tops = [];
            foreach ([$current->effect->seat, 1 - $current->effect->seat] as $seat) {
                $life = $state->seat($seat)->zone(ZoneKind::Life)->ids();
                if ([] !== $life) {
                    $tops[] = $life[0];
                }
            }

            return Pick::upTo(1, $tops, false);
        }
        $looked = $current->designated[(string) $instruction->node('target')?->string('refersTo')] ?? [];
        $inLife = array_values(array_filter(
            $looked,
            static fn (string $id): bool => null !== self::owner($state, $id),
        ));

        return Pick::exactly(count($inLife), $inLife, false)->withSides();
    }

    /** @param list<string> $ids the card placed back — nothing for the `look_at` */
    public static function apply(GameState $state, ResolvingEffect $current, Node $instruction, array $ids): GameState
    {
        if ('look_at' === $instruction->string('verb')) {
            return $state;
        }
        $top = $current->designated[Verbs::selector($instruction) . Search::TOP] ?? [];
        foreach ($ids as $id) {
            $seat = self::owner($state, $id);
            if (null === $seat) {
                continue;
            }
            $side = $state->seat($seat);
            $life = $side->zone(ZoneKind::Life)->cards;
            $card = array_values(array_filter($life, static fn (CardInstance $c): bool => $c->id === $id))[0];
            $others = array_values(array_filter($life, static fn (CardInstance $c): bool => $c->id !== $id));
            $placed = in_array($id, $top, true) ? [$card, ...$others] : [...$others, $card];
            $state = $state->withSeat($side->withZone(new CardZone(ZoneKind::Life, $placed)));
        }

        return $state;
    }

    /** The seat whose Life holds `$id`, or null. */
    private static function owner(GameState $state, string $id): ?int
    {
        foreach ($state->seats as $side) {
            if (in_array($id, $side->zone(ZoneKind::Life)->ids(), true)) {
                return $side->seat;
            }
        }

        return null;
    }
}
