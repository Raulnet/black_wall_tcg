<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Reading;

/**
 * One place of a CardAst artifact the index reads — one-piece E8/2.1.
 *
 * `$kind` is `effect` (the effect itself: its windows, restrictions, keyword lines, keyword costs), `event` (the event
 * of a `When …` window), `condition` (a leaf of a condition tree), `cost` (an instruction of the effect's cost, 8.3.1)
 * `instruction` (an instruction of the effect, an option of a choice included) or `replaced` (what a replacement
 * effect replaces, 8.1.3.4 : « If this Character would be K.O.'d »). `$references` maps the id of every
 * target of the effect to its instruction, so that « reveal up to 1 {Elbaph} type card » finds the deck its
 * `refersTo` looks at.
 */
final readonly class OnePieceAstSpot
{
    public const string EFFECT = 'effect';
    public const string EVENT = 'event';
    public const string CONDITION = 'condition';
    public const string COST = 'cost';
    public const string INSTRUCTION = 'instruction';
    public const string REPLACED = 'replaced';

    /**
     * @param array<string, mixed>                $node
     * @param array<string, mixed>                $effect
     * @param array<string, array<string, mixed>> $references target id => its instruction
     * @param array<string, mixed>|null           $instruction the instruction a condition leaf belongs to
     */
    public function __construct(
        public string $section,
        public string $kind,
        public array $node,
        public array $effect,
        public array $references,
        public ?array $instruction = null,
    ) {
    }

    public function effectId(): string
    {
        return (string) ($this->effect['id'] ?? '');
    }

    public function nodeId(): string
    {
        return (string) ($this->node['id'] ?? $this->effectId());
    }

    /** The English text the node prints, or the effect's when the node carries none. */
    public function printed(): string
    {
        $source = $this->node['source'] ?? $this->effect['source'] ?? null;

        return \is_array($source) ? (string) ($source['text'] ?? '') : '';
    }

    /**
     * The instruction a target id belongs to, or null.
     *
     * @return array<string, mixed>|null
     */
    public function reference(mixed $id): ?array
    {
        return \is_string($id) ? $this->references[$id] ?? null : null;
    }
}
