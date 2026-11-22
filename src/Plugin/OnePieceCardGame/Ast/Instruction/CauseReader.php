<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;

/**
 * **What a verb or an event happens by → a `Cause` node** (one-piece E4/2.4.1, `document/ast/instruction.md#cause`,
 * `causes.json`, 10.2.1.3): `in battle` (`battle`, 7.1.4.1.2), `in battle by ＜Strike＞ attribute Characters` (its
 * AGENT, a selector), `by your opponent's effects` (`card_effect`, 8.1.1, with the OWNER of the effect).
 *
 * - A `card_effect` form (`by`, `using`) is a cause only before an EFFECT group — a selector of the category `effect`
 *   (the lexicon's declared overlap): `reduced by 1` and `removed from the field by your opponent` print no cause and
 *   are not read. The group's owner is the effect's (`your`, `opponents`, `their`); any other determiner (`an
 *   effect`) gives `null`. An effect group that carries more (a quantity, a filter, a zone, text left) is kept in the
 *   instruction's `_unparsed`: the `Cause` has no field for it.
 * - A `battle` form is read alone, or with the group that follows it as its agent; a form that ends on a `card_effect`
 *   form (`in battle by`) announces that agent, and without a group it is not read whole.
 *
 * No word of a language is written here: the forms are `causes.json`'s, the category `effect` is an identifier.
 */
