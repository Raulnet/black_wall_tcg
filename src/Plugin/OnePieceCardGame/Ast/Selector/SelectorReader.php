<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconAmbiguity;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;
use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **One reading of one span, stage after stage** (one-piece E4/2.3): quantity, owner, epithets, category,
 * complements, zone. Built by {@see OnePieceSelectorParser} for each span; holds the stages' order and the decisions
 * of `document/ast/selector.md#ambiguites`.
 */
final class SelectorReader
{
    private const PLAYERS = ['self_player', 'opponent_player'];

    /** The dictionary of the zones: a candidate a group's head never means (`Life cards`). */
    private const ZONES = 'zones';

    /** The category a possessive may possess that no node of the schema 1.1 holds: the effect OF a card. */
    private const POSSESSED = 'effect';

    /** The owner of the definite article: the only one a participle anaphora follows (`the revealed card`). */
    private const DEFINITE = 'definite';

    /** The owners a bare plural may follow and still mean every card (`your Characters`, `blue Events`). */
    private const UNDETERMINED = [null, 'your', 'opponents', 'their'];

    public function __construct(
        private readonly TokenStream $stream,
        private readonly SelectorGrammar $grammar,
        private readonly FilterReader $filters,
        private readonly ZoneReader $zones,
    ) {
    }

    public function read(int $start, string $id, string $section): ParsedSelector
    {
        $draft = new SelectorDraft($start);
        $draft->id = $id;
        $at = $this->quantity($start, $draft);
        $at = $at === null ? null : $this->owner($at, $draft);
        if ($at !== null && $draft->quantity === null && $draft->owner !== null) {
            $at = $this->quantity($at, $draft);
        }
        $at = $at === null ? null : BattleCard::before($this->stream, $at, $this->grammar, $draft);
        $at = $at === null ? null : $this->participle($at, $draft);
        $at = $this->filters->epithets($this->stream, $at, $this->grammar, $draft);
        $at = $at === null ? null : $this->category($at, $draft);
        if ($draft->namedAlternative && $draft->categories !== [FilterAlternative::ANY_CARD]) {
            $draft->filters = FilterAlternative::unresolved($draft->filters);
            $draft->resolved = false;
        }
        $draft->headless = $draft->categories === [] && $draft->skipped === [] && $draft->candidates === []
            && $draft->filters !== [] && self::namedHead($draft->filters);
        if ($draft->categories === [] && !$draft->headless) {
            return $this->withoutCategory($draft, $id, $section);
        }
        if ($draft->possessive && $at !== null && $this->possessed($at, $draft)) {
            return $this->result($draft, $id, $section);
        }
        if (!$draft->possessive) {
            $at = $at === null ? null : $this->filters->apposition($this->stream, $at, $this->grammar, $draft);
            $at = $this->filters->complements($this->stream, $at, $this->grammar, $draft);
            if ($at !== null) {
                $this->zone($at, $draft);
                $this->afterLocation($draft);
                BattleCard::after($this->stream, $this->grammar, $draft);
                $next = $this->stream->nextWord($draft->consumedTo + 1);
                RelativeClause::read($this->stream, $next, $this->grammar, $this->filters, $draft);
            }
        }
        if ($draft->repeated !== null) {
            $this->repeated($draft);
        }

        return $this->result($draft, $id, $section);
    }

    /**
     * Whether a group with no category is a card NAME (`a [Sarfunkel]`): its last filter is the name, or the name is
     * followed only by the exclusion of the card itself (`a [Kung Fu Jugon] other than this Character`, E4/5.1.7) —
     * an `other_than` with no value, which takes nothing from the name.
     *
     * @param list<array<string, mixed>> $filters
     */
    private static function namedHead(array $filters): bool
    {
        while ($filters !== [] && (end($filters)['filter'] ?? null) === 'other_than'
            && end($filters)['value'] === null && end($filters)['resolved'] === true) {
            array_pop($filters);
        }

        return $filters !== [] && (end($filters)['filter'] ?? null) === 'name';
    }

