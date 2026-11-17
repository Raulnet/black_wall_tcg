<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Coverage;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Resolve\Gap;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;

/**
 * ONE effect of a card the engine would not execute in full (fiche 4.2): which effect, where it opens, whose gap it is
 * (`ast` or `moteur`, never both), what is missing at the grain of the capability, the artefact node it was found on —
 * and, for a gap of the compiler, the text of that node, which is what the other session reads.
 */
#[Draft]
final readonly class Remainder
{
    /** @param list<string> $windows */
    public function __construct(
        public string $effect,
        public string $section,
        public array $windows,
        public string $cause,
        public string $missing,
        public ?string $node = null,
        public ?string $text = null,
    ) {
    }

    public static function of(CompiledEffect $effect, Gap $gap): self
    {
        $ast = EffectOutcome::CAUSE_AST === $gap->cause;

        return new self(
            $effect->id(),
            $effect->section,
            EffectReading::windows($effect),
            $gap->cause,
            $gap->missing,
            $gap->node,
            $ast ? self::text($effect->node->data, $gap->node ?? $effect->id()) : null,
        );
    }

    /** @return array<string, string|list<string>> */
    public function toArray(): array
    {
        return array_filter([
            'effect' => $this->effect,
            'section' => $this->section,
            'windows' => $this->windows,
            'cause' => $this->cause,
            'missing' => $this->missing,
            'node' => $this->node,
            'text' => $this->text,
        ], static fn (string|array|null $value): bool => null !== $value);
    }

    /**
     * The source text of the node `$id` in an effect's tree, searched depth first.
     *
     * @param array<mixed> $data
     */
    private static function text(array $data, string $id): ?string
    {
        if ($id === ($data['id'] ?? null)) {
            return (new Node($data))->node('source')?->string('text');
        }
        foreach ($data as $value) {
            $found = is_array($value) ? self::text($value, $id) : null;
            if (null !== $found) {
                return $found;
            }
        }

        return null;
    }
}
