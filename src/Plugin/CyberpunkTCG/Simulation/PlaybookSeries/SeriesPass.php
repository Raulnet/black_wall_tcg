<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\PlaybookSeries;

/**
 * The two passes of the campaigns the playbook is made of (cyberpunk E17/4.3, `document/study/playbook/README.md`): the
 * first discovers plays, the second names those of the book, to weigh each of them against every matchup.
 */
enum SeriesPass: string
{
    case Discovery = 'discovery';
    case Weighing = 'weighing';

    /**
     * The campaign seed it starts from when nobody gives one: the same seed would play the same games, which are never
     * added twice (ADR 0932). Neither is the seed of a study, 11.
     */
    public function seed(): int
    {
        return match ($this) {
            self::Discovery => 31,
            self::Weighing => 1001,
        };
    }
}
