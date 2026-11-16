<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;

/**
 * **What the selector parser needs of ONE language, built once** (one-piece E4/2.3): its compiled forms, the parts of
 * the dictionaries, and the coordinator of two values.
 *
 * **The coordinator is read off the lexicon, never written**: it is the printed word the `selector:type` form
 * `{type} … {type} type` prints between its two values (`{type} or {type} type` gives `or`). It joins two categories
 * into a declared composition (`Leader or Stage cards`) and two card names into one `{any: […]}` value. A language
 * whose lexicon prints no such form has no coordinator, and neither reading is attempted.
 */
final readonly class SelectorGrammar
{
    public ?string $coordinator;

    public function __construct(
        public SelectorForms $forms,
        public SelectorVocabulary $vocabulary,
    ) {
        $this->coordinator = $this->readCoordinator();
    }

    /** @return list<string> the entry keys of a part */
    public function keys(string $part): array
    {
        return $this->vocabulary->keys($part);
    }

    /** The dictionary id of an entry. */
    public static function id(FormMatch|LexiconEntry $of): string
    {
        return $of instanceof FormMatch ? $of->entry->id : $of->id;
    }

    /**
     * A filter form read BEFORE the category, as an epithet: one that opens on a value (`{type} type`, `{name}`, a
     * colour, `{attribute} attribute`), a state (`rested`), or `other`.
     */
    public function isEpithet(LexiconForm $form, LexiconEntry $entry): bool
    {
        return $entry->dictionary === 'card-states' || $entry->id === 'other_than' || $this->opensOnValue($form);
    }

    /**
     * A filter form read AFTER the category: one that opens on a printed word (`with a cost of`, `other than`,
     * `Counter`) — never a state, which after a category belongs to the instruction (`set … as active`).
     */
    public function isComplement(LexiconForm $form, LexiconEntry $entry): bool
    {
        return $entry->dictionary !== 'card-states' && !$this->opensOnValue($form);
    }

    /** Whether a form is the bare number `{n}`, with nothing printed around it. */
    public function isBareNumber(LexiconForm $form): bool
    {
        $segments = $form->segments($this->forms->table->variableNames());

        return \count($segments) === 1 && $segments[0]->variable !== null;
    }

    /** Whether a form prints the coordinator between two values (`{type} or {type} type`, not `both … and …`). */
    public function coordinates(LexiconForm $form): bool
    {
        if ($this->coordinator === null) {
            return false;
        }
        foreach ($form->segments($this->forms->table->variableNames()) as $segment) {
            if ($segment->variable === null && !$segment->space && $segment->text === $this->coordinator) {
                return true;
            }
        }

        return false;
    }

    private function opensOnValue(LexiconForm $form): bool
    {
        $segments = $form->segments($this->forms->table->variableNames());

        return $segments !== [] && $segments[0]->variable !== null;
    }

    private function readCoordinator(): ?string
    {
        $table = $this->forms->table;
        foreach ($table->forms(new LexiconEntry('selector', 'type')) as $form) {
            $segments = array_values(array_filter(
                $form->segments($table->variableNames()),
                static fn ($segment): bool => !$segment->space,
            ));
            if (\count($segments) >= 3 && $segments[0]->variable === 'type' && $segments[2]->variable === 'type'
                && $segments[1]->variable === null && preg_match('/^\p{L}+$/u', $segments[1]->text) === 1) {
                return $segments[1]->text;
            }
        }

        return null;
    }
}
