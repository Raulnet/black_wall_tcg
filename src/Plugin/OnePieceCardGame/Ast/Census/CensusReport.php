<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census;

/**
 * **What the census measured** (one-piece E4/0.2): the synthesis, every family with its forms (filed and rejected) and
 * its coverage curve, the numbers whose printings diverge, and a sample of texts with what was not filed in them.
 *
 * The rows of every family are all kept; {@see self::toArray()} cuts them to `$limit` per family (0 = all) and to one
 * family when asked, and that cut is the only thing the options change — the counts stay those of the whole corpus.
 */
final readonly class CensusReport
{
    public const STEPS = [5, 10, 20, 50, 0];

    /**
     * @param array<string, mixed>                $synthesis
     * @param array<string, array<string, mixed>> $families
     * @param list<CensusDivergence>              $divergences
     * @param list<array<string, mixed>>          $sample
     */
    public function __construct(
        public array $synthesis,
        public array $families,
        public array $divergences,
        public array $sample,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(?CensusFamily $only = null, int $limit = 0): array
    {
        $families = [];
        foreach ($this->families as $name => $family) {
            if ($only !== null && $only->value !== $name) {
                continue;
            }
            foreach (['rows', 'unfiledRows'] as $key) {
                if ($limit > 0 && \is_array($family[$key] ?? null)) {
                    $family[$key] = \array_slice($family[$key], 0, $limit);
                }
            }
            $families[$name] = $family;
        }

        return [
            'synthesis' => $this->synthesis,
            'families' => $families,
            'divergences' => array_map(static fn (CensusDivergence $d): array => $d->toArray(), $this->divergences),
            'sample' => $this->sample,
        ];
    }
}
