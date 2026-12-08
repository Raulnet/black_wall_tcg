<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Engine;

use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Schema\GameStateSchema;
use PHPUnit\Framework\TestCase;

/**
 * Every state a setup passes through — each one the fiche 4.2 writes as a snapshot — holds the state contract 1.0
 * and reads back as itself (cyberpunk E8/2.3): the setup adds no key and no value the contract does not carry.
 */
final class SetupStatesSchemaTest extends TestCase
{
    public function test_every_state_of_a_setup_holds_the_contract_1_0(): void
    {
        $origin = Setups::origin('ola_rrg.txt', 'gig_control.txt', 5);
        $played = Setups::play(Referee::for($origin), $origin, ['go_first', 'use_mulligan', 'use_mulligan']);
        $schema = new GameStateSchema();

        self::assertGreaterThanOrEqual(8, count($played['states']));
        foreach ($played['states'] as $index => $state) {
            self::assertSame([], $schema->violationsOf($state), 'state ' . $index);
            $payload = json_decode(Setups::json($state), true);
            self::assertIsArray($payload);
            self::assertEquals($state, GameStateVersion::read(GameStateVersion::CURRENT, $payload));
        }
    }
}
