<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use PHPUnit\Framework\Assert;

/**
 * The RECORDS of the seventy games, a JSON under `var/onepiece/` (gitignored) — task-240, ADR 0468: each game, played in
 * its own test, adds what it read (scalars and arrays, never a `GameState`) and keeps nothing; the comparisons over the
 * seventy read the whole file back. Emptied before the first game of its class, so a comparison replayed alone finds
 * games missing and says which — never a stale file from an earlier run.
 */
final class DraftRecords
{
    public function __construct(private readonly string $name)
    {
    }

    public function clear(): void
    {
        if (is_file($this->path())) {
            unlink($this->path());
        }
    }

    /** @param array<string, mixed> $record */
    public function add(string $game, array $record): void
    {
        $records = $this->read();
        $records[$game] = $record;
        $directory = dirname($this->path());
        if (!is_dir($directory)) {
            mkdir($directory, 0o777, true);
        }
        file_put_contents($this->path(), json_encode($records, JSON_THROW_ON_ERROR) . "\n");
    }

    /**
     * The record of each of `$games`, in their order; a game missing fails, named.
     *
     * @param list<string> $games
     *
     * @return array<string, array<string, mixed>>
     */
    public function of(array $games): array
    {
        $records = $this->read();
        $missing = array_values(array_diff($games, array_keys($records)));
        if ([] !== $missing) {
            Assert::fail(sprintf(
                '%d of the %d games have no record in %s (%s%s): the comparison reads what the games of its class '
                . 'wrote — replay the class whole.',
                count($missing),
                count($games),
                $this->path(),
                implode(', ', array_slice($missing, 0, 3)),
                3 < count($missing) ? ', …' : '',
            ));
        }

        return array_map(static fn (string $game): array => $records[$game], array_combine($games, $games));
    }

    public function path(): string
    {
        return dirname(__DIR__, 6) . '/var/onepiece/' . $this->name . '.json';
    }

    /** @return array<string, array<string, mixed>> */
    private function read(): array
    {
        if (!is_file($this->path())) {
            return [];
        }

        return json_decode((string) file_get_contents($this->path()), true, 512, JSON_THROW_ON_ERROR);
    }
}
