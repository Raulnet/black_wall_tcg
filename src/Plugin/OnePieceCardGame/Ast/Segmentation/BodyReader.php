<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Segmentation;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\SegmenterVocabulary as V;

/**
 * **The body of a clause, up to what ends it** (one-piece E4/2.2): its tokens are written as {@see PartKind::Body}
 * runs, untouched, split only around a note (2.8.4) or a token the lexer could not read; the markers that close the
 * clause — `instead` (8.1.3.4), `according to the rules` (8.1.3.3.3), with the comma before it — are parts of their
 * own. Internal to the segmenter.
 */
final readonly class BodyReader
{
    private const UNREAD = [TokenKind::Unknown, TokenKind::Unbalanced, TokenKind::ParenOpen, TokenKind::ParenClose];

    public function __construct(
        private PartSink $sink,
        private SegmenterVocabulary $vocabulary,
        private NoteReader $notes,
        private ClauseReader $clauses,
    ) {
    }

    /**
     * Writes the body from `$index`; the index of what ends it (not written) and the markers found.
     *
     * @return array{int, list<string>}
     */
    public function read(int $index, int $to): array
    {
        $run = $index;
        for ($i = $index; $i < $to; ++$i) {
            if ($this->stops($i)) {
                $comma = $this->sink->stream->kind($i) === TokenKind::Word ? $this->commaBefore($run, $i) : null;
                if ($comma !== null) {
                    $this->sink->trimmed(PartKind::Body, $run, $comma);
                    $this->sink->emit(PartKind::Punctuation, $comma, $comma + 1);
                    $run = $comma + 1;
                }
                break;
            }
            $marker = $this->marker($i);
            if ($marker !== null) {
                $this->sink->trimmed(PartKind::Body, $run, $i);

                return [$this->writeMarker($i, $marker), [$marker[1]]];
            }
            $close = $this->clauses->parenthesis($i);
            $unread = $close === null && \in_array($this->sink->stream->kind($i), self::UNREAD, true);
            if ($close !== null || $unread) {
                $this->sink->trimmed(PartKind::Body, $run, $i);
                $run = $close !== null ? $this->notes->write($i, $close) : $this->unread($i);
                $i = $run - 1;
            }
        }
        $this->sink->trimmed(PartKind::Body, $run, $i);

        return [$i, []];
    }

    /** Whether the token at `$index` ends the body (it is not written by the body). */
    private function stops(int $index): bool
    {
        $stream = $this->sink->stream;
        $kind = $stream->kind($index);
        if (\in_array($kind, [TokenKind::Newline, TokenKind::Semicolon, TokenKind::Colon], true)
            || $this->clauses->endsSentence($index)) {
            return true;
        }
        if ($kind === TokenKind::Comma) {
            return $this->vocabulary->match(V::THEN, $stream, $stream->skipSpace($index + 1)) !== null;
        }
        if ($kind !== TokenKind::Word || $stream->kind($index - 1) !== TokenKind::Space) {
            return false;
        }
        $and = $this->vocabulary->match(V::AND, $stream, $index);
        if ($and === null) {
            return false;
        }
        $next = $stream->skipSpace($and[0]);
        if ($stream->kind($next) === TokenKind::Comma) {
            $next = $stream->skipSpace($next + 1);
        }

        return $this->vocabulary->match(V::THEN, $stream, $next) !== null
            || $this->vocabulary->match(V::IF, $stream, $next) !== null
            || $this->vocabulary->match(V::VERB, $stream, $next) !== null;
    }

    /** The comma just before the `and` at `$index` (`…hand, and play`), spaces aside, or `null`. */
    private function commaBefore(int $run, int $index): ?int
    {
        $before = $index - 1;
        while ($before > $run && $this->sink->stream->kind($before) === TokenKind::Space) {
            --$before;
        }

        return $before >= $run && $this->sink->stream->kind($before) === TokenKind::Comma ? $before : null;
    }

    /**
     * A closing marker at `$index` — `instead`, or `according to the rules` possibly after a comma — that nothing but
     * the end of the clause follows: the index after it and its group, or `null`.
     *
     * @return array{int, string}|null
     */
    private function marker(int $index): ?array
    {
        $stream = $this->sink->stream;
        $at = $stream->kind($index) === TokenKind::Comma ? $stream->skipSpace($index + 1) : $index;
        foreach ([V::REPLACEMENT, V::ACCORDING] as $group) {
            if ($group === V::REPLACEMENT && $at !== $index) {
                continue;
            }
            $match = $this->vocabulary->match($group, $stream, $at);
            if ($match !== null && $this->endsClause($stream->skipSpace($match[0]))) {
                return [$match[0], $group];
            }
        }

        return null;
    }

    /** @param array{int, string} $marker */
    private function writeMarker(int $index, array $marker): int
    {
        if ($this->sink->stream->kind($index) === TokenKind::Comma) {
            $this->sink->emit(PartKind::Punctuation, $index, $index + 1);
            $index = $this->sink->spaces($index + 1, $marker[0], false);
        }
        $kind = $marker[1] === V::REPLACEMENT ? PartKind::Replacement : PartKind::AccordingToRules;
        $this->sink->emit($kind, $index, $marker[0]);

        return $marker[0];
    }

    private function endsClause(int $index): bool
    {
        $kind = $this->sink->stream->kind($index);

        return $kind === null || $kind === TokenKind::Newline || $kind === TokenKind::Semicolon
            || $this->clauses->endsSentence($index);
    }

    private function unread(int $index): int
    {
        $this->sink->emit(PartKind::Unsegmented, $index, $index + 1, ['reason' => UnsegmentedReason::UnreadToken]);

        return $index + 1;
    }
}
