<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Lexicon;

/**
 * **The lexicon of ONE language, as tables** (one-piece E4/1.4): form → candidate entries, entry → forms. Read-only;
 * it reads no card text (that is the lexer, E4/2.1).
 *
 * A form is keyed by its text in the notation (`up to {n}`). Its candidates are every entry that lists it: one, or
 * several when the language file DECLARES the form ambiguous ({@see LexiconAmbiguity}) — the lexicon test refuses a
 * form shared by two entries without that declaration, so a form with several candidates is never an accident.
 */
final readonly class LexiconTable
{
    /**
     * @param array<string, LexiconVariable>                         $variables   name => variable
     * @param list<LexiconFold>                                       $folds
     * @param array<string, array{LexiconEntry, list<LexiconForm>}> $entries     entry key => entry and its forms
     * @param array<string, LexiconAmbiguity>                         $ambiguities form => declaration
     * @param list<LexiconUnprinted>                                  $unprinted
     */
    public function __construct(
        public string $language,
        public array $variables,
        public array $folds,
        private array $entries,
        public array $ambiguities,
        public array $unprinted,
    ) {
    }

    /** @return list<LexiconEntry> every entry that has at least one form, in file order */
    public function entries(): array
    {
        return array_values(array_map(static fn (array $pair): LexiconEntry => $pair[0], $this->entries));
    }

    /** @return list<LexiconForm> the forms of an entry, in file order; empty when the lexicon lists none */
    public function forms(LexiconEntry $entry): array
    {
        return $this->entries[$entry->key()][1] ?? [];
    }

    /** @return list<LexiconEntry> the entries a form leads to; empty for a form the lexicon does not list */
    public function candidates(string $form): array
    {
        return $this->table()[$form] ?? [];
    }

    /**
     * The whole table, form → candidates, forms in file order.
     *
     * @return array<string, list<LexiconEntry>>
     */
    public function table(): array
    {
        $table = [];
        foreach ($this->entries as [$entry, $forms]) {
            foreach ($forms as $form) {
                $table[$form->text][] = $entry;
            }
        }

        return $table;
    }

    /**
     * The forms of ONE dictionary's entries, each with ALL its candidates — an ambiguity across two dictionaries stays
     * visible from either side.
     *
     * @return array<string, list<LexiconEntry>>
     */
    public function byDictionary(string $dictionary): array
    {
        $table = $this->table();

        return array_filter(
            $table,
            static function (array $candidates) use ($dictionary): bool {
                foreach ($candidates as $entry) {
                    if ($entry->dictionary === $dictionary) {
                        return true;
                    }
                }

                return false;
            },
        );
    }

    /** @return list<string> the variable names the notation accepts in this language */
    public function variableNames(): array
    {
        return array_keys($this->variables);
    }
}
