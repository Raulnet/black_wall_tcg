<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Fixture\E2eFixtureFile;
use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkAwaiting;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use PHPUnit\Framework\TestCase;

/**
 * A number asked names the dice it is about — cyberpunk E9/5.34 (10.31.3, 6.4, kit B11): at the point `gig-adjust` of
 * the declared game `cyberpunk-effects`, Zetatech Faceplate « adjust a Gig by up to 1 » asks its number once its Gig is
 * chosen (`choose_targets:s0-d4`, the point `gig-target`); `awaiting.effect.dice` serves that die, by the designation
 * the offers use, to both seats. Without a base.
 */
final class CyberpunkNumberAskedTest extends TestCase
{
    public function test_the_number_of_an_adjustment_names_the_gig_chosen_to_both_seats(): void
    {
        $state = self::point('gig-adjust');
        foreach ([0, 1, null] as $viewer) {
            $awaiting = self::awaiting($state, $viewer);
            self::assertSame('choose_number', $awaiting['kind']);
            self::assertSame(['s0-d4'], $awaiting['effect']['dice'] ?? null, 'the d4 chosen at gig-target');
        }
    }

    public function test_only_a_number_asked_serves_dice(): void
    {
        $awaiting = self::awaiting(self::point('gig-target'), 0);
        self::assertSame('choose_targets', $awaiting['kind']);
        self::assertArrayNotHasKey('dice', $awaiting['effect'], 'the Gig is being chosen: nothing to name yet');
    }

    /** The state recorded at the point `$point` of `cyberpunk-effects`. */
    private static function point(string $point): GameState
    {
        $file = E2eFixtureFile::read(__DIR__ . '/../../../../../tests/js/e2e/fixtures/cyberpunk-effects.json');
        foreach ($file->record()['points'] as $named) {
            if ($point === $named['name']) {
                return GameStateVersion::read($named['schemaVersion'], $named['state']);
            }
        }
        self::fail('No point ' . $point);
    }

    /** @return array<string, mixed> */
    private static function awaiting(GameState $state, ?int $viewer): array
    {
        $cards = new CyberpunkCards();
        $offer = LegalActions::offer($state, $cards->reader(), $cards->abilities());
        self::assertNotNull($offer);

        return (array) CyberpunkAwaiting::of($offer->toArray()['request'], $state, $viewer, $cards->corpus());
    }
}