    /** The quantity: its value is the number printed, or the `value` of a word printed in place of one (`one`, `no`). */
    private function quantity(int $at, SelectorDraft $draft): ?int
    {
        $forms = $this->grammar->forms;
        $match = $forms->longest($this->stream, $at, $this->grammar->keys('quantity'));
        if ($match === null) {
            return $at;
        }
        $numbers = $this->stream->ofKind($match->first, $match->last, TokenKind::Number);
        $last = $match->last;
        $comparator = null;
        $next = $this->stream->nextWord($last + 1);
        if ($next !== null && $this->grammar->endsOnNumber($match->form)) {
            $read = $forms->longest($this->stream, $next, $this->grammar->keys('comparator'));
            if ($read !== null && $read->entry->id !== 'between') {
                $comparator = $read->entry->id;
                $last = $read->last;
            }
        }
        $draft->quantity = [
            'quantity' => $match->entry->id,
            'value' => $numbers === [] ? $match->form->value : $numbers[0]->value,
            'comparator' => $comparator,
            'implicit' => false,
            'source' => $this->stream->source($match->first, $last),
        ];
        $draft->quantityForm = $match->form;
        $draft->reach($last);

        return $this->stream->nextWord($last + 1);
    }

    /**
     * The PARTICIPLE of an anaphora (E4/2.3.2, ⚖️ E4-14): after the definite article, the past participle of a verb
     * (`the revealed card`, `The selected Character`, `the returned Character`) — read only when a category follows
     * it. The group takes up the target of the earlier instruction whose verb the participle is; the node carries the
     * verb (`_participle`) for the assembler, who knows the instructions, to set `refersTo` (`ParticipleAnaphora`).
     */
    private function participle(int $at, SelectorDraft $draft): int
    {
        if ($draft->owner !== self::DEFINITE) {
            return $at;
        }
        $forms = $this->grammar->forms;
        $match = $forms->longest(
            $this->stream,
            $at,
            $this->grammar->keys('verb'),
            static fn (LexiconForm $form, LexiconEntry $entry): bool
                => $forms->isInflection($form, $entry, SelectorGrammar::PARTICIPLE),
        );
        $next = $match === null ? null : $this->stream->nextWord($match->last + 1);
        if ($match === null || $next === null
            || $forms->longest($this->stream, $next, $this->grammar->keys('category')) === null) {
            return $at;
        }
        $draft->participle = [
            'verb' => $match->entry->id,
            'source' => $this->stream->source($match->first, $match->last),
        ];
        $draft->reach($match->last);

        return $next;
    }

    private function owner(int $at, SelectorDraft $draft): ?int
    {
        $match = $this->grammar->forms->longest($this->stream, $at, $this->grammar->keys('owner'));
        if ($match === null) {
            return $at;
        }
        $draft->owner = $match->entry->id;
        $draft->reach($match->last);

        return $this->stream->nextWord($match->last + 1);
    }

    /**
     * The category, or two joined by the coordinator into a declared composition. A form the lexicon declares a
     * `choice` between a category and another entry (`rest`, `Life cards`) is the category only when a part of the
     * group stands before it (`the rest`, `your Life cards`, `2 or less Life cards`); opening the span, it is left
     * with its candidates (`rest` there is the verb).
     */
    private function category(int $at, SelectorDraft $draft): ?int
    {
        $match = $this->grammar->forms->longest($this->stream, $at, $this->grammar->keys('category'));
        if ($match === null) {
            return $at;
        }
        $ambiguity = $this->grammar->forms->table->ambiguities[$match->form->text] ?? null;
        if ($ambiguity !== null && $ambiguity->relation === 'choice' && $draft->isEmpty()
            && !self::onlyZonesBeside($ambiguity, $match->entry->dictionary)) {
            $draft->candidates = $ambiguity->candidates;

            return $at;
        }
        $draft->categories = [$match->entry->id];
        $draft->possessive = $match->suffixed;
        $draft->plural = $this->grammar->forms->isInflection($match->form, $match->entry, SelectorGrammar::PLURAL);
        $draft->reach($match->last);
        if (!$match->suffixed) {
            $this->composition($match, $draft);
        }

        return $this->stream->nextWord($draft->last + 1);
    }

    /**
     * Whether every other candidate of the `choice` is a ZONE (`Life cards`: `selector:life_card` or `zones:life_zone`,
     * one-piece E4/5.1.1). A zone is read only after a direction, a position or a zone owner, which never open a
     * group's span (the zone-only reading takes them first): at the head of the span the zone cannot be meant, and the
     * form is the category — « you cannot add **Life cards** to your hand ». A choice with a verb (`rest`) stays open.
     */
    private static function onlyZonesBeside(LexiconAmbiguity $ambiguity, string $dictionary): bool
    {
        foreach ($ambiguity->candidates as $candidate) {
            if ($candidate->dictionary !== $dictionary && $candidate->dictionary !== self::ZONES) {
                return false;
            }
        }

        return true;
    }

