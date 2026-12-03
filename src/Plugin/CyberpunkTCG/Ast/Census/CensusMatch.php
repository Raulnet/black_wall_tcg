<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Census;

/** One form a family read in a line: its normalised label and the bytes of the line it covers. */
final readonly class CensusMatch
{
    public function __construct(
        public string $form,
        public int $offset,
        public int $length,
    ) {
    }

    public function overlaps(self $other): bool
    {
        return $this->offset < $other->offset + $other->length && $other->offset < $this->offset + $this->length;
    }
}
