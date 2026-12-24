<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Effects;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectSource;
use App\Plugin\CyberpunkTCG\Game\State\Effect\TurnMark;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSeatMask;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStepView;
use App\Tests\Plugin\CyberpunkTCG\Game\Engine\Setups;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;
use App\Tests\Plugin\CyberpunkTCG\Game\State\States;
use PHPUnit\Framework\TestCase;

/**
 * What one seat may read of a real setup — cyberpunk E8/4.3: one test per thing hidden, and the invariance (two states
 * that differ only by what a seat does not see give it the same projection, byte for byte).
 *
 * The setup is `gig control GGY` (seat 0) against `Hanako Control BBG` (seat 1), played by the pure engine: the first
 * player goes first, seat 0 takes its mulligan, seat 1 keeps — every imposed step and every answer of the setup is met.
 */
final class CyberpunkSeatMaskTest extends TestCase
{
    private const int SEED = 2026;

    public function test_the_rival_s_hand_is_hidden_and_counted_the_own_hand_is_seen(): void
    {
        $state = $this->playedSetup()['state'];
        $seen = CyberpunkSeatMask::state($state, 0);

        $rival = $seen['seats'][1]['zones']['hand'];
        self::assertSame(
            array_map(static fn (int $rank): array => ['id' => sprintf('s1-hand-%02d', $rank), 'hidden' => true,
                'state' => null], range(0, 5)),
            $rival,
        );
        self::assertSame($state->toArray()['seats'][0]['zones']['hand'], $seen['seats'][0]['zones']['hand']);
    }

    public function test_both_decks_are_hidden_even_to_their_own_player_and_counted(): void
    {
        $state = $this->playedSetup()['state'];
        foreach ([0, 1] as $viewer) {
            foreach ([0, 1] as $seat) {
                $deck = CyberpunkSeatMask::state($state, $viewer)['seats'][$seat]['zones']['deck'];
                self::assertCount(count($state->seat($seat)->cards(ZoneKind::Deck)), $deck);
                self::assertSame([true], array_values(array_unique(array_column($deck, 'hidden'))));
                self::assertSame(sprintf('s%d-deck-00', $seat), $deck[0]['id']);
            }
        }
    }

    /** 5.7.4.1 and 7.7: the three Legends are face down and shuffled, unknown to both seats; spent or ready is seen. */
    public function test_a_face_down_legend_is_hidden_to_both_seats_its_orientation_seen(): void
    {
        $state = $this->playedSetup()['state'];
        $first = (int) $state->firstPlayer;
        foreach ([0, 1] as $viewer) {
            $legends = CyberpunkSeatMask::state($state, $viewer)['seats'][$first]['zones']['legends'];
            self::assertSame(
                [
                    ['id' => sprintf('s%d-legends-00', $first), 'hidden' => true, 'state' => 'spent'],
                    ['id' => sprintf('s%d-legends-01', $first), 'hidden' => true, 'state' => 'spent'],
                    ['id' => sprintf('s%d-legends-02', $first), 'hidden' => true, 'state' => 'ready'],
                ],
                $legends,
            );
        }
    }

    public function test_the_seed_and_the_draw_counter_are_never_served_to_a_seat(): void
    {
        foreach ($this->playedSetup()['states'] as $state) {
            foreach ([0, 1] as $viewer) {
                $seen = CyberpunkSeatMask::state($state, $viewer);
                self::assertArrayNotHasKey('seed', $seen);
                self::assertArrayNotHasKey('randomDraws', $seen);
            }
        }
    }

    /** ADR 0681: the kind of the request open and the seat asked are public — both seats read them (4.3.1). */
    public function test_the_request_open_is_served_to_both_seats(): void
    {
        $asked = array_values(array_filter(
            $this->playedSetup()['states'],
            static fn (GameState $state): bool => null !== $state->request,
        ));
        self::assertNotEmpty($asked);
        foreach ($asked as $state) {
            $seat = (int) $state->request?->seat;
            self::assertSame($state->request?->toArray(), CyberpunkSeatMask::state($state, $seat)['request']);
            self::assertSame($state->request?->toArray(), CyberpunkSeatMask::state($state, 1 - $seat)['request']);
        }
    }

