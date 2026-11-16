<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Guard;

use App\Plugin\OnePieceCardGame\Ast\Generation\ArtifactDirectory;
use App\Plugin\OnePieceCardGame\Ast\Generation\OnePieceAstGenerator;
use App\Plugin\OnePieceCardGame\Ast\Generation\OnePieceAstRunLog;
use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactShelf;

/**
 * **The whole corpus compiled NOW, in a temporary directory** (one-piece E4/4.3.2): what the guards compare when the
 * artifacts on disk cannot be trusted — a fresh clone has none, and an artifact older than the compiler reads as a
 * current one. One full run of {@see OnePieceAstGenerator} into a directory of its own under `$parent`, handed to the
 * caller as a shelf, then removed **whatever happened** (`finally`), refusals and exceptions included. The artifacts
 * under `Resources/Knowledge/CardAst/` are neither read nor touched.
 *
 * A process killed by a signal skips the `finally`: the directory then stays under `$parent`, named
 * `onepiece-ast-verify-*`.
 */
final class RecompiledCorpus
{
    public const PREFIX = 'onepiece-ast-verify-';

    public function __construct(private readonly OnePieceAstGenerator $generator)
    {
    }

    /**
     * @template T
     *
     * @param callable(ArtifactShelf, OnePieceAstRunLog): T $use
     *
     * @return T
     */
    public function within(string $parent, callable $use): mixed
    {
        $directory = $parent . '/' . self::PREFIX . bin2hex(random_bytes(4));
        try {
            $log = $this->generator->generate(
                $this->generator->scope([], []),
                new ArtifactDirectory($directory),
                new OnePieceAstRunLog(true, false, null, null, (new \DateTimeImmutable())->format(\DATE_ATOM)),
            );

            return $use(ArtifactShelf::open($directory), $log);
        } finally {
            self::remove($directory);
        }
    }

    private static function remove(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }
        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry !== '.' && $entry !== '..') {
                unlink($directory . '/' . $entry);
            }
        }
        rmdir($directory);
    }
}
