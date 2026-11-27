<?php

declare(strict_types=1);

namespace App\Tests\Core\Session\Service;

use App\Core\Contract\GameSessionConcedeInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Exception\UnsupportedGameSessionException;
use App\Core\Session\Service\GameSessionConcedeService;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.35 — the Core resolves the concession of a game by `supports()`, and a game no plugin concedes is an
 * answer (`supports()` false, `UnsupportedGameSessionException` if asked anyway), never a silent no-op.
 */
final class GameSessionConcedeServiceTest extends TestCase
{
    public function test_the_plugin_that_supports_the_game_concedes_it(): void
    {
        $snapshot = (new GameSnapshot())->setSequence(9);
        $plugin = new class ($snapshot) implements GameSessionConcedeInterface {
            /** @var list<int> */
            public array $seats = [];

            public function __construct(private readonly GameSnapshot $snapshot)
            {
            }

            public function supports(Game $game): bool
            {
                return 'conceding' === $game->getSlug();
            }

            public function concede(GameSession $session, int $bySeat): GameSnapshot
            {
                $this->seats[] = $bySeat;

                return $this->snapshot;
            }
        };
        $service = new GameSessionConcedeService([$plugin]);
        $game = (new Game())->setSlug('conceding');

        self::assertTrue($service->supports($game));
        self::assertSame($snapshot, $service->concede((new GameSession())->setGame($game), 1));
        self::assertSame([1], $plugin->seats);
    }

    public function test_a_game_no_plugin_concedes_is_an_answer(): void
    {
        $service = new GameSessionConcedeService([]);
        $game = (new Game())->setSlug('riftbound');

        self::assertFalse($service->supports($game));
        $this->expectException(UnsupportedGameSessionException::class);
        $this->expectExceptionMessage('A game of "riftbound" cannot be conceded.');
        $service->concede((new GameSession())->setGame($game), 0);
    }
}
