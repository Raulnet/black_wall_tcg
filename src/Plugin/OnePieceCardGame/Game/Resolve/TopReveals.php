<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * 11.2.1, 11.2.2 — « Reveal 1 card from the top of your deck » (`SearchForms#reveler-du-dessus`): which `reveal` takes
 * the top of a deck, which anaphora names cards of the player's deck the resolution keeps, and the `place` of one card
 * revealed alone — read by `SearchForms`, applied by `Search`, played by `PlayForms`.
 */
#[Draft]
final class TopReveals
{
    /**
     * [Révéler du dessus](#reveler-du-dessus) — the owner of the deck a `reveal` takes its N top cards from (`your`,
     * `opponents`), or null when it is no such `reveal`.
     */
    public static function revealedFromTop(Node $instruction): ?string
    {
        $from = $instruction->node('from');
        $owner = $from?->string('owner');

        return 'reveal' === $instruction->string('verb') && 'deck_zone' === $from?->string('zone')
            && 'top' === $from->string('position') && null === $from->string('order')
            && in_array($owner, ['your', 'opponents'], true) ? $owner : null;
    }

    /**
     * Whether `$referent` names the target of an earlier `look_at`, or of a `reveal` of the top of the player's own
     * deck ([révéler du dessus](#reveler-du-dessus)): cards of the player's deck the resolution keeps.
     *
     * @param list<Node> $earlier
     */
    public static function looked(?string $referent, array $earlier): bool
    {
        foreach ($earlier as $instruction) {
            if (null !== $referent && $instruction->node('target')?->id() === $referent) {
                return 'look_at' === $instruction->string('verb') || 'your' === self::revealedFromTop($instruction);
            }
        }

        return false;
    }

    /**
     * [Révéler du dessus](#reveler-du-dessus) — whether `$referent` names ONE card revealed from the top of the
     * player's deck: it has no order to give.
     *
     * @param list<Node> $earlier
     */
    public static function single(?string $referent, array $earlier): bool
    {
        foreach ($earlier as $instruction) {
            $target = $instruction->node('target');
            if (null !== $referent && $target?->id() === $referent) {
                return 'your' === self::revealedFromTop($instruction)
                    && 1 === $target->node('quantity')?->int('value');
            }
        }

        return false;
    }

    /**
     * [Révéler du dessus](#reveler-du-dessus) — a `place` of one card revealed: to the bottom, or the top or the
     * bottom, of the player's deck, no order printed or « in any order ».
     */
    public static function alone(Node $instruction): bool
    {
        $to = $instruction->node('to');

        return 'deck_zone' === $to?->string('zone') && 'your' === $to->string('owner')
            && in_array($to->string('position'), ['bottom', 'top_or_bottom'], true)
            && in_array($to->string('order'), [null, 'any_order'], true);
    }

    /**
     * A `place` (or `return`) to the top or the bottom of the player's deck, each card's side chosen: card by card
     * (`topOrBottom()`), or one card revealed alone ([révéler du dessus](#reveler-du-dessus)), the form read first.
     */
    public static function sided(Node $instruction): bool
    {
        $to = $instruction->node('to');

        $verb = $instruction->string('verb');

        return SearchForms::topOrBottom($instruction) || (in_array($verb, ['place', 'return'], true)
            && 'deck_zone' === $to?->string('zone') && in_array($to->string('owner'), ['your', null], true)
            && 'top_or_bottom' === $to->string('position'));
    }
}