    /**
     * `A or B` where both are categories. Declared (`selector.json` compositions): the two categories. Declared once
     * the closing noun of B is read with A too (`Character or Stage card` is `Character card` or `Stage card`): those
     * two. Undeclared: both categories, and the node unresolved — read, never guessed.
     */
    private function composition(FormMatch $first, SelectorDraft $draft): void
    {
        $coordinator = $this->grammar->coordinator;
        $or = $this->stream->nextWord($first->last + 1);
        $folded = $or === null ? null : $this->stream->tokens[$or]->folded;
        $joined = $folded !== null && $folded === $this->grammar->conjunction;
        if ($coordinator === null || $or === null || ($folded !== $coordinator && !$joined)) {
            return;
        }
        $at = $this->stream->nextWord($or + 1);
        $keys = $this->grammar->keys('category');
        $second = $at === null ? null : $this->grammar->forms->longest($this->stream, $at, $keys);
        if ($second === null || $second->suffixed || ($joined && !$this->every($first, $second, $draft))) {
            return;
        }
        $pair = [$first->entry->id, $second->entry->id];
        if ($pair[0] === $pair[1]) {
            $draft->repeated = \count($draft->filters);
        } elseif (!$this->grammar->vocabulary->isComposition($pair)) {
            $noun = $this->stream->tokens[$second->last]->text;
            $distributed = $this->grammar->forms->whole(
                $this->stream->source($first->first, $first->last)['text'] . ' ' . $noun,
                $keys,
            );
            if ($distributed !== null && $this->grammar->vocabulary->isComposition([$distributed->id, $pair[1]])) {
                $pair[0] = $distributed->id;
            } else {
                $draft->resolved = false;
            }
        }
        $draft->categories = array_values(array_unique($pair));
        $draft->plural = $this->grammar->forms->isInflection($second->form, $second->entry, SelectorGrammar::PLURAL);
        $draft->reach($second->last);
    }

    /**
     * **Two plural categories joined by the conjunction under no quantity** (ADR 0268, one-piece E4/5.1.23): « your
     * {Supernovas} or {Navy} type **Leaders and Characters** gain +1000 power » — every card of either category, the
     * possessive and the epithets printed once before them holding for both, as two categories joined by the
     * coordinator are read; only a declared composition, both nouns plural, nothing printed between them, and no
     * quantity (the bare plural then means every card, `BarePlural`). « Your Leader and all of your Characters » is
     * two groups, never this.
     */
    private function every(FormMatch $first, FormMatch $second, SelectorDraft $draft): bool
    {
        $plural = SelectorGrammar::PLURAL;

        return $draft->quantity === null && !$first->suffixed
            && $this->grammar->forms->isInflection($first->form, $first->entry, $plural)
            && $this->grammar->forms->isInflection($second->form, $second->entry, $plural)
            && $this->grammar->vocabulary->isComposition([$first->entry->id, $second->entry->id]);
    }

    /**
     * One category printed twice around the coordinator, an epithet before the first and a complement after the
     * second (`{Land of Wano} type card or card with a type including "Whitebeard Pirates"`, `{Revolutionary Army}
     * type Characters or Characters with a [Trigger]`): the category once, and the alternative between the two
     * characteristics (E4/2.3.2, ⚖️ E4-16).
     *
     * **A complement printed after the second branch holds for both** (ADR 0268, one-piece E4/5.1.23), with or without
     * a comma: « {Cross Guild} type Character card or Character card with a type including "Baroque Works" **with a
     * cost of 5 or less** » — the second branch's own characteristic is its first filter, what follows it is a filter
     * of the group, beside the alternative, as ADR 0228 writes a complement between commas. The bound: the first
     * branch prints ONE characteristic and no complement, and no shared complement is of a characteristic either branch
     * prints itself — a branch that prints its own keeps it. Any other count of filters is not read.
     */
    private function repeated(SelectorDraft $draft): void
    {
        $before = \array_slice($draft->filters, 0, (int) $draft->repeated);
        $after = \array_slice($draft->filters, (int) $draft->repeated);
        $shared = \array_slice($after, 1);
        $printed = array_column([...$before, ...\array_slice($after, 0, 1)], 'filter');
        if (\count($before) !== 1 || $after === [] || FilterAlternative::isAny($before[0])
            || FilterAlternative::isAny($after[0])
            || array_filter($shared, static fn (array $filter): bool => FilterAlternative::isAny($filter)
                || \in_array($filter['filter'], $printed, true)) !== []) {
            $draft->resolved = false;

            return;
        }
        $draft->filters = [FilterAlternative::of($before[0], $after[0], $this->stream), ...$shared];
    }

