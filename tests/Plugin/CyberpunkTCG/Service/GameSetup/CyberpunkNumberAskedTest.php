<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Fixture\E2eFixtureFile;
use App\Plugin\CyberpunkTCG\Game\Chance\DeclaredDraws;
use App\Plugin\CyberpunkTCG\Game\Effect\StreetCred;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\GigValues;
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
 *
 * cyberpunk E9/5.34.1 (ADR 0853): with the offer, `awaiting.effect.arrivals` serves where each number takes the d4 and
 * the Street Cred of its seat — and those are the numbers the engine reaches when that number is answered and the
 * instruction resolves (the recorded answer `n1`: the d4 from 2 to 3, the Street Cred from 5 to 6).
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

    public function test_each_number_offered_for_a_gig_serves_the_value_and_the_street_cred_it_leads_to(): void
    {
        $state = self::point('gig-adjust');
        $expected = [
            'n1' => ['value' => 3, 'streetCred' => 6],
            'n-1' => ['value' => 1, 'streetCred' => 4],
            'n0' => ['value' => 2, 'streetCred' => 5],
        ];
        foreach ([0, 1, null] as $viewer) {
            self::assertSame($expected, self::awaiting($state, $viewer, true)['effect']['arrivals'] ?? null);
        }
        self::assertArrayNotHasKey('arrivals', self::awaiting($state, 0)['effect'], 'without the offer, nothing');
    }

    public function test_the_arrivals_served_are_what_the_engine_reaches(): void
    {
        $state = self::point('gig-adjust');
        $cards = new CyberpunkCards();
        $none = new class () implements DeclaredDraws {
            public function at(GameState $state): ?int
            {
                return null; // an adjustment draws nothing (6.4): no chance is read from here
            }
        };
        $referee = Referee::for($state, $none, $cards->reader(), $cards->abilities());
        $die = Designation::dieOf('s0-d4') ?? self::fail('s0-d4');
        foreach (self::awaiting($state, 0, true)['effect']['arrivals'] as $number => $arrival) {
            $answered = $referee->answer($state, 0, 'choose_number:' . $number);
            self::assertTrue($answered->isAccepted(), (string) $number);
            $step = $referee->advance($answered->state) ?? self::fail('the instruction resolves');
            self::assertSame('resolve_instruction', $step->step->value, (string) $number);
            [$seat, $after] = GigValues::located($step->state, $die) ?? self::fail('the d4 stays a Gig');
            self::assertSame(0, $seat);
            self::assertSame($arrival['value'], $after->value, (string) $number);
            self::assertSame($arrival['streetCred'], StreetCred::of($step->state, 0), (string) $number);
        }
    }

    public function test_only_a_number_asked_serves_dice(): void
    {
        $awaiting = self::awaiting(self::point('gig-target'), 0);
        self::assertSame('choose_targets', $awaiting['kind']);
        self::assertArrayNotHasKey('dice', $awaiting['effect'], 'the Gig is being chosen: nothing to name yet');
        self::assertArrayNotHasKey('arrivals', self::awaiting(self::point('gig-target'), 0, true)['effect']);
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
    private static function awaiting(GameState $state, ?int $viewer, bool $withOffer = false): array
    {
        $cards = new CyberpunkCards();
        $offer = LegalActions::offer($state, $cards->reader(), $cards->abilities());
        self::assertNotNull($offer);
        $request = $offer->toArray()['request'];
        $corpus = $cards->corpus();

        return (array) ($withOffer
            ? CyberpunkAwaiting::of($request, $state, $viewer, $corpus, $offer, $cards->abilities())
            : CyberpunkAwaiting::of($request, $state, $viewer, $corpus));
    }
}
