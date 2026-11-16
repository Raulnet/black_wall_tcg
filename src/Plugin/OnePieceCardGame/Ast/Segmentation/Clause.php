<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Segmentation;

use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;

/**
 * **One clause of an effect, cut but not understood** (one-piece E4/2.2): the link to the previous clause (4.10), its
 * opening condition (`Then, if … ,`), whether `you may` opens it (8.1.2), its body left in tokens, and the options
 * of a list it announces (`Choose one:` and the `•` lines).
 *
 * `$parts` are the clause's own parts, in order — connector, condition, optional, body, notes, markers and the
 * punctuation that closes it —, the same objects as in {@see EffectSegment::$parts}. The extent
 * ({@see self::start()}, {@see self::end()}) is what an instruction's `source` reads: from its condition (or `you
 * may`, or its body) to the end of its body, the connector, the closing period and the markers (`instead`, `according
 * to the rules`) outside.
 */
final readonly class Clause
{
    private const EXTENT = [PartKind::Condition, PartKind::Optional, PartKind::Body, PartKind::NoteKept];
    private const BODY = [PartKind::Body, PartKind::NoteKept];

    /**
     * @param list<SegmentPart>  $parts
     * @param list<ClauseOption> $options
     */
    public function __construct(
        public ?ClauseLink $link,
        public bool $optional,
        public ?SegmentPart $condition,
        public array $parts,
        public array $options = [],
        public bool $replacement = false,
        public bool $accordingToRules = false,
    ) {
    }

    public function start(): int
    {
        return $this->extent()[0]->start;
    }

    public function end(): int
    {
        $extent = $this->extent();

        return $extent[\count($extent) - 1]->end;
    }

    /** The clause's text from {@see self::start()} to {@see self::end()}, exactly as printed. */
    public function text(): string
    {
        $text = '';
        foreach ($this->parts as $part) {
            if ($part->start >= $this->start() && $part->end <= $this->end()) {
                $text .= $part->text();
            }
        }

        return $text;
    }

    /**
     * The body, in tokens: the body parts and the kept notes between them with their spaces, a dropped note left
     * out. What the instruction parser (E4/2.4) reads.
     *
     * @return list<Token>
     */
    public function body(): array
    {
        $body = array_values(array_filter(
            $this->parts,
            static fn (SegmentPart $p): bool => \in_array($p->kind, self::BODY, true),
        ));
        if ($body === []) {
            return [];
        }
        $from = $body[0]->start;
        $to = $body[\count($body) - 1]->end;
        $tokens = [];
        foreach ($this->parts as $part) {
            if ($part->start >= $from && $part->end <= $to && $part->kind !== PartKind::NoteDropped) {
                array_push($tokens, ...$part->tokens);
            }
        }

        return $tokens;
    }

    /** @return non-empty-list<SegmentPart> */
    private function extent(): array
    {
        $extent = array_values(array_filter(
            $this->parts,
            static fn (SegmentPart $part): bool => \in_array($part->kind, self::EXTENT, true),
        ));
        if ($extent === []) {
            throw new \LogicException('A clause has a condition, an optional marker or a body.');
        }

        return $extent;
    }
}
