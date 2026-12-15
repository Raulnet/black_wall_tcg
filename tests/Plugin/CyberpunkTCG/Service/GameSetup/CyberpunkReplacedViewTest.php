<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\State\Attack;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkEffectsView;
use PHPUnit\Framework\TestCase;

/**
 * `projection.effects.replaced` — cyberpunk E9/5.39, 10.24 → 10.29: the replacements an action meets, served with the
 * corpus card of their piece and the printed text of their line, in the order of `effects.replaced` (what
 * `apply_replacement:r{i}` designates). The positions are those of `ReplacementsTest`, mirrored so the affected seat is
 * 0, read by the pure engine without a base: `s1-a` (power 8) fights `s0-x` (power 4).
 */
final class CyberpunkReplacedViewTest extends TestCase
{
    private const string BIG = 'rockn-rockerboy';

    private const string SMALL = 'emergency-atlus';

    private const string DEADMAN = 'If this Unit would be defeated, defeat its "DEADMAN TRANSMITTER" instead.';

    public function test_two_deadman_transmitters_are_served_in_the_order_the_request_designates(): void
    {
        $cards = new CyberpunkCards();
        $state = self::settled($cards, self::fighting([
            self::gear('s0-g', 's0-x'),
            self::gear('s0-h', 's0-x'),
        ]));
        self::assertSame('order_replacements', $state->request?->kind->value);

        foreach ([0, 1, null] as $viewer) {
            $replaced = CyberpunkEffectsView::of($state, $viewer, $cards->abilities())['replaced'];
            self::assertSame([
                self::mark('s0-g', 'deadman-transmitter', self::DEADMAN),
                self::mark('s0-h', 'deadman-transmitter', self::DEADMAN),
            ], $replaced, 'the Gears are face up on the field: both seats see them (5.11.2)');
        }
    }

    public function test_jackie_welles_is_served_with_her_line_while_her_may_is_asked(): void
    {
        $cards = new CyberpunkCards();
        $state = self::fighting([]);
        $zero = $state->seat(0)
            ->withCards(ZoneKind::Legends, [new CardInstance('s0-j', 'jackie-welles-mama-s-favorite', 0, true, null)])
            ->withCards(ZoneKind::Eddies, [new CardInstance('s0-e1', self::SMALL, 0, false, Readiness::Ready)]);
        $state = self::settled($cards, $state->withSeat($zero));
        self::assertSame('optional_effect', $state->request?->kind->value);

        $replaced = CyberpunkEffectsView::of($state, 0, $cards->abilities())['replaced'];
        self::assertCount(1, $replaced);
        self::assertSame('jackie-welles-mama-s-favorite', $replaced[0]['printed']);
        $text = (string) $replaced[0]['text'];
        self::assertStringStartsWith('If a friendly Unit would be defeated, you may pay 1 €$', $text);
        self::assertSame(['s0-x'], $replaced[0]['cards']);
        self::assertNull($replaced[0]['applied']);
    }

    public function test_nothing_is_served_without_a_replacement(): void
    {
        $cards = new CyberpunkCards();

        self::assertSame([], CyberpunkEffectsView::of(self::fighting([]), 0, $cards->abilities())['replaced']);
    }

    /** @return array<string, mixed> */
    private static function mark(string $card, string $printed, string $text): array
    {
        return ['card' => $card, 'printed' => $printed, 'line' => 1, 'text' => $text, 'verb' => 'defeat',
            'cards' => ['s0-x'], 'dice' => [], 'applied' => null];
    }

    private static function settled(CyberpunkCards $cards, GameState $state): GameState
    {
        return Referee::for($state, null, $cards->reader(), $cards->abilities())->settle($state)->state;
    }

    /** @param list<CardInstance> $extra */
    private static function fighting(array $extra): GameState
    {
        $deck = static fn (int $seat): array => array_map(
            static fn (int $i): CardInstance => new CardInstance(sprintf('s%d-d%d', $seat, $i), self::SMALL, $seat),
            range(1, 5),
        );
        $seats = [
            (new SeatState(0))->withCards(ZoneKind::Field, [self::unit('s0-x', self::SMALL), ...$extra])
                ->withCards(ZoneKind::Deck, $deck(0)),
            (new SeatState(1))->withCards(ZoneKind::Field, [self::unit('s1-a', self::BIG)])
                ->withCards(ZoneKind::Deck, $deck(1)),
        ];

        return (new GameState(7, $seats))->withFirstPlayer(1)->withTurn(3, 1, Phase::Main)
            ->withAttack(new Attack('s1-a', 's0-x', AttackStep::Fight));
    }

    private static function unit(string $id, string $card): CardInstance
    {
        return new CardInstance($id, $card, (int) str_starts_with($id, 's1'), true, Readiness::Ready);
    }

    private static function gear(string $id, string $holder): CardInstance
    {
        return (new CardInstance($id, 'deadman-transmitter', 0, true, null))->withEquippedTo($holder);
    }
}
