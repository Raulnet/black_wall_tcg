<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * A card number the raw list prints only through OTHER printings — parallels `_pN` or reprints `_rN` (2.1.3):
 * its base printing (the id without suffix, ⚖️ E1-9) is in no Set read (one-piece E1/2.1). The six `SP CARD` of
 * other Sets listed in OP-16 are this case.
 *
 * The card is NOT in the corpus: its characteristics would have to be taken from a parallel or a reprint, which is
 * inventing the base — a reprint is never promoted to one. Whether such cards enter, and from where, is ⚖️ E1-10 —
 * Raulnet's, on these counts.
 */
final readonly class AbsentBase
{
    /**
     * @param list<string> $printingIds the parallels the raw list holds, in natural order
     */
    public function __construct(
        public string $number,
        public array $printingIds,
    ) {
    }
}
