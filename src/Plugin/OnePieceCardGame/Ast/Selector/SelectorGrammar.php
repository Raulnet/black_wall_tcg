<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;

/**
 * **What the selector parser needs of ONE language, built once** (one-piece E4/2.3): its compiled forms, the parts of
 * the dictionaries, and the coordinator of two values.
 *
 * **The coordinator is read off the lexicon, never written**: it is the one-word form of the connector `or`
 * (`connectors.json`). It joins two categories into a declared composition (`Leader or Stage cards`), two card names
 * into one `{any: […]}` value, and two types in a form that prints it (`{type} or {type} type`). A language whose
 * lexicon prints no such form has no coordinator, and neither reading is attempted.
 */
final readonly class SelectorGrammar
{
    /** The identifier, in `connectors.json`, of the connector that coordinates two values. */
    private const COORDINATOR = 'or';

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
        foreach ($this->forms->table->forms(new LexiconEntry('connectors', self::COORDINATOR)) as $form) {
            if (preg_match('/^\p{L}+$/u', $form->text) === 1) {
                return $form->text;
            }
        }

        return null;
    }
}
