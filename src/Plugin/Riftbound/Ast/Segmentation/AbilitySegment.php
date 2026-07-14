<?php

namespace App\Plugin\Riftbound\Ast\Segmentation;

final readonly class AbilitySegment
{
    public function __construct(
        public int                $index,
        public AbilitySegmentKind $kind,
        public ?string            $term = null,
        public ?string            $trailer = null,
        public ?string            $text = null,
        public ?string            $reminderText = null,
    ) {
    }
}
