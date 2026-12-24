<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

/**
 * What a run of `cyberpunk:game:measure` gives, whichever engine played it (cyberpunk E12/4.5): the two sections of the
 * tracked report, the runs they are written from, and how long it took. The native engine's is made here, the PHP
 * engine's by {@see PhpMeasure}; the command prints, writes and compares either without knowing which.
 */
final readonly class Measurement
{
    /** The tracked report, from the directory of the plugin. */
    public const string PATH = 'document/engine/measure.md';

    /**
     * @param string|null                               $setup the setup's section, `null` when only games were played
     * @param string                                    $games the whole games' section
     * @param array<string, list<array<string, mixed>>> $runs  `baseline`, `plans` and `games`, or `games` alone
     * @param string|null                               $spent how long it took, never in the report
     */
    public function __construct(
        public ?string $setup,
        public string $games,
        public array $runs,
        public ?string $spent = null,
    ) {
    }

    /**
     * @param list<string>         $lists
     * @param list<NativeSetupRun> $setups
     * @param list<NativeGameRun>  $games
     */
    public static function native(array $lists, array $setups, array $games, string $spent): self
    {
        $isBaseline = static fn (NativeSetupRun $run): bool => NativeSetupPlan::BASELINE === $run->plan;
        $baseline = array_values(array_filter($setups, $isBaseline));
        $plans = array_values(array_filter($setups, static fn (NativeSetupRun $run): bool => !$isBaseline($run)));
        $toArray = static fn (NativeSetupRun $run): array => $run->toArray();

        return new self(
            (new NativeSetupReport($lists, $baseline, $plans))->markdown(),
            (new NativeGameReport($games))->markdown(),
            ['baseline' => array_map($toArray, $baseline), 'plans' => array_map($toArray, $plans)]
                + self::nativeGames($games)->runs,
            $spent,
        );
    }

    /** @param list<NativeGameRun> $games */
    public static function nativeGames(array $games): self
    {
        return new self(null, (new NativeGameReport($games))->markdown(), [
            'games' => array_map(static fn (NativeGameRun $run): array => $run->toArray(), $games),
        ]);
    }

    /** The text of the report: the setup's section, then the whole games'. */
    public function report(): string
    {
        return (null === $this->setup ? '' : $this->setup . "\n") . $this->games;
    }

    /** The same, without the tables that go pair by pair and card by card. */
    public function summary(): string
    {
        return self::upTo((string) $this->setup, '<a id="paires"></a>')
            . self::upTo($this->games, '<a id="effets-sautes-par-carte"></a>');
    }

    /** @return list<string> every game, then every setup, that did not replay to the byte, named */
    public function failures(): array
    {
        $failures = [];
        foreach ([...$this->runs['games'], ...$this->runs['baseline'] ?? [], ...$this->runs['plans'] ?? []] as $run) {
            if (null !== $run['failure']) {
                $what = isset($run['plan']) ? 'plan ' . $run['plan'] : 'partie entière';
                $failures[] = sprintf(
                    '%s contre %s, graine %d, %s : %s.',
                    $run['first'],
                    $run['second'],
                    $run['seed'],
                    $what,
                    $run['failure'],
                );
            }
        }

        return $failures;
    }

    private static function upTo(string $markdown, string $anchor): string
    {
        return substr($markdown, 0, (int) strpos($markdown, $anchor));
    }
}
