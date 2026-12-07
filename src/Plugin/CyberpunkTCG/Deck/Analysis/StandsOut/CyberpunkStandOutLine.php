<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\StandsOut;

/**
 * One line of « What stands out » — cyberpunk E6/2.1 (ADR 0635, 0636): a fact, never a verdict.
 *
 * Its title and subtitle are English plain text, escaped by whoever renders them; `$facts` carries the served values
 * the two sentences were written from, so a screen can draw them otherwise without re-reading the analysis.
 */
final readonly class CyberpunkStandOutLine
{
    /** @param array<string, mixed> $facts */
    public function __construct(
        public CyberpunkStandOutKind $kind,
        public string $title,
        public string $subtitle,
        public CyberpunkStandOutFamily $family,
        public array $facts = [],
    ) {
    }

    public function mark(): string
    {
        return $this->kind->mark();
    }

    /**
     * @return array{
     *     kind: string, mark: string, title: string, subtitle: string, family: string, facts: array<string, mixed>
     * }
     */
    public function toArray(): array
    {
        return [
            'kind' => $this->kind->value,
            'mark' => $this->mark(),
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'family' => $this->family->value,
            'facts' => $this->facts,
        ];
    }

    /** A served number as it reads: an integral float without its fraction (`25.0` → `25`). */
    public static function number(int|float $value): string
    {
        if (\is_int($value) || floor($value) === $value) {
            return (string) (int) $value;
        }

        return rtrim(rtrim(\sprintf('%.3F', $value), '0'), '.');
    }

    /**
     * Words joined as a sentence lists them: `a`, `a and b`, `a, b and c`.
     *
     * @param list<string> $words
     */
    public static function enumerate(array $words): string
    {
        $last = array_pop($words);

        return [] === $words ? (string) $last : implode(', ', $words).' and '.$last;
    }
}