    /** The dice of the fixer area (5.10.2), the turn, the first player: public, served as they are. */
    public function test_what_is_public_is_served_whole(): void
    {
        $state = $this->playedSetup()['state'];
        $whole = $state->toArray();
        $seen = CyberpunkSeatMask::state($state, 1);
        foreach ([0, 1] as $seat) {
            self::assertSame($whole['seats'][$seat]['zones']['fixer'], $seen['seats'][$seat]['zones']['fixer']);
            self::assertSame([], $seen['seats'][$seat]['zones']['trash']);
        }
        foreach (['turn', 'firstPlayer', 'activeSeat', 'phase'] as $key) {
            self::assertSame($whole[$key], $seen[$key]);
        }
    }

    /** A step names the rival's cards by their place, and serves neither the ranks of the draws nor their counter. */
    public function test_a_step_names_what_the_seat_does_not_see_by_its_place(): void
    {
        $views = [];
        foreach ($this->playedSetup()['steps'] as [$before, $view, $after]) {
            $views[$view['step'] ?? $view['actionId']] = CyberpunkSeatMask::step($view, $before, $after, 1);
        }

        self::assertArrayNotHasKey('draws', $views['roll_for_chooser']);
        self::assertCount(2, $views['roll_for_chooser']['revealed']['rolls']);
        self::assertSame(
            [['seat' => 0, 'zone' => 'deck'], ['seat' => 1, 'zone' => 'deck'], ['seat' => 0, 'zone' => 'legends'],
                ['seat' => 1, 'zone' => 'legends']],
            $views['shuffle_and_draw']['shuffled'],
        );
        $first = $this->playedSetup()['state']->firstPlayer;
        self::assertSame(
            [sprintf('s%d-legends-00', $first), sprintf('s%d-legends-01', $first)],
            $views['spend_legends']['spent'],
        );
        self::assertArrayNotHasKey('spent', $views['shuffle_and_draw'], '7.7.4 comes after the mulligans (ADR 0674)');
        $drawn = $views['shuffle_and_draw']['drawn'];
        self::assertSame(
            ['s0-hand-00', 's0-hand-01', 's0-hand-02', 's0-hand-03', 's0-hand-04', 's0-hand-05'],
            $drawn[0]['cards'],
        );
        self::assertStringStartsWith('s1-m', $drawn[1]['cards'][0], 'its own draw is seen by its identity');
        self::assertSame(
            ['s0-hand-00', 's0-hand-01', 's0-hand-02', 's0-hand-03', 's0-hand-04', 's0-hand-05'],
            $views['use_mulligan']['returned'],
        );
        self::assertSame([['seat' => 0, 'zone' => 'deck']], $views['mulligan_redraw']['shuffled']);
    }

    /** No identity of the rival's cards is served to a seat, in any state or any step of the setup. */
    /**
     * E8/2.7 — a call paid by a face-down Eddie: the Eddie that paid is named by its place for both seats (ADR 0680),
     * the Legend called is face up and served as it is, with its {CALL} skipped.
     */
    public function test_a_call_names_the_face_down_eddie_that_paid_by_its_place_and_serves_the_legend(): void
    {
        $main = TurnStates::main();
        $legends = $main->seat(0)->cards(ZoneKind::Legends);
        $legends[0] = TurnStates::card('s0-l1', 'legend-x-sell-call', 0, false, Readiness::Ready);
        $main = $main->withSeat($main->seat(0)->withCards(ZoneKind::Legends, $legends));
        $answer = Referee::for($main, null, new SlugCharacteristics())->answer($main, 0, 'call_legend:s0-l1');
        self::assertNotNull($answer->fact);
        $view = CyberpunkStepView::answer($answer->fact, null, $main, $answer->state, $answer->paid, $answer->skipped);

        self::assertSame(['s0-m8'], $view['paid']);
        self::assertSame(['card' => 's0-l1', 'state' => 'ready'], $view['called']);
        self::assertSame('call', $view['skipped'][0]['genre']);
        foreach ([0, 1] as $viewer) {
            $seen = CyberpunkSeatMask::step($view, $main, $answer->state, $viewer);
            self::assertNotSame(['s0-m8'], $seen['paid'], 'a face-down Eddie is hidden to every seat');
            self::assertCount(1, $seen['paid']);
            self::assertSame([$view['called'], $view['skipped']], [$seen['called'], $seen['skipped']]);
        }
    }

