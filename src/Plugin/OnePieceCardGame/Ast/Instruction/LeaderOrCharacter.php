<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Selector\GroupAlternative;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;

/**
 * **« your Leader or 1 of your Characters » is ONE group of the composed category `leader_or_character`** (one-piece
 * E4/5.1.2, second slice, decided by Fable; `document/ast/instruction.md#leader-ou-personnage`): « Give up to 1 rested
 * DON!! card to your Leader **or 1 of your Characters** » says « 1 of your Leader or Character cards » — one card
 * chosen among the Leader and the Characters of the same player, as the composed category `Leader or Character card`
 * of `selector.json` already says when it is printed in one group. « **Up to 1 of your Leader with X or up to 1 of
 * your Characters with X** gains … » says the same, the quantity and the filters printed twice.
 *
 * Joined only when the two groups are written as one would be: the first designates the `leader` and the second the
 * `character` of the SAME owner, no zone on either, the same filters word for word (their printed text and what they
 * read), and either the first prints no quantity — the second's is the group's (« your Leader or **1 of** your
 * Characters ») — or both print the same one. The same group printed twice over ONE category with two different
 * filters is one card with either description, a `FilterAny` (`TwoDescriptions`, one-piece E4/5.1.4). Anything else
 * stays the caller's, unread as before. No word of a language is written here: `or` is the connector of
 * `connectors.json`, the categories are identifiers of `selector.json`.
 */
