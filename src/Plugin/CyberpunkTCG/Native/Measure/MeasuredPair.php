<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

/** One game of the measure, as the native engine receives it: two tracked lists, their text, and the seed. */
final readonly class MeasuredPair
{
    public function __construct(
        public string $first,
        public string $second,
        public int $seed,
        public string $firstList,
        public string $secondList,
    ) {
    }

    /** « gig_control_ggy contre hanako_control_bbg, graine 1 » — as `GameMeasure` names a game. */
    public function name(): string
    {
        return sprintf('%s contre %s, graine %d', $this->first, $this->second, $this->seed);
    }
}
