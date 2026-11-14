<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * A `<dl class="modalCol">` block that does not have the expected shape, REPORTED and never skipped in silence nor
 * guessed (one-piece E1/2.1.1).
 *
 * `$id` is the block's `id` as found — possibly empty, which is one of the reasons; `$position` is its rank among
 * the page's blocks (0-based), so an empty `id` can still be found; `$reasons` lists every defect of the block.
 */
final readonly class CardListBlockReport
{
    /**
     * @param list<string> $reasons
     */
    public function __construct(
        public string $id,
        public int $position,
        public array $reasons,
    ) {
    }
}
