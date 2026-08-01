<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service;

/**
 * What one card is and does, as far as the usage bound is concerned: its printed
 * identity (card types and tags, from the database) and its AST-derived behaviour
 * (keywords, and the trash recursion it enables).
 *
 * `$astAvailable` is carried explicitly rather than inferred from empty collections: a
 * card with no generated AST and a card with an AST holding no recursion look identical
 * otherwise, and only the first one is a gap in the data.
 */
final readonly class RiftboundCardProfile
{
    /**
     * @param list<string>                  $cardTypeIds     printed card types (`unit`, `spell`, `gear`...)
     * @param list<string>                  $tagIds          slugified printed tags
     * @param list<string>                  $keywordIds      keywords found in the card's own AST
     * @param list<RiftboundTrashRecursion> $trashRecursions trash-to-hand returns this card enables
     */
    public function __construct(
        public string $originId,
        public array $cardTypeIds,
        public array $tagIds,
        public array $keywordIds,
        public array $trashRecursions,
        public bool $astAvailable,
    ) {
    }

    /**
     * Flow lets a spell be played once more, straight from the trash, and banishes it
     * afterwards (rule 829.1.b) — one extra execution per copy.
     */
    public function hasFlow(): bool
    {
        return in_array('flow', $this->keywordIds, true);
    }
}
