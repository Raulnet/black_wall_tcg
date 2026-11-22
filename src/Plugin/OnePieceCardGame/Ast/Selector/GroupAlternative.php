<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **An alternative between two descriptions of one group** (one-piece E4/5.1.24, schema 1.9, ADR 0281;
 * `document/ast/selector.md#alternative-de-descriptions`): « up to 1 **[Portgas.D.Ace] or red Event** », « up to 1 of
 * your opponent's **Characters with a cost of 0 or your opponent's Stages with a cost of 3 or less** » — two noun
 * groups the coordinator joins, each with its own category, read as ONE group whose `any` holds a branch per
 * description: what the group designates fits at least one branch. Read only where the plain reading of the span
 * fails, or stops right before the coordinator.
 *
 * **The quantity is the group's**: printed once before the first description (the second printing none), or printed
 * the same on both — two descriptions EACH with a quantity of its own (« your Leader or 1 of your DON!! cards ») are
 * two groups, the `alternative` family, not read here. Two descriptions of the SAME category are two filters of it
 * (`FilterAny`, one-piece E4/5.1.4), never two branches.
 *
 * **A precision printed once holds for every branch that can carry it** (ADR 0268): the owner printed before the
 * first description is the second's when it prints none (« up to 1 of your Characters or [Silvers Rayleigh] »); a
 * complement printed after the second description's noun is the first's when it prints none of that characteristic —
 * never into the card itself (`this`), and never a characteristic a DON!! card has not into a branch of DON!! cards
 * only (ADR 0278: « DON!! cards or Characters with a cost of 4 or less » bounds the Characters alone; a DON!! card has
 * no cost, 2.6). Branch ids are `{id}.any0` and `{id}.any1`.
 */
