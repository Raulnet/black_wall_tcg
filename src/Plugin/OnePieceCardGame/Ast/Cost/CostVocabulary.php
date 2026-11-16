<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Cost;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconFormPattern;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconTable;

/**
 * **What the cost parser reads of a language** (one-piece E4/2.5, `document/ast/cost.md`): every printed form it
 * looks for, compiled by the reference reading of the notation ({@see LexiconFormPattern}) and anchored by `\G`.
 *
 * **No word of a language is written here.** The verbs are the forms of `instructions` and of the keywords of role
 * `instruction` (`K.O.`, `trash`); a verb form with a `{selector}` gap (`set {selector} as active`) is cut into the
 * part before the gap and the part after it. The modifiers, durations and card states are their dictionaries' forms;
 * `you may` is a form of `selector:self_player` followed by a marker of the `optional` fold; the coordinating `and`
 * and the destination prepositions come from the lexicon (`and` from a connector dictionary, or from the segmenter
 * supplement while that file exists). What is written here is dictionary identifiers and keyword roles.
 */
final readonly class CostVocabulary
{
    /** The dictionaries a connector `and` may be filed under: the segmenter supplement's, or its successor. */
    private const CONNECTOR_DICTIONARIES = ['connectors', 'connector', 'segmenter'];
    private const AND = 'and';

    /**
     * @param list<VerbForm>                                    $verbs
     * @param array<string, list<array{pattern: string, id: string}>> $groups group => compiled forms
     * @param list<string>                                      $optional the markers of the `optional` fold
     * @param array<string, string>                             $symbols  printed DON!! symbol => its id
     * @param array<string, string>                             $roles    keyword id => role
     */
    public function __construct(
        public array $verbs,
        private array $groups,
        private array $optional,
        private array $symbols,
        private array $roles,
    ) {
    }

    /**
     * @param array<string, string> $roles     keyword id => role, from `keywords.json`
     * @param array<string, string> $kinds     zone id => kind, from `zones.json`
     * @param array<mixed>          $segmenter the decoded segmenter supplement of the language, `[]` when absent
     */
    public static function of(LexiconTable $table, array $roles, array $kinds, array $segmenter): self
    {
        $verbs = [];
        $groups = [];
        $symbols = [];
        foreach ($table->entries() as $entry) {
            $verb = $entry->dictionary === 'instructions'
                || ($entry->dictionary === 'keywords' && ($roles[$entry->id] ?? null) === 'instruction');
            foreach ($table->forms($entry) as $form) {
                if ($verb) {
                    $verbs[] = VerbForm::of($form, $table, $entry);
                    continue;
                }
                $group = self::groupOf($entry, $kinds);
                if ($group !== null) {
                    $groups[$group][] = ['pattern' => self::compile($form, $table, $entry), 'id' => $entry->id];
                }
                if ($entry->dictionary === 'don-symbols') {
                    $symbols[$form->text] = $entry->id;
                }
            }
        }
        $inLexicon = isset($groups[self::AND]);
        foreach ($inLexicon ? [] : self::supplement($segmenter) as [$entry, $form]) {
            $groups[self::AND][] = ['pattern' => self::compile($form, $table, $entry), 'id' => $entry->id];
        }

        return new self(VerbForm::marked($verbs), $groups, self::markers($table), $symbols, $roles);
    }

    /** A form compiled by the reference reading and anchored by `\G`. */
    public static function compile(LexiconForm $form, LexiconTable $table, LexiconEntry $entry): string
    {
        return '/\G' . substr(LexiconFormPattern::compile($form, $table, $entry), 1);
    }

    /**
     * The longest form of a group (`and`, `self`, `destination`, `modifier`, `duration`, `state`) at `$index`: the
     * index after it and the entry id, or `null`.
     *
     * @return array{int, string}|null
     */
    public function match(string $group, CostStream $stream, int $index): ?array
    {
        $best = null;
        foreach ($this->groups[$group] ?? [] as ['pattern' => $pattern, 'id' => $id]) {
            $end = $stream->match($pattern, $index);
            if ($end !== null && ($best === null || $end > $best[0])) {
                $best = [$end, $id];
            }
        }

        return $best;
    }

    /** The index after `you may` at `$index`, or `null`. */
    public function optional(CostStream $stream, int $index): ?int
    {
        $self = $this->match('self', $stream, $index);
        if ($self === null) {
            return null;
        }
        $marker = $stream->skipSpace($self[0]);
        $token = $stream->tokens[$marker] ?? null;
        if ($marker === $self[0] || $token === null || !\in_array($token->folded, $this->optional, true)) {
            return null;
        }

        return $marker + 1;
    }

    /** The `don-symbols.json` id a printed circled digit is a form of, or `null`. */
    public function symbol(string $printed): ?string
    {
        return $this->symbols[$printed] ?? null;
    }

    /** Whether a keyword id has the role `cost` in `keywords.json` (8.3.1.6). */
    public function isCostKeyword(?string $keyword): bool
    {
        return $keyword !== null && ($this->roles[$keyword] ?? null) === 'cost';
    }

    /** @param array<string, string> $kinds */
    private static function groupOf(LexiconEntry $entry, array $kinds): ?string
    {
        return match (true) {
            $entry->dictionary === 'selector' && $entry->id === 'self_player' => 'self',
            $entry->dictionary === 'zones' && ($kinds[$entry->id] ?? null) === 'direction'
                && $entry->id === 'destination' => 'destination',
            $entry->dictionary === 'modifiers' => 'modifier',
            $entry->dictionary === 'durations' => 'duration',
            $entry->dictionary === 'card-states' => 'state',
            \in_array($entry->dictionary, self::CONNECTOR_DICTIONARIES, true) && $entry->id === self::AND => self::AND,
            default => null,
        };
    }

    /**
     * The `and` entries of the segmenter supplement (`lexicon.{language}.segmenter.json`), read only while the
     * lexicon itself does not carry a connector `and`.
     *
     * @param array<mixed> $segmenter
     *
     * @return list<array{LexiconEntry, LexiconForm}>
     */
    private static function supplement(array $segmenter): array
    {
        $found = [];
        foreach (\is_array($segmenter['entries'] ?? null) ? $segmenter['entries'] : [] as $data) {
            if (!\is_array($data) || ($data['id'] ?? null) !== self::AND) {
                continue;
            }
            $entry = new LexiconEntry((string) ($data['dictionary'] ?? ''), self::AND);
            foreach (\is_array($data['forms'] ?? null) ? $data['forms'] : [] as $form) {
                $cards = array_values(array_map('strval', (array) ($form['cards'] ?? [])));
                $found[] = [$entry, new LexiconForm((string) $form['form'], $cards)];
            }
        }

        return $found;
    }

    /** @return list<string> the markers of the `optional` fold */
    private static function markers(LexiconTable $table): array
    {
        foreach ($table->folds as $fold) {
            if ($fold->id === 'optional') {
                return $fold->markers;
            }
        }

        return [];
    }
}
