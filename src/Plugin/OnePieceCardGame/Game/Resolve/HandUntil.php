<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * <a id="jusqu-a"></a>
 * **« Trash cards from your hand until you have 5 cards in your hand »** (`Instruction.until` on a `trash` of the
 * player's own hand, 10.2.14.1): the number of cards is the one after which the condition holds — the cards in the
 * hand above the number printed, none when the hand holds that many or fewer (1.3.2). The player chooses which, a
 * designation of exactly that number (8.4.4.1), each trashed in the order of its selection (3.1.7, ADR 0302). Read for
 * the performer: « you » of the `until` is the player who trashes (`EachActor#chacun`: « until you each have … »).
 *
 * One form is read: the subject the player (`self_player`, « each » or not), the predicate `has`, the object a number
 * (`exactly_n`) of `card` in the player's own hand. Any other `until` stays a gap that names it.
 */
#[Draft]
final class HandUntil
{
    private const array UNTIL = ['id', 'resolved', 'source', 'subject', 'predicate', 'object'];
    private const array OBJECT = ['id', 'resolved', 'source', 'quantity', 'categories', 'zone'];

    public static function handles(Node $instruction): bool
    {
        return null !== $instruction->node('until') && VerbForms::fromOwnHand($instruction);
    }

    /** What keeps the `until` from being read in [its one form](#jusqu-a), or null. */
    public static function gap(Node $instruction): ?string
    {
        $until = $instruction->node('until');
        $object = $until?->node('object');
        $quantity = $object?->node('quantity');
        $zone = $object?->node('zone');
        $subject = $until?->node('subject');
        $read = null !== $until && 'has' === $until->string('predicate')
            && [] === array_diff($until->filled(), self::UNTIL)
            && ['self_player'] === $subject?->strings('categories')
            && in_array($subject->node('quantity')?->string('quantity'), [null, 'each'], true)
            && [] === array_diff($object?->filled() ?? [], self::OBJECT) && ['card'] === $object?->strings('categories')
            && 'exactly_n' === $quantity?->string('quantity') && null !== $quantity->int('value')
            && null === $quantity->string('comparator')
            && 'hand_zone' === $zone?->string('zone') && 'your' === $zone->string('owner');

        return $read ? null : '`until` d\'un `trash` de la main hors de « jusqu\'à avoir N cartes en main »';
    }

    /** How many cards `$seat` trashes: those of its hand above the number printed, none below. */
    public static function count(GameState $state, int $seat, Node $instruction): int
    {
        $kept = (int) $instruction->node('until')?->node('object')?->node('quantity')?->int('value');

        return max(0, $state->seat($seat)->zone(ZoneKind::Hand)->count() - $kept);
    }
}