final readonly class LeaderOrCharacter
{
    private const OR = 'or';
    private const AND = 'and';
    private const ALL = 'all';
    private const LEADER = 'leader';
    private const CHARACTER = 'character';
    private const CHARACTER_CARD = 'character_card';
    private const DESTINATION = 'destination';
    private const RECIPIENT = 'recipient';
    private const COMPOSED = 'leader_or_character';
    private const THEIR = 'their';
    private const THIRD_PERSON = ['opponents', 'owners'];

    public function __construct(
        private OnePieceSelectorParser $selectors,
        private InstructionVocabulary $vocabulary,
        private string $language,
    ) {
    }

    /**
     * The group read from `$start` (`$first`, already parsed there) joined with the one after `or`, as one reading; or
     * `$first` itself when the two are not one group.
     */
    public function join(TokenSpan $stream, int $start, ParsedSelector $first, string $id, string $role): ParsedSelector
    {
        $leader = self::single($first, self::LEADER);
        if (!$leader && !self::single($first, null)) {
            return $first;
        }
        $after = $stream->skipSpace($start + $first->consumed);
        $or = $this->vocabulary->match(self::OR, $stream, $after);
        $and = $or === null && $leader ? $this->vocabulary->match(self::AND, $stream, $after) : null;
        if ($or === null && $and === null) {
            return $first;
        }
        $at = $stream->skipSpace(($or ?? $and)[0]);
        $second = $this->selectors->parse($stream->slice($at, $stream->count()), $id, $role, $first->section, $this->language);
        $end = $at + $second->consumed;
        [$one, $two] = [(array) $first->node, (array) $second->node];
        if ($and !== null) {
            $every = self::single($second, self::CHARACTER) && self::every($one, $two);

            return $every ? new ParsedSelector(
                SelectorReading::Selection,
                $end - $start,
                $first->section,
                $this->joined($stream, $one, $two),
            ) : $first;
        }
        $complement = !$leader && self::single($second, null) && TwoDescriptions::apply($one, $two)
            ? TwoDescriptions::complement($stream, $end, fn (int $from): ParsedSelector => $this->selectors->parse(
                $stream->slice($from, $stream->count()),
                $id,
                $role,
                $first->section,
                $this->language,
            )) : null;
        $node = match (true) {
            $leader && self::single($second, self::CHARACTER) && self::alike($one, $two)
                => $this->joined($stream, $one, $two),
            $complement !== null => ParsedSelector::ordered(TwoDescriptions::joined($stream, $one, $two, $complement[0])),
            default => null,
        };
        $end = $complement === null ? $end : $complement[1];
        if ($node === null) {
            return $leader && $role === self::RECIPIENT ? $this->alternative($stream, $start, $first, $id, $role) : $first;
        }

        return new ParsedSelector(SelectorReading::Selection, $end - $start, $first->section, $node);
    }

    /**
     * **A Leader OR a Character, each with its own quantity and filters** (one-piece E4/5.1.31, schema 1.10, ADR 0352,
     * ADR 0353; `document/ast/selector.md#une-des-branches`): « Give up to 1 rested DON!! card to your {Straw Hat Crew}
     * type Leader **or 1 of your Characters** », « Give this Leader or 1 of your Characters … », « Change the target of
     * that attack to this Leader **or to** one of your {Blackbeard Pirates} type Character cards » — the two groups
     * the composed category cannot join (other filters, another owner), as the branches of `Selector.oneOf`: the type
     * printed on the Leader does not bound the Character. The first is a plain Leader, the second a plain Character
     * (or Character card) printing its quantity, the destination preposition allowed once more before it — and
     * REQUIRED for a verb's target (`change_attack_target` takes its new target after « to »): « Select your Leader or
     * 1 of your … Characters » stays the two options of an `Alternative` (schema 1.5). `their` after a first group
     * owned by `your` names someone else and stays unread ({@see self::sameOwner()}). Anything else stays `$first`.
     */
    public function alternative(
        TokenSpan $stream,
        int $start,
        ParsedSelector $first,
        string $id,
        string $role,
    ): ParsedSelector {
        $or = self::single($first, self::LEADER)
            ? $this->vocabulary->match(self::OR, $stream, $stream->skipSpace($start + $first->consumed)) : null;
        if ($or === null) {
            return $first;
        }
        $at = $stream->skipSpace($or[0]);
        $again = $this->vocabulary->match(self::DESTINATION, $stream, $at);
        if ($again === null && $role !== self::RECIPIENT) {
            return $first; // a target is a destination only when the preposition is printed again (« or to … »)
        }
        $at = $again === null ? $at : $stream->skipSpace($again[0]);
        $second = $this->selectors->parse($stream->slice($at, $stream->count()), $id, $role, $first->section, $this->language);
        $character = self::single($second, self::CHARACTER) || self::single($second, self::CHARACTER_CARD);
        $theirs = ($second->node['owner'] ?? null) === self::THEIR
            && !\in_array($first->node['owner'] ?? null, self::THIRD_PERSON, true);
        if (!$character || $theirs || ($second->node['quantity'] ?? null) === null) {
            return $first;
        }
        [$one, $two] = [(array) $first->node, (array) $second->node];
        $id = (string) $one['id'];
        $node = ['id' => $id, 'source' => $stream->between((int) $one['source']['start'], (int) $two['source']['end']),
            'resolved' => $one['resolved'] === true && $two['resolved'] === true, 'quantity' => null, 'owner' => null,
            'categories' => [], 'filters' => [], 'oneOf' => [
                ParsedSelector::ordered(GroupAlternative::rehomed($one, $id, "{$id}.one0")),
                ParsedSelector::ordered(GroupAlternative::rehomed($two, (string) $two['id'], "{$id}.one1")),
            ], 'zone' => null, 'refersTo' => null];

        return new ParsedSelector(
            SelectorReading::Selection,
            $at + $second->consumed - $start,
            $first->section,
            ParsedSelector::ordered($node),
        );
    }

    /**
     * A plain selection of exactly `$category` (of one category, any, when `null`), with no zone, no anaphora, nothing
     * possessed.
     */
    private static function single(ParsedSelector $parsed, ?string $category): bool
    {
        $categories = $parsed->node['categories'] ?? [];

        return $parsed->reading === SelectorReading::Selection && $parsed->node !== null && $parsed->zone === null
            && $parsed->anaphora === null && !$parsed->possessive && $parsed->node['zone'] === null
            && ($category === null ? \count($categories) === 1 : $categories === [$category]);
    }

    /**
     * @param array<string, mixed> $first
     * @param array<string, mixed> $second
     */
    private static function alike(array $first, array $second): bool
    {
        if (!self::sameOwner($first['owner'], $second['owner']) || $second['quantity'] === null
            || self::bare($first['filters']) !== self::bare($second['filters'])) {
            return false;
        }

        return $first['quantity'] === null
            || self::bare($first['quantity'], false) === self::bare($second['quantity'], false);
    }

    /**
     * The second group's owner is the first's: the same identifier, or `their` — « the player the clause has just
     * named » (`selector.json`) — after a first group owned by a THIRD person, the opponent or a card's owner (« its
     * owner's Leader or 1 of **their** Characters », one-piece E4/5.1.18: the owner of the DON!! card, both times).
     * After `your`, `their` names someone else and the two groups are not joined. The joined group keeps the first's.
     */
    private static function sameOwner(mixed $first, mixed $second): bool
    {
        return $first === $second || ($second === self::THEIR && \in_array($first, self::THIRD_PERSON, true));
    }

    /**
     * « your Leader **and all of** your Characters » (one-piece E4/5.1.1): the Leader printed with no quantity, every
     * Character of the same owner (`all`), the same filters word for word — the composed category with the quantity
     * `all`, every card that is the Leader or a Character of that player.
     *
     * @param array<string, mixed> $first
     * @param array<string, mixed> $second
     */
    private static function every(array $first, array $second): bool
    {
        return $first['owner'] === $second['owner'] && $first['quantity'] === null
            && ($second['quantity']['quantity'] ?? null) === self::ALL
            && self::bare($first['filters']) === self::bare($second['filters']);
    }

    /**
     * @param array<string, mixed> $first
     * @param array<string, mixed> $second
     *
     * @return array<string, mixed>
     */
    private function joined(TokenSpan $stream, array $first, array $second): array
    {
        $node = $first;
        $node['source'] = $stream->between((int) $first['source']['start'], (int) $second['source']['end']);
        $node['resolved'] = $first['resolved'] === true && $second['resolved'] === true;
        $node['quantity'] = $first['quantity'] ?? $second['quantity'];
        $node['categories'] = [self::COMPOSED];
        $left = [...($first['_unparsed'] ?? []), ...($second['_unparsed'] ?? [])];
        unset($node['_unparsed']);
        if ($left !== []) {
            $node['_unparsed'] = $left;
        }

        return ParsedSelector::ordered($node);
    }

    /**
     * A value with every `source` reduced to its printed text (`$text`), so that two readings compare word for word —
     * or removed, for a quantity printed once at the head of a sentence and once inside it (« Up to 1 » · « up to 1 »).
     */
    private static function bare(mixed $value, bool $text = true): mixed
    {
        if (!\is_array($value)) {
            return $value;
        }
        $bare = [];
        foreach ($value as $key => $item) {
            $bare[$key] = $key === 'source' && \is_array($item) ? ($text ? $item['text'] ?? null : null)
                : self::bare($item, $text);
        }

        return $bare;
    }
}
