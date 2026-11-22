<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconFormPattern;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconTable;
use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **What the instruction and cost parsers read of a language** (one-piece E4/2.5, extended by E4/2.4,
 * `document/ast/instruction.md#vocabulaire`): every printed form they look for, compiled by the reference reading of
 * the notation ({@see LexiconFormPattern}) and anchored by `\G`.
 *
 * **No word of a language is written here.** The verbs are the forms of `instructions` and of the keywords of role
 * `instruction` (`K.O.`, `trash`); a verb form with a `{selector}` gap is cut into the part before the gap and the
 * part after it. The predicates, modifiers, durations, phases and card states are their dictionaries' forms; `you may`
 * is a form of `selector:self_player` followed by a marker of the `optional` fold; the connectors are the entries of
 * `connectors.json`; the indefinite article is `selector:indefinite`; the negation of a predicate and the `next` of a
 * phase are the markers of the `read` folds `predicate_negation` and `next` (E4/1.4.2). What is written here is dictionary identifiers,
 * keyword roles and the names of the groups the readers ask for.
 */
final readonly class InstructionVocabulary
{
    private const CONNECTORS = ['and', 'or', 'if', 'then', 'unless', 'until'];

    /** The comparators a comparison of two counts reads (`selector.json`, schema 1.8). */
    private const COMPARATORS = ['or_less', 'or_more', 'equal'];

    /** The keywords that say whose turn it is (10.2.11.1, 10.2.12.1): a condition leaf's `turn` (schema 1.8). */
    private const TURNS = ['your_turn', 'opponents_turn'];

    /**
     * The `read` folds whose markers a reader asks for as a group (E4/1.4.2): the negation of a predicate (a condition
     * leaf's `negated`), the next occurrence of a phase (`PhaseRef.next`) and the obligation an instruction carries
     * when no « may » is printed (8.1.2, E4/5.1.9), and the `either` that announces two subjects joined by `or`
     * (E4/5.1.12), and the `of` that names the cards whose effects a cause is (E4/5.1.14), and the `only` of « you only
     * have Characters … » (E4/5.1.15), and the `a total of` of « you have a total of 2 or more given DON!! cards »
     * (E4/5.1.16). The fold id => the group's name.
     */
    private const MARKER_GROUPS = ['predicate_negation' => 'negation', 'next' => 'next', 'obligation' => 'obligation',
        'either' => 'either', 'effect_possessor' => 'effect_possessor', 'only' => 'only',
        'total' => 'total'];

    /**
     * @param list<VerbForm>                                           $verbs
     * @param array<string, list<array{pattern: string, id: string, value?: ?int}>> $groups   group => compiled forms
     * @param list<string>                                             $optional the markers of the `optional` fold
     * @param array<string, string>                                    $symbols  printed DON!! symbol => its id
     * @param array<string, string>                                    $roles    keyword id => role
     * @param array<string, string>                                    $signs    modifier id => `+` or `-`
     * @param array<string, string>                                    $attributes printed attribute => its id
     */
    public function __construct(
        public array $verbs,
        private array $groups,
        private array $optional,
        private array $symbols,
        private array $roles,
        private array $signs = [],
        private array $attributes = [],
    ) {
    }

    /** The vocabulary of a language, its roles, zone kinds and modifier signs read from the dictionaries. */
    public static function fromDirectory(LexiconTable $table, string $directory): self
    {
        $roles = [];
        foreach (self::json($directory, 'keywords.json')['keywords'] ?? [] as $keyword) {
            $roles[(string) $keyword['id']] = (string) $keyword['role'];
        }
        $kinds = [];
        foreach (self::json($directory, 'zones.json')['zones'] ?? [] as $zone) {
            $kinds[(string) $zone['id']] = (string) $zone['kind'];
        }
        $signs = [];
        foreach (self::json($directory, 'modifiers.json')['modifiers'] ?? [] as $modifier) {
            $signs[(string) $modifier['id']] = (string) $modifier['sign'];
        }
        $deferrable = [];
        foreach (self::json($directory, 'windows.json')['windows'] ?? [] as $window) {
            if (($window['parameter'] ?? null) === null) {
                $deferrable[] = (string) $window['id'];
            }
        }

        return self::of($table, $roles, $kinds, $signs, $deferrable);
    }

    /**
     * @param array<string, string> $roles keyword id => role, from `keywords.json`
     * @param array<string, string> $kinds zone id => kind, from `zones.json`
     * @param array<string, string> $signs modifier id => sign, from `modifiers.json`
     * @param list<string>          $deferrable the windows of `windows.json` that read no phase: what may open a
     *                                          DEFERRED instruction (`window`, schema 1.8)
     */
    public static function of(
        LexiconTable $table,
        array $roles,
        array $kinds,
        array $signs = [],
        array $deferrable = [],
    ): self {
        $verbs = [];
        $groups = [];
        $symbols = [];
        foreach ($table->entries() as $entry) {
            $verb = $entry->dictionary === 'instructions'
                || ($entry->dictionary === 'keywords' && ($roles[$entry->id] ?? null) === 'instruction');
            foreach ($table->forms($entry) as $form) {
                if ($form->characteristic) {
                    $groups['characteristic'][] = ['pattern' => self::compile($form, $table, $entry), 'id' => $entry->id];
                    continue;
                }
                if ($entry->dictionary === 'keywords' && $form->longForm) {
                    $groups['long_form'][] = ['pattern' => self::compile($form, $table, $entry), 'id' => $entry->id];
                    continue;
                }
                if ($verb) {
                    $verbs[] = VerbForm::of($form, $table, $entry);
                    continue;
                }
                $group = $entry->dictionary === 'windows'
                    ? (\in_array($entry->id, $deferrable, true) ? 'window' : null) : self::groupOf($entry, $kinds);
                if ($group !== null) {
                    $groups[$group][] = ['pattern' => self::compile($form, $table, $entry), 'id' => $entry->id,
                        'value' => $form->value];
                }
                if ($entry->dictionary === 'don-symbols') {
                    $symbols[$form->text] = $entry->id;
                }
            }
        }

        foreach ($table->folds as $fold) {
            $group = self::MARKER_GROUPS[$fold->id] ?? null;
            foreach ($group === null ? [] : $fold->markers as $marker) {
                $pattern = self::compile(new LexiconForm($marker, []), $table, new LexiconEntry('', $fold->id));
                $groups[$group][] = ['pattern' => $pattern, 'id' => $fold->id];
            }
        }

        $attributes = array_map('strval', $table->variables['attribute']->values ?? []);

        return new self(VerbForm::marked($verbs), $groups, self::markers($table), $symbols, $roles, $signs, $attributes);
    }

    /** A form compiled by the reference reading and anchored by `\G`. */
    public static function compile(LexiconForm $form, LexiconTable $table, LexiconEntry $entry): string
    {
        return '/\G' . substr(LexiconFormPattern::compile($form, $table, $entry), 1);
    }

    /**
     * The longest form of a group (`and`, `or`, `if`, `then`, `self`, `destination`, `direction`, `modifier`,
     * `duration`, `state`, `predicate`, `phase`, `cause`, `indefinite`, the `values` entries — `count`, `for_every`,
     * `additional`, `also` —, `circumstance`, `unless`, `until`, `window` — a window of no phase, schema 1.8 —, `turn` — the keywords of whose turn it is, schema 1.8 —, `long_form` — the long forms of a keyword, ADR 0221 —, and the
     * markers `negation` and `next`) at `$index`: the index after it and the entry id — and, third, the number the
     * form itself carries when it carries one (`it is your second turn`: 2, schema 1.9) —, or `null`.
     *
     * @return array{0: int, 1: string, 2?: int}|null
     */
    public function match(string $group, TokenSpan $stream, int $index): ?array
    {
        $best = null;
        foreach ($this->groups[$group] ?? [] as $form) {
            $end = $stream->match($form['pattern'], $index);
            if ($end !== null && ($best === null || $end > $best[0])) {
                $best = isset($form['value']) ? [$end, $form['id'], $form['value']] : [$end, $form['id']];
            }
        }

        return $best;
    }

    /** The id of the attribute a token prints between chevrons (`<Slash>`: `tranche`, 2.5), or `null`. */
    public function attribute(?Token $token): ?string
    {
        return $token === null || $token->kind !== TokenKind::Attribute
            ? null : ($this->attributes[$token->inner ?? $token->text] ?? null);
    }

    /**
     * The number a form prints in its own text (`deal {n} damage`, `take {n} damage`, schema 1.9): the value of the one
     * number token between `$from` and `$to`, or `null` when the form prints none.
     */
    public function amount(TokenSpan $stream, int $from, int $to): ?int
    {
        foreach (\array_slice($stream->tokens, $from, $to - $from) as $token) {
            if ($token->kind === TokenKind::Number && $token->value !== null) {
                return $token->value;
            }
        }

        return null;
    }

    /**
     * Whether a whole printed text is one form of a group (`each`: the quantity a prohibition reads, E4/2.4.3) — the
     * lexicon's ambiguity `any` (`any_number` or `each`) is told by the predicate, never by this text alone.
     */
    public function spells(string $group, string $text): bool
    {
        foreach ($this->groups[$group] ?? [] as ['pattern' => $pattern]) {
            if (preg_match($pattern, $text, $match) === 1 && $match[0] === $text) {
                return true;
            }
        }

        return false;
    }

    /** Whether the token at `$index` is a marker of the `optional` fold (« may »), printed after another subject. */
    public function marksOption(TokenSpan $stream, int $index): bool
    {
        return \in_array($stream->tokens[$index]->folded ?? null, $this->optional, true);
    }

    /** The index after `you may` at `$index`, or `null`. */
    public function optional(TokenSpan $stream, int $index): ?int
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
        return $this->hasRole($keyword, 'cost');
    }

    /** Whether a keyword id has a role in `keywords.json` (`effect_keyword` for what `gains` gives). */
    public function hasRole(?string $keyword, string $role): bool
    {
        return $keyword !== null && ($this->roles[$keyword] ?? null) === $role;
    }

    /** Whether a signed value agrees with the sign `modifiers.json` gives its modifier (`power_decrease` is `-`). */
    public function agrees(string $modifier, int $value): bool
    {
        $sign = $this->signs[$modifier] ?? null;

        return $sign === null || ($sign === '-' ? $value < 0 : $value > 0);
    }

    /** @param array<string, string> $kinds */
    private static function groupOf(LexiconEntry $entry, array $kinds): ?string
    {
        $kind = $entry->dictionary === 'zones' ? ($kinds[$entry->id] ?? null) : null;

        return match (true) {
            $entry->dictionary === 'selector' && $entry->id === 'self_player' => 'self',
            $entry->dictionary === 'selector' && $entry->id === 'indefinite' => 'indefinite',
            $kind === 'direction' && $entry->id === 'destination' => 'destination',
            $kind === 'direction' => 'direction',
            $kind === 'zone' => 'zone',
            $entry->dictionary === 'modifiers' => 'modifier',
            $entry->dictionary === 'durations' => 'duration',
            $entry->dictionary === 'circumstances' => 'circumstance',
            $entry->dictionary === 'selector' && $entry->id === 'each' => 'each',
            $entry->dictionary === 'selector' && $entry->id === 'attribute' => 'attribute',
            $entry->dictionary === 'selector' && \in_array($entry->id, self::COMPARATORS, true) => 'comparator',
            $entry->dictionary === 'card-states' => 'state',
            $entry->dictionary === 'predicates' => 'predicate',
            $entry->dictionary === 'phases' => 'phase',
            $entry->dictionary === 'causes' => 'cause',
            $entry->dictionary === 'values' => $entry->id,
            $entry->dictionary === 'connectors' && \in_array($entry->id, self::CONNECTORS, true) => $entry->id,
            $entry->dictionary === 'keywords' && \in_array($entry->id, self::TURNS, true) => 'turn',
            default => null,
        };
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

    /** @return array<mixed> */
    private static function json(string $directory, string $file): array
    {
        $decoded = json_decode((string) file_get_contents($directory . '/' . $file), true);

        return \is_array($decoded) ? $decoded : [];
    }
}
