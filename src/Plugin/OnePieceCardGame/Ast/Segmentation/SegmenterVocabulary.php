<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Segmentation;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconFormPattern;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconTable;
use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **What the segmenter reads of a language** (one-piece E4/2.2): every printed form it looks for, compiled by the
 * reference reading of the notation ({@see LexiconFormPattern}), and the role of each keyword (`keywords.json`).
 *
 * **No word of a language is written here.** The forms come from the lexicon of the language
 * (`lexicon.{language}.json`: windows, `instead`, the verbs, `you`, the `optional` fold's `may`, the unbracketed
 * validity conditions, the abbreviations ending in a period, and the entries of `connectors.json` — `then`, `if`,
 * `and`, `or`, `according_to_rules`, each a group named by its identifier). What is written here is dictionary
 * identifiers and keyword roles.
 */
final readonly class SegmenterVocabulary
{
    public const THEN = 'then';
    public const IF = 'if';
    public const AND = 'and';
    public const OR = 'or';
    public const ACCORDING = 'according_to_rules';
    public const WINDOW = 'window';
    public const REPLACEMENT = 'replacement';
    public const VERB = 'verb';
    public const SELF = 'self';
    public const RESTRICTION = 'restriction';
    /** The marker closing a cost printed without a colon (`connectors.json`, E4/5.1.30). */
    public const ACTIVATION = 'activation';

    public const HEADER_ROLES = ['automatic_window', 'activation_window', 'validity_condition', 'effect_keyword'];

    /**
     * @param array<string, string>                                  $roles         keyword id => role
     * @param array<string, list<array{pattern: string, id: string}>> $groups        group => compiled forms
     * @param list<string>                                           $optional      the markers of the `optional` fold
     * @param list<string>                                           $abbreviations forms of one word ending in `.`
     */
    public function __construct(
        private array $roles,
        private array $groups,
        private array $optional,
        private array $abbreviations,
        public ?string $donSymbol,
    ) {
    }

    /** @param array<string, string> $roles keyword id => role, from `keywords.json` */
    public static function of(LexiconTable $table, array $roles): self
    {
        $groups = [];
        $compile = static function (string $group, LexiconEntry $entry, LexiconForm $form) use (
            &$groups,
            $table,
        ): void {
            $pattern = LexiconFormPattern::compile($form, $table, $entry);
            $groups[$group][] = ['pattern' => '/\G' . substr($pattern, 1), 'id' => $entry->id];
        };
        foreach ($table->entries() as $entry) {
            foreach (self::groupsOf($entry, $roles, $table) as $group) {
                foreach ($table->forms($entry) as $form) {
                    if ($group !== self::RESTRICTION || !str_starts_with($form->text, '[')) {
                        $compile($group, $entry, $form);
                    }
                }
            }
        }

        return new self(
            $roles,
            $groups,
            self::foldWords($table, 'optional', 'markers'),
            self::abbreviations($table),
            self::donSymbol($table),
        );
    }

    /** The role of a keyword (`automatic_window`, `effect_keyword`…), or `null` for an unknown id. */
    public function role(?string $keyword): ?string
    {
        return $keyword === null ? null : $this->roles[$keyword] ?? null;
    }

    /**
     * The longest form of a group matching at token `$index`: the index after it and the entry id, or `null`.
     *
     * @return array{int, string}|null
     */
    public function match(string $group, TokenStream $stream, int $index): ?array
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

    /** The index after `you may` (a form of `selector:self_player`, a marker of the `optional` fold), or `null`. */
    public function optional(TokenStream $stream, int $index): ?int
    {
        $self = $this->match(self::SELF, $stream, $index);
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

    /** Whether this period is the end of an abbreviation the lexicon prints (`K.O.`), not the end of a sentence. */
    public function abbreviates(?Token $word, Token $period): bool
    {
        return $word !== null && $word->kind === TokenKind::Word && $word->end === $period->start
            && \in_array($word->folded . $period->folded, $this->abbreviations, true);
    }

    /** Whether a token opens an option of a list: a bullet — the lexer reads as one the dash printed in its place. */
    public function optionMarker(Token $token): bool
    {
        return $token->kind === TokenKind::Bullet;
    }

    /**
     * @param array<string, string> $roles
     *
     * @return list<string> the groups an entry of the lexicon feeds
     */
    private static function groupsOf(LexiconEntry $entry, array $roles, LexiconTable $table): array
    {
        return match (true) {
            $entry->dictionary === 'connectors' => [$entry->id],
            $entry->dictionary === 'windows' => [self::WINDOW],
            $entry->dictionary === 'effect-categories' && $entry->id === 'replacement' => [self::REPLACEMENT],
            $entry->dictionary === 'instructions' => [self::VERB],
            $entry->dictionary === 'selector' && $entry->id === 'self_player' => [self::SELF],
            $entry->dictionary === 'keywords' && ($roles[$entry->id] ?? null) === 'instruction' => [self::VERB],
            $entry->dictionary === 'keywords' && ($roles[$entry->id] ?? null) === 'validity_condition'
                => [self::RESTRICTION],
            default => [],
        };
    }

    /** @return list<string> the markers of one fold */
    private static function foldWords(LexiconTable $table, string $id, string $field): array
    {
        foreach ($table->folds as $fold) {
            if ($fold->id === $id) {
                return $fold->{$field};
            }
        }

        return [];
    }

    /** @return list<string> the forms printed as one word ending in a period (`K.O.`) */
    private static function abbreviations(LexiconTable $table): array
    {
        $forms = [];
        foreach (array_keys($table->table()) as $form) {
            if (str_ends_with($form, '.') && !str_contains($form, ' ') && !str_contains($form, '{')) {
                $forms[] = $form;
            }
        }

        return $forms;
    }

    /** The id of the `don-symbols` entry, which a circled digit is a form of. */
    private static function donSymbol(LexiconTable $table): ?string
    {
        foreach ($table->entries() as $entry) {
            if ($entry->dictionary === 'don-symbols') {
                return $entry->id;
            }
        }

        return null;
    }
}
