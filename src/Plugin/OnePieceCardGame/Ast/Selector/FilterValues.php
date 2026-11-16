<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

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

    public function __construct(
        private TokenStream $stream,
        private SelectorGrammar $grammar,
    ) {
    }

    /**
     * @return array{list<array<string, mixed>>, int} the filters (without `source`) and the last token read
     */
    public function read(FormMatch $match): array
    {
        [$filters, $last] = $this->values($match);
        if ($match->negated) {
            $filters = array_map(static fn (array $filter): array => ['negated' => true] + $filter, $filters);
        }

        return [$filters, $last];
    }

    /** @return array{list<array<string, mixed>>, int} */
    private function values(FormMatch $match): array
    {
        $id = $match->entry->id;
        if ($match->entry->dictionary === 'card-states') {
            return [[self::filter('state', ['state' => $id])], $match->last];
        }
        if (\in_array($id, $this->grammar->vocabulary->comparable, true)) {
            return $this->number($match);
        }

        return match ($id) {
            'name', 'has_keyword' => $this->name($match),
            'color', 'attribute' => [[$this->valued($match, $id)], $match->last],
            'other_than' => $this->otherThan($match),
            'type' => [$this->types($match), $match->last],
            'type_including' => [[self::filter('type_including', $this->references($match, TokenKind::Quote)[0]
                ?? null)], $match->last],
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
        $ambiguity = $this->grammar->forms->table->ambiguities[$match->form->text] ?? null;
        if ($ambiguity !== null && $ambiguity->relation === 'compound') {
            return [[self::filter($match->entry->id, $numbers[0] ?? null, 'between', $numbers[1] ?? null)], $match->last];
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
        $index = array_search($name, $this->stream->tokens, true);
        [$value, $last] = $this->names(\is_int($index) ? $index : $match->first);

        return [[self::filter('name', $value)], $last];
    }

    /**
     * A colour or an attribute: the enum value the lexicon's variable leads the printed word (or the content between
     * chevrons) to; unresolved, with no value, when the table leads it nowhere.
     *
     * @return array<string, mixed>
     */
    private function valued(FormMatch $match, string $id): array
    {
        $values = ($this->grammar->forms->table->variables[self::VALUED[$id]] ?? null)->values ?? [];
        foreach (\array_slice($this->stream->tokens, $match->first, $match->last - $match->first + 1) as $token) {
            $value = $values[$token->inner ?? $token->text] ?? null;
            if ($value !== null) {
                return self::filter($id, [$id => $value]);
            }
        }

        return self::filter($id, null, resolved: false);
    }

    /**
     * `other than`, then a card name or names, or `this` and a category (the card itself, value null). The elliptic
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
        $after = $this_ === null ? null : $this->stream->nextWord($this_->last + 1);
        $category = $after === null ? null : $forms->longest($this->stream, $after, $this->grammar->keys('category'));
        if ($category !== null) {
            return [[self::filter('other_than', null)], $category->last];
        }
        $resolved = $forms->longest($this->stream, $next, $this->grammar->keys('category')) !== null;

        return [[self::filter('other_than', null, resolved: $resolved)], $match->last];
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
    private function references(FormMatch $match, TokenKind $kind): array
    {
        return array_map(
            static fn (Token $token): array => self::reference('type', $token),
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
