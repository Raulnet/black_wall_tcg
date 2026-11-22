<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;

/**
 * **A COUNT compared to a number** (one-piece E4/5.1.25, schema 1.9, `ConditionLeaf.count` and `quantity`;
 * `document/ast/instruction.md#compte-compare`): a leaf whose subject is a number the text computes, not a card nor a
 * player. Three forms, each read whole up to the end of the leaf:
 *
 * - « **your number of** Life cards **becomes** 0 » — a count marker (`values:count`), a player printed before it or
 *   not, a counted group; the predicate `is` (a state) or `becomes` (the event of a count that comes to the value);
 * - « **the total cost of** your Characters **is** 5 or more » — `values:sum`, a form that names a comparable
 *   characteristic, the `effect_possessor` marker, the group: `Count.sum` (1.3.6);
 * - « you have **a total of** 4 or less cards in your Life area **and hand** » — after `has` and the player alone, the
 *   `total` marker, a counted group in a zone, then the connector and a second zone of the same player: the cards of the
 *   first zone, those of the second ADDED (`Count.plus`); the leaf reads `is` — the total is what is compared.
 *
 * The number is a printed integer and the comparator after it, if any (`exactly_n`). The leaf's `subject` and `object`
 * are `null`: what it speaks of is the count. Anything else leaves the leaf to the reading it had. No word of a
 * language is written here.
 */
