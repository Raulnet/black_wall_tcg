<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Segmentation;

final readonly class AbilityGroup
{
    /**
     * @param list<AbilitySegment> $contentSegments
     */
    private function __construct(
        public int $index,
        public AbilityGroupKind $kind,
        public ?AbilitySegment $keywordSegment,
        public array $contentSegments,
    ) {
    }

    public static function keyword(int $index, AbilitySegment $segment): self
    {
        return new self($index, AbilityGroupKind::KeywordAbility, $segment, []);
    }

    /**
     * @param list<AbilitySegment> $segments
     */
    public static function content(int $index, array $segments): self
    {
        return new self($index, AbilityGroupKind::ContentAbility, null, $segments);
    }
}
