<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Engine;

use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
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
        $origin = Setups::origin('ola_rrg.txt', 'gig_control_ggy.txt', 5);
        $played = Setups::play(Referee::for($origin), $origin, ['go_first', 'use_mulligan', 'use_mulligan']);
        $schema = new GameStateSchema();

        self::assertGreaterThanOrEqual(8, count($played['states']));
        foreach ($played['states'] as $index => $state) {
            self::assertSame([], $schema->violations($state->toArray()), 'state ' . $index);
            $payload = json_decode(Setups::json($state), true);
            self::assertIsArray($payload);
            self::assertEquals($state, GameStateVersion::read(GameStateVersion::CURRENT, $payload));
        }
    }

    /**
     * E8/1.4 — the two Legends of 7.7.4 that do not ready on the starting turn need no key: when the first turn
     * begins, the spent cards of the first player's Legends area are exactly its two left-most, and no other card of
     * an oriented area of either seat is spent. The Ready Step of turn 1 (fiche 2.6) reads them so.
     */
    public function test_at_the_first_turn_the_spent_legends_are_those_of_7_7_4_and_no_other(): void
    {
        $origin = Setups::origin('ola_rrg.txt', 'gig_control_ggy.txt', 5);
        $played = Setups::play(Referee::for($origin), $origin, ['go_first', 'use_mulligan', 'use_mulligan']);
        $first = end($played['states']);
        self::assertInstanceOf(GameState::class, $first);
        self::assertSame([1, Phase::Start], [$first->turn, $first->phase]);
        self::assertSame($first->firstPlayer, $first->activeSeat);

        $spent = [];
        foreach ($first->seats as $seat) {
            foreach ([ZoneKind::Field, ZoneKind::Legends, ZoneKind::Eddies] as $zone) {
                foreach ($seat->cards($zone) as $card) {
                    if (Readiness::Spent === $card->readiness) {
                        $spent[] = $card->id;
                    }
                }
            }
        }
        $legends = $first->seat((int) $first->firstPlayer)->cards(ZoneKind::Legends);

        self::assertSame([$legends[0]->id, $legends[1]->id], $spent);
    }
}