    /**
     * E8/2.8 — a Legend played to the field (B3, B13): the step serves `paid` (masked by place), `played` — where it
     * went, its orientation, its Lag, the Gear that followed — and `skipped`, its {PLAY}; the card played is public.
     */
    public function test_a_card_played_serves_where_it_went_what_paid_and_its_play_skipped(): void
    {
        $main = TurnStates::main();
        $zero = $main->seat(0);
        $legends = $zero->cards(ZoneKind::Legends);
        $legends = [
            ...array_slice($legends, 0, 2),
            TurnStates::card('s0-l3', 'legend-2-play', 0, true, Readiness::Spent),
            TurnStates::card('s0-m12', 'gear-1', 0, true, null)->withEquippedTo('s0-l3'),
        ];
        $main = $main->withSeat($zero->withCards(ZoneKind::Legends, $legends));
        $answer = Referee::for($main, null, new SlugCharacteristics())->answer($main, 0, 'play_legend:s0-l3');
        self::assertNotNull($answer->fact);
        $view = CyberpunkStepView::answer($answer->fact, null, $main, $answer->state, $answer->paid, $answer->skipped);

        self::assertSame(['s0-m8', 's0-l1'], $view['paid']);
        self::assertSame([
            'card' => 's0-l3',
            'printed' => 'legend-2-play',
            'zone' => 'field',
            'state' => 'spent',
            'lag' => true,
            'holder' => null,
            'gears' => ['s0-m12'],
        ], $view['played']);
        self::assertSame(
            [['card' => 's0-l3', 'printed' => 'legend-2-play', 'genre' => 'play', 'rule' => '11.24.1']],
            $view['skipped'],
        );
        foreach ([0, 1] as $viewer) {
            $seen = CyberpunkSeatMask::step($view, $main, $answer->state, $viewer);
            self::assertNotContains('s0-m8', $seen['paid'], 'a face-down Eddie is named by its place');
            self::assertSame([$view['played'], $view['skipped']], [$seen['played'], $seen['skipped']]);
        }
    }

