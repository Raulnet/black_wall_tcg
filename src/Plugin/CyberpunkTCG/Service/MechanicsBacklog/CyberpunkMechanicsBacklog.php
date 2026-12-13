<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\MechanicsBacklog;

use App\Core\Contract\MechanicsBacklogInterface;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCoverage;

/**
 * **What the Cyberpunk engine does not execute yet, Set by Set** — the {@see MechanicsBacklogInterface} of this plugin
 * (cyberpunk E8/4.10), served by `app:mechanics:backlog --game=cyberpunk_tcg`.
 *
 * It reads the tracked register of the engine ({@see EngineCoverage::PATH}) and nothing else, its rows built by
 * {@see RegisterBacklog} ([the grain](RegisterBacklog.php#le-grain)). The register is held to the code by
 * `make cyberpunk-engine-coverage-check`, so the file read here is the engine of today; pure besides reading it — no
 * database, no clock, no network.
 *
 * `supports()` answers yes for `cyberpunk_tcg` even when the backlog is empty: an engine that executes every line
 * answers « nothing », which is the opposite of a game without a backlog.
 *
 * @phpstan-import-type BacklogRow from MechanicsBacklogInterface
 */
final readonly class CyberpunkMechanicsBacklog implements MechanicsBacklogInterface
{
    /** @param string $projectDir the directory the register's path is resolved from — a test passes its own */
    public function __construct(private string $projectDir)
    {
    }

    public function supports(Game $game): bool
    {
        return RegisterBacklog::GAME === $game->getSlug();
    }

    /** @return list<BacklogRow> */
    public function backlog(Game $game): array
    {
        $path = $this->projectDir . '/' . EngineCoverage::PATH;
        $content = is_file($path) ? file_get_contents($path) : false;
        if (false === $content) {
            throw new \RuntimeException(sprintf(
                'The register of the engine is missing (%s): `make cyberpunk-engine-coverage` writes it.',
                EngineCoverage::PATH,
            ));
        }

        return RegisterBacklog::rows((array) json_decode($content, true, flags: \JSON_THROW_ON_ERROR));
    }
}
