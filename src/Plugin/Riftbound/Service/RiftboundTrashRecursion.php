<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service;

/**
 * One "return a card from your trash to your hand" effect, with the filter that says
 * *which* cards it can bring back.
 *
 * The filter is the whole point: `Annie, Stubborn` returns a **spell**, `Cemetery
 * Attendant` a **unit**, `Aspiring Engineer` a **gear**. Counting recursion effects
 * without reading what they target would produce a wrong bound for most cards of a deck.
 *
 * `$self` marks the shape where a card returns *itself* (`Super Mega Death Rocket!`,
 * AST determiner `self`) — it only ever matches its own card.
 */
final readonly class RiftboundTrashRecursion
{
    /**
     * @param list<string> $cardTypeIds     empty means the filter does not restrict on card type
     * @param list<string> $tagIds          slugified tags, empty means unrestricted
     * @param list<string> $keywordIds      empty means unrestricted
     * @param int          $returnsPerPlay  cards brought back by one resolution ("up to 2" => 2)
     */
    public function __construct(
        public bool $self,
        public array $cardTypeIds,
        public array $tagIds,
        public array $keywordIds,
        public int $returnsPerPlay,
    ) {
    }
}
