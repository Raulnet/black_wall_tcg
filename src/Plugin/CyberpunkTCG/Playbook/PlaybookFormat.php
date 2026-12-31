<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\SynthesisGains;

/**
 * The version of a playbook (cyberpunk E18/2.6, `document/playbook/README.md#format-playbook`): the lowest that says
 * all it carries, so that a playbook nothing was added to stays the file it was. Each only adds to the one before
 * (ADR 0911), which is why {@see BookReader} takes them all.
 */
final class PlaybookFormat
{
    public const string BASE = '2.0';

    /** `plans`, or `heldDrifts` in the outcomes of a start. */
    public const string PLANS = '2.1';

    /** `hands`. */
    public const string HANDS = '2.2';

    /** What a chain brings in, on one weight at least. */
    public const string GAINS = '2.3';

    public const array READ = [self::BASE, self::PLANS, self::HANDS, self::GAINS];

    /** @param array<string, mixed> $playbook its `format` is not read */
    public static function of(array $playbook): string
    {
        $held = static fn (array $answer): bool => isset($answer['outcomes']['heldDrifts']);

        return match (true) {
            self::carries($playbook['plays'], SynthesisGains::isWritten(...)) => self::GAINS,
            isset($playbook['hands']) => self::HANDS,
            isset($playbook['plans']), self::carries($playbook['starts'], $held) => self::PLANS,
            default => self::BASE,
        };
    }

    /**
     * @param list<array<string, mixed>>          $rows plays or starts
     * @param \Closure(array<string, mixed>): bool $said of an answer
     */
    private static function carries(array $rows, \Closure $said): bool
    {
        return array_any($rows, static fn (array $row): bool => array_any(
            $row['matchups'],
            static fn (array $matchup): bool => $said($matchup['first']) || $said($matchup['second']),
        ));
    }
}
