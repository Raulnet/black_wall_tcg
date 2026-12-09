<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSessionScreenless;
use PHPUnit\Framework\TestCase;

/** Cyberpunk E8/4.1.1 (ADR 0686) — a Cyberpunk game has no screen until E9, and the plugin claims no other game. */
final class CyberpunkSessionScreenlessTest extends TestCase
{
    public function test_it_claims_cyberpunk_and_nothing_else(): void
    {
        $screenless = new CyberpunkSessionScreenless();

        self::assertTrue($screenless->supports((new Game())->setSlug(CyberpunkGame::SLUG)));
        self::assertFalse($screenless->supports((new Game())->setSlug('riftbound')));
        self::assertFalse($screenless->supports((new Game())->setSlug('one_piece')));
    }
}