    /**
     * E8/2.9 — an attack on the Gig area (B6, B8): `attack` serves the attacker and the target, `end_react_step` the
     * step the attack goes on to, `open_steal_step` the power and the count, `steal` the dice stolen with their value;
     * all public, served to both seats as they are.
     */
    public function test_an_attack_serves_its_attacker_its_target_and_the_gigs_stolen_to_both_seats(): void
    {
        $main = TurnStates::main();
        $zero = $main->seat(0);
        $field = $zero->cards(ZoneKind::Field);
        $field[0] = TurnStates::card('s0-m5', 'unit-3-p6', 0, true, Readiness::Ready);
        $main = $main->withSeat($zero->withCards(ZoneKind::Field, $field));
        $referee = Referee::for($main, null, new SlugCharacteristics());
        $views = [];
        $state = $main;
        foreach ([[0, 'attack:s0-m5,s1-gig'], [1, 'end_react_step'], [0, 'steal_gig:s1-d4']] as [$seat, $action]) {
            $answer = $referee->answer($state, $seat, $action);
            self::assertNotNull($answer->fact, $action);
            $views[$answer->fact->action->kind->value] = [
                CyberpunkStepView::answer($answer->fact, null, $state, $answer->state, $answer->paid, $answer->skipped),
                $state,
                $answer->state,
            ];
            $state = $answer->state;
            while (null !== $step = $referee->advance($state)) {
                $views[$step->step->value] = [CyberpunkStepView::imposed($step, $state), $state, $step->state];
                $state = $step->state;
            }
        }

        self::assertSame(['attacker' => 's0-m5', 'target' => 's1-gig'], $views['attack'][0]['attack']);
        self::assertSame([], $views['attack'][0]['skipped']);
        self::assertSame('steal', $views['end_react_step'][0]['next']);
        self::assertSame(['power' => 6, 'steals' => 1, 'toChoose' => 1], $views['open_steal_step'][0]['revealed']);
        self::assertSame('s1-d4', $views['steal_gig'][0]['chosen']);
        self::assertSame([['die' => 's1-d4', 'owner' => 1, 'value' => 3]], $views['steal'][0]['revealed']['stolen']);
        self::assertSame([], $views['steal'][0]['skipped']);
        foreach ($views as [$view, $before, $after]) {
            foreach ([0, 1] as $viewer) {
                $seen = CyberpunkSeatMask::step($view, $before, $after, $viewer);
                unset($view['draws']);
                self::assertSame($view, $seen, 'an attack hides nothing');
            }
        }
    }

    public function test_no_identity_of_the_rival_s_hidden_cards_is_served(): void
    {
        $setup = $this->playedSetup();
        $served = array_map(static fn (GameState $state): array => CyberpunkSeatMask::state($state, 0), $setup['states']);
        foreach ($setup['steps'] as [$before, $view, $after]) {
            $served[] = CyberpunkSeatMask::step($view, $before, $after, 0);
        }

        self::assertDoesNotMatchRegularExpression('/s1-[lm]\d/', (string) json_encode($served));
        self::assertMatchesRegularExpression('/s1-[lm]\d/', (string) json_encode($setup['state']->toArray()));
    }

    /**
     * The invariance: the identities of seat 1's cards permuted among themselves, another seed and another draw
     * counter — what seat 0 does not see — give seat 0 the same states and the same steps, byte for byte.
     */
    /**
     * Contract 1.5 (E8/1.7): no card a seat does not see passes through the effects — a source by its place, a binding
     * by its place, a first time past only for a card the seat sees a copy of. The cards it sees stay as they are.
     */
    public function test_the_effects_name_no_hidden_card_to_a_seat(): void
    {
        $state = States::effects();
        $rival = CyberpunkSeatMask::state($state, 1)['effects'];
        $own = CyberpunkSeatMask::state($state, 0)['effects'];

        self::assertSame(['s0-hand-00'], $rival['resolving']['done'][0]['cards'], 'the card drawn, in a hidden hand');
        self::assertSame(['s0-m1'], $own['resolving']['done'][0]['cards'], 'its own hand, seen');
        self::assertSame($state->effects->toArray()['pending'], $rival['pending'], 'a field is public');
        self::assertStringNotContainsString('"s0-m1"', json_encode($rival, JSON_THROW_ON_ERROR));

        $hidden = States::effects()->withEffects(new Effects(1, [new EffectInstance(
            1,
            0,
            new EffectSource('s0-m1', 'card-2', 0, 0, ZoneKind::Hand, false),
            0,
        )], null, [], [], [new TurnMark('card-14', 0, 0, null, 3)]));
        $served = CyberpunkSeatMask::state($hidden, 1)['effects'];
        self::assertSame(['id' => 's0-hand-00', 'hidden' => true], $served['pending'][0]['source']);
        self::assertSame([], $served['oncePerTurn'], 'no copy of card-14 is seen by seat 1');
    }

