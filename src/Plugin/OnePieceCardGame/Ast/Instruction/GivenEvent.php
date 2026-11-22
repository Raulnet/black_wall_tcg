<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;

/**
 * **A card that IS GIVEN a DON!! card** (one-piece E4/5.1.25, schema 1.9, `ConditionLeaf.recipient`; 6.5.5.1):
 * « When **this Leader or any of your Characters is given a DON!! card** » — the passive of « give {card} a DON!!
 * card », whose subject is the card that receives. The leaf says it the way the event happens: the DON!! card
 * UNDERGOES the gift (`is`, `give_don`, its subject the object printed after the state), and the card printed as the
 * subject is the `recipient`. Two subjects joined by the connector `or`, the predicate printed once after the second,
 * make a compound `or` of two leaves, the gift recopied: one of the two receives.
 *
 * The guard: a selection read whole before the predicate `is`, the card state `given` right after it (6.5.5.1, the
 * state the action `give_don` leaves), a selection read whole after it, up to the end of the leaf. Anything else
 * leaves the condition to the reading it had. No word of a language is written here.
 */
final readonly class GivenEvent
{
    private const BE = 'is';
    private const OR = 'or';
    /** The state a DON!! card is in once given (6.5.5.1). */
    private const GIVEN = 'given';
    /** The action that gives it (6.5.5.1). */
    private const GIVE_DON = 'give_don';

    public function __construct(
        private OnePieceSelectorParser $selectors,
        private InstructionVocabulary $vocabulary,
        private string $language,
    ) {
    }

    /**
     * The leaves read from `$at` (one, or two the connector `or` joins) and the index after them; `null` otherwise.
     *
     * @return array{list<array<string, mixed>>, int}|null
     */
    public function read(TokenSpan $stream, int $at, string $id, string $section): ?array
    {
        $or = $this->connector($stream, $at);
        $subjects = $or === null ? [[$at, $stream->count()]] : [[$at, $stream->trimEnd($at, $or[0])], [$or[1], 0]];
        $recipients = [];
        $last = $at;
        foreach ($subjects as $k => [$from, $to]) {
            $operand = $or === null ? $id : "{$id}.c{$k}";
            $parsed = $this->parse($stream, $from, $to === 0 ? $stream->count() : $to, $operand, 'recipient', $section);
            $whole = $to === 0 || $parsed->consumed === $to - $from;
            if ($parsed->node === null || $parsed->reading !== SelectorReading::Selection || !$whole
                || $parsed->zone !== null || $parsed->anaphora !== null) {
                return null;
            }
            $recipients[] = [$operand, ParsedSelector::ordered([...$parsed->node, 'id' => "{$operand}.recipient"])];
            $last = $from + $parsed->consumed;
        }
        $be = $this->vocabulary->match('predicate', $stream, $stream->skipSpace($last));
        $state = $be === null || $be[1] !== self::BE ? null
            : $this->vocabulary->match('state', $stream, $stream->skipSpace($be[0]));
        $objectAt = $state === null || $state[1] !== self::GIVEN ? null : $stream->skipSpace($state[0]);
        $object = $objectAt === null ? null : $this->parse($stream, $objectAt, $stream->count(), $id, 'subject', $section);
        $end = $objectAt === null || $object === null ? 0 : $objectAt + $object->consumed;
        if ($object?->node === null || $object->reading !== SelectorReading::Selection || $object->zone !== null
            || !$this->closes($stream, $end)) {
            return null;
        }

        return [array_map(
            static fn (array $recipient): array => self::leaf($stream, $recipient, $object, [$at, $end]),
            $recipients,
        ), $end];
    }

    /**
     * @param array{string, array<string, mixed>} $recipient the leaf's id and its recipient
     * @param array{int, int}                     $span
     *
     * @return array<string, mixed>
     */
    private static function leaf(TokenSpan $stream, array $recipient, ParsedSelector $object, array $span): array
    {
        [$id, $node] = $recipient;
        \assert($object->node !== null);
        $subject = ParsedSelector::ordered([...$object->node, 'id' => "{$id}.subject"]);

        return ['id' => $id, 'source' => $stream->source($span[0], $span[1]), 'resolved' => $node['resolved'] === true
            && $object->isFullyResolved(), 'subject' => $subject, 'predicate' => self::BE, 'verb' => self::GIVE_DON,
            'negated' => false, 'object' => null, 'cause' => null, 'from' => null, 'to' => null, 'duration' => null,
            'recipient' => $node];
    }

    /**
     * The first connector `or` after `$at`, before any predicate: where it opens and the index after it.
     *
     * @return array{int, int}|null
     */
    private function connector(TokenSpan $stream, int $at): ?array
    {
        for ($k = $at + 1; $k < $stream->count(); ++$k) {
            if ($this->vocabulary->match('predicate', $stream, $k) !== null) {
                return null;
            }
            $or = $this->vocabulary->match(self::OR, $stream, $k);
            if ($or !== null) {
                return [$k, $stream->skipSpace($or[0])];
            }
        }

        return null;
    }

    private function parse(
        TokenSpan $stream,
        int $from,
        int $to,
        string $id,
        string $role,
        string $section,
    ): ParsedSelector {
        return $this->selectors->parse($stream->slice($from, $to), $id, $role, $section, $this->language);
    }

    /** Whether the leaf ends at `$end`: the span ends, or a punctuation follows. */
    private function closes(TokenSpan $stream, int $end): bool
    {
        $next = $stream->skipSpace($end);
        $kind = ($stream->tokens[$next] ?? null)?->kind;

        return $end > 0
            && ($kind === null || \in_array($kind, [TokenKind::Comma, TokenKind::Period, TokenKind::Semicolon], true));
    }
}
