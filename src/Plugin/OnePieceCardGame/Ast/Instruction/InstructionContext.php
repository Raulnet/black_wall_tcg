<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

/**
 * **Where a clause is read** (one-piece E4/2.4): the effect's identifier (`t1`), the rank its next instruction takes
 * (`t1.i{first}`), the section and its text (the positions of every `source` index it, in code points), the language,
 * and the selectors an anaphora may take up ({@see AnaphoraScope}). The parser returns the context the NEXT clause of
 * the same effect is read in ({@see ParsedClause::$next}).
 */
final readonly class InstructionContext
{
    private const SECTIONS = ['text' => 't', 'trigger' => 'g'];

    /**
     * @param array<string, mixed>|null $actor the actor of the last instruction of the clause before (E4/2.4.1)
     */
    public function __construct(
        public string $prefix,
        public string $section,
        public string $text,
        public string $language,
        public int $first = 0,
        public AnaphoraScope $scope = new AnaphoraScope(),
        public ?array $actor = null,
    ) {
        if (!isset(self::SECTIONS[$section]) || !str_starts_with($prefix, self::SECTIONS[$section])) {
            throw new \InvalidArgumentException("The prefix \"{$prefix}\" is not one of the section \"{$section}\".");
        }
    }

    /**
     * The context after `$read` more instructions, with the scope they leave and the actor of the last one (the
     * subject a conjugated verb after `and` elides, E4/2.4.1).
     *
     * @param array<string, mixed>|null $actor
     */
    public function next(int $read, AnaphoraScope $scope, ?array $actor = null): self
    {
        return new self(
            $this->prefix,
            $this->section,
            $this->text,
            $this->language,
            $this->first + $read,
            $scope,
            $actor,
        );
    }

    /** The context of an option of a list (`{instruction}.o{k}`), its scope the one before the list. */
    public function option(string $instruction, int $option): self
    {
        return new self("{$instruction}.o{$option}", $this->section, $this->text, $this->language, 0, $this->scope);
    }

    /** The identifier of the n-th instruction read in this context. */
    public function id(int $rank): string
    {
        return "{$this->prefix}.i" . ($this->first + $rank);
    }
}
