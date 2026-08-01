<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

/**
 * One effect that makes a card sitting in the trash usable again, with the filter that says
 * *which* cards it can reach.
 *
 * Two shapes share this DTO because they share a structure — a determiner, a filter and a
 * quantity — and differ only in where the card lands:
 *
 * - `KIND_RETURN` — "return a card from your trash to your hand"; it is played later, from
 *   the hand;
 * - `KIND_PLAY` — "play a card from your trash"; it skips the hand entirely.
 *
 * Both are worth the same to the usage bound (one more execution of the target). They are
 * kept distinct anyway: a payload that says only "+1 use" cannot be checked back against
 * the card text that produced it.
 *
 * The filter is the whole point: `Annie, Stubborn` returns a **spell**, `Cemetery
 * Attendant` a **unit**, `Aspiring Engineer` a **gear**. Counting these effects without
 * reading what they target would produce a wrong bound for most cards of a deck.
 *
 * The AST determiner splits them three ways, and the split decides *who* gains the use:
 * - `self` ⇒ `$self` — the card brings *itself* back (`Super Mega Death Rocket!`,
 *   `Immortal Phoenix`), so it only ever matches its own card;
 * - `each` ⇒ `$blanket` — a standing permission over the whole trash, with no filter and no
 *   count (`Endless Riches`: "You may play cards from your trash");
 * - anything else — a normal targeted effect, which gives the use to whatever it targets.
 */
final readonly class RiftboundTrashRecursion
{
    /** Trash → hand: the card is played later, from the hand. */
    public const KIND_RETURN = 'return';

    /** Trash → play: the card is played straight out of the trash. */
    public const KIND_PLAY = 'play';

    /**
     * @param list<string> $cardTypeIds     empty means the filter does not restrict on card type
     * @param list<string> $tagIds          slugified tags, empty means unrestricted
     * @param list<string> $keywordIds      empty means unrestricted
     * @param int          $returnsPerPlay  cards brought back by one resolution ("up to 2" => 2)
     * @param string       $kind            one of the `KIND_*` constants
     * @param bool         $blanket         standing permission over the whole trash, uncounted
     */
    public function __construct(
        public bool $self,
        public array $cardTypeIds,
        public array $tagIds,
        public array $keywordIds,
        public int $returnsPerPlay,
        public string $kind = self::KIND_RETURN,
        public bool $blanket = false,
    ) {
    }
}