    /**
     * What a possessive possesses, when it is an effect (`this card's [Main] effect`, `your opponent's Character's
     * effect`): the schema 1.1 has no node for the effect OF a card, so nothing is forced — the possessed words are
     * kept as `_unparsed`, the group is unresolved and no longer possessive (E4/2.3.1). Anything else (`your
     * Leader's base power`, `the opponent's Character`, `your Leader's card name`) is the caller's.
     */
    private function possessed(int $at, SelectorDraft $draft): bool
    {
        $owned = new SelectorDraft($at);
        $next = $this->filters->epithets($this->stream, $at, $this->grammar, $owned);
        $category = $next === null || $owned->skipped !== [] ? null
            : $this->grammar->forms->longest($this->stream, $next, $this->grammar->keys('category'));
        if ($category === null || $category->suffixed || $category->entry->id !== self::POSSESSED) {
            return false;
        }
        $keywords = $this->stream->ofKind($at, $category->last, TokenKind::Keyword);
        $words = array_filter(
            \array_slice($this->stream->tokens, $at, $category->first - $at),
            static fn (Token $token): bool => $token->kind !== TokenKind::Space,
        );
        $draft->effect = [
            'keyword' => \count($keywords) === 1 ? $keywords[0]->keyword : null,
            'plain' => \count($words) === \count($keywords) && \count($keywords) <= 1,
            'resolved' => $draft->resolved,
            'possessor' => $this->possessor($draft),
            'source' => $this->stream->source($draft->first, $category->last),
        ];
        $draft->skipped[] = $this->stream->source($at, $category->last);
        $draft->resolved = false;
        $draft->possessive = false;
        $draft->reach($category->last);

        return true;
    }

    /**
     * The source of a possessive group without its possessive suffix (`this card`): the card that owns what
     * follows.
     *
     * @return array{text: string, start: int, end: int}
     */
    private function possessor(SelectorDraft $draft): array
    {
        $source = $this->stream->source($draft->first, $draft->last);
        $cut = $this->grammar->forms->suffixLength($source['text']);

        return ['text' => mb_substr($source['text'], 0, mb_strlen($source['text']) - $cut), 'start' => $source['start'],
            'end' => $source['end'] - $cut];
    }

    /**
     * The complements printed after a zone where the group IS (`location`): « All Character cards in your hand
     * **without a Counter** » — a filter of the group like one printed before the zone (E4/5.1.2). And after a zone
     * the group COMES FROM (`source`, E4/5.1.11): « play up to 1 {X} type Character card from your hand **with a cost
     * equal to or less than the number of DON!! cards on your field** » — the filter of the card played, printed after
     * the zone it is played from.
     */
    private function afterLocation(SelectorDraft $draft): void
    {
        $next = \in_array($draft->direction, ['location', 'source'], true)
            ? $this->stream->nextWord($draft->consumedTo + 1) : null;
        if ($next !== null) {
            $this->filters->complements($this->stream, $next, $this->grammar, $draft);
        }
    }

    private function zone(int $at, SelectorDraft $draft): void
    {
        $zone = $this->zones->read($this->stream, $at, $this->grammar, true);
        if ($zone === null) {
            return;
        }
        $draft->direction = $zone['direction'];
        if ($zone['direction'] === 'location') {
            $draft->zone = $zone['zone'];
            $draft->reach($zone['last']);

            return;
        }
        $draft->detachedZone = $zone['zone'];
        $draft->consumedTo = max($draft->consumedTo, $zone['last']);
    }

    /**
     * No category was read. An owner alone is a zone's (`your hand`) or a determiner (`your opponent's` before `turn`);
     * a bare number alone opens nothing (`7000 power`, `is 4 or more`); a quantity or an epithet without a category is
     * a group the parser cannot read — returned unresolved, with what it read. A card name read as an epithet with
     * nothing after it is the HEAD of the group (`up to 1 [Enel]`): no category is printed, none is invented.
     */
    private function withoutCategory(SelectorDraft $draft, string $id, string $section): ParsedSelector
    {
        if ($draft->candidates !== [] || ($draft->quantity === null && $draft->filters === [] && $draft->owner === null)) {
            return ParsedSelector::none($section, $draft->candidates);
        }
        if ($draft->quantity === null && $draft->filters === []) {
            $zone = $this->zones->read($this->stream, $draft->first, $this->grammar, false);
            if ($zone !== null) {
                return new ParsedSelector(SelectorReading::Zone, $zone['last'] + 1, $section, zone: $zone['zone']);
            }

            return new ParsedSelector(SelectorReading::Determiner, $draft->last + 1, $section, owner: $draft->owner);
        }
        $bare = $draft->quantityForm !== null && $this->grammar->isBareNumber($draft->quantityForm);
        if ($bare && $draft->owner === null && $draft->filters === []) {
            return ParsedSelector::none($section);
        }
        $draft->resolved = false;

        return $this->result($draft, $id, $section);
    }

