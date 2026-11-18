<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;

/**
 * **Two counts compared** (one-piece E4/5.1.5, schema 1.8, ADR 0227; `document/ast/instruction.md#deux-comptes`): what
 * a condition prints when it compares the number of cards a player has to the number another has (1.3.6), read as the
 * player HAVING those cards in a quantity that is a `Count` — the form `ConditionLeaf` already gives « you have 2 or
 * less Life cards », the number being computed instead of printed:
 *
 * - « **the number of** DON!! cards on your field **is equal to or less than the number** on your opponent's field »
 *   (`self_player` `has` DON!! cards on your field, `or_less` the `Count` of those on the opponent's field); the second
 *   group is ELIDED (« the number on … »): it is the first one, counted in the zone printed;
 * - « … **is at least 6 less than** the number on your opponent's field »: the same, the count plus `Count.offset` −6
 *   (`values:fewer_by`, « mine ≤ theirs − 6 »);
 * - « you have **the same number of** DON!! cards on your field **as** your opponent » (`values:same_number`): the
 *   object of a leaf whose subject is printed, `equal` the `Count` of the same cards on the field of the player `as`
 *   names;
 * - « you have **less** Life cards **than** your opponent » (`values:fewer_than`, E4/5.1.6): the same shape, the count
 *   `or_less` the same cards of the player `than` names, `Count.offset` −1 (« mine ≤ theirs − 1 », strictly fewer);
 * - « your opponent has **more** DON!! cards on their field **than** you » (`values:more_than`, E4/5.1.8): `or_more`,
 *   `Count.offset` +1 (« theirs ≥ mine + 1 », strictly more).
 *
 * The player is the owner of the first group, or of its zone; a group that names no player is not read. No word of a
 * language is written here: the forms are the lexicon's, the identifiers the dictionaries'.
 */
