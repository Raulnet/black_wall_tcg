<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

/**
 * What the seats answer to the three requests of a setup played on the native engine (cyberpunk E12/4.5): the answers
 * in the order of the requests — first or second, then each player's mulligan.
 *
 * The same nine plans as [`SetupPlan`](../../Game/Measure/SetupPlan.php#deux-sortes): `baseline`, whose answers are not
 * written here but read from the facts of the game the engine played alone, and the eight scripted ones ({@see all()}).
 */
final readonly class NativeSetupPlan
{
    public const string BASELINE = 'baseline';

    /** @param list<string> $answers */
    private function __construct(public string $name, public array $answers)
    {
    }

    /** @param list<array<string, mixed>> $facts those of a whole game played by `baseline` on both seats */
    public static function baseline(array $facts): self
    {
        return new self(self::BASELINE, array_map(static fn (array $fact): string => $fact['actionId'], $facts));
    }

    /** @return list<self> the eight scripted plans: first or second × the first player's mulligan × the second's */
    public static function all(): array
    {
        $plans = [];
        $mulligans = ['keep' => 'keep_hand', 'mulligan' => 'use_mulligan'];
        foreach (['go_first', 'go_second'] as $order) {
            foreach ($mulligans as $first => $firstAnswer) {
                foreach ($mulligans as $second => $secondAnswer) {
                    $plans[] = new self("$order/$first/$second", [$order, $firstAnswer, $secondAnswer]);
                }
            }
        }

        return $plans;
    }
}
