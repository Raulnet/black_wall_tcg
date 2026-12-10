<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\State;

use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use PHPUnit\Framework\TestCase;

/**
 * A state serialises to JSON and re-reads to the same state, and a re-read never guesses (cyberpunk E8/1.1).
 */
final class GameStateSerialisationTest extends TestCase
{
    public function test_a_game_in_progress_reads_back_identical_through_json(): void
    {
        $state = States::midGame();

        $json = json_encode($state->toArray(), JSON_THROW_ON_ERROR);
        $read = GameState::fromArray($this->decode($json));

        self::assertEquals($state, $read);
        self::assertSame($json, json_encode($read->toArray(), JSON_THROW_ON_ERROR));
    }

    public function test_a_declared_game_keeps_its_null_seed(): void
    {
        $state = States::placed(null);

        $read = GameState::fromArray($this->decode(json_encode($state->toArray(), JSON_THROW_ON_ERROR)));

        self::assertNull($read->seed);
        self::assertSame(0, $read->randomDraws);
        self::assertEquals($state, $read);
    }

    public function test_the_order_of_the_legends_and_of_the_fixer_area_is_kept(): void
    {
        $state = States::placed();
        $read = GameState::fromArray($this->decode(json_encode($state->toArray(), JSON_THROW_ON_ERROR)));

        $ids = array_map(static fn (CardInstance $card): string => $card->id, $read->seat(1)->cards(ZoneKind::Legends));
        $fixer = $read->seat(1)->dice(ZoneKind::Fixer);
        $shapes = array_map(static fn (GigDie $die): string => $die->shape->value, $fixer);

        self::assertSame(['s1-l1', 's1-l2', 's1-l3'], $ids, '7.7.4: left to right');
        self::assertSame(['d20', 'd12', 'd10', 'd8', 'd6', 'd4'], $shapes, '7.8.1: top first, d4 at the bottom');
    }

    public function test_the_state_stores_nothing_it_can_re_derive(): void
    {
        $keys = array_keys(States::midGame()->toArray());
        $seat = States::midGame()->seat(0)->toArray();

        self::assertSame(
            ['seed', 'randomDraws', 'turn', 'firstPlayer', 'activeSeat', 'phase', 'seats', 'request', 'attack',
                'emptyFixerTurns', 'overtime', 'result', 'phaseStep', 'effects'],
            $keys,
        );
        self::assertSame(['seat', 'zones', 'soldThisTurn', 'calledThisTurn'], array_keys($seat));
        self::assertSame(
            ['id', 'card', 'owner', 'faceUp', 'state', 'lag', 'equippedTo'],
            array_keys(States::turning()->seat(0)->toArray()['zones']['field'][0]),
        );
        self::assertSame(
            ['hand', 'deck', 'field', 'legends', 'eddies', 'trash', 'fixer', 'gig', 'removed'],
            array_keys($seat['zones']),
        );
    }

    public function test_the_open_request_reads_back_and_follows_every_change(): void
    {
        $request = new PendingRequest(1, RequestKind::FirstOrSecond);
        $state = States::placed()->withRequest($request)->withRandomDraws(2)->withSeat(States::placed()->seat(0));

        $data = $this->decode(json_encode($state->toArray(), JSON_THROW_ON_ERROR));
        $read = GameState::fromArray($data);

        self::assertSame(['seat' => 1, 'kind' => 'first_or_second'], $data['request']);
        self::assertEquals($request, $read->request);
        self::assertEquals($state, $read);
        self::assertNull($read->withRequest(null)->request);
        self::assertNull(States::placed()->toArray()['request'], 'no request open: null, never absent');
    }

    public function test_an_unknown_request_kind_or_an_extra_request_key_is_refused(): void
    {
        $data = States::placed()->withRequest(new PendingRequest(0, RequestKind::Mulligan))->toArray();
        $unknown = $data;
        $unknown['request'] = ['seat' => 0, 'kind' => 'cut_the_deck'];
        $extra = $data;
        $extra['request'] = ['seat' => 0, 'kind' => 'mulligan', 'actions' => ['keep_hand']];

        foreach ([$unknown, $extra] as $payload) {
            try {
                GameState::fromArray($payload);
                self::fail('A request the state cannot carry was read.');
            } catch (\InvalidArgumentException|\ValueError) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_a_state_without_its_request_key_is_refused(): void
    {
        $data = States::placed()->toArray();
        unset($data['request']);

        $this->expectException(\InvalidArgumentException::class);
        GameState::fromArray($data);
    }

    public function test_an_unknown_key_is_refused(): void
    {
        $data = States::placed()->toArray();
        $data['streetCred'] = 3;

        $this->expectException(\InvalidArgumentException::class);
        GameState::fromArray($data);
    }

    public function test_a_missing_area_is_refused(): void
    {
        $seat = (new SeatState(0))->toArray();
        unset($seat['zones']['removed']);

        $this->expectException(\InvalidArgumentException::class);
        SeatState::fromArray($seat);
    }

    public function test_an_unknown_readiness_is_refused(): void
    {
        $card = (new CardInstance('x', 'card', 0))->toArray();
        $card['state'] = 'tapped';

        $this->expectException(\ValueError::class);
        CardInstance::fromArray($card);
    }

    public function test_a_die_value_off_its_faces_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        GigDie::fromArray(['owner' => 0, 'shape' => 'd6', 'value' => 8]);
    }

    public function test_a_die_without_a_value_is_refused_on_reading(): void
    {
        foreach ([['value' => null], ['value' => 0], []] as $value) {
            try {
                GigDie::fromArray(['owner' => 0, 'shape' => 'd6', ...$value]);
                self::fail('A die without a value was read.');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_a_die_of_the_fixer_area_reads_back_at_its_highest_value(): void
    {
        $read = GameState::fromArray($this->decode(json_encode(States::placed()->toArray(), JSON_THROW_ON_ERROR)));

        $values = array_map(static fn (GigDie $die): int => $die->value, $read->seat(0)->dice(ZoneKind::Fixer));

        self::assertSame([20, 12, 10, 8, 6, 4], $values, 'ADR 0666: each die shows its highest value');
        self::assertSame(
            ['owner' => 1, 'shape' => 'd8', 'value' => 8],
            GigDie::atFixer(1, DieShape::D8)->toArray(),
        );
    }

    public function test_a_dice_area_does_not_hold_cards(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new SeatState(0))->cards(ZoneKind::Fixer);
    }

    /** @return array<mixed> */
    private function decode(string $json): array
    {
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }
}