final readonly class GroupAlternative
{
    /** The filters a DON!! card has no value of: its characteristics as a card of the deck (2.6, 2.7, 2.10). */
    private const NOT_OF_DON = ['cost', 'base_cost', 'power', 'base_power', 'counter_symbol', 'has_counter'];
    private const DON = 'don_card';
    private const THIS = 'this';
    private const PLAYERS = ['your', 'opponents'];
    private const UNSHARED = ['self_player', 'opponent_player', 'pronoun', 'rest_of_cards'];

    public function __construct(
        private TokenStream $stream,
        private SelectorGrammar $grammar,
        private FilterReader $filters,
        private ZoneReader $zones,
    ) {
    }

    /**
     * **DON!! cards or Characters, a complement a DON!! card cannot carry** (ADR 0278, one-piece E4/5.1.24): « rest up
     * to 1 of your opponent's DON!! cards or Characters with a cost of 4 or less » — a group read as two categories
     * joined by `or` (a declared composition), one of them `don_card`, and a filter a DON!! card has no value of (a
     * cost, a power, a Counter, 2.6, 2.7, 2.10): the complement bounds the other category alone, so the group is
     * written as `any`, a branch per category in printed order, the DON!! branch without those filters, every other
     * branch with them; the owner on each branch, the quantity on the group. Any other reading is returned as it is —
     * two categories none of which is `don_card` keep their writing, the complement holding for both (ADR 0268).
     */
    public function donBranches(ParsedSelector $parsed): ParsedSelector
    {
        $node = $parsed->node;
        $categories = $node['categories'] ?? [];
        $bounding = array_filter(
            $node['filters'] ?? [],
            static fn (array $filter): bool => \in_array($filter['filter'] ?? null, self::NOT_OF_DON, true),
        );
        if ($node === null || $parsed->reading !== SelectorReading::Selection || \count($categories) < 2
            || !\in_array(self::DON, $categories, true) || $bounding === [] || isset($node['any'])) {
            return $parsed;
        }
        $id = (string) $node['id'];
        $branches = [];
        foreach (array_values($categories) as $index => $category) {
            $filters = $category === self::DON ? array_values(array_diff_key($node['filters'], $bounding))
                : $node['filters'];
            $branch = [...$node, 'categories' => [$category], 'filters' => $filters];
            unset($branch['total'], $branch['distinct'], $branch[ParsedSelector::BARE_PLURAL]);
            $branches[] = $this->branchNode($branch, $id, $index);
        }
        $group = ParsedSelector::ordered([...$node, 'owner' => null, 'categories' => [], 'filters' => [],
            'any' => $branches]);

        return new ParsedSelector(
            $parsed->reading,
            $parsed->consumed,
            $parsed->section,
            $group,
            $parsed->zone,
            $parsed->direction,
            null,
            $parsed->anaphora,
            $parsed->possessive,
            $parsed->candidates,
            $parsed->filters,
            $parsed->effect,
            $parsed->possessor,
        );
    }

    /**
     * The alternative at `$start`, or `null` when the span prints none. `$stopped`, where a plain reading read
     * WHOLE stopped: only the coordinator right there is tried, and only before a description with no quantity.
     */
    public function read(int $start, string $id, string $section, ?int $stopped = null): ?ParsedSelector
    {
        $coordinator = $this->grammar->coordinator;
        if ($coordinator === null) {
            return null;
        }
        for ($k = $start + 1; $k < $this->stream->count(); ++$k) {
            if ($this->stream->tokens[$k]->folded !== $coordinator
                || ($stopped !== null && $k !== $this->stream->nextWord($stopped))) {
                continue;
            }
            $read = $this->split($start, $k, $id, $section, $stopped !== null);
            if ($read !== null) {
                return $read;
            }
        }

        return null;
    }

    private function split(int $start, int $k, string $id, string $section, bool $unquantified): ?ParsedSelector
    {
        $end = $k;
        $blank = [TokenKind::Space, TokenKind::Newline];
        while ($end > $start && \in_array($this->stream->tokens[$end - 1]->kind, $blank, true)) {
            --$end;
        }
        $left = (new SelectorReader(
            new TokenStream(\array_slice($this->stream->tokens, 0, $end)),
            $this->grammar,
            $this->filters,
            $this->zones,
        ))->read($start, $id, $section);
        $next = $this->stream->nextWord($k + 1);
        if ($next === null || !self::branch($left) || $left->consumed !== $end || $left->zone !== null) {
            return null;
        }
        $right = (new SelectorReader($this->stream, $this->grammar, $this->filters, $this->zones))
            ->read($next, $id, $section);
        if (!self::branch($right) || ($unquantified && ($right->node['quantity'] ?? null) !== null)) {
            return null;
        }
        \assert($left->node !== null && $right->node !== null);
        if ($left->node['categories'] === $right->node['categories']) {
            // Two descriptions of ONE category are two filters of it (`FilterAny`, `TwoDescriptions`), not branches.
            return null;
        }
        $quantity = self::quantity($left->node, $right->node);
        if ($quantity === false) {
            return null;
        }
        [$one, $two] = [$left->node, $right->node];
        $two = self::owned($one, $two);
        $one = $this->complemented($one, $two, $next);
        $node = [
            'id' => $id,
            'source' => $this->stream->source($start, $right->consumed - 1),
            'resolved' => true,
            'quantity' => $quantity,
            'owner' => null,
            'categories' => [],
            'filters' => [],
            'any' => [$this->branchNode($one, $id, 0), $this->branchNode($two, $id, 1)],
            'zone' => null,
            'refersTo' => null,
        ];

        return new ParsedSelector(
            SelectorReading::Selection,
            $right->consumed,
            $section,
            ParsedSelector::ordered($node),
            $right->zone,
            $right->direction,
        );
    }

    /** A description that may be a branch: a selection read whole, neither a player, an anaphora nor a possessive. */
    private static function branch(ParsedSelector $parsed): bool
    {
        return $parsed->reading === SelectorReading::Selection && $parsed->isFullyResolved() && !$parsed->possessive
            && $parsed->anaphora === null && $parsed->node !== null && $parsed->node['categories'] !== []
            ? array_intersect($parsed->node['categories'], self::UNSHARED) === [] : self::named($parsed);
    }

    /** A headless description read whole (« [Silvers Rayleigh] »): a card name, its category the card. */
    private static function named(ParsedSelector $parsed): bool
    {
        return $parsed->reading === SelectorReading::Selection && $parsed->isFullyResolved() && !$parsed->possessive
            && $parsed->node !== null && $parsed->node['categories'] === [] && $parsed->node['filters'] !== [];
    }

    /**
     * The group's quantity: the first's when the second prints none or the same; `false` for two quantities that
     * differ (two groups, each its own).
     *
     * @param array<string, mixed> $one
     * @param array<string, mixed> $two
     *
     * @return array<string, mixed>|false|null
     */
    private static function quantity(array $one, array $two): array|false|null
    {
        $first = $one['quantity'] ?? null;
        $second = $two['quantity'] ?? null;
        if ($second === null) {
            return $first;
        }
        if ($first === null || [$first['quantity'], $first['value'], $first['comparator']]
            !== [$second['quantity'], $second['value'], $second['comparator']]) {
            return false;
        }

        return $first;
    }

    /**
     * The second branch with the first's owner when it prints none (ADR 0268).
     *
     * @param array<string, mixed> $one
     * @param array<string, mixed> $two
     *
     * @return array<string, mixed>
     */
    private static function owned(array $one, array $two): array
    {
        $owner = $one['owner'] ?? null;

        return ($two['owner'] ?? null) === null && \in_array($owner, self::PLAYERS, true)
            ? [...$two, 'owner' => $owner] : $two;
    }

    /**
     * The first branch with the complements printed after the second's noun, those it can carry and does not print.
     *
     * @param array<string, mixed> $one
     * @param array<string, mixed> $two
     *
     * @return array<string, mixed>
     */
    private function complemented(array $one, array $two, int $next): array
    {
        if (($one['owner'] ?? null) === self::THIS) {
            return $one;
        }
        $noun = $two['categories'] === [] ? ($two['filters'][0]['source']['end'] ?? null) : $this->noun($next);
        $printed = array_column($one['filters'], 'filter');
        $don = $one['categories'] === [self::DON];
        foreach ($two['filters'] as $filter) {
            $id = $filter['filter'] ?? null;
            if ($noun === null || $id === null || \in_array($id, $printed, true)
                || $filter['source']['start'] < $noun || ($don && \in_array($id, self::NOT_OF_DON, true))) {
                continue;
            }
            $one['filters'][] = $filter;
        }

        return $one;
    }

    /**
     * Where the second description's category is printed (a position), or `null`; a headless description's head is
     * its card name, which ends where its complements may start.
     */
    private function noun(int $from): ?int
    {
        for ($i = $from; $i < $this->stream->count(); ++$i) {
            if ($this->grammar->forms->longest($this->stream, $i, $this->grammar->keys('category')) !== null) {
                return $this->stream->tokens[$i]->start;
            }
        }

        return null;
    }

    /**
     * A description as a branch: no quantity of its own — its source starting after the quantity it printed, which is
     * the group's —, renamed under `{id}.any{n}`.
     *
     * @param array<string, mixed> $node
     *
     * @return array<string, mixed>
     */
    private function branchNode(array $node, string $id, int $index): array
    {
        $after = $node['quantity']['source']['end'] ?? null;
        foreach ($after === null ? [] : $this->stream->tokens as $token) {
            if ($token->start >= $after && !\in_array($token->kind, [TokenKind::Space, TokenKind::Newline], true)) {
                $node['source'] = $this->stream->between($token->start, (int) $node['source']['end']);
                break;
            }
        }
        $node['quantity'] = null;
        unset($node[ParsedSelector::BARE_PLURAL], $node[ParsedSelector::PARTICIPLE]);

        return ParsedSelector::ordered(self::rehomed($node, $id, "{$id}.any{$index}"));
    }

    /**
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    private static function rehomed(array $node, string $from, string $to): array
    {
        foreach ($node as $key => $value) {
            if ($key === 'id' && \is_string($value) && ($value === $from || str_starts_with($value, "{$from}."))) {
                $node[$key] = $to . substr($value, \strlen($from));
            } elseif (\is_array($value) && $key !== 'source') {
                $node[$key] = self::rehomed($value, $from, $to);
            }
        }

        return $node;
    }
}
