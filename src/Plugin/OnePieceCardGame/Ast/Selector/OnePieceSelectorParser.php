<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\UnknownLexiconLanguage;
use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * **A noun group of a One Piece card text → a `Selector` node of `CardAst.schema.json` 1.1** (one-piece E4/2.3,
 * `document/ast/selector.md`). Pure: no database, no clock; the same span gives the same reading, to the byte.
 *
 * It reads PARTS, in this order, each a form of the lexicon (`OnePieceLexicon::table($language)`) and none written
 * here: the quantity (`up to {n} of`, `all of`, `{n}`, and a comparator after a bare number — a COUNT), the owner
 * (`your`, `your opponent's`, `this`, `the`, `that`…), the epithets (`rested`, `{type} type`, `{name}`…), the category
 * or a declared composition (`Leader or Stage cards`), the complements (`with a cost of {n} or less`, `other than
 * [Nami]`…), then a zone (`from your hand`, `on your field`). The span must START at the group; what follows the group
 * is the caller's (the instruction parser, E4/2.4), who resumes at {@see ParsedSelector::$consumed}.
 *
 * Nothing is guessed: a skipped word is `_unparsed` and makes the node unresolved; a span that opens no group is
 * {@see SelectorReading::None} with nothing consumed; a form the lexicon declares ambiguous is decided by its position
 * in the group, or returned with its candidates.
 */
final class OnePieceSelectorParser
{
    private const SECTIONS = ['text' => 't', 'trigger' => 'g'];
    /**
     * The role whose two groups joined by `or` stay two (« to your Leader or 1 of your Characters »): the
     * `alternative_recipient` family, a representation not chosen yet — never read as one group here.
     */
    private const RECIPIENT = 'recipient';

    /** @var array<string, SelectorGrammar> */
    private array $grammars = [];

    private readonly FilterReader $filters;

    private readonly ZoneReader $zones;

    public function __construct(
        private readonly OnePieceLexicon $lexicon,
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Resources/Dictionary')]
        private readonly string $directory,
    ) {
        $this->filters = new FilterReader();
        $this->zones = new ZoneReader();
    }

    /**
     * Reads the group that opens the span.
     *
     * @param list<Token> $tokens  the tokens of a section, from the first token of the group to wherever the caller
     *                             likes (the end of the section is fine)
     * @param string      $prefix  the identifier the node's own is composed from (`t0.i1`)
     * @param string      $role    the segment that names the node under it (`target`, `recipient`, `c.subject`)
     * @param string      $section `text` or `trigger`, which the prefix must open with (`t`, `g`)
     *
     * @throws UnknownLexiconLanguage when the language has no lexicon
     */
    public function parse(array $tokens, string $prefix, string $role, string $section, string $language): ParsedSelector
    {
        if (!isset(self::SECTIONS[$section]) || !str_starts_with($prefix, self::SECTIONS[$section])) {
            throw new \InvalidArgumentException("The prefix \"{$prefix}\" is not one of the section \"{$section}\".");
        }
        $stream = new TokenStream($tokens);
        $grammar = $this->grammar($language);
        $start = $stream->nextWord(0);
        if ($start === null) {
            return ParsedSelector::none($section);
        }
        $opening = [...$grammar->keys('direction'), ...$grammar->keys('position')];
        if ($grammar->forms->longest($stream, $start, $opening) !== null) {
            return $this->zoneOnly($stream, $start, $grammar, $section);
        }
        $event = PastEventReader::read($stream, $start, $grammar);
        if ($event !== null) {
            $filters = [$event['filter']];

            return new ParsedSelector(SelectorReading::Filter, $event['last'] + 1, $section, filters: $filters);
        }
        $filter = $this->filterOnly($stream, $start, $grammar, $section);
        if ($filter !== null) {
            return $filter;
        }
        $reading = new SelectorReader($stream, $grammar, $this->filters, $this->zones);
        $parsed = $reading->read($start, "{$prefix}.{$role}", $section);
        $alternatives = new GroupAlternative($stream, $grammar, $this->filters, $this->zones);
        $parsed = $alternatives->donBranches($parsed);
        if ($role === self::RECIPIENT) {
            return $parsed;
        }
        // Two descriptions of one group (schema 1.9): where the plain reading fails, or stops right before `or` and
        // a description that prints no quantity of its own follows.
        $stopped = $parsed->isFullyResolved() ? $parsed->consumed : null;
        $alternative = $alternatives->read($start, "{$prefix}.{$role}", $section, $stopped);

        return $alternative ?? $parsed;
    }

    /**
     * Whether a span opens on a form of quantity or of owner, and which part: what a measurement uses to find where a
     * group may start, with no instruction parser yet. Not the grammar: a group may open on a category or a pronoun.
     *
     * @param list<Token> $tokens
     */
    public function opens(array $tokens, string $language): ?string
    {
        $stream = new TokenStream($tokens);
        $start = $stream->nextWord(0);
        if ($start === null || $start !== 0) {
            return null;
        }
        $grammar = $this->grammar($language);
        foreach (['quantity', 'owner'] as $part) {
            if ($grammar->forms->longest($stream, $start, $grammar->keys($part)) !== null) {
                return $part;
            }
        }

        return null;
    }

    /**
     * A filter form that opens the span and is longer than any quantity or owner form there (`the {Navy} type`
     * against `the`, `7000 power` against `7000`): a `Filter` reading, the filters read in a row, no group. A number
     * filter that opens on its value is read so too (`has 7000 power or more`, E4/2.3.1) — never an other epithet,
     * which opens a group (`[Nami]`, `{Navy} type Characters`).
     */
    private function filterOnly(TokenStream $stream, int $start, SelectorGrammar $grammar, string $section): ?ParsedSelector
    {
        $forms = $grammar->forms;
        $comparable = $grammar->vocabulary->comparable;
        $complement = static fn (LexiconForm $form, LexiconEntry $entry): bool => $grammar->isComplement($form, $entry)
            || \in_array($entry->id, $comparable, true);
        $filter = $forms->longest($stream, $start, $grammar->keys('filter'), $complement);
        $head = $forms->longest($stream, $start, [...$grammar->keys('quantity'), ...$grammar->keys('owner')]);
        if ($filter === null || ($head !== null && $head->last >= $filter->last)) {
            return null;
        }
        $draft = new SelectorDraft($start);
        $this->filters->complements($stream, $start, $grammar, $draft, $filter, false);

        return new ParsedSelector(
            SelectorReading::Filter,
            $draft->consumedTo + 1,
            $section,
            filters: array_map(SelectorReader::orderedFilter(...), $draft->filters),
        );
    }

    private function zoneOnly(TokenStream $stream, int $start, SelectorGrammar $grammar, string $section): ParsedSelector
    {
        $zone = $this->zones->read($stream, $start, $grammar, false);
        if ($zone === null) {
            return ParsedSelector::none($section);
        }

        return new ParsedSelector(
            SelectorReading::Zone,
            $zone['last'] + 1,
            $section,
            zone: $zone['zone'],
            direction: $zone['direction'],
        );
    }

    private function grammar(string $language): SelectorGrammar
    {
        if (isset($this->grammars[$language])) {
            return $this->grammars[$language];
        }
        $vocabulary = SelectorVocabulary::fromDirectory($this->directory);

        return $this->grammars[$language] = new SelectorGrammar(
            new SelectorForms(
                $this->lexicon->table($language),
                $vocabulary->keys('filter'),
                [...$vocabulary->keys('distinct'), ...$vocabulary->keys('battle')],
            ),
            $vocabulary,
        );
    }
}