final readonly class CountLeaf
{
    private const BE = 'is';
    private const BECOMES = 'becomes';
    private const HAS = 'has';
    private const PREDICATES = [self::BE, self::BECOMES];
    private const PLAYERS = ['your', 'opponents'];
    private const PLAYER_CATEGORIES = ['self_player', 'opponent_player'];
    /** The category of the cards a zone holds, counted (« your deck is reduced to 0 »). */
    private const CARD = 'card';
    /** How far a player printed before a count marker may reach (« your opponent's number of »). */
    private const OWNER_SPAN = 6;

    public function __construct(
        private OnePieceSelectorParser $selectors,
        private InstructionVocabulary $vocabulary,
        private string $language,
    ) {
    }

    /**
     * The leaf of the first two forms at `$at`, and the index after it; `null` when neither is printed there.
     *
     * @return array{array<string, mixed>, int}|null
     */
    public function leaf(TokenSpan $stream, int $at, string $id, string $section): ?array
    {
        $count = $this->counted($stream, $at, $id, $section) ?? $this->summed($stream, $at, $id, $section)
            ?? $this->zoned($stream, $at, $id, $section);
        $predicate = $count === null ? null : $this->vocabulary->match('predicate', $stream, $stream->skipSpace($count[1]));
        $number = $predicate === null || !\in_array($predicate[1], self::PREDICATES, true) ? null
            : $this->number($stream, $stream->skipSpace($predicate[0]));
        $end = $number === null ? null : $this->restated($stream, $number[1], $count[0]['counted'], $id, $section);
        if ($number === null || $end === null) {
            return null;
        }

        return [self::node($stream, [$at, $end], $id, $predicate[1], $count[0], $number[0]), $end];
    }

    /**
     * The third form, after the subject and its predicate: the leaf and the index after it; `null` otherwise.
     *
     * @param array<string, mixed> $subject
     *
     * @return array{array<string, mixed>, int}|null
     */
    public function total(TokenSpan $stream, int $at, array $subject, ?string $predicate, string $id, string $section): ?array
    {
        $categories = (array) ($subject['categories'] ?? []);
        $marker = $this->vocabulary->match('total', $stream, $at);
        if ($predicate !== self::HAS || \count($categories) !== 1
            || !\in_array($categories[0], self::PLAYER_CATEGORIES, true) || $marker === null) {
            return null;
        }
        $from = $stream->skipSpace($marker[0]);
        $parsed = $this->parse($stream, $from, $id, $section);
        $node = $parsed->node;
        $zone = $parsed->zone;
        $end = $from + $parsed->consumed;
        $and = $this->vocabulary->match('and', $stream, $stream->skipSpace($end));
        $second = $and === null ? null : $this->vocabulary->match('zone', $stream, $stream->skipSpace($and[0]));
        if ($node === null || $zone === null || $parsed->direction !== 'location' || !$parsed->isFullyResolved()
            || !\is_array($node['quantity']) || $node['owner'] !== null || $second === null
            || !$this->closes($stream, $second[0])) {
            return null;
        }
        $source = $stream->source($stream->skipSpace($and[0]), $second[0]);
        $counted = ParsedSelector::ordered([...$node, 'quantity' => null]);
        $plus = ParsedSelector::ordered([...$counted, 'id' => "{$id}.plus0", 'source' => $source,
            'zone' => [...$zone, 'zone' => $second[1], 'source' => $source]]);
        $count = ['counted' => $counted, 'divisor' => 1, 'multiplier' => 1, 'source' => $stream->source($from, $second[0]),
            'plus' => [$plus]];

        return [self::node($stream, [$at, $second[0]], $id, self::BE, $count, $node['quantity']), $second[0]];
    }

    /**
     * « [player] number of {group} »: the `Count` and the index after the group.
     *
     * @return array{array<string, mixed>, int}|null
     */
    private function counted(TokenSpan $stream, int $at, string $id, string $section): ?array
    {
        [$owner, $marker] = [null, $this->vocabulary->match('count', $stream, $at)];
        for ($k = $at + 1; $marker === null && $k <= $at + self::OWNER_SPAN && $k < $stream->count(); ++$k) {
            $marker = $this->vocabulary->match('count', $stream, $k);
            $printed = $marker === null ? null : $this->selectors->parse(
                $stream->slice($at, $stream->trimEnd($at, $k)),
                "{$id}.counted",
                'count',
                $section,
                $this->language,
            );
            $owner = $printed?->reading === SelectorReading::Determiner ? $printed->owner : null;
            $whole = $printed !== null && $printed->consumed === $stream->trimEnd($at, $k) - $at;
            $marker = $whole && \in_array($owner, self::PLAYERS, true) ? $marker : null;
        }
        $group = $marker === null ? null : $this->group($stream, $stream->skipSpace($marker[0]), $id, $owner, $section);

        return $group === null ? null : [['counted' => $group[0], 'divisor' => 1, 'multiplier' => 1,
            'source' => $stream->source($at, $group[1])], $group[1]];
    }

    /**
     * « **your deck** is reduced to 0 » (one-piece E4/5.1.26.1, 1.2.1.1.2): a player and a ZONE, the cards in it
     * counted — the `Count` of the `card` category located in that zone of that player, and the index after the zone.
     * Only a zone of `zones.json` of kind `zone`, its player printed before it and nothing else.
     *
     * @return array{array<string, mixed>, int}|null
     */
    private function zoned(TokenSpan $stream, int $at, string $id, string $section): ?array
    {
        for ($k = $at + 1; $k <= $at + self::OWNER_SPAN && $k < $stream->count(); ++$k) {
            $zone = $this->vocabulary->match('zone', $stream, $k);
            if ($zone === null) {
                continue;
            }
            $printed = $this->selectors->parse(
                $stream->slice($at, $stream->trimEnd($at, $k)),
                "{$id}.counted",
                'count',
                $section,
                $this->language,
            );
            $whole = $printed->reading === SelectorReading::Determiner
                && $printed->consumed === $stream->trimEnd($at, $k) - $at;
            if (!$whole || !\in_array($printed->owner, self::PLAYERS, true)) {
                return null;
            }
            $source = $stream->source($at, $zone[0]);
            $counted = ['id' => "{$id}.counted", 'source' => $source, 'resolved' => true, 'quantity' => null,
                'owner' => null, 'categories' => [self::CARD], 'filters' => [], 'zone' => ['zone' => $zone[1],
                    'owner' => $printed->owner, 'position' => null, 'order' => null, 'source' => $source],
                'refersTo' => null];

            return [['counted' => $counted, 'divisor' => 1, 'multiplier' => 1, 'source' => $source], $zone[0]];
        }

        return null;
    }

    /**
     * « the total {characteristic} of {group} »: the `Count` with its `sum`, and the index after the group.
     *
     * @return array{array<string, mixed>, int}|null
     */
    private function summed(TokenSpan $stream, int $at, string $id, string $section): ?array
    {
        $sum = $this->vocabulary->match('sum', $stream, $at);
        $named = $sum === null ? null : $this->vocabulary->match('characteristic', $stream, $stream->skipSpace($sum[0]));
        $of = $named === null ? null : $this->vocabulary->match('effect_possessor', $stream, $stream->skipSpace($named[0]));
        $group = $of === null ? null : $this->group($stream, $stream->skipSpace($of[0]), $id, null, $section);

        return $group === null ? null : [['counted' => $group[0], 'divisor' => 1, 'multiplier' => 1,
            'source' => $stream->source($at, $group[1]), 'sum' => $named[1]], $group[1]];
    }

    /**
     * The counted group at `$at`: a selection that names a category, read whole, with no quantity, anaphora, nor zone
     * but where the cards are; its owner the player printed before the marker. The node and the index after it.
     *
     * @return array{array<string, mixed>, int}|null
     */
    private function group(TokenSpan $stream, int $at, string $id, ?string $owner, string $section): ?array
    {
        $parsed = $this->parse($stream, $at, $id, $section);
        $node = $parsed->node;
        if ($node === null || $parsed->reading !== SelectorReading::Selection || $node['categories'] === []
            || !$parsed->isFullyResolved() || $node['quantity'] !== null || $parsed->anaphora !== null
            || ($parsed->zone !== null && $parsed->direction !== 'location') || ($owner !== null && $node['owner'] !== null)) {
            return null;
        }

        return [ParsedSelector::ordered($owner === null ? $node : [...$node, 'owner' => $owner]), $at + $parsed->consumed];
    }

    /**
     * A printed integer and the comparator after it: the `Quantity` and the index after it.
     *
     * @return array{array<string, mixed>, int}|null
     */
    private function number(TokenSpan $stream, int $at): ?array
    {
        $token = $stream->tokens[$at] ?? null;
        if ($token?->kind !== TokenKind::Number || $token->value === null) {
            return null;
        }
        $comparator = $this->vocabulary->match('comparator', $stream, $stream->skipSpace($at + 1));
        $end = $comparator === null ? $at + 1 : $comparator[0];

        return [['quantity' => 'exactly_n', 'value' => $token->value, 'comparator' => $comparator[1] ?? null,
            'implicit' => false, 'source' => $stream->source($at, $end)], $end];
    }

    /**
     * Where the leaf ends after its number: there, or after the counted CATEGORY printed again (« your deck becomes 0
     * **cards** », E4/5.1.28, `OP15-022`) — a plain group of the counted group's categories and nothing else, read
     * whole up to the end of the leaf. `null` when the leaf does not end there.
     *
     * @param array<string, mixed> $counted
     */
    private function restated(TokenSpan $stream, int $end, array $counted, string $id, string $section): ?int
    {
        if ($this->closes($stream, $end)) {
            return $end;
        }
        $from = $stream->skipSpace($end);
        $parsed = $this->parse($stream, $from, "{$id}.noun", $section);
        $node = $parsed->node;
        $after = $from + $parsed->consumed;

        return $parsed->reading === SelectorReading::Selection && $node !== null && $parsed->zone === null
            && $node['categories'] === $counted['categories'] && $node['filters'] === [] && $node['owner'] === null
            && $node['quantity'] === null && $this->closes($stream, $after) ? $after : null;
    }

    /**
     * @param array{int, int}      $span
     * @param array<string, mixed> $count
     * @param array<string, mixed> $quantity
     *
     * @return array<string, mixed>
     */
    private static function node(
        TokenSpan $stream,
        array $span,
        string $id,
        string $predicate,
        array $count,
        array $quantity,
    ): array {
        $selectors = [$count['counted'], ...($count['plus'] ?? [])];
        $resolved = array_filter($selectors, static fn (array $node): bool => $node['resolved'] !== true) === [];

        return ['id' => $id, 'source' => $stream->source($span[0], $span[1]), 'resolved' => $resolved,
            'subject' => null, 'predicate' => $predicate, 'verb' => null, 'negated' => false, 'object' => null,
            'cause' => null, 'from' => null, 'to' => null, 'duration' => null, 'count' => $count,
            'quantity' => $quantity];
    }

    private function parse(TokenSpan $stream, int $at, string $id, string $section): ParsedSelector
    {
        return $this->selectors->parse($stream->slice($at, $stream->count()), $id, 'counted', $section, $this->language);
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
