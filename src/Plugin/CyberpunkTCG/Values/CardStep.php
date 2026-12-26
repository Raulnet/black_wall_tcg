<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Values;

/**
 * One thing a card does, read from its CardAst or from its printed fields, with the facts {@see Mark} matches on
 * (cyberpunk E16/2.2).
 *
 * @phpstan-type Contingency array{kind: string, text: string}
 */
final readonly class CardStep
{
    /** What a step comes from: a way to use the card, the cost of an effect, a keyword line, a cost change, an effect. */
    public const array WAYS = ['played', 'sold', 'called', 'solo'];

    /**
     * @param array<string, list<string>> $facts       every fact of {@see StepFacts::NAMES} the step has
     * @param array<string, mixed>        $instruction the CardAst node, or the printed amounts of a way
     * @param array<string, mixed>        $on          what makes it happen, as the artifact writes it
     * @param list<Contingency>           $contingent  what it depends on
     * @param array<string, mixed>        $ability     the ability the instruction belongs to
     */
    public function __construct(
        public ?int $line,
        public string $text,
        public array $facts,
        public array $instruction,
        public array $on = [],
        public array $contingent = [],
        public array $ability = [],
    ) {
    }

    public function part(): string
    {
        return $this->facts['part'][0];
    }

    public function group(string $role): NounGroup
    {
        return NounGroup::of($this->instruction[$role] ?? null, $this->ability);
    }

    /** The player who does it: the one named, or the one the card belongs to. */
    public function actorSide(): string
    {
        $actor = $this->group('actor');

        return $actor->exists() ? $actor->side() : 'you';
    }
}
