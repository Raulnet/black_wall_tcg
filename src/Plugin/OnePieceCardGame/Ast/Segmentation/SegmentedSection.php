<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Segmentation;

/**
 * **A section of a card, cut into its effects** (one-piece E4/2.2): the language it was read in, its effects in the
 * order of the text (2.8.3), and the white space between them. Nothing is dropped: {@see self::parts()} glued in order
 * give the section back, character for character, and {@see self::covers()} says so.
 */
final readonly class SegmentedSection
{
    /**
     * @param list<EffectSegment> $segments
     * @param list<SegmentPart>   $separators the white space before, between and after the effects
     */
    public function __construct(
        public string $language,
        public array $segments,
        public array $separators,
    ) {
    }

    /** @return list<SegmentPart> every part of the section — segments' and separators' —, in order */
    public function parts(): array
    {
        $parts = $this->separators;
        foreach ($this->segments as $segment) {
            array_push($parts, ...$segment->parts);
        }
        usort($parts, static fn (SegmentPart $a, SegmentPart $b): int => $a->start <=> $b->start);

        return $parts;
    }

    /** The parts glued back. */
    public function text(): string
    {
        return implode('', array_map(static fn (SegmentPart $part): string => $part->text(), $this->parts()));
    }

    /** Whether the parts tile the text exactly: contiguous from 0, no gap, no overlap, the same characters. */
    public function covers(string $text): bool
    {
        $position = 0;
        foreach ($this->parts() as $part) {
            if ($part->start !== $position) {
                return false;
            }
            $position = $part->end;
        }

        return $position === mb_strlen($text) && $this->text() === $text;
    }

    /** @return list<SegmentPart> the parts of some kinds across the section, in order */
    public function ofKind(PartKind ...$kinds): array
    {
        return array_values(array_filter(
            $this->parts(),
            static fn (SegmentPart $part): bool => \in_array($part->kind, $kinds, true),
        ));
    }
}
