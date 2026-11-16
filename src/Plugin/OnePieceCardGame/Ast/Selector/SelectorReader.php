<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **One reading of one span, stage after stage** (one-piece E4/2.3): quantity, owner, epithets, category,
 * complements, zone. Built by {@see OnePieceSelectorParser} for each span; holds the stages' order and the decisions
 * of `document/ast/selector.md#ambiguites`.
 */
final class SelectorReader
{
    private const PLAYERS = ['self_player', 'opponent_player'];

    /** The category a possessive may possess that no node of the schema 1.1 holds: the effect OF a card. */
    private const POSSESSED = 'effect';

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
        $at = $this->quantity($start, $draft);
        $at = $at === null ? null : $this->owner($at, $draft);
        if ($at !== null && $draft->quantity === null && $draft->owner !== null) {
            $at = $this->quantity($at, $draft);
        }
        $at = $this->filters->epithets($this->stream, $at, $this->grammar, $draft);
        $at = $at === null ? null : $this->category($at, $draft);
        $draft->headless = $draft->categories === [] && $draft->skipped === [] && $draft->candidates === []
            && $draft->filters !== [] && end($draft->filters)['filter'] === 'name';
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
            }
        }

        return $this->result($draft, $id, $section);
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
        if ($next !== null && $this->grammar->isBareNumber($match->form)) {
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
        if ($ambiguity !== null && $ambiguity->relation === 'choice' && $draft->isEmpty()) {
            $draft->candidates = $ambiguity->candidates;

            return $at;
        }
        $draft->categories = [$match->entry->id];
        $draft->possessive = $match->suffixed;
        $draft->reach($match->last);
        if (!$match->suffixed) {
            $this->composition($match, $draft);
        }

        return $this->stream->nextWord($draft->last + 1);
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
        if ($coordinator === null || $or === null || $this->stream->tokens[$or]->folded !== $coordinator) {
            return;
        }
        $at = $this->stream->nextWord($or + 1);
        $keys = $this->grammar->keys('category');
        $second = $at === null ? null : $this->grammar->forms->longest($this->stream, $at, $keys);
        if ($second === null || $second->suffixed) {
            return;
        }
        $pair = [$first->entry->id, $second->entry->id];
        if (!$this->grammar->vocabulary->isComposition($pair)) {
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
        $draft->reach($second->last);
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
        $draft->skipped[] = $this->stream->source($at, $category->last);
        $draft->resolved = false;
        $draft->possessive = false;
        $draft->reach($category->last);

        return true;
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
            'zone' => $draft->zone,
            'refersTo' => null,
        ];
        if ($draft->skipped === []) {
            unset($node['_unparsed']);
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
        );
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
        $ordered = [];
        foreach (['filter', 'comparator', 'value', 'valueMax', 'negated', 'resolved', 'source'] as $key) {
            $ordered[$key] = $filter[$key];
        }

        return $ordered;
    }
}
