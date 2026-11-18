<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;

/**
 * **« you only have X » — a condition on EVERY Character of a player** (one-piece E4/5.1.15, ADR 0262): « If you only
 * have Characters with a type including "GERMA" » is written as the form already read of « If the only Characters on
 * your field are {Impel Down} type Characters » (`OP16-022`), so that one rule applies to both: the subject `all`
 * `character` of the player's field (`Selector.zone`, the field the Characters a player has are on, 3.1.2), the
 * predicate `is`, the object the printed group. With no Character at all, nothing fills the condition (ADR 0262,
 * « null == false ») — what the engine already reads of that representation.
 *
 * The subject is the player `you` alone; the marker of the `only` fold follows it, then the form of `has`, then a
 * SELECTION of Characters with at least one filter, read whole, with no owner, zone nor anaphora, the leaf ending
 * there. The subject's quantity is the printed marker, its zone the words that say whose Characters they are and where
 * (`you only have`); the object's bare plural carries no quantity, as in `OP16-022`. Anything else is not read here.
 * No word of a language is written here.
 */
final readonly class OnlyHave
{
    private const ONLY = 'only';
    private const HAS = 'has';
    private const BE = 'is';
    private const PLAYER = 'self_player';
    private const CHARACTER = 'character';

    public function __construct(
        private OnePieceSelectorParser $selectors,
        private InstructionVocabulary $vocabulary,
        private string $language,
    ) {
    }

    /**
     * The leaf whose subject `$subject` (read from `$at` to `$after`) is followed by `only have <Characters>`: the
     * node, unordered, and the index after it; `null` when the form is not printed there whole.
     *
     * @param array<string, mixed> $subject
     *
     * @return array{array<string, mixed>, int}|null
     */
    public function leaf(TokenSpan $stream, int $at, int $after, array $subject, string $id, string $section): ?array
    {
        $only = $this->vocabulary->match(self::ONLY, $stream, $stream->skipSpace($after));
        $have = $only === null ? null : $this->vocabulary->match('predicate', $stream, $stream->skipSpace($only[0]));
        if ($have === null || $have[1] !== self::HAS || !self::isPlayer($subject)) {
            return null;
        }
        $start = $stream->skipSpace($have[0]);
        $tokens = $stream->slice($start, $stream->count());
        $parsed = $this->selectors->parse($tokens, $id, 'object', $section, $this->language);
        $end = $start + $parsed->consumed;
        if (!self::characters($parsed) || !$this->closes($stream, $end)) {
            return null;
        }
        $marker = $stream->skipSpace($after);
        $words = $stream->source($at, $have[0]);
        $node = ['id' => $id, 'source' => $stream->source($at, $end), 'resolved' => true, 'subject' => [
            'id' => "{$id}.subject", 'source' => $words, 'resolved' => true,
            'quantity' => ['quantity' => 'all', 'value' => null, 'comparator' => null, 'implicit' => false,
                'source' => $stream->source($marker, $only[0])],
            'owner' => null, 'categories' => [self::CHARACTER], 'filters' => [],
            'zone' => ['zone' => 'field', 'owner' => 'your', 'position' => null, 'order' => null, 'source' => $words],
            'refersTo' => null,
        ], 'predicate' => self::BE, 'verb' => null, 'negated' => false,
            'object' => ParsedSelector::ordered([...(array) $parsed->node, 'quantity' => null]),
            'cause' => null, 'from' => null, 'to' => null, 'duration' => null];

        return [$node, $end];
    }

    /** @param array<string, mixed> $subject */
    private static function isPlayer(array $subject): bool
    {
        return ($subject['categories'] ?? null) === [self::PLAYER] && ($subject['quantity'] ?? null) === null
            && ($subject['owner'] ?? null) === null && ($subject['filters'] ?? []) === []
            && ($subject['zone'] ?? null) === null && !isset($subject['_unparsed']);
    }

    /** A selection of Characters with filters, read whole: no owner, zone, anaphora nor printed quantity. */
    private static function characters(ParsedSelector $parsed): bool
    {
        $node = $parsed->node;
        $quantity = $node['quantity'] ?? null;

        return $node !== null && $parsed->reading === SelectorReading::Selection && $parsed->isFullyResolved()
            && $parsed->zone === null && $parsed->anaphora === null && $node['owner'] === null
            && $node['categories'] === [self::CHARACTER] && $node['filters'] !== []
            && ($quantity === null || ($quantity['implicit'] ?? false) === true);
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
