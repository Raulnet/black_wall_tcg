<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;

/**
 * **A selector being read, part after part** (one-piece E4/2.3): what each stage of {@see OnePieceSelectorParser}
 * found so far, and the index of the last token of the node. Mutable on purpose and private to the parser: a
 * {@see ParsedSelector} is what leaves it.
 */
final class SelectorDraft
{
    /**
     * @var array{quantity: string, value: ?int, comparator: ?string, implicit: bool,
     *            source: array{text: string, start: int, end: int}|null}|null `source` null only implicit (`chosen`)
     */
    public ?array $quantity = null;

    public ?LexiconForm $quantityForm = null;

    public ?string $owner = null;

    /** @var list<string> */
    public array $categories = [];

    /** @var list<array<string, mixed>> */
    public array $filters = [];

    /** @var array<string, mixed>|null the location zone, in the node */
    public ?array $zone = null;

    /** @var list<array{text: string, start: int, end: int}> */
    public array $skipped = [];

    public bool $resolved = true;

    public bool $possessive = false;

    /**
     * @var array{keyword: ?string, plain: bool, resolved: bool, possessor: array{text: string, start: int, end: int},
     *            source: array{text: string, start: int, end: int}}|null the EFFECT the group possesses (E4/2.4.2)
     */
    public ?array $effect = null;

    /** A card name stands as the head of the group, with no category printed (`up to 1 [Enel] with a cost of 7`). */
    public bool $headless = false;

    /** @var list<LexiconEntry> */
    public array $candidates = [];

    /** @var array{verb: string, source: array{text: string, start: int, end: int}}|null an anaphora's participle */
    public ?array $participle = null;

    /** An epithet alternative holds a card name (`[Megalo] or {Neptunian} type cards`): only `card` may follow it. */
    public bool $namedAlternative = false;

    /**
     * Whether an alternative of the epithets was read across the CONJUNCTION under `all` (« all of your [A] and [B]
     * Characters », ADR 0268): the category printed once after it describes every branch.
     */
    public bool $conjoined = false;

    /** The category is printed twice around the coordinator: how many filters stand before the first (E4/2.3.2). */
    public ?int $repeated = null;

    /** The identifier of the node, which a `CardValue` read inside it is named after (null: a filter read alone). */
    public ?string $id = null;

    /** How many `CardValue` groups were read inside this one (`.of`, `.of2`…). */
    public int $values = 0;

    /** Whether the category was read in its plural form (`Characters`, `Leader or Character cards`). */
    public bool $plural = false;

    /** The last token of the node; the group consumes up to {@see self::$consumedTo}, a detached zone included. */
    public int $last;

    public int $consumedTo;

    /** @var array<string, mixed>|null a `source` or `destination` zone, set beside the node */
    public ?array $detachedZone = null;

    public ?string $direction = null;

    /**
     * @var array{card: string, event: null, source: array{text: string, start: int, end: int}}|null the card of a
     *     battle the group designates (`Selector.battle`, schema 1.10), read by {@see BattleCard}
     */
    public ?array $battle = null;

    public function __construct(public readonly int $first)
    {
        $this->last = $first - 1;
        $this->consumedTo = $first - 1;
    }

    /** Whether nothing has been read yet. */
    public function isEmpty(): bool
    {
        return $this->quantity === null && $this->owner === null && $this->filters === [];
    }

    public function reach(int $last): void
    {
        $this->last = max($this->last, $last);
        $this->consumedTo = max($this->consumedTo, $last);
    }
}
