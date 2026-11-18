<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **« a total of N » — the count of ONE group a player has** (one-piece E4/5.1.16): « If you have a total of 2 or more
 * given DON!! cards » counts the DON!! cards given to the Leader and to the Characters (6.5.5.1) — cards spread over
 * several others, ONE count. The leaf is the one « If you have 2 or more given DON!! cards » gives: the marker of the
 * lexicon's `total` fold is part of the source of the object and of its quantity, and nothing else.
 *
 * The guard is what the E4/5.1.15 measured: the total of TWO groups is not read here. The subject is the player `you`
 * ALONE (« you and your opponent have a total of 4 or less Life cards » is two subjects, `coordinated_subject`); the
 * predicate is `has`; the object is a counted selection read whole, with a printed quantity and no owner, zone nor
 * anaphora (« a total of 4 or less cards in your Life area and hand » is two zones, `combined_total`), and the leaf
 * ends right after it. Anything else leaves the marker to the reading it had. No word of a language is written here.
 */
final readonly class GroupTotal
{
    private const MARKER = 'total';
    private const HAS = 'has';
    private const PLAYER = 'self_player';

    public function __construct(private InstructionVocabulary $vocabulary)
    {
    }

    /**
     * The index after the marker printed at `$at`, when the subject is the player alone and the predicate `has`;
     * `null` otherwise.
     *
     * @param array<string, mixed> $subject
     */
    public function after(TokenSpan $stream, int $at, array $subject, ?string $predicate): ?int
    {
        if ($predicate !== self::HAS || !self::isPlayer($subject)) {
            return null;
        }

        return $this->vocabulary->match(self::MARKER, $stream, $at)[0] ?? null;
    }

    /**
     * The object read after the marker, its quantity's source widened to the marker at `$marker`; `null` when it is
     * not a counted selection read whole, ending the leaf at `$end`.
     *
     * @param array<string, mixed>|null $object
     *
     * @return array<string, mixed>|null
     */
    public function object(TokenSpan $stream, int $marker, ?array $object, int $end, bool $read): ?array
    {
        $quantity = $object['quantity'] ?? null;
        if ($object === null || !$read || !isset($object['categories']) || !\is_array($quantity)
            || ($quantity['implicit'] ?? true) !== false || ($quantity['comparator'] ?? null) === null
            || ($object['owner'] ?? null) !== null || ($object['zone'] ?? null) !== null
            || ($object['refersTo'] ?? null) !== null || isset($object['_unparsed']) || !$this->closes($stream, $end)) {
            return null;
        }
        $last = $stream->indexOf((int) $quantity['source']['end']);
        if ($last === null) {
            return null;
        }
        $object['quantity']['source'] = $stream->source($marker, $last);
        $object['source'] = $stream->source($marker, $end);

        return $object;
    }

    /** @param array<string, mixed> $subject */
    private static function isPlayer(array $subject): bool
    {
        return ($subject['categories'] ?? null) === [self::PLAYER] && ($subject['quantity'] ?? null) === null
            && ($subject['owner'] ?? null) === null && ($subject['filters'] ?? []) === []
            && ($subject['zone'] ?? null) === null && !isset($subject['_unparsed']);
    }

    /** Whether the leaf ends at `$end`: the span ends, or a punctuation follows. */
    private function closes(TokenSpan $stream, int $end): bool
    {
        $kind = ($stream->tokens[$stream->skipSpace($end)] ?? null)?->kind;

        return $kind === null || \in_array($kind, [TokenKind::Comma, TokenKind::Period, TokenKind::Semicolon], true);
    }
}
