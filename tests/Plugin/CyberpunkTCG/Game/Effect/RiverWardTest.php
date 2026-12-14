<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\KnowledgeAbilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\Attack;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use PHPUnit\Framework\TestCase;

/**
 * River Ward: Detective on the Hunt activates without a playable Gear in hand — cyberpunk E8/2.23.12, ADR 0811, FAQ
 * A219: « {Quick} {Spend} Play a Gear with cost 2 or less from your hand for free. » is offered with no Gear of cost 2
 * or less in hand; River Ward is spent and nothing is played, in the Main Phase as in the React Step. With a playable
 * Gear, unchanged: the Gear is played to a friendly holder.
 */
final class RiverWardTest extends TestCase
{
    private const string RIVER = 'river-ward-detective-on-the-hunt';

    private const string UNIT = 'emergency-atlus'; // a Unit, cost 3

    private const string BIG = 'rockn-rockerboy'; // a Unit, cost 5

    private const string GEAR = 'adrenaline-converter'; // a Gear, cost 2

    private const string OVERWATCH = 'overwatch-panam-s-gift'; // a Gear, cost 4

    public function test_river_ward_activates_without_a_playable_gear_in_the_main_phase(): void
    {
        $hand = [new CardInstance('s0-h', self::UNIT, 0), new CardInstance('s0-o', self::OVERWATCH, 0)];
        $state = self::main($hand);
        $referee = self::referee($state);

        self::assertContains('activate:s0-q,l0', self::offered($referee, $state), 'A219');
        $state = self::drained($referee, $referee->answer($state, 0, 'activate:s0-q,l0')->state);

        self::assertSame(RequestKind::MainPhase, $state->request?->kind);
        self::assertSame(Readiness::Spent, self::find($state, 0, ZoneKind::Legends, 's0-q')?->readiness, '{Spend}');
        self::assertSame(['s0-h', 's0-o'], self::ids($state, 0, ZoneKind::Hand), 'nothing is played');
        self::assertSame(['s0-u'], self::ids($state, 0, ZoneKind::Field));
    }

    public function test_river_ward_activates_without_a_playable_gear_in_the_react_step(): void
    {
        $state = self::react([]);
        $referee = self::referee($state);

        self::assertContains('react_activate:s1-q,l0', self::offered($referee, $state), 'A219, ADR 0801');
        $state = self::drained($referee, $referee->answer($state, 1, 'react_activate:s1-q,l0')->state);

        self::assertSame(RequestKind::React, $state->request?->kind, '9.11: back to the React Step');
        self::assertSame(Readiness::Spent, self::find($state, 1, ZoneKind::Legends, 's1-q')?->readiness, '{Spend}');
        self::assertSame([], self::ids($state, 1, ZoneKind::Hand));
        self::assertSame(['s1-u'], self::ids($state, 1, ZoneKind::Field), 'nothing is played');
    }

    /** With a Gear of cost 2 in hand, unchanged: it is played for free to a friendly holder, in both phases. */
    public function test_river_ward_with_a_playable_gear_plays_it(): void
    {
        $main = self::main([new CardInstance('s0-g', self::GEAR, 0)]);
        $react = self::react([new CardInstance('s1-g', self::GEAR, 1)]);
        foreach ([[$main, 0, 'activate:s0-q,l0'], [$react, 1, 'react_activate:s1-q,l0']] as [$state, $seat, $id]) {
            $referee = self::referee($state);
            self::assertContains($id, self::offered($referee, $state));
            $state = self::drained($referee, $referee->answer($state, $seat, $id)->state);

            $gear = self::find($state, $seat, ZoneKind::Field, sprintf('s%d-g', $seat));
            self::assertNotNull($gear?->equippedTo, $id);
            self::assertSame([], self::ids($state, $seat, ZoneKind::Hand), $id);
            self::assertSame(2, count(self::readyEddies($state, $seat)), $id . ': for free');
        }
    }

    /** Each choice of the effect answered by its first legal action, until no effect is left. */
    private static function drained(Referee $referee, GameState $state): GameState
    {
        for ($guard = 0; $guard < 20 && (null !== $state->effects->resolving || [] !== $state->effects->pending
            || null === $state->request); ++$guard) {
            $offer = $referee->offer($state);
            $turn = [RequestKind::React, RequestKind::MainPhase];
            $state = null !== $offer && !\in_array($offer->request->kind, $turn, true)
                ? $referee->answer($state, $offer->request->seat, $offer->actions[0]->id)->state
                : $referee->settle($state)->state;
        }

        return $state;
    }

