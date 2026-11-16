<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Segmentation;

/**
 * **One effect of a section, cut but not understood** (one-piece E4/2.2, rule 2.8.3: the text applies from the top):
 * its headers sorted by role, its window written without brackets, its header condition, its cost, its clauses.
 *
 * `$parts` tile the segment: glued in order they give the section's text from {@see self::$start} to
 * {@see self::$end}, every token in exactly one part — the dropped notes, the spaces and what could not be filed
 * ({@see PartKind::Unsegmented}) included. The other fields are views on those same part objects.
 *
 * `$condition` is the `If … ,` that opens the effect BEFORE its cost, or before its first clause when it has no
 * cost (`OP13-003`, `EB01-001`); a condition after the cost opens the first clause ({@see Clause::$condition}). Where
 * the assembler (E4/3.1) puts it — `Effect.condition` for a permanent effect, the first instruction otherwise,
 * `replaces` for a replacement — is the category's business, not the segmenter's.
 */
final readonly class EffectSegment
{
    public int $start;
    public int $end;

    /**
     * @param non-empty-list<SegmentPart> $parts
     * @param list<SegmentPart>           $windows        bracketed windows, in printed order
     * @param list<SegmentPart>           $restrictions   validity conditions, `[DON!! xN]` with its value
     * @param list<SegmentPart>           $effectKeywords keywords printed on their own (`[Blocker]`, `[Trigger]`)
     * @param list<Clause>                $clauses
     */
    public function __construct(
        public int $index,
        public array $parts,
        public array $windows,
        public array $restrictions,
        public array $effectKeywords,
        public ?SegmentPart $textWindow,
        public ?SegmentPart $condition,
        public ?SegmentCost $cost,
        public array $clauses,
        public bool $accordingToRules,
    ) {
        $this->start = $parts[0]->start;
        $this->end = $parts[\count($parts) - 1]->end;
    }

    /**
     * Where what the effect reads ends: the segment without the notes and spaces that trail it — the end of an
     * artifact `Effect.source` (`[Blocker] (After …)` reads `[Blocker]`, `EB01-017`).
     */
    public function readEnd(): int
    {
        for ($index = \count($this->parts) - 1; $index > 0; --$index) {
            $kind = $this->parts[$index]->kind;
            if ($kind !== PartKind::NoteDropped && $kind !== PartKind::Space) {
                break;
            }
        }

        return $this->parts[$index]->end;
    }

    /** @return list<SegmentPart> the parts of some kinds, in order */
    public function ofKind(PartKind ...$kinds): array
    {
        return array_values(array_filter(
            $this->parts,
            static fn (SegmentPart $part): bool => \in_array($part->kind, $kinds, true),
        ));
    }

    /** The parts glued back: the segment as printed. */
    public function text(): string
    {
        return implode('', array_map(static fn (SegmentPart $part): string => $part->text(), $this->parts));
    }

    /** @return list<Clause> the clauses of the effect, those of its options after the clause that announces them */
    public function allClauses(): array
    {
        $all = [];
        foreach ($this->clauses as $clause) {
            $all[] = $clause;
            foreach ($clause->options as $option) {
                array_push($all, ...$option->clauses);
            }
        }

        return $all;
    }
}
