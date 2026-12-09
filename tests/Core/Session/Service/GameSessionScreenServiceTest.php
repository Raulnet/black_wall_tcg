<?php

declare(strict_types=1);

namespace App\Tests\Core\Session\Service;

use App\Core\Contract\GameSessionScreenlessInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Service\GameSessionScreenService;
use PHPUnit\Framework\TestCase;

/**
 * Cyberpunk E8/4.1.1 (ADR 0686) — a game has its screen unless a plugin says its sessions have none yet; without a
 * provider, nothing changes.
 */
final class GameSessionScreenServiceTest extends TestCase
{
    public function test_a_game_no_plugin_claims_has_its_screen(): void
    {
        self::assertTrue((new GameSessionScreenService([]))->hasScreen((new Game())->setSlug('riftbound')));
    }

    public function test_the_game_a_plugin_claims_has_no_screen_and_only_that_one(): void
    {
        $plugin = new class () implements GameSessionScreenlessInterface {
            public function supports(Game $game): bool
            {
                return 'screenless' === $game->getSlug();
            }
        };
        $service = new GameSessionScreenService([$plugin]);

        self::assertFalse($service->hasScreen((new Game())->setSlug('screenless')));
        self::assertTrue($service->hasScreen((new Game())->setSlug('riftbound')));
    }
}
