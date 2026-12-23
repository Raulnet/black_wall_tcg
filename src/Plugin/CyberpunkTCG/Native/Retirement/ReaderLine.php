<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Retirement;

/** One dependency on the PHP engine, and the sheet of E12 that treats it — or why none does. */
final readonly class ReaderLine
{
    /**
     * @param int          $files  how many files the line stands for: one, except a line per directory
     * @param list<string> $sheets the sheets that treat it, by number; empty when none is declared
     * @param ?string      $gap    why no sheet treats it, when that is declared
     */
    public function __construct(
        public ReaderFamily $family,
        public string $name,
        public string $detail,
        public int $files,
        public array $sheets,
        public ?string $gap = null,
    ) {
    }

    /** Neither a sheet nor a declared gap: what the guard reddens on. */
    public function isUnassigned(): bool
    {
        return [] === $this->sheets && null === $this->gap;
    }

    public function sheet(): string
    {
        return match (true) {
            $this->isUnassigned() => '**sans fiche**',
            null !== $this->gap => 'trou',
            default => implode(', ', $this->sheets),
        };
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'family' => $this->family->value,
            'name' => $this->name,
            'detail' => $this->detail,
            'files' => $this->files,
            'sheets' => $this->sheets,
            'gap' => $this->gap,
        ];
    }
}