    private function result(SelectorDraft $draft, string $id, string $section): ParsedSelector
    {
        $owner = $draft->owner;
        if (array_intersect($draft->categories, self::PLAYERS) !== []) {
            $owner = null;
        }
        $total = SelectionTotal::take($draft);
        $distinct = SelectionDistinct::take($draft);
        $resolved = $draft->resolved && ($draft->categories !== [] || $draft->headless)
            && array_reduce($draft->filters, static fn (bool $all, array $f): bool => $all && $f['resolved'], true);
        $node = [
            'id' => $id,
            'source' => $this->stream->source($draft->first, $draft->last),
            'resolved' => $resolved,
            '_unparsed' => $draft->skipped,
            'quantity' => $draft->quantity,
            'owner' => $owner,
            'categories' => $draft->categories,
            'filters' => array_map(self::orderedFilter(...), $draft->filters),
            'total' => $total,
            'distinct' => $distinct,
            'battle' => $draft->battle,
            'zone' => $draft->zone,
            'refersTo' => null,
        ];
        foreach (['total' => $total, 'distinct' => $distinct, 'battle' => $draft->battle] as $key => $value) {
            if ($value === null) {
                unset($node[$key]); // ABSENT when the text does not print it (schema 1.8, 1.9, 1.10)
            }
        }
        if ($draft->skipped === []) {
            unset($node['_unparsed']);
        }
        if ($draft->participle !== null) {
            $node[ParsedSelector::PARTICIPLE] = [...$draft->participle, 'plural' => $draft->plural];
        }
        if ($this->barePlural($draft, $owner)) {
            $node[ParsedSelector::BARE_PLURAL] = true;
        }
        $count = $draft->quantity !== null && $draft->quantity['comparator'] !== null;

        return new ParsedSelector(
            $count ? SelectorReading::Count : SelectorReading::Selection,
            $draft->consumedTo + 1,
            $section,
            $node,
            $draft->zone ?? $draft->detachedZone,
            $draft->direction,
            $owner,
            $this->anaphora($draft->categories, $owner),
            $draft->possessive,
            effect: $draft->effect,
            possessor: $draft->possessive ? $this->possessor($draft) : null,
        );
    }

    /**
     * The BARE PLURAL (E4/2.3.2, ⚖️ E4-17): a category printed in its plural form with no quantity and no article
     * (`Give blue Events in your hand −1 cost`, `{Kurozumi Clan} type Characters other than …`). Whether it means
     * EVERY card it describes depends on the clause, which only the assembler sees (`draw cards` does not): the node
     * says it is one ({@see ParsedSelector::BARE_PLURAL}), and `BarePlural` writes `all` implicit or nothing. Not a
     * player, a possessive, an anaphora.
     */
    private function barePlural(SelectorDraft $draft, ?string $owner): bool
    {
        return $draft->quantity === null && $draft->plural && !$draft->possessive && $draft->participle === null
            && $draft->candidates === [] && \in_array($owner, self::UNDETERMINED, true)
            && array_intersect($draft->categories, self::PLAYERS) === []
            && $this->anaphora($draft->categories, $owner) === null;
    }

    /** @param list<string> $categories */
    private function anaphora(array $categories, ?string $owner): ?AnaphoraKind
    {
        return match (true) {
            \in_array(AnaphoraKind::Pronoun->value, $categories, true) => AnaphoraKind::Pronoun,
            \in_array(AnaphoraKind::Rest->value, $categories, true) => AnaphoraKind::Rest,
            $owner === AnaphoraKind::Demonstrative->value => AnaphoraKind::Demonstrative,
            default => null,
        };
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return array<string, mixed>
     */
    public static function orderedFilter(array $filter): array
    {
        if (FilterAlternative::isAny($filter)) {
            return [
                'any' => array_map(self::orderedFilter(...), $filter['any']),
                'resolved' => $filter['resolved'],
                'source' => $filter['source'],
            ];
        }
        $ordered = [];
        foreach (['filter', 'comparator', 'value', 'valueMax', 'negated', 'resolved', 'source'] as $key) {
            $ordered[$key] = $filter[$key];
        }

        return $ordered;
    }
}
