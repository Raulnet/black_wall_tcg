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
 * lexicon prints no such form has no coordinator, and neither reading is attempted. The CONJUNCTION is read the same
 * way, off the connector `and`: between two complements, both filters are required (E4/2.3.1).
 */
final readonly class SelectorGrammar
{
    /** The identifier, in `connectors.json`, of the connector that coordinates two values. */
    private const COORDINATOR = 'or';

    /** The identifier, in `connectors.json`, of the connector that joins two required filters (E4/2.3.1). */
    private const CONJUNCTION = 'and';

    /** The `listed` fold of the lexicon whose forms are a verb's past participle (`revealed`, E4/2.3.2). */
    public const PARTICIPLE = 'past_participle';

    /** The `listed` fold of the lexicon whose forms are a category's plural (`Characters`, E4/2.3.2). */
    public const PLURAL = 'plural';

    public ?string $coordinator;

    /** The one-word form of the connector `and`: between two complements, both filters are required. */
    public ?string $conjunction;

    public function __construct(
        public SelectorForms $forms,
        public SelectorVocabulary $vocabulary,
    ) {
        $this->coordinator = $this->readConnector(self::COORDINATOR);
        $this->conjunction = $this->readConnector(self::CONJUNCTION);
    }

    /**
     * Whether a form is the ELLIPTIC one of its entry: another form of the same entry prints it, then more words
     * (`other` against `other than`). The full form takes what follows as its value (`other than [Nami]`); the
     * elliptic one qualifies the head that follows (`other [Nami]`: another card named so) — E4/2.3.1.
     */
    public function isElliptic(FormMatch $match): bool
    {
        foreach ($this->forms->table->forms($match->entry) as $form) {
            if (str_starts_with($form->text, $match->form->text . ' ')) {
                return true;
            }
        }

        return false;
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
     * colour, `{attribute} attribute`), a state (`rested`), `other`, or a form that prints its entry's negation
     * (`monocolored`, lexicon 1.26).
     */
    public function isEpithet(LexiconForm $form, LexiconEntry $entry): bool
    {
        return $entry->dictionary === 'card-states' || $entry->id === 'other_than' || $form->negated
            || $this->opensOnValue($form);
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

    /**
     * Whether a form ENDS on its number (`{n}`, `up to {n}`, `a total of {n}`): a comparator printed right after it
     * compares that number (`a total of 5 or less Life cards`, E4/2.3.2) — not after `{n} of`, whose number the group
     * that follows completes.
     */
    public function endsOnNumber(LexiconForm $form): bool
    {
        $segments = $form->segments($this->forms->table->variableNames());

        return $segments !== [] && end($segments)->variable !== null;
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

    private function readConnector(string $id): ?string
    {
        foreach ($this->forms->table->forms(new LexiconEntry('connectors', $id)) as $form) {
            if (preg_match('/^\p{L}+$/u', $form->text) === 1) {
                return $form->text;
            }
        }

        return null;
    }
}