final readonly class CauseReader
{
    private const BATTLE = 'battle';
    private const CARD_EFFECT = 'card_effect';
    private const EFFECT = 'effect';
    private const PLAYER_OWNERS = ['your', 'opponents', 'their'];
    private const PLAYER = 'player';
    /** A player's category => the owner a `player` cause writes (schema 1.9, ADR 0273). */
    private const PLAYERS = ['opponent_player' => 'opponents', 'self_player' => 'your'];
    private const AND = 'and';
    private const LEADER = 'leader';
    private const CHARACTER = 'character';
    private const COMPOSED = 'leader_or_character';

    public function __construct(
        private OnePieceSelectorParser $selectors,
        private InstructionVocabulary $vocabulary,
        private string $language,
    ) {
    }

    /**
     * The cause whose form opens at `$at`: the node, the index after it, and the text read but not represented (which
     * the caller keeps in `_unparsed`); `null` when no cause opens there.
     *
     * @return array{array<string, mixed>, int, list<array{text: string, start: int, end: int}>}|null
     */
    public function read(TokenSpan $stream, int $at, string $id, string $section): ?array
    {
        $form = $this->vocabulary->match('cause', $stream, $at);
        if ($form === null) {
            return null;
        }
        [$end, $cause] = $form;
        $groupAt = $stream->skipSpace($end);
        $group = $this->selectors->parse(
            $stream->slice($groupAt, $stream->count()),
            $id,
            'cause',
            $section,
            $this->language,
        );
        $selected = $group->node !== null && $group->reading === SelectorReading::Selection && $group->zone === null;
        if ($cause === self::CARD_EFFECT && $selected && self::isCardsEffect($group)) {
            return $this->cardsEffect($stream, $at, $groupAt, $group);
        }
        $categories = $cause === self::CARD_EFFECT && $selected && self::isBareCategory($group)
            ? $this->categoryEffects($stream, [$at, $groupAt], $group, $id, $section) : null;
        if ($categories !== null) {
            return $categories;
        }
        $owned = $cause === self::CARD_EFFECT && $selected
            ? $this->ownedLeaderAndCharacter($stream, [$at, $groupAt], $group, $id, $section) : null;
        if ($owned !== null) {
            return $owned;
        }
        if ($cause === self::CARD_EFFECT && $selected && self::isPlayer($group)) {
            // « by your opponent », no « effect » (schema 1.9, ADR 0273): the player, its effects and its battles.
            $last = $groupAt + $group->consumed;
            $owner = self::PLAYERS[($group->node['categories'] ?? [])[0] ?? ''] ?? null;

            return [self::node(self::PLAYER, $owner, null, $stream->source($at, $last)), $last, []];
        }
        if ($cause === self::CARD_EFFECT) {
            return !$selected || !self::isEffect($group) ? null
                : $this->effectOf($stream, [$at, $groupAt], $group, $id, $section)
                ?? $this->effect($stream, $at, $groupAt, $group);
        }
        if ($selected && !self::isEffect($group)) {
            $last = $groupAt + $group->consumed;

            return [self::node(self::BATTLE, null, $group->node, $stream->source($at, $last)), $last,
                $group->isFullyResolved() ? [] : $this->rest($group)];
        }
        $announces = $this->announcesAgent($stream, $at, $end);

        return [self::node(self::BATTLE, null, null, $stream->source($at, $end)), $end,
            $announces ? [$stream->source($at, $end)] : []];
    }

    /**
     * A `card_effect` cause: its owner from the effect group, and what the group carries beyond it.
     *
     * @return array{array<string, mixed>, int, list<array{text: string, start: int, end: int}>}
     */
    private function effect(TokenSpan $stream, int $at, int $groupAt, ParsedSelector $group): array
    {
        $node = (array) $group->node;
        $last = $groupAt + $group->consumed;
        $owner = \in_array($node['owner'] ?? null, self::PLAYER_OWNERS, true) ? (string) $node['owner'] : null;
        $plain = $group->isFullyResolved() && ($node['quantity'] ?? null) === null && ($node['filters'] ?? []) === []
            && ($node['zone'] ?? null) === null && $group->anaphora === null;

        return [self::node(self::CARD_EFFECT, $owner, null, $stream->source($at, $last)), $last,
            $plain ? [] : $this->rest($group)];
    }

    /**
     * A `card_effect` cause whose effect is a CARD's (schema 1.7, 10.2.1.3): « plays a Character **using a
     * Character's effect** » — the card is `Cause.of`, read as the selector parser reads a possessive group (its source
     * the possessor's, ending on its possessive), the owner of the effect `null`: the card's determiner is not the
     * owner of an effect.
     *
     * @return array{array<string, mixed>, int, list<array{text: string, start: int, end: int}>}
     */
    private function cardsEffect(TokenSpan $stream, int $at, int $groupAt, ParsedSelector $group): array
    {
        $of = (array) $group->node;
        $effect = (array) $group->effect;
        unset($of['_unparsed']);
        $of['source'] = $effect['possessor'];
        $of['resolved'] = array_reduce(
            (array) $of['filters'],
            static fn (bool $all, array $filter): bool => $all && $filter['resolved'] === true,
            $effect['resolved'] === true,
        );
        $last = $groupAt + $group->consumed;
        $node = [...self::node(self::CARD_EFFECT, null, null, $stream->source($at, $last)), 'of' => $of];

        return [$node, $last, $of['resolved'] === true && $group->anaphora === null ? [] : [$effect['source']]];
    }

    /**
     * A `card_effect` cause whose effects are those of a CATEGORY of cards, printed before the effect noun with no
     * determiner (E4/5.1.13, 10.2.1.3): « you cannot set DON!! cards as active **using Character effects** » — the
     * category is `Cause.of`, as the card of « using a Character's effect » is, the owner of the effect `null`. Only a
     * bare category (no quantity, owner, filter nor zone) directly followed by a bare group of the category `effect`;
     * `null` otherwise.
     *
     * @param array{int, int} $at the index where the cause opens, and where its group does
     *
     * @return array{array<string, mixed>, int, list<array{text: string, start: int, end: int}>}|null
     */
    private function categoryEffects(
        TokenSpan $stream,
        array $at,
        ParsedSelector $group,
        string $id,
        string $section,
    ): ?array {
        [$at, $groupAt] = $at;
        $after = $stream->skipSpace($groupAt + $group->consumed);
        $effect = $this->selectors->parse(
            $stream->slice($after, $stream->count()),
            $id,
            'cause',
            $section,
            $this->language,
        );
        $node = (array) $effect->node;
        if ($effect->node === null || $effect->reading !== SelectorReading::Selection || !self::isEffect($effect)
            || !$effect->isFullyResolved() || $effect->anaphora !== null || $effect->zone !== null
            || ($node['owner'] ?? null) !== null || ($node['quantity'] ?? null) !== null
            || ($node['filters'] ?? []) !== []) {
            return null;
        }
        $last = $after + $effect->consumed;

        return [[...self::node(self::CARD_EFFECT, null, null, $stream->source($at, $last)), 'of' => $group->node],
            $last, []];
    }

    /**
     * A `card_effect` cause whose effects are those of a player's Leader AND Characters (E4/5.1.18, 10.2.1.3): « cannot
     * be rested **by your opponent's Leader and Character effects** » — the Leader printed with its owner and nothing
     * else, `and`, then the bare category `character` before a bare effect group (the reading of `categoryEffects`):
     * the effects of either card, `Cause.of` the composed category `leader_or_character`, the OWNER of the effect the
     * Leader's (`your`, `opponents`, `their`). `null` otherwise.
     *
     * @param array{int, int} $at the index where the cause opens, and where its group does
     *
     * @return array{array<string, mixed>, int, list<array{text: string, start: int, end: int}>}|null
     */
    private function ownedLeaderAndCharacter(
        TokenSpan $stream,
        array $at,
        ParsedSelector $group,
        string $id,
        string $section,
    ): ?array {
        $node = (array) $group->node;
        $owner = $node['owner'] ?? null;
        if (($node['categories'] ?? []) !== [self::LEADER] || !\in_array($owner, self::PLAYER_OWNERS, true)
            || !$group->isFullyResolved() || $group->anaphora !== null || $group->possessive
            || ($node['quantity'] ?? null) !== null || ($node['filters'] ?? []) !== []) {
            return null;
        }
        $and = $this->vocabulary->match(self::AND, $stream, $stream->skipSpace($at[1] + $group->consumed));
        if ($and === null) {
            return null;
        }
        $secondAt = $stream->skipSpace($and[0]);
        $second = $this->selectors->parse(
            $stream->slice($secondAt, $stream->count()),
            $id,
            'cause',
            $section,
            $this->language,
        );
        $read = $second->node !== null && $second->reading === SelectorReading::Selection && $second->zone === null
            && self::isBareCategory($second) && ($second->node['categories'] ?? []) === [self::CHARACTER]
            ? $this->categoryEffects($stream, [$at[0], $secondAt], $second, $id, $section) : null;
        if ($read === null) {
            return null;
        }
        $of = (array) $second->node;
        $of['categories'] = [self::COMPOSED];
        $of['source'] = $stream->between((int) $node['source']['start'], (int) $of['source']['end']);
        $read[0]['owner'] = (string) $owner;
        $read[0]['of'] = $of;

        return $read;
    }

    /**
     * A `card_effect` cause whose effects are those of the cards printed AFTER the effect noun (E4/5.1.14, 10.2.1.3):
     * « cannot be K.O.'d by **effects of Characters without the ＜Special＞ attribute** » — the cards, a selection read
     * whole after the marker of the lexicon's `effect_possessor` fold, are `Cause.of`, as the card of « using a
     * Character's effect » is; the owner of the effect `null`. Only after a bare group of the category `effect` (no
     * determiner, quantity, filter nor zone); `null` otherwise.
     *
     * @param array{int, int} $at the index where the cause opens, and where its group does
     *
     * @return array{array<string, mixed>, int, list<array{text: string, start: int, end: int}>}|null
     */
    private function effectOf(TokenSpan $stream, array $at, ParsedSelector $group, string $id, string $section): ?array
    {
        [$at, $groupAt] = $at;
        $node = (array) $group->node;
        $marker = $this->vocabulary->match('effect_possessor', $stream, $stream->skipSpace($groupAt + $group->consumed));
        if ($marker === null || !$group->isFullyResolved() || $group->anaphora !== null
            || ($node['owner'] ?? null) !== null || ($node['quantity'] ?? null) !== null
            || ($node['filters'] ?? []) !== []) {
            return null;
        }
        $cardsAt = $stream->skipSpace($marker[0]);
        $cards = $this->selectors->parse(
            $stream->slice($cardsAt, $stream->count()),
            $id,
            'cause',
            $section,
            $this->language,
        );
        if ($cards->node === null || $cards->reading !== SelectorReading::Selection || self::isEffect($cards)
            || $cards->zone !== null || $cards->anaphora !== null || ($cards->node['categories'] ?? []) === []) {
            return null;
        }
        $last = $cardsAt + $cards->consumed;

        return [[...self::node(self::CARD_EFFECT, null, null, $stream->source($at, $last)), 'of' => $cards->node],
            $last, $cards->isFullyResolved() ? [] : $this->rest($cards)];
    }

    /**
     * Whether the group is a category and nothing else, read whole (`Character`): no quantity, owner, filter, zone or
     * anaphora — the category `effect` excluded, which is the effect itself.
     */
    private static function isBareCategory(ParsedSelector $group): bool
    {
        $node = (array) $group->node;

        return $group->isFullyResolved() && $group->anaphora === null && !self::isEffect($group)
            && ($node['categories'] ?? []) !== [] && ($node['quantity'] ?? null) === null
            && ($node['owner'] ?? null) === null && ($node['filters'] ?? []) === [];
    }

    /**
     * Whether the group is the effect a card possesses, nothing else printed (`a Character's effect`): no window
     * keyword names one of its effects.
     */
    private static function isCardsEffect(ParsedSelector $group): bool
    {
        $effect = $group->effect;

        return $effect !== null && $effect['plain'] === true && $effect['keyword'] === null;
    }

    /**
     * Whether the `battle` form ends on a `card_effect` form (`in battle by`): it then announces an agent.
     */
    private function announcesAgent(TokenSpan $stream, int $at, int $end): bool
    {
        for ($index = $end - 1; $index > $at; --$index) {
            if ($stream->skipSpace($index) !== $index) {
                continue;
            }
            $tail = $this->vocabulary->match('cause', $stream, $index);

            return $tail !== null && $tail[0] === $end && $tail[1] === self::CARD_EFFECT;
        }

        return false;
    }

    /** A player alone, printed with nothing else: « your opponent ». */
    private static function isPlayer(ParsedSelector $group): bool
    {
        $node = (array) $group->node;

        return \count((array) ($node['categories'] ?? [])) === 1
            && isset(self::PLAYERS[$node['categories'][0]]) && ($node['quantity'] ?? null) === null
            && ($node['filters'] ?? []) === [] && $group->isFullyResolved() && $group->anaphora === null;
    }

    private static function isEffect(ParsedSelector $group): bool
    {
        return ($group->node['categories'] ?? null) === [self::EFFECT];
    }

    /**
     * What a group read for a cause leaves: its `_unparsed`, or its whole source when it carries what the `Cause`
     * cannot hold.
     *
     * @return list<array{text: string, start: int, end: int}>
     */
    private function rest(ParsedSelector $group): array
    {
        $node = (array) $group->node;
        $left = $node['_unparsed'] ?? [];
        if (!\is_array($left) || $left === [] || self::isEffect($group)) {
            return [$node['source']];
        }

        return array_values($left);
    }

    /**
     * @param array<string, mixed>|null                 $agent
     * @param array{text: string, start: int, end: int} $source
     *
     * @return array<string, mixed>
     */
    private static function node(string $cause, ?string $owner, ?array $agent, array $source): array
    {
        return ['cause' => $cause, 'owner' => $owner, 'agent' => $agent, 'source' => $source];
    }
}
