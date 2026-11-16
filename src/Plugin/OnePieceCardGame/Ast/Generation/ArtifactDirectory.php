<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Generation;

/**
 * **The directory of the generated artifacts** (one-piece E4/4.1): one `{number}.json` per card number and the run log
 * `_run.json`, both generated and ignored by git (⚖️ E4-3).
 *
 * Deterministic bytes — the keys in the order the assembler gives them, four-space indentation, UTF-8 left unescaped
 * so the source text stays readable, a final newline — and an atomic write: the bytes go to a temporary file of the
 * same directory, then `rename()` replaces the artifact, so a reader never sees half a file. A file whose bytes are
 * already those is left untouched.
 */
final class ArtifactDirectory
{
    public const RUN_LOG = '_run.json';
    private const FLAGS = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR;

    public function __construct(private readonly string $directory)
    {
    }

    /** @param array<mixed> $document */
    public static function encode(array $document): string
    {
        return json_encode($document, self::FLAGS) . "\n";
    }

    /** @param array<mixed> $artifact @return bool whether the file was written (`false`: same bytes already there) */
    public function write(string $number, array $artifact): bool
    {
        return $this->put($this->path($number), self::encode($artifact));
    }

    /** @param array<mixed> $log */
    public function writeLog(array $log): void
    {
        $this->put($this->directory . '/' . self::RUN_LOG, self::encode($log));
    }

    /** Removes the artifact of a number; `true` when there was one. */
    public function remove(string $number): bool
    {
        $path = $this->path($number);

        return is_file($path) && unlink($path);
    }

    /** @return list<string> the numbers that have an artifact here, in number order */
    public function numbers(): array
    {
        $numbers = [];
        foreach (glob($this->directory . '/*.json') ?: [] as $file) {
            $name = basename($file, '.json');
            if ($name . '.json' !== self::RUN_LOG) {
                $numbers[] = $name;
            }
        }
        sort($numbers, \SORT_STRING);

        return $numbers;
    }

    public function path(string $number): string
    {
        return "{$this->directory}/{$number}.json";
    }

    private function put(string $path, string $bytes): bool
    {
        if (is_file($path) && file_get_contents($path) === $bytes) {
            return false;
        }
        if (!is_dir($this->directory) && !mkdir($this->directory, 0o775, true) && !is_dir($this->directory)) {
            throw new \RuntimeException("Cannot create {$this->directory}.");
        }
        $temporary = tempnam($this->directory, '.tmp-');
        if ($temporary === false || file_put_contents($temporary, $bytes) !== \strlen($bytes)) {
            throw new \RuntimeException("Cannot write {$path}.");
        }
        chmod($temporary, 0o664);
        if (!rename($temporary, $path)) {
            @unlink($temporary);
            throw new \RuntimeException("Cannot replace {$path}.");
        }

        return true;
    }
}
