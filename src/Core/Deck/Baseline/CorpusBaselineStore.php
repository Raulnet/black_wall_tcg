<?php

declare(strict_types=1);

namespace App\Core\Deck\Baseline;

/**
 * Where a corpus baseline lives on disk, and the only thing that reads or writes it.
 *
 * One file per game, named by the game slug, under `resources/deck-baseline/` — outside
 * `src/`, like every other non-code resource of the project (`.agent/architecture.md`). The
 * Core writes there without knowing a plugin exists: a game contributes a slug, not a path.
 *
 * **The file is tracked in git, and that is a deliberate cost.** It could have been a `var/`
 * artifact like the CardAst output, regenerated on demand and never reviewed. But the accident
 * this whole area exists to prevent is a pipeline change that moves a published number in
 * silence (`document/deck-analyse/roadmap.md` §0.2 — Jayce's `mightUplift` went from +0,357 to
 * +0,500 with no test going red). A tracked baseline turns that class of accident into a diff:
 * regenerate, and the review shows which distributions moved. An untracked one would have let
 * the same silence back in through a new door.
 */
final class CorpusBaselineStore
{
    /** Relative to the project directory; created on first write. */
    public const DIRECTORY = 'resources/deck-baseline';

    public function __construct(private readonly string $projectDir)
    {
    }

    public function path(string $gameSlug): string
    {
        return sprintf('%s/%s/%s.json', rtrim($this->projectDir, '/'), self::DIRECTORY, $gameSlug);
    }

    /**
     * `null` when no baseline was ever generated for that game — which is an answer, not a
     * failure. Every caller has something honest to say about "no baseline yet"; none of them
     * has anything honest to say about an invented one.
     *
     * @throws \InvalidArgumentException when the file exists but cannot be read as a baseline
     */
    public function load(string $gameSlug): ?CorpusBaseline
    {
        $path = $this->path($gameSlug);
        if (!is_file($path)) {
            return null;
        }

        $payload = json_decode((string) file_get_contents($path), true);
        if (!\is_array($payload)) {
            throw new \InvalidArgumentException(sprintf('Ligne de base illisible : %s', $path));
        }

        /** @var array<string, mixed> $payload */
        return CorpusBaseline::fromArray($payload);
    }

    /**
     * Writes the baseline and returns the path written.
     *
     * `JSON_PRETTY_PRINT` on a tracked file is not cosmetic: it is what makes a regenerated
     * baseline produce a line-per-value diff instead of one 300 kB line that no review can
     * read.
     */
    public function save(CorpusBaseline $baseline): string
    {
        $path = $this->path($baseline->game);
        $directory = \dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0o775, true) && !is_dir($directory)) {
            throw new \RuntimeException(sprintf('Impossible de créer %s', $directory));
        }

        $json = json_encode(
            $baseline->toArray(),
            \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE,
        );

        if ($json === false) {
            throw new \RuntimeException('Ligne de base non sérialisable en JSON.');
        }

        file_put_contents($path, $json . "\n");

        return $path;
    }
}
