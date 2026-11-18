<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;

/**
 * **A ZONE as the subject of a count** (one-piece E4/5.1.19, family `zone_subject`): « if **your deck has 0 cards** »
 * is written as the form already read of « if you have 0 cards in your deck » — the subject the PLAYER who owns the
 * zone (`self_player`, `opponent_player`), the predicate `has`, the object the printed count of cards with the zone as
 * its `Selector.zone` (3.1: a zone holds the cards a player has there).
 *
 * The subject is a zone alone, owned by `your` or `opponents`, printed where a leaf opens; then the form of `has`;
 * then a group read whole, with no zone, owner nor anaphora of its own, the leaf ending there. Anything else is not
 * read here: a zone owned by no player says nothing of whose cards are counted. No word of a language is written here.
 */
final readonly class ZoneSubject
{
    private const HAS = 'has';
    private const PLAYERS = ['your' => 'self_player', 'opponents' => 'opponent_player'];

    public function __construct(
        private OnePieceSelectorParser $selectors,
        private InstructionVocabulary $vocabulary,
        private string $language,
    ) {
    }

    /**
     * The leaf whose subject `$subject` (read at `$at`) is a zone followed by `has <cards>`: the node, unordered, and
     * the index after it; `null` when the form is not printed there whole.
     *
     * @return array{array<string, mixed>, int}|null
     */
    public function leaf(TokenSpan $stream, int $at, ParsedSelector $subject, string $id, string $section): ?array
    {
        $player = self::player($subject);
        $after = $at + $subject->consumed;
        $has = $player === null ? null : $this->vocabulary->match('predicate', $stream, $stream->skipSpace($after));
        if ($has === null || $has[1] !== self::HAS || $this->vocabulary->match('negation', $stream, $after) !== null) {
            return null;
        }
        $start = $stream->skipSpace($has[0]);
        $parsed = $this->selectors->parse(
            $stream->slice($start, $stream->count()),
            $id,
            'object',
            $section,
            $this->language,
        );
        $end = $start + $parsed->consumed;
        if (!self::counted($parsed) || !$this->closes($stream, $end)) {
            return null;
        }
        $words = $stream->source($at, $after);
        $node = ['id' => $id, 'source' => $stream->source($at, $end), 'resolved' => true, 'subject' => [
            'id' => "{$id}.subject", 'source' => $words, 'resolved' => true, 'quantity' => null, 'owner' => null,
            'categories' => [$player], 'filters' => [], 'zone' => null, 'refersTo' => null,
        ], 'predicate' => self::HAS, 'verb' => null, 'negated' => false,
            'object' => ParsedSelector::ordered([...(array) $parsed->node, 'zone' => [...(array) $subject->zone,
                'source' => $words]]),
            'cause' => null, 'from' => null, 'to' => null, 'duration' => null];

        return [$node, $end];
    }

    /** The player who owns the zone the subject is alone, or null when it is not a zone a player owns. */
    private static function player(ParsedSelector $subject): ?string
    {
        $owner = $subject->zone['owner'] ?? null;

        return $subject->reading === SelectorReading::Zone && $subject->node === null && \is_string($owner)
            ? self::PLAYERS[$owner] ?? null : null;
    }

    /** A group of cards with a printed quantity, read whole: no zone, owner nor anaphora of its own. */
    private static function counted(ParsedSelector $parsed): bool
    {
        $node = $parsed->node;

        return $node !== null && \in_array($parsed->reading, [SelectorReading::Selection, SelectorReading::Count], true)
            && $parsed->isFullyResolved() && $parsed->zone === null && $parsed->anaphora === null
            && $node['owner'] === null && ($node['quantity']['implicit'] ?? true) === false;
    }

    /** Whether the leaf ends at `$end`: the span ends, or a punctuation or a connector `and` / `or` follows. */
    private function closes(TokenSpan $stream, int $end): bool
    {
        $next = $stream->skipSpace($end);
        $kind = ($stream->tokens[$next] ?? null)?->kind;

        return $kind === null || \in_array($kind, [TokenKind::Comma, TokenKind::Period, TokenKind::Semicolon], true)
            || $this->vocabulary->match('and', $stream, $next) !== null
            || $this->vocabulary->match('or', $stream, $next) !== null;
    }
}
