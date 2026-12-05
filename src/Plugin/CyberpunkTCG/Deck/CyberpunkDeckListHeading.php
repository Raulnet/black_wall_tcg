<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

/**
 * One accepted `// Word (count)` heading of a deck list and what was read under it — cyberpunk E4/2.1.
 *
 * `$announced` is the printed count (`null` when the heading prints none, which is tolerated); `$read` is the sum of
 * the quantities of the accepted card lines that follow it, up to the next heading. A difference is REPORTED
 * ({@see self::hasGap()}) and never refuses the list: the count is only a check (E4/2.1).
 */
final readonly class CyberpunkDeckListHeading
{
    public function __construct(
        public int $lineNumber,
        public string $heading,
        public CyberpunkDeckSection $section,
        public ?int $announced,
        public int $read,
    ) {
    }

    public function hasGap(): bool
    {
        return null !== $this->announced && $this->announced !== $this->read;
    }
}
