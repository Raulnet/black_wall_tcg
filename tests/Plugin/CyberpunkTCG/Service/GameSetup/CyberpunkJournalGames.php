<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Fixture\E2eFixtureFile;
use App\Core\Session\Fixture\E2eFixtureGames;
use App\Core\Session\Service\GameSessionPlayService;
use App\Plugin\CyberpunkTCG\CyberpunkGame;

/**
 * The Cyberpunk fixture games played to their last gesture in the test database — cyberpunk E9/4.3: what
 * `E2eFixtureRecorder::play()` does, kept here so a test reads the journal the game left (`session_decisions`), every
 * rank written, and not only the points a fixture keeps.
 */
final readonly class CyberpunkJournalGames
{
    private const string FIXTURES = __DIR__ . '/../../../../js/e2e/fixtures';

    private const int BOUND = 6000;

    public function __construct(private E2eFixtureGames $games, private GameSessionPlayService $play)
    {
    }

    /** @return list<E2eFixtureFile> */
    public static function fixtures(): array
    {
        $files = array_map(E2eFixtureFile::read(...), E2eFixtureFile::in(self::FIXTURES));

        return array_values(array_filter(
            $files,
            static fn (E2eFixtureFile $f): bool => CyberpunkGame::SLUG === $f->data['game'],
        ));
    }

    /**
     * The game of a fixture, from its declaration to its last gesture; a gesture refused before the last is a failure.
     * With `$refused`, that action is tried by its seat before the first gesture of turn 1 — a refused line.
     *
     * @param array{0: int, 1: string}|null $refused
     */
    public function played(E2eFixtureFile $file, ?array $refused = null): GameSession
    {
        [$game, $provider, $seats] = $this->games->resolve($file);
        $session = $provider->start($game, $seats, (array) $file->data['declaration'], 'test:journal:' . $file->slug)
            ->session;
        $acts = array_values((array) $file->data['acts']);
        $next = 0;
        for ($steps = 0; $steps < self::BOUND; ++$steps) {
            try {
                if (null !== $this->play->advance($session)) {
                    continue;
                }
                if (null !== $refused && $next === $this->firstOfTurn($acts)) {
                    $this->tryRefused($session, $refused);
                    $refused = null;
                }
                if (!isset($acts[$next])) {
                    return $session;
                }
                [$seat, $action] = $acts[$next];
                $this->play->apply($session, (string) $action, (int) $seat);
                ++$next;
            } catch (SessionActionRefusedException $e) {
                if ($next < \count($acts)) {
                    throw new \RuntimeException(sprintf(
                        '%s: gesture %d refused — %s',
                        $file->slug,
                        $next,
                        $e->getMessage(),
                    ));
                }

                return $session;
            }
        }

        throw new \RuntimeException($file->slug . ': bound reached');
    }

    /** @param list<array{0: int, 1: string}> $acts */
    private function firstOfTurn(array $acts): int
    {
        foreach ($acts as $index => [, $action]) {
            if (!\in_array($action, ['go_first', 'go_second', 'keep_hand', 'use_mulligan'], true)) {
                return $index;
            }
        }

        return \count($acts);
    }

    /** @param array{0: int, 1: string} $refused */
    private function tryRefused(GameSession $session, array $refused): void
    {
        try {
            $this->play->apply($session, $refused[1], $refused[0]);
        } catch (SessionActionRefusedException) {
            return;
        }

        throw new \RuntimeException(sprintf('"%s" was not refused', $refused[1]));
    }
}
