<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Command\CampaignCost;
use PHPUnit\Framework\TestCase;

/** What a campaign took, as `cyberpunk:campaign:launch` prints it (cyberpunk E17/2.7). */
final class CampaignCostTest extends TestCase
{
    public function test_both_memories_and_the_time_are_said(): void
    {
        self::assertSame(
            ['Mémoire au plus haut : moteur 638,5 Mio, PHP 24,0 Mio', 'Durée : 51 min, 8 s'],
            CampaignCost::lines(669_515_776, 25_165_824, 3068.4),
        );
    }

    /** To the second: Symfony would add the milliseconds of a short one. */
    public function test_a_short_time_is_said_to_the_second(): void
    {
        self::assertSame('Durée : 9 s', CampaignCost::lines(null, 0, 9.112)[1]);
    }

    /** An engine that does not write the key, never a zero. */
    public function test_a_memory_the_engine_does_not_say_is_not_measured(): void
    {
        self::assertSame(
            ['Mémoire au plus haut : moteur non mesurée, PHP 4,0 Mio', 'Durée : < 1 s'],
            CampaignCost::lines(null, 4_194_304, 0.4),
        );
    }
}
