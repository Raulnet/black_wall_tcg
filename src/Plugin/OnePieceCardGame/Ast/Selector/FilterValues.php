<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconAmbiguity;
use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **The value of a filter, read off the tokens its form spans** (one-piece E4/2.3): a number and its comparator, a
 * reference (a type, a card name, a text between quotes — `target: null`, the assembler resolves it, E4/3.1), a
 * state, a keyword. The VALUE comes from the token, never from a word: `{n}` is a `number` token, `{type}` a `type`
 * token, `{name}` a `card_name` (a `keyword` token there is the keyword filter `has_keyword`).
 *
 * A colour and an attribute take the value of `OnePieceColor` / `OnePieceAttribute` the lexicon's variable leads
 * their printed word to (`red` → `rouge`, `<Slash>` → `tranche`); a word the table does not lead to a value leaves
 * the filter `resolved: false`, with no value. A filter printed after the `negation` fold's marker is `negated`.
 */
final readonly class FilterValues
{
    /** The filter id => the variable of the lexicon whose `values` give its value, and the key of the value. */
    private const VALUED = ['color' => 'color', 'attribute' => 'attribute'];

    /** The comparator whose compound form prints two bounds (`with a cost of {n} to {m}`). */
    private const BETWEEN = 'between';

    public function __construct(
        private TokenStream $stream,
        private SelectorGrammar $grammar,
        private ?SelectorDraft $holder = null,
    ) {
    }

    /**
     * @return array{list<array<string, mixed>>, int} the filters (without `source`) and the last token read
     */
    public function read(FormMatch $match): array
    {
        [$filters, $last] = $this->values($match);
        if ($match->negated) {
            $filters = array_map(static fn (array $filter): array => FilterAlternative::isAny($filter) ? $filter
                : ['negated' => true] + $filter, $filters);
        }

        return [$filters, $last];
    }

    /**
     * Whether the match may be read as a filter here: a comparable form that prints no number (`with a cost`) is one
     * only when a comparator and a count follow it (`with a cost equal to or less than the number of …`, E4/5.1.8);
     * any other match is.
     */
    public function admits(FormMatch $match): bool
    {
        $after = $this->stream->nextWord($match->last + 1);

        return !$this->countable($match) || GivenDonValue::read($this->stream, $after, $this->grammar, '') !== null
            || CountValueReader::read($this->stream, $after, $this->grammar, '') !== null;
    }

    /** @return array{list<array<string, mixed>>, int} */
    private function values(FormMatch $match): array
    {
        $id = $match->entry->id;
        if ($match->entry->dictionary === 'card-states') {
            return [[self::filter('state', ['state' => $id])], $match->last];
        }
        if ($this->countable($match)) {
            return $this->counted($match);
        }
        if (\in_array($id, $this->grammar->vocabulary->comparable, true)) {
            return $this->number($match);
        }

        return match ($id) {
            'name', 'has_keyword' => $this->name($match),
            'color', 'attribute' => $this->characteristic($match, $id),
            'other_than' => $this->otherThan($match),
            'type' => [$this->types($match), $match->last],
            'past_event' => [[self::filter('past_event', null, resolved: false)], $match->last],
            'type_including' => [[self::filter('type_including', $this->references($match, TokenKind::Quote)[0]
                ?? null)], $match->last],
            // A card name that includes the quoted text (schema 1.9, 2.1.2.1): the twin of `type_including`.
            'name_including' => [[self::filter(
                'name_including',
                $this->references($match, TokenKind::Quote, 'name')[0] ?? null,
            )], $match->last],
            default => [[self::filter($id, null)], $match->last],
        };
    }

    /** @return array{list<array<string, mixed>>, int} */
    private function number(FormMatch $match): array
    {
        $numbers = array_map(
            static fn (Token $token): ?int => $token->value,
            $this->stream->ofKind($match->first, $match->last, TokenKind::Number),
        );
        if ($numbers === [] && $match->form->value !== null) {
            // A word printed for a number (« with a DON!! card given »: « a » is 1, schema 1.9).
            $numbers = [$match->form->value];
        }
        $ambiguity = $this->grammar->forms->table->ambiguities[$match->form->text] ?? null;
        $compared = $ambiguity !== null && $ambiguity->relation === 'compound' ? $this->compared($ambiguity) : null;
        if ($compared !== null) {
            $max = $compared === self::BETWEEN ? ($numbers[1] ?? null) : null;

            return [[self::filter($match->entry->id, $numbers[0] ?? null, $compared, $max)], $match->last];
        }
        $last = $match->last;
        $comparator = 'equal';
        $next = $this->stream->nextWord($last + 1);
        $read = $next === null ? null
            : $this->grammar->forms->longest($this->stream, $next, $this->grammar->keys('comparator'));
        if ($read !== null && $read->entry->id !== 'between') {
            $comparator = $read->entry->id;
            $last = $read->last;
        }

        return [[self::filter($match->entry->id, $numbers[0] ?? null, $comparator)], $last];
    }

    /** A comparable filter whose form prints no number: its value can only be a count. */
    private function countable(FormMatch $match): bool
    {
        return \in_array($match->entry->id, $this->grammar->vocabulary->comparable, true)
            && $match->form->value === null
            && $this->stream->ofKind($match->first, $match->last, TokenKind::Number) === [];
    }

    /**
     * The filter compared to the `Count` that follows its form (`with a cost equal to or less than the number of your
     * opponent's Life cards`): the comparator printed, the count as value ({@see CountValueReader}), or the DON!! cards
     * given to a card ({@see GivenDonValue}); unresolved, with no value, when neither follows.
     *
     * @return array{list<array<string, mixed>>, int}
     */
    private function counted(FormMatch $match): array
    {
        $holder = $this->holder->id ?? $match->entry->id;
        $after = $this->stream->nextWord($match->last + 1);
        $read = GivenDonValue::read($this->stream, $after, $this->grammar, "{$holder}.of")
            ?? CountValueReader::read($this->stream, $after, $this->grammar, "{$holder}.count");
        if ($read === null) {
            return [[self::filter($match->entry->id, null, resolved: false)], $match->last];
        }

        return [[self::filter($match->entry->id, $read['value'], $read['comparator'])], $read['last']];
    }

    /**
     * The comparator a `compound` form prints with its filter (`with a cost of {n} to {m}`: `between`; `{n} or less
     * power`: `or_less`, E4/2.3.2), the candidate of the ambiguity that is a comparator.
     */
    private function compared(LexiconAmbiguity $ambiguity): ?string
    {
        foreach ($ambiguity->candidates as $candidate) {
            if (\in_array($candidate->key(), $this->grammar->keys('comparator'), true)) {
                return $candidate->id;
            }
        }

        return null;
    }

    /**
     * `{name}` or `with a {name}`: a card name (`name`), or a keyword between brackets (`has_keyword`). A
     * `has_keyword` form whose brackets hold a card name is left unresolved, never read as a name.
     *
     * @return array{list<array<string, mixed>>, int}
     */
    private function name(FormMatch $match): array
    {
        $keyword = $this->stream->ofKind($match->first, $match->last, TokenKind::Keyword)[0] ?? null;
        if ($keyword !== null) {
            return [[self::filter('has_keyword', ['keyword' => $keyword->keyword])], $match->last];
        }
        $name = $this->stream->ofKind($match->first, $match->last, TokenKind::CardName)[0] ?? null;
        if ($match->entry->id !== 'name' || $name === null) {
            return [[self::filter($match->entry->id, null, resolved: false)], $match->last];
        }
        $listed = $this->stream->ofKind($match->first, $match->last, TokenKind::CardName);
        if (\count($listed) > 1 && $this->grammar->coordinates($match->form)) {
            // `{name}, {name}, or {name}` (lexicon 1.9, ADR 0225): the names a form lists are ONE value, `any`.
            $references = array_map(static fn (Token $token): array => self::reference('name', $token), $listed);

            return [[self::filter('name', ['any' => $references])], $match->last];
        }
        $index = array_search($name, $this->stream->tokens, true);
        [$value, $last] = $this->names(\is_int($index) ? $index : $match->first);

        return [[self::filter('name', $value)], $last];
    }

    /**
     * A colour or an attribute: the enum value the lexicon's variable leads the printed word (or the content between
     * chevrons) to; unresolved, with no value, when the table leads it nowhere. Two values joined by the coordinator
     * in one form (`with the <Special> or <Wisdom> attribute`, E4/2.3.2) are an ALTERNATIVE between two filters of the
     * characteristic — the schema has no `ReferenceAlternatives` for an attribute: a `FilterAny`, each filter with its
     * word for source.
     *
     * @return array<string, mixed>
     */
    private function valued(FormMatch $match, string $id): array
    {
        $values = ($this->grammar->forms->table->variables[self::VALUED[$id]] ?? null)->values ?? [];
        $found = [];
        for ($index = $match->first; $index <= $match->last; ++$index) {
            $token = $this->stream->tokens[$index];
            $value = $values[$token->inner ?? $token->text] ?? null;
            if ($value !== null) {
                $found[] = self::filter($id, [$id => $value]) + ['source' => $this->stream->source($index, $index)];
            }
        }
        if (\count($found) > 1 && \count($found) === \count($this->variables($match, self::VALUED[$id]))
            && $this->grammar->coordinates($match->form)) {
            return ['any' => $found, 'resolved' => true];
        }
        if (\count($found) === 1 && \count($this->variables($match, self::VALUED[$id])) === 1) {
            unset($found[0]['source']);

            return $found[0];
        }

        return self::filter($id, null, resolved: false);
    }

    /**
     * A colour or an attribute: printed (`red`, `<Slash> attribute`), or read on other cards when the form prints no
     * value of its own and a group follows it (`a different color than the returned Character`, E4/2.3.2): the
     * `CardValue` of that group. A form with no value and no group after it is unresolved.
     *
     * @return array{list<array<string, mixed>>, int}
     */
    private function characteristic(FormMatch $match, string $id): array
    {
        if ($this->variables($match, self::VALUED[$id]) !== []) {
            return [[$this->valued($match, $id)], $match->last];
        }
        $read = CardValueReader::read(
            $this->stream,
            $this->stream->nextWord($match->last + 1),
            $this->grammar,
            $this->holder,
        );
        if ($read === null) {
            return [[self::filter($id, null, resolved: false)], $match->last];
        }

        return [[self::filter($id, $read['value'], resolved: (bool) $read['value']['of']['resolved'])], $read['last']];
    }

    /** @return list<int> the indexes of the form's segments that are the given variable */
    private function variables(FormMatch $match, string $variable): array
    {
        $found = [];
        foreach ($match->form->segments($this->grammar->forms->table->variableNames()) as $index => $segment) {
            if ($segment->variable === $variable) {
                $found[] = $index;
            }
        }

        return $found;
    }

    /**
     * `other than`, then a card name or names, or `this` and a category (the card itself, value null), or a group
     * that opens on an owner — the cards excluded, a `CardValue` (`other than your [Kurozumi Semimaru]`, E4/2.3.2).
     * The elliptic
     * `other` before a card name excludes the card itself and leaves the name to the group (`no other [Fossa]`: no
     * card named so but this one — E4/2.3.1). With nothing it can read after it, the filter stands with no value:
     * resolved when a category follows (`other Characters`), not otherwise.
     *
     * @return array{list<array<string, mixed>>, int}
     */
    private function otherThan(FormMatch $match): array
    {
        $forms = $this->grammar->forms;
        $next = $this->stream->nextWord($match->last + 1);
        if ($next === null) {
            return [[self::filter('other_than', null, resolved: false)], $match->last];
        }
        $name = $forms->longest($this->stream, $next, ['selector:name']);
        $isName = $name !== null && $this->stream->tokens[$next]->kind === TokenKind::CardName;
        if ($isName && $this->grammar->isElliptic($match)) {
            return [[self::filter('other_than', null)], $match->last];
        }
        if ($isName) {
            [$value, $last] = $this->names($next);

            return [[self::filter('other_than', $value)], $last];
        }
        $this_ = $forms->longest($this->stream, $next, ['selector:this']);
        $owner = $forms->longest($this->stream, $next, $this->grammar->keys('owner'));
        $read = $this_ !== null || $owner === null || $this->grammar->isElliptic($match) ? null
            : CardValueReader::read($this->stream, $next, $this->grammar, $this->holder);
        if ($read !== null) {
            return [[self::filter('other_than', $read['value'], resolved: (bool) $read['value']['of']['resolved'])],
                $read['last']];
        }
        $after = $this_ === null ? null : $this->stream->nextWord($this_->last + 1);
        $category = $after === null ? null : $forms->longest($this->stream, $after, $this->grammar->keys('category'));
        if ($category !== null) {
            return [[self::filter('other_than', null)], $category->last];
        }
        $resolved = $forms->longest($this->stream, $next, $this->grammar->keys('category')) !== null
            && !$this->afterDefinite($match);

        return [[self::filter('other_than', null, resolved: $resolved)], $match->last];
    }

    /**
     * Whether the elliptic `other` follows the definite (E4/5.1.11): « the other card » is the one of a selection that
     * the instruction before it did not take (« give 1 Character −3000 power and the other −2000 power », OP08-118),
     * never « a card other than this one » — a filter with no value would read it so, resolved and false; it stays
     * unread (`split_selection`).
     */
    private function afterDefinite(FormMatch $match): bool
    {
        $previous = $this->stream->previousWord($match->first);
        $definite = $previous === null ? null
            : $this->grammar->forms->longest($this->stream, $previous, ['selector:definite']);

        return $definite !== null && $definite->last === $previous;
    }

    /**
     * One card name, or several joined by the coordinator (`[A] or [B]`): one reference, or `{any: […]}`.
     *
     * @return array{array<string, mixed>, int}
     */
    private function names(int $first): array
    {
        $references = [self::reference('name', $this->stream->tokens[$first])];
        $last = $first;
        while ($this->grammar->coordinator !== null) {
            $or = $this->stream->nextWord($last + 1);
            if ($or === null) {
                break;
            }
            $name = $this->stream->nextWord($or + 1);
            if ($name === null || $this->stream->tokens[$or]->folded !== $this->grammar->coordinator
                || $this->stream->tokens[$name]->kind !== TokenKind::CardName) {
                break;
            }
            $references[] = self::reference('name', $this->stream->tokens[$name]);
            $last = $name;
        }

        return [\count($references) === 1 ? $references[0] : ['any' => $references], $last];
    }

    /**
     * `{type} type`, `{type} or {type} type` (one value, `any`), `both the {type} and {type} types` (one filter per
     * type: they are all required).
     *
     * @return list<array<string, mixed>>
     */
    private function types(FormMatch $match): array
    {
        $references = $this->references($match, TokenKind::Type);
        if (\count($references) > 1 && $this->grammar->coordinates($match->form)) {
            return [self::filter('type', ['any' => $references])];
        }

        return array_map(static fn (array $reference): array => self::filter('type', $reference), $references);
    }

    /** @return list<array{reference: string, text: string, target: null}> */
    private function references(FormMatch $match, TokenKind $kind, string $reference = 'type'): array
    {
        return array_map(
            static fn (Token $token): array => self::reference($reference, $token),
            $this->stream->ofKind($match->first, $match->last, $kind),
        );
    }

    /** @return array{reference: string, text: string, target: null} */
    private static function reference(string $kind, Token $token): array
    {
        return ['reference' => $kind, 'text' => (string) $token->inner, 'target' => null];
    }

    /** @return array<string, mixed> */
    private static function filter(
        string $filter,
        mixed $value,
        ?string $comparator = null,
        ?int $valueMax = null,
        bool $resolved = true,
    ): array {
        return [
            'filter' => $filter,
            'comparator' => $comparator,
            'value' => $value,
            'valueMax' => $valueMax,
            'negated' => false,
            'resolved' => $resolved,
        ];
    }
}