    public function test_two_states_differing_only_by_what_a_seat_does_not_see_project_the_same_for_it(): void
    {
        $setup = $this->playedSetup();
        $other = static fn (GameState $state): GameState => self::permuted($state);
        foreach ($setup['states'] as $rank => $state) {
            self::assertNotSame(json_encode($state->toArray()), json_encode($other($state)->toArray()));
            self::assertSame(
                json_encode(CyberpunkSeatMask::state($state, 0)),
                json_encode(CyberpunkSeatMask::state($other($state), 0)),
                'state ' . $rank,
            );
        }
        foreach ($setup['steps'] as $index => [$before, $view, $after, $step]) {
            $twin = $step instanceof StepTaken
                ? CyberpunkStepView::imposed(new StepTaken(
                    $step->step,
                    $step->seat,
                    $other($after),
                    $step->revealed,
                    array_map(static fn (int $draw): int => $draw + 100, $step->draws),
                ), $other($before))
                : $view;
            self::assertSame(
                json_encode(CyberpunkSeatMask::step($view, $before, $after, 0)),
                json_encode(CyberpunkSeatMask::step($twin, $other($before), $other($after), 0)),
                'step ' . $index,
            );
        }
    }

    /**
     * The setup, played: every state, every step with the state before and after it, and the state reached.
     *
     * @return array{state: GameState, states: list<GameState>,
     *     steps: list<array{0: GameState, 1: array<string, mixed>, 2: GameState, 3: StepTaken|null}>}
     */
    private function playedSetup(): array
    {
        $state = Setups::origin('gig_control_ggy.txt', 'hanako_control_bbg.txt', self::SEED);
        $referee = Referee::for($state);
        $states = [$state];
        $steps = [];
        for ($guard = 0; $guard < 40; ++$guard) {
            $step = $referee->advance($state);
            if (null !== $step) {
                $steps[] = [$state, CyberpunkStepView::imposed($step, $state), $step->state, $step];
                $states[] = $state = $step->state;
                continue;
            }
            $offer = RequestKind::MainPhase === $state->request?->kind ? null : $referee->offer($state);
            if (null === $offer) {
                return ['state' => $state, 'states' => $states, 'steps' => $steps];
            }
            $seat = $offer->request->seat;
            $actionId = match ($offer->request->kind->value) {
                'first_or_second' => 'go_first',
                'roll_in' => $offer->actions[0]->id,
                default => 0 === $seat ? 'use_mulligan' : 'keep_hand',
            };
            $answer = $referee->answer($state, $seat, $actionId);
            \assert(null !== $answer->fact);
            $view = CyberpunkStepView::answer($answer->fact, null, $state, $answer->state);
            $steps[] = [$state, $view, $answer->state, null];
            $states[] = $state = $answer->state;
        }

        self::fail('The setup did not come to rest.');
    }

    /** Seat 1's cards trade their identities by one rank along a fixed order; another seed, another counter. */
    private static function permuted(GameState $state): GameState
    {
        $ids = [];
        foreach ($state->seat(1)->allCards() as $card) {
            $ids[$card->id] = $card->card;
        }
        ksort($ids);
        $keys = array_keys($ids);
        $next = array_combine($keys, [...array_slice($keys, 1), $keys[0]]);
        $seat = $state->seat(1);
        foreach (ZoneKind::cardZones() as $zone) {
            $seat = $seat->withCards($zone, array_map(static fn (CardInstance $card): CardInstance => new CardInstance(
                $next[$card->id],
                $ids[$next[$card->id]],
                $card->owner,
                $card->faceUp,
                $card->readiness,
            ), $seat->cards($zone)));
        }
        $twin = new GameState(
            null === $state->seed ? 1 : $state->seed + 1,
            [$state->seat(0), $seat],
            $state->turn,
            $state->firstPlayer,
            $state->activeSeat,
            $state->phase,
            $state->randomDraws + 7,
            $state->request,
            phaseStep: $state->phaseStep,
        );

        return $twin;
    }
}
