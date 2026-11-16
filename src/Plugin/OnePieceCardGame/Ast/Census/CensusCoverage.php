<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census;

/**
 * **Which bytes of a line some family filed** (one-piece E4/0.2) — what makes « ce qui n'entre dans aucune forme »
 * a measure and not an impression. Every family marks the spans it read; what no family marked, once spaces and the
 * punctuation `. , ; :` are set aside, is the RESIDUE of the line.
 *
 * The share is counted in bytes of word characters (letters, digits, and any byte of a multi-byte character), not in
 * words: a span that cuts a word in two counts the part it covers.
 */
final class CensusCoverage
{
    private const NOT_WORD = " \t.,;:!?()•";

    /** @var array<int, true> */
    private array $covered = [];

    public function __construct(private readonly string $raw)
    {
    }

    public function mark(int $start, int $length): void
    {
        for ($byte = max(0, $start); $byte < min(\strlen($this->raw), $start + $length); ++$byte) {
            $this->covered[$byte] = true;
        }
    }

    public function isCovered(int $byte): bool
    {
        return isset($this->covered[$byte]);
    }

    /**
     * @return array{words: int, covered: int}
     */
    public function bytes(): array
    {
        $words = 0;
        $covered = 0;
        for ($byte = 0; $byte < \strlen($this->raw); ++$byte) {
            if (!str_contains(self::NOT_WORD, $this->raw[$byte])) {
                ++$words;
                $covered += isset($this->covered[$byte]) ? 1 : 0;
            }
        }

        return ['words' => $words, 'covered' => $covered];
    }

    /**
     * The runs of bytes no family marked, each trimmed of spaces and punctuation, those without a word character left
     * out — in the order of the line.
     *
     * @return list<string>
     */
    public function residue(): array
    {
        $fragments = [];
        $current = '';
        for ($byte = 0; $byte <= \strlen($this->raw); ++$byte) {
            if ($byte < \strlen($this->raw) && !isset($this->covered[$byte])) {
                $current .= $this->raw[$byte];
                continue;
            }
            $fragment = trim($current, self::NOT_WORD . '-');
            if ($fragment !== '' && preg_match('/[\p{L}\p{N}]/u', $fragment) === 1) {
                $fragments[] = $fragment;
            }
            $current = '';
        }

        return $fragments;
    }
}
