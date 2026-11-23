<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Segmentation;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\SegmenterVocabulary as V;

/**
 * **The clauses of an effect, and the openings and boundaries they are cut by** (one-piece E4/2.2,
 * `document/ast/segmenter.md#clauses`). Internal to the segmenter; one instance per segment.
 *
 * A clause ends at the end of its sentence (a period that ends no abbreviation of the lexicon), a `;`, a `, then`, an
 * `and` before a verb of the lexicon or before `then`, a colon, or its line. It opens on its connector (4.10), then
 * its condition `If … ,` (4.10.1), then `you may` (8.1.2), then its body, which keeps its tokens: `instead` (8.1.3.4)
 * and `according to the rules` (8.1.3.3.3) that close it are parts of their own.
 */
final readonly class ClauseReader
{
    private const CONTINUES = [TokenKind::Type, TokenKind::Quote, TokenKind::CardName, TokenKind::Attribute];

    private NoteReader $notes;
    private BodyReader $bodies;

    public function __construct(
        private PartSink $sink,
        private SegmenterVocabulary $vocabulary,
        int $from,
    ) {
        $this->notes = new NoteReader($sink, $vocabulary, $from);
        $this->bodies = new BodyReader($sink, $vocabulary, $this->notes, $this);
    }

    public function notes(): NoteReader
    {
        return $this->notes;
    }

    /**
     * Reads clauses from `$index` up to `$to` — in an option, up to the end of its line.
     *
     * @return array{list<Clause>, int}
     */
    public function clauses(int $index, int $to, bool $inOption): array
    {
        $clauses = [];
        $sentenceStart = true;
        while (true) {
            $index = $this->sink->spaces($index, $to, !$inOption);
            if ($index >= $to || $this->sink->stream->kind($index) === TokenKind::Newline) {
                break;
            }
            $close = $this->parenthesis($index);
            if ($close !== null) {
                $index = $this->notes->write($index, $close);
                continue;
            }
            if (!$inOption && $this->vocabulary->optionMarker($this->sink->stream->tokens[$index])) {
                $this->sink->emit(PartKind::Unsegmented, $index, $index + 1, [
                    'reason' => UnsegmentedReason::OrphanOption,
                ]);
                ++$index;
                $sentenceStart = true;
                continue;
            }
            [$clause, $index, $sentenceStart] = $this->clause($index, $to, $sentenceStart, $clauses === []);
            if ($clause !== null) {
                $clauses[] = $clause;
            }
        }

        return [$clauses, $index];
    }

    /**
     * An opening span — `If …` or `When …` — from `$index` to its closing comma, the comma written as punctuation:
     * the part and the index after the comma; `[null, index]` when nothing closes it in its sentence, its text then
     * written as unsegmented.
     *
     * @return array{?SegmentPart, int}
     */
    public function opening(PartKind $kind, int $index, int $to): array
    {
        $stream = $this->sink->stream;
        for ($i = $index; $i < $to; ++$i) {
            $token = $stream->tokens[$i];
            if ($token->kind === TokenKind::Newline || $token->kind === TokenKind::Colon
                || $token->kind === TokenKind::Semicolon || $this->endsSentence($i)) {
                break;
            }
            if ($token->kind === TokenKind::Comma && !$this->continues($stream->skipSpace($i + 1))) {
                $listed = $kind === PartKind::Condition ? $this->listedLeaf($i + 1, $to) : null;
                if ($listed !== null) {
                    $i = $listed - 1;
                    continue;
                }
                $part = $this->sink->trimmed($kind, $index, $i);
                $this->sink->emit(PartKind::Punctuation, $i, $i + 1);

                return [$part, $i + 1];
            }
        }
        $this->sink->emit(PartKind::Unsegmented, $index, $i, ['reason' => UnsegmentedReason::UnclosedOpening]);

        return [null, $i];
    }

    /** Whether the period at `$index` ends a sentence: a period that ends no abbreviation the lexicon prints. */
    public function endsSentence(int $index): bool
    {
        $tokens = $this->sink->stream->tokens;

        return ($tokens[$index]->kind ?? null) === TokenKind::Period
            && !$this->vocabulary->abbreviates($tokens[$index - 1] ?? null, $tokens[$index]);
    }

    /** Whether the colon at `$index` announces a list: nothing after it on its line, an option opening the next. */
    public function opensList(int $index): bool
    {
        $stream = $this->sink->stream;
        $next = $stream->skipSpace($index + 1);
        if ($stream->kind($next) !== TokenKind::Newline) {
            return false;
        }
        $marker = $stream->tokens[$stream->skipSpace($next + 1)] ?? null;

        return $marker !== null && $this->vocabulary->optionMarker($marker);
    }

    /** The closing parenthesis of a note opening at `$index`, or `null`. */
    public function parenthesis(int $index): ?int
    {
        return $this->sink->stream->kind($index) === TokenKind::ParenOpen
            ? $this->sink->stream->closingParenthesis($index)
            : null;
    }

    /**
     * One clause from `$index`: the clause (or null when only an unsegmented stretch was written), the index after
     * its terminator, and whether the next clause opens a sentence.
     *
     * @return array{?Clause, int, bool}
     */
    private function clause(int $index, int $to, bool $sentenceStart, bool $first): array
    {
        $mark = $this->sink->count();
        [$link, $index] = $this->connector($index, $sentenceStart);
        $index = $this->sink->spaces($index, $to, false);
        $condition = null;
        if ($this->vocabulary->match(V::IF, $this->sink->stream, $index) !== null) {
            [$condition, $index] = $this->opening(PartKind::Condition, $index, $to);
            $link ??= !$first && $sentenceStart && $condition !== null ? ClauseLink::If : null;
            $index = $this->sink->spaces($index, $to, false);
        }
        $optional = $this->vocabulary->optional($this->sink->stream, $index);
        if ($optional !== null) {
            $this->sink->emit(PartKind::Optional, $index, $optional);
            $index = $this->sink->spaces($optional, $to, false);
        }
        [$index, $markers] = $this->bodies->read($index, $to);
        $parts = $this->sink->since($mark);
        $hasExtent = array_filter($parts, static fn (SegmentPart $part): bool => \in_array(
            $part->kind,
            [PartKind::Condition, PartKind::Optional, PartKind::Body, PartKind::NoteKept],
            true,
        )) !== [];
        $unsegmented = array_filter($parts, static fn (SegmentPart $p): bool => $p->kind === PartKind::Unsegmented);
        if (!$hasExtent && $unsegmented === []) {
            $this->sink->unsegment($mark, UnsegmentedReason::DanglingConnector);
        }
        $own = $this->sink->count() + 1;
        [$index, $sentenceStart, $options] = $this->terminator($index, $to);
        if (!$hasExtent) {
            return [null, $index, $sentenceStart];
        }
        // The clause's own parts: up to its terminator, the parts of its options left to them.
        $parts = \array_slice($this->sink->since($mark), 0, min($own, $this->sink->count()) - $mark);

        return [new Clause(
            $link,
            $optional !== null,
            $condition,
            $parts,
            $options,
            \in_array(V::REPLACEMENT, $markers, true),
            \in_array(V::ACCORDING, $markers, true),
        ), $index, $sentenceStart];
    }

    /**
     * The connector opening a clause, written as one part: `;`, `Then,`, `and then`, `and` (mid-sentence only).
     *
     * @return array{?ClauseLink, int}
     */
    private function connector(int $index, bool $sentenceStart): array
    {
        $stream = $this->sink->stream;
        if ($stream->kind($index) === TokenKind::Semicolon) {
            $this->sink->emit(PartKind::Connector, $index, $index + 1, ['link' => ClauseLink::And]);

            return [ClauseLink::And, $index + 1];
        }
        $end = $this->vocabulary->match(V::THEN, $stream, $index)[0] ?? null;
        $link = ClauseLink::Then;
        $and = $sentenceStart ? null : $this->vocabulary->match(V::AND, $stream, $index);
        if ($end === null && $and !== null) {
            $then = $this->vocabulary->match(V::THEN, $stream, $stream->skipSpace($and[0]));
            [$end, $link] = $then !== null ? [$then[0], ClauseLink::Then] : [$and[0], ClauseLink::And];
        }
        if ($end === null) {
            return [null, $index];
        }
        if ($stream->kind($end) === TokenKind::Comma) {
            ++$end;
        }
        $this->sink->emit(PartKind::Connector, $index, $end, ['link' => $link]);

        return [$link, $end];
    }

    /**
     * What ends a clause, written: a period, a comma before `then`, a list colon and its options, a stray colon.
     *
     * @return array{int, bool, list<ClauseOption>}
     */
    private function terminator(int $index, int $to): array
    {
        $kind = $index < $to ? $this->sink->stream->kind($index) : null;
        if ($kind === TokenKind::Period || $kind === TokenKind::Comma) {
            $this->sink->emit(PartKind::Punctuation, $index, $index + 1);

            return [$index + 1, $kind === TokenKind::Period, []];
        }
        if ($kind === TokenKind::Colon && $this->opensList($index)) {
            $this->sink->emit(PartKind::ListColon, $index, $index + 1);

            [$index, $options] = $this->options($index + 1, $to);

            return [$index, true, $options];
        }
        if ($kind === TokenKind::Colon) {
            $this->sink->emit(PartKind::Unsegmented, $index, $index + 1, ['reason' => UnsegmentedReason::StrayColon]);

            return [$index + 1, false, []];
        }

        return [$index, false, []];
    }

    /**
     * The option lines after a list colon.
     *
     * @return array{int, list<ClauseOption>}
     */
    private function options(int $index, int $to): array
    {
        $options = [];
        while (true) {
            $next = $this->sink->stream->skipSpace($index);
            while ($this->sink->stream->kind($next) === TokenKind::Newline) {
                $next = $this->sink->stream->skipSpace($next + 1);
            }
            $marker = $this->sink->stream->tokens[$next] ?? null;
            if ($next >= $to || $marker === null || !$this->vocabulary->optionMarker($marker)) {
                return [$index, $options];
            }
            $this->sink->spaces($index, $next, true);
            $part = $this->sink->emit(PartKind::OptionMarker, $next, $next + 1);
            [$clauses, $index] = $this->clauses($next + 1, $to, true);
            $options[] = new ClauseOption($part ?? throw new \LogicException('An option has its marker.'), $clauses);
        }
    }

    /**
     * **A leaf of a condition printed as a list** (one-piece E4/5.1.30, `condition_list`): « If your Leader has the
     * {Fish-Man} type, **you have 3 or less Life cards** and your opponent has 5 or more rested cards, give … »
     * (`OP11-023`) — the first leaf closed by a comma, the next ones joined by `and` before the comma that closes the
     * condition. The stretch after the comma is a leaf of the list when it opens on the player (`selector:self_player`)
     * with no `you may` (a body opening on its subject, « you may draw 1 card and … »), holds an `and`, and ends on a
     * comma that neither continues a list nor opens `then` (« add … and set it as active, and add … », `OP16-075`).
     * The index of that comma, or `null`.
     */
    private function listedLeaf(int $index, int $to): ?int
    {
        $stream = $this->sink->stream;
        $start = $stream->skipSpace($index);
        if ($this->vocabulary->match(V::SELF, $stream, $start) === null
            || $this->vocabulary->optional($stream, $start) !== null) {
            return null;
        }
        $joined = false;
        for ($i = $start; $i < $to; ++$i) {
            $kind = $stream->kind($i);
            if ($kind === TokenKind::Newline || $kind === TokenKind::Colon || $kind === TokenKind::Semicolon
                || $this->endsSentence($i)) {
                return null;
            }
            $joined = $joined || $this->vocabulary->match(V::AND, $stream, $i) !== null;
            if ($kind === TokenKind::Comma) {
                $next = $stream->skipSpace($i + 1);

                return $joined && !$this->continues($next)
                    && $this->vocabulary->match(V::THEN, $stream, $next) === null ? $i : null;
            }
        }

        return null;
    }

    /** Whether a comma at the token before `$index` continues a list (`{A}, {B}, or {C}`) rather than closing. */
    private function continues(int $index): bool
    {
        $stream = $this->sink->stream;

        return \in_array($stream->kind($index), self::CONTINUES, true)
            || $this->vocabulary->match(V::OR, $stream, $index) !== null
            || $this->vocabulary->match(V::AND, $stream, $index) !== null;
    }
}