final readonly class CountComparison
{
    private const PLAYERS = ['your' => 'self_player', 'opponents' => 'opponent_player'];
    private const BE = 'is';
    private const HAS = 'has';
    private const EXACTLY = 'exactly_n';
    private const OR_LESS = 'or_less';
    private const OR_MORE = 'or_more';
    private const EQUAL = 'equal';

    public function __construct(
        private OnePieceSelectorParser $selectors,
        private InstructionVocabulary $vocabulary,
        private string $language,
    ) {
    }

    /**
     * « the number of X is CMP the number … » at `$at`: the leaf (its subject the player, its predicate `has`, its
     * object X counted by a `Count`) and the index after it; `null` when the span prints anything else.
     *
     * @return array{array<string, mixed>, int}|null
     */
    public function leaf(TokenSpan $stream, int $at, string $id, string $section): ?array
    {
        $count = $this->vocabulary->match('count', $stream, $at);
        $first = $count === null ? null : $this->group($stream, $stream->skipSpace($count[0]), $id, $section);
        $player = $first === null ? null : self::player($first[0]);
        $is = $first === null ? null : $this->vocabulary->match('predicate', $stream, $stream->skipSpace($first[1]));
        if ($player === null || $is === null || $is[1] !== self::BE) {
            return null;
        }
        $from = $stream->skipSpace($is[0]);
        [$comparator, $offset, $next] = $this->comparator($stream, $from) ?? [null, null, $from];
        $second = $comparator === null ? null : $this->counted($stream, $stream->skipSpace($next), $first[0], $id, $section);
        if ($second === null || !$this->closes($stream, $second[1])) {
            return null;
        }
        $value = self::count($second[0], $stream->source($stream->skipSpace($next), $second[1]), $offset);
        $object = $this->quantified($first[0], $value, $comparator, $stream->source($from, $second[1]));
        $object['source'] = $stream->source($stream->skipSpace($count[0]), $second[1]);
        $subject = ['id' => "{$id}.subject", 'source' => $stream->source($at, $first[1]), 'resolved' => true,
            'quantity' => null, 'owner' => null, 'categories' => [$player], 'filters' => [], 'zone' => null,
            'refersTo' => null];
        $leaf = ['id' => $id, 'source' => $stream->source($at, $second[1]),
            'resolved' => $first[0]['resolved'] === true && $second[0]['resolved'] === true, 'subject' => $subject,
            'predicate' => self::HAS, 'verb' => null, 'negated' => false, 'object' => $object];

        return [$leaf, $second[1]];
    }

    /**
     * « the same number of X as your opponent » at `$at`, the object of a leaf: X counted `equal` to the same cards of
     * the player `as` names — or « less X than your opponent », `or_less` with the offset −1, « more X than you »,
     * `or_more` with +1 —, and the index after
     * it; `null` otherwise.
     *
     * @return array{array<string, mixed>, int}|null
     */
    public function sameNumber(TokenSpan $stream, int $at, string $id, string $section): ?array
    {
        return $this->relative('same_number', self::EQUAL, null, $stream, $at, $id, $section)
            ?? $this->relative('fewer_than', self::OR_LESS, -1, $stream, $at, $id, $section)
            ?? $this->relative('more_than', self::OR_MORE, 1, $stream, $at, $id, $section);
    }

    /**
     * The group a form of `$group` opens, counted `$comparator` (plus `$offset`) the same cards of the player the
     * closing form of `$group` names (« as », « than »), and the index after it; `null` otherwise.
     *
     * @return array{array<string, mixed>, int}|null
     */
    private function relative(
        string $form,
        string $comparator,
        ?int $offset,
        TokenSpan $stream,
        int $at,
        string $id,
        string $section,
    ): ?array {
        $same = $this->vocabulary->match($form, $stream, $at);
        $group = $same === null ? null : $this->group($stream, $stream->skipSpace($same[0]), $id, $section);
        $as = $group === null ? null : $this->vocabulary->match($form, $stream, $stream->skipSpace($group[1]));
        $other = $as === null ? null
            : $this->selectors->parse(
                $stream->slice($stream->skipSpace($as[0]), $stream->count()),
                "{$id}.object",
                'count',
                $section,
                $this->language,
            );
        $player = $other?->node === null ? null : array_search($other->node['categories'], array_map(
            static fn (string $category): array => [$category],
            self::PLAYERS,
        ), true);
        if ($group === null || $as === null || !\is_string($player) || $other->reading !== SelectorReading::Selection) {
            return null;
        }
        $end = $stream->skipSpace($as[0]) + $other->consumed;
        $counted = self::owned($group[0], $player, (array) $other->node['source'], "{$id}.object.count");
        $value = self::count($counted, $stream->source($stream->skipSpace($group[1]), $end), $offset);
        $object = $this->quantified($group[0], $value, $comparator, $stream->source($at, $end));
        $object['source'] = $stream->source($at, $end);

        return [$object, $end];
    }

    /**
     * The counted group at `$at`: a selection that names a category, read whole.
     *
     * @return array{array<string, mixed>, int}|null
     */
    private function group(TokenSpan $stream, int $at, string $id, string $section): ?array
    {
        $parsed = $this->selectors->parse($stream->slice($at, $stream->count()), $id, 'object', $section, $this->language);

        return $parsed->reading === SelectorReading::Selection && $parsed->node !== null
            && $parsed->node['categories'] !== [] && $parsed->anaphora === null && !$parsed->possessive
            && ($parsed->zone === null || $parsed->direction === 'location')
            ? [$parsed->node, $at + $parsed->consumed] : null;
    }

    /**
     * The comparator at `$at` and the offset it prints: `equal to or less than` (`or_less`, no offset), or `at least
     * {n} less than` (`or_less`, −n); the index after it.
     *
     * @return array{string, ?int, int}|null
     */
    private function comparator(TokenSpan $stream, int $at): ?array
    {
        $fewer = $this->vocabulary->match('fewer_by', $stream, $at);
        if ($fewer !== null) {
            foreach (\array_slice($stream->tokens, $at, $fewer[0] - $at) as $token) {
                if ($token->kind === TokenKind::Number && $token->value !== null) {
                    return [self::OR_LESS, -$token->value, $fewer[0]];
                }
            }

            return null;
        }
        $comparator = $this->vocabulary->match('comparator', $stream, $at);

        return $comparator === null ? null : [$comparator[1], null, $comparator[0]];
    }

    /**
     * The second count at `$at`: « the number of Y », read whole, or « the number » and a zone — the first group,
     * counted in that zone (the noun is elided).
     *
     * @param array<string, mixed> $first
     *
     * @return array{array<string, mixed>, int}|null
     */
    private function counted(TokenSpan $stream, int $at, array $first, string $id, string $section): ?array
    {
        $count = $this->vocabulary->match('count', $stream, $at);
        if ($count === null) {
            return null;
        }
        $from = $stream->skipSpace($count[0]);
        $parsed = $this->selectors->parse(
            $stream->slice($from, $stream->count()),
            "{$id}.object",
            'count',
            $section,
            $this->language,
        );
        $end = $from + $parsed->consumed;
        if ($parsed->reading === SelectorReading::Zone && $parsed->zone !== null && $parsed->direction === 'location') {
            $zone = $parsed->zone;
            $node = ['id' => "{$id}.object.count", 'source' => $zone['source']] + $first;
            $node['owner'] = null;
            $node['zone'] = $zone;

            return [ParsedSelector::ordered($node), $end];
        }

        return $this->group($stream, $from, "{$id}.object", $section) === null ? null
            : [ParsedSelector::ordered([...(array) $parsed->node]), $end];
    }

    /**
     * The group, its zone's owner (or its own) set to the player `as` names: the same cards, counted on that side.
     *
     * @param array<string, mixed> $group
     * @param array<mixed>         $source the words that name the player
     *
     * @return array<string, mixed>
     */
    private static function owned(array $group, string $owner, array $source, string $id): array
    {
        $node = ['id' => $id, 'source' => $source] + $group;
        if (\is_array($node['zone']) && $node['zone']['owner'] !== null) {
            // The zone is the other player's: designated by the words that name that player (« as your opponent »).
            $node['zone'] = [...$node['zone'], 'owner' => $owner, 'source' => $source];
        } else {
            // The cards of that player: « less Life cards than your opponent » names no owner on the first group (the
            // subject « you » owns it), and the second is the opponent's.
            $node['owner'] = $owner;
        }

        return ParsedSelector::ordered($node);
    }

    /**
     * @param array<string, mixed>                      $counted
     * @param array{text: string, start: int, end: int} $source
     *
     * @return array<string, mixed>
     */
    private static function count(array $counted, array $source, ?int $offset): array
    {
        $count = ['counted' => $counted, 'divisor' => 1, 'multiplier' => 1, 'source' => $source];

        return $offset === null ? $count : $count + ['offset' => $offset];
    }

    /**
     * The group with its quantity: exactly the `Count`, compared.
     *
     * @param array<string, mixed>                      $group
     * @param array<string, mixed>                      $value
     * @param array{text: string, start: int, end: int} $source
     *
     * @return array<string, mixed>
     */
    private function quantified(array $group, array $value, string $comparator, array $source): array
    {
        $group['quantity'] = ['quantity' => self::EXACTLY, 'value' => $value, 'comparator' => $comparator,
            'implicit' => false, 'source' => $source];

        return ParsedSelector::ordered($group);
    }

    /** @param array<string, mixed> $group the player the group's owner — or its zone's — names, or `null` */
    private static function player(array $group): ?string
    {
        $owner = $group['owner'] ?? (\is_array($group['zone']) ? $group['zone']['owner'] : null);

        return \is_string($owner) ? self::PLAYERS[$owner] ?? null : null;
    }

    /** Whether the span ends at `$end`, or a punctuation or a connector `and` / `or` follows. */
    private function closes(TokenSpan $stream, int $end): bool
    {
        $next = $stream->skipSpace($end);
        $kind = ($stream->tokens[$next] ?? null)?->kind;

        return $kind === null || \in_array($kind, [TokenKind::Comma, TokenKind::Period, TokenKind::Semicolon], true)
            || $this->vocabulary->match('and', $stream, $next) !== null
            || $this->vocabulary->match('or', $stream, $next) !== null;
    }
}
