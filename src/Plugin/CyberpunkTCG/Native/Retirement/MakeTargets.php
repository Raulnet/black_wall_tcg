<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Retirement;

/**
 * The commands each target of the `Makefile` ends up running (cyberpunk E12/0.1): the `bin/console` lines of its
 * recipe, then those of its prerequisites and of the targets it calls by `$(MAKE)`, to the fixed point. A command named through
 * a variable (`$(GAME):game:create`) is not read.
 */
final class MakeTargets
{
    /** @return array<string, list<string>> target → its commands, sorted */
    public static function commands(string $makefile): array
    {
        $commands = [];
        $calls = [];
        $target = null;
        foreach (explode("\n", $makefile) as $line) {
            if (1 === preg_match('/^([\w-]+)\s*:(?!=)([^#]*)/', $line, $found)) {
                $target = $found[1];
                $commands[$target] ??= [];
                $calls[$target] = preg_split('/\s+/', trim($found[2]), -1, \PREG_SPLIT_NO_EMPTY) ?: [];
            } elseif (null !== $target && str_starts_with($line, "\t")) {
                preg_match_all('/bin\/console\s+([a-z][\w-]*(?::[\w-]+)+)/', $line, $consoles);
                preg_match_all('/\$\(MAKE\)\s+(?:-\S+\s+)*([\w-]+)/', $line, $makes);
                array_push($commands[$target], ...$consoles[1]);
                array_push($calls[$target], ...$makes[1]);
            }
        }
        $reached = [];
        foreach (array_keys($commands) as $name) {
            $reached[$name] = self::reach((string) $name, $commands, $calls);
        }

        return $reached;
    }

    /**
     * @param array<string, list<string>> $commands
     * @param array<string, list<string>> $calls
     *
     * @return list<string>
     */
    private static function reach(string $target, array $commands, array $calls): array
    {
        $seen = [];
        $found = [];
        $queue = [$target];
        while (null !== $next = array_shift($queue)) {
            if (isset($seen[$next])) {
                continue;
            }
            $seen[$next] = true;
            array_push($found, ...$commands[$next] ?? []);
            array_push($queue, ...$calls[$next] ?? []);
        }
        $found = array_values(array_unique($found));
        sort($found);

        return $found;
    }
}
