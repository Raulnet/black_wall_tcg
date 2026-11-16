<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Report;

use App\Plugin\OnePieceCardGame\Ast\Generation\ArtifactDirectory;

/**
 * **What the reports read: the directory `onepiece:ast:generate` left** (one-piece E4/4.2) — one `{number}.json` per
 * compiled card number and the run log `_run.json`. Read only, as it is on disk: a report never compiles, so an
 * artifact older than the compiler is read as it is, and a number the validator refused has no artifact to read (the
 * run log names it).
 */
final class ArtifactShelf
{
    /** The bytes read to find `schemaVersion`, the first key the assembler writes. */
    private const HEAD = 512;

    /** @var array<string, true>|null */
    private ?array $present = null;

    private function __construct(private readonly string $directory)
    {
    }

    /** @throws \InvalidArgumentException when the directory does not exist — `onepiece:ast:generate` has not run */
    public static function open(string $directory): self
    {
        if (!is_dir($directory)) {
            throw new \InvalidArgumentException(\sprintf(
                'Aucun artefact dans %s : lancer onepiece:ast:generate (make onepiece-ast-generate) d\'abord.',
                $directory,
            ));
        }

        return new self($directory);
    }

    /** @return array<string, mixed>|null the run log, `null` when there is none */
    public function runLog(): ?array
    {
        return $this->read($this->directory . '/' . ArtifactDirectory::RUN_LOG);
    }

    /** @return array<string, mixed>|null the artifact of a number, `null` when it has none here */
    public function artifact(string $number): ?array
    {
        return $this->has($number) ? $this->read((new ArtifactDirectory($this->directory))->path($number)) : null;
    }

    public function has(string $number): bool
    {
        return isset($this->present()[$number]);
    }

    /** @return list<string> the numbers that have an artifact here, in number order */
    public function numbers(): array
    {
        return array_map('strval', array_keys($this->present()));
    }

    /**
     * The `schemaVersion` each artifact here declares, counted — read from the head of each file, not decoded: a
     * guard asks it before any report reads an artifact (one-piece E4/4.3.2). `absente` when a file declares none.
     *
     * @return array<string, int> version => artifacts, in version order
     */
    public function schemaVersions(): array
    {
        $versions = [];
        foreach ($this->numbers() as $number) {
            $head = (string) file_get_contents(
                (new ArtifactDirectory($this->directory))->path($number),
                false,
                null,
                0,
                self::HEAD,
            );
            $version = preg_match('/"schemaVersion"\s*:\s*"([^"]*)"/', $head, $m) === 1 ? $m[1] : 'absente';
            $versions[$version] = ($versions[$version] ?? 0) + 1;
        }
        ksort($versions, \SORT_STRING);

        return $versions;
    }

    /** @return array<string, true> */
    private function present(): array
    {
        return $this->present ??= array_fill_keys((new ArtifactDirectory($this->directory))->numbers(), true);
    }

    /** @return array<string, mixed>|null */
    private function read(string $file): ?array
    {
        if (!is_file($file)) {
            return null;
        }
        $document = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);

        return \is_array($document) ? $document : null;
    }
}
