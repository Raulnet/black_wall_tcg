<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Fixture\E2eFixtureFile;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkLegendCall;
use PHPUnit\Framework\TestCase;

/**
 * `legendCall` (cyberpunk E9/5.6.1, ADR 0839): the button « Call a Legend » of the menu of a face-down Legend, always
 * served to the seat reading with its label and its price, and the reason the call is not offered — each reason read
 * where the offer itself refuses, at the points of the recorded fixture games, none naming a card.
 */
final class CyberpunkLegendCallTest extends TestCase
{
    private BoardPoints $points;

    protected function setUp(): void
    {
        $this->points = new BoardPoints();
    }

    /** `call-legend`: the Main Phase asked to seat 0, its three Legends face down: offered, at 1 €$. */
    public function test_the_call_offered_serves_its_label_and_price_without_reason(): void
    {
        $state = BoardPoints::state('cyberpunk-board', 'call-legend');

        self::assertSame(['label' => 'Call a Legend', 'cost' => 1, 'reason' => null], $this->call($state, 0));
        self::assertSame(
            ['label' => 'Call a Legend', 'cost' => 1, 'reason' => ['cause' => 'turn', 'rule' => '11.14.2.1',
                'text' => CyberpunkLegendCall::TURN]],
            $this->call($state, 1),
            'the Rival, out of its turn',
        );
        self::assertNull($this->call($state, null), 'no seat, no button');
    }

    /** After the call, the two other Legends: 11.14.2, the refusal of the offer itself. */
    public function test_a_second_call_this_turn_is_refused_once_per_turn(): void
    {
        $state = BoardPoints::state('cyberpunk-board', 'call-legend');
        [$after] = $this->points->answer($state, 0, 'call_legend:s0-l1');

        self::assertSame(
            ['cause' => 'called', 'rule' => '11.14.2', 'text' => 'une Legend a déjà été appelée ce tour'],
            $this->call($after, 0)['reason'] ?? null,
        );
    }

    /** `gig-target`: a `choose_targets` asked to seat 0 in the Rival's turn — no game action until it resolves. */
    public function test_a_request_open_in_the_main_phase_is_named(): void
    {
        $state = self::state('cyberpunk-effects', 'gig-target');
        self::assertSame(0, $state->request?->seat);
        self::assertSame('choose_targets', $state->request->kind->value);

        self::assertSame(
            ['cause' => 'pending', 'rule' => '10.11.1', 'text' => 'une demande est en cours'],
            $this->call($state, 0)['reason'] ?? null,
        );
    }

    /** Every Eddie and every Legend spent: nothing pays the 1 €$ (11.1.2, 5.7.2). */
    public function test_a_call_nothing_pays_for_is_refused_by_its_cost(): void
    {
        $state = BoardPoints::state('cyberpunk-board', 'call-legend');
        $seat = $state->seat(0);
        foreach ([ZoneKind::Eddies, ZoneKind::Legends] as $zone) {
            $seat = $seat->withCards($zone, array_map(
                static fn (CardInstance $card): CardInstance => $card->withReadiness(Readiness::Spent),
                $seat->cards($zone),
            ));
        }

        self::assertSame(
            ['label' => 'Call a Legend', 'cost' => 1, 'reason' => ['cause' => 'eddies', 'rule' => '11.1.2',
                'text' => "pas assez d'€$ payables"]],
            $this->call($state->withSeat($seat), 0),
        );
    }

    /** Out of the Main Phase of the seat whose turn it is (the Start Phase's Roll in). */
    public function test_out_of_the_main_phase_is_named(): void
    {
        $state = BoardPoints::state('cyberpunk-turn', 'roll-in');
        $active = $state->activeSeat;
        self::assertNotNull($active);

        self::assertSame(
            ['cause' => 'phase', 'rule' => '11.14.2.1', 'text' => 'hors de la Main Phase'],
            $this->call($state, $active)['reason'] ?? null,
        );
    }

    /** No reading names a card the seat does not see: its face-down Legends are no identity here. */
    public function test_the_reading_names_nothing_hidden(): void
    {
        foreach ([['cyberpunk-board', 'call-legend'], ['cyberpunk-effects', 'gig-target']] as [$slug, $point]) {
            $state = self::state($slug, $point);
            foreach ([0, 1] as $viewer) {
                $json = (string) json_encode($this->call($state, $viewer), JSON_UNESCAPED_UNICODE);
                foreach ($state->seats as $seat) {
                    foreach ($seat->cards(ZoneKind::Legends) as $legend) {
                        self::assertStringNotContainsString($legend->id, $json, $slug . ' ' . $point);
                        self::assertStringNotContainsString($legend->card, $json, $slug . ' ' . $point);
                    }
                }
            }
        }
    }

    /** A point of any fixture game, whatever its decks (`BoardPoints` holds to gig control against Hanako Control). */
    private static function state(string $slug, string $point): GameState
    {
        $file = E2eFixtureFile::read(__DIR__ . '/../../../../../tests/js/e2e/fixtures/' . $slug . '.json');
        foreach ($file->record()['points'] as $named) {
            if ($point === $named['name']) {
                return GameStateVersion::read($named['schemaVersion'], $named['state']);
            }
        }
        throw new \LogicException(sprintf('No point %s in %s.', $point, $slug));
    }

    /** @return array<string, mixed>|null */
    private function call(GameState $state, ?int $viewer): ?array
    {
        return (new CyberpunkLegendCall($this->points->cards->reader(), $this->points->cards->abilities()))
            ->of($state, $viewer);
    }
}