    /**
     * Seat 0's Main Phase: River Ward face up and ready in its Legends area, a Unit on its field, two ready Eddies.
     *
     * @param list<CardInstance> $hand
     */
    private static function main(array $hand): GameState
    {
        $state = self::state();
        $state = $state->withSeat($state->seat(0)
            ->withCards(ZoneKind::Legends, [new CardInstance('s0-q', self::RIVER, 0, true, Readiness::Ready)])
            ->withCards(ZoneKind::Field, [new CardInstance('s0-u', self::UNIT, 0, true, Readiness::Ready)])
            ->withCards(ZoneKind::Eddies, self::eddies(0))
            ->withCards(ZoneKind::Hand, $hand));

        return $state->withRequest(new PendingRequest(0, RequestKind::MainPhase));
    }

    /**
     * Seat 0's Unit attacks seat 1's Gig area, in the React Step; seat 1 has River Ward in its Legends area, a Unit on
     * its field and two ready Eddies.
     *
     * @param list<CardInstance> $hand
     */
    private static function react(array $hand): GameState
    {
        $state = self::state();
        $state = $state->withSeat($state->seat(0)
            ->withCards(ZoneKind::Field, [new CardInstance('s0-a', self::BIG, 0, true, Readiness::Spent)]));
        $state = $state->withSeat($state->seat(1)
            ->withCards(ZoneKind::Legends, [new CardInstance('s1-q', self::RIVER, 1, true, Readiness::Ready)])
            ->withCards(ZoneKind::Field, [new CardInstance('s1-u', self::UNIT, 1, true, Readiness::Ready)])
            ->withCards(ZoneKind::Eddies, self::eddies(1))
            ->withCards(ZoneKind::Hand, $hand));

        return $state->withAttack(new Attack('s0-a', null, AttackStep::React))
            ->withRequest(new PendingRequest(1, RequestKind::React));
    }

    private static function state(): GameState
    {
        $deck = static fn (int $seat): array => array_map(
            static fn (int $i): CardInstance => new CardInstance(sprintf('s%d-d%d', $seat, $i), self::UNIT, $seat),
            range(1, 5),
        );
        $seats = [
            (new SeatState(0))->withCards(ZoneKind::Deck, $deck(0)),
            (new SeatState(1))->withCards(ZoneKind::Deck, $deck(1)),
        ];

        return (new GameState(7, $seats))->withFirstPlayer(0)->withTurn(3, 0, Phase::Main);
    }

    /** @return list<CardInstance> */
    private static function eddies(int $seat): array
    {
        return array_map(
            static fn (int $i): CardInstance => new CardInstance(
                sprintf('s%d-e%d', $seat, $i),
                self::UNIT,
                $seat,
                false,
                Readiness::Ready,
            ),
            [1, 2],
        );
    }

    /** @return list<CardInstance> */
    private static function readyEddies(GameState $state, int $seat): array
    {
        return array_values(array_filter(
            $state->seat($seat)->cards(ZoneKind::Eddies),
            static fn (CardInstance $card): bool => Readiness::Ready === $card->readiness,
        ));
    }

    private static function find(GameState $state, int $seat, ZoneKind $zone, string $id): ?CardInstance
    {
        foreach ($state->seat($seat)->cards($zone) as $card) {
            if ($id === $card->id) {
                return $card;
            }
        }

        return null;
    }

    /** @return list<string> */
    private static function ids(GameState $state, int $seat, ZoneKind $zone): array
    {
        return array_map(static fn (CardInstance $card): string => $card->id, $state->seat($seat)->cards($zone));
    }

    /** @return list<string> */
    private static function offered(Referee $referee, GameState $state): array
    {
        return array_map(
            static fn (LegalAction $action): string => $action->id,
            $referee->offer($state)->actions ?? [],
        );
    }

    private static function referee(GameState $state): Referee
    {
        $abilities = KnowledgeAbilities::inPlugin(Corpus::ROOT . '/src/Plugin/CyberpunkTCG');

        return Referee::for($state, null, new AbilityCharacteristics(Corpus::tracked(), $abilities), $abilities);
    }
}
