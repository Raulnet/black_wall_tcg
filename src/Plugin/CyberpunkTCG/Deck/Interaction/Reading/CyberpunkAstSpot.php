<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Reading;

/**
 * One node of a CardAst, with where it sits — cyberpunk E5/2.9: the field that holds it (`target`, `actor`,
 * `subject`, `object`…), the node that holds it, the verb of the instruction it belongs to, and its line.
 */
final readonly class CyberpunkAstSpot
{
    /**
     * @param array<mixed>      $node
     * @param array<mixed>|null $parent
     * @param array<mixed>      $line
     * @param array<mixed>      $lines every line of the card
     */
    public function __construct(
        public array $node,
        public ?string $field,
        public ?array $parent,
        public ?string $verb,
        public array $line,
        public array $lines = [],
    ) {
    }

    /** The node's printed text, or the closest text above it. */
    public function printed(): string
    {
        foreach ([$this->node, $this->parent ?? []] as $node) {
            if (\is_string($node['text'] ?? null)) {
                return $node['text'];
            }
        }

        return \is_string($this->line['text'] ?? null) ? $this->line['text'] : '';
    }

    /** Whether the node is the object of an `is` or `becomes` condition, read from the condition itself. */
    public function isConditionObject(): bool
    {
        return 'object' === $this->field && \in_array($this->parent['test'] ?? null, ['is', 'becomes', 'has'], true);
    }

    /** Whether one of the card's lines holds an instruction of this verb. */
    public function cardDoes(string $verb): bool
    {
        return self::holds($this->lines, $verb);
    }

    private static function holds(mixed $node, string $verb): bool
    {
        if (!\is_array($node)) {
            return false;
        }
        if ('instruction' === ($node['kind'] ?? null) && $verb === ($node['verb'] ?? null)) {
            return true;
        }
        foreach ($node as $child) {
            if (self::holds($child, $verb)) {
                return true;
            }
        }

        return false;
    }
}
