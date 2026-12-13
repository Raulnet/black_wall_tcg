<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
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
 * The {Quick} line of a Legend of the Legends area is offered in the React Step — cyberpunk E8/2.23.10, ADR 0801, FAQ
 * A107, 9.10, 11.30: on the CardAst of the corpus, for each Legend that prints one (Goro Takemura: Vengeful
 * Bodyguard, Dum Dum: Maelstrom Triggerman, River Ward: Detective on the Hunt), in the React Step and in the Main
 * Phase. A face-down Legend offers nothing.
 */
final class QuickLegendTest extends TestCase
{
    private const string BIG = 'rockn-rockerboy'; // power 8

    private const string SMALL = 'emergency-atlus'; // a Unit, cost 3

    private const string GORO = 'goro-takemura-vengeful-bodyguard';

    private const string DUM_DUM = 'dum-dum-maelstrom-triggerman';

    private const string RIVER = 'river-ward-detective-on-the-hunt';

    private const string GEAR = 'adrenaline-converter'; // a Gear, cost 2

    /**
     * FAQ A107, A2: a Unit played this turn (lagging) during the rival's turn, given {Blocker} by Goro from the Legends
     * area in the React Step, blocks the attack.
     */
    public function test_goro_gives_blocker_in_the_react_step_and_the_unit_played_this_turn_blocks(): void
    {
        $state = self::react(self::GORO, [new CardInstance('s1-u', self::SMALL, 1, true, Readiness::Ready, true)]);
        $referee = self::referee($state);

        self::assertNotContains('block:s1-u', self::offered($referee, $state), 'no {Blocker} yet');
        self::assertContains('react_activate:s1-q,l0', self::offered($referee, $state));
        $state = self::resolved($referee, $referee->answer($state, 1, 'react_activate:s1-q,l0')->state, 's1-u');

        self::assertSame(RequestKind::React, $state->request?->kind, '9.11: back to the React Step');
        self::assertSame(Readiness::Spent, self::card($state, ZoneKind::Legends, 's1-q')->readiness, '{Spend}');
        self::assertContains('block:s1-u', self::offered($referee, $state), 'A107, A2: it blocks');
        $blocked = $referee->answer($state, 1, 'block:s1-u')->state;
        self::assertSame('s1-u', $blocked->attack?->target, '9.9.1');
    }

    /** 11.30.2, FAQ A14: the same line is still activated in the Main Phase, from the Legends area. */
    public function test_goro_activates_in_the_main_phase(): void
    {
        self::assertContains('activate:s0-q,l0', self::offered(...self::main(self::GORO)));
    }

    /** FAQ A85: Dum Dum's {Quick} line, from the Legends area, in the React Step — on a Unit with no Gear. */
    public function test_dum_dum_activates_in_the_react_step(): void
    {
        $state = self::react(self::DUM_DUM, [self::piece('s1-u', self::SMALL)]);
        $referee = self::referee($state);

        self::assertContains('react_activate:s1-q,l1', self::offered($referee, $state));
        $state = self::resolved($referee, $referee->answer($state, 1, 'react_activate:s1-q,l1')->state, 's1-u');

        self::assertSame(RequestKind::React, $state->request?->kind);
        self::assertSame(Readiness::Spent, self::card($state, ZoneKind::Legends, 's1-q')->readiness);
    }

    public function test_dum_dum_activates_in_the_main_phase(): void
    {
        self::assertContains('activate:s0-q,l1', self::offered(...self::main(self::DUM_DUM)));
    }

    /** River Ward's « {Quick} {Spend} Play a Gear with cost 2 or less from your hand for free », in the React Step. */
    public function test_river_ward_activates_in_the_react_step(): void
    {
        $state = self::react(self::RIVER, [self::piece('s1-u', self::SMALL)]);
        $hand = [new CardInstance('s1-h', self::GEAR, 1)];
        $state = $state->withSeat($state->seat(1)->withCards(ZoneKind::Hand, $hand));
        $referee = self::referee($state);

        self::assertContains('react_activate:s1-q,l0', self::offered($referee, $state));
        $answer = $referee->answer($state, 1, 'react_activate:s1-q,l0');
        self::assertNotNull($answer->fact, 'accepted');
        self::assertSame(Readiness::Spent, self::card($answer->state, ZoneKind::Legends, 's1-q')->readiness);
    }

    public function test_river_ward_activates_in_the_main_phase(): void
    {
        [$referee, $state] = self::main(self::RIVER, [new CardInstance('s0-h', self::GEAR, 0)]);

        self::assertContains('activate:s0-q,l0', self::offered($referee, $state));
    }

    /** A face-down Legend shows no effect: nothing is offered, in the React Step or the Main Phase. */
    public function test_a_face_down_legend_offers_nothing(): void
    {
        foreach ([self::GORO => 'l0', self::DUM_DUM => 'l1', self::RIVER => 'l0'] as $legend => $line) {
            $state = self::react($legend, [self::piece('s1-u', self::SMALL)], false);
            $state = $state->withSeat($state->seat(1)
                ->withCards(ZoneKind::Hand, [new CardInstance('s1-h', self::GEAR, 1)]));
            $referee = self::referee($state);

            self::assertSame([], array_values(array_filter(
                self::offered($referee, $state),
                static fn (string $id): bool => str_starts_with($id, 'react_activate'),
            )), $legend);
            self::assertSame('8.14', $referee->offer($state)?->judge(1, 'react_activate:s1-q,' . $line)->rule);
            [$main, $mainState] = self::main($legend, [new CardInstance('s0-h', self::GEAR, 0)], false);
            self::assertNotContains('activate:s0-q,' . $line, self::offered($main, $mainState), $legend);
        }
    }

    /**
     * Not decided (E8/2.23.10, « Livrée »): a {Quick} line a Gear equipped to a Legend of the Legends area gives it
     * (Overwatch: Panam's Gift) stays refused in the React Step under 11.30.1.2.
     */
    public function test_a_gear_equipped_to_a_legend_of_the_legends_area_is_left_as_it_was(): void
    {
        $state = self::react(self::GORO, [self::piece('s1-u', self::SMALL)]);
        $legends = [...$state->seat(1)->cards(ZoneKind::Legends),
            new CardInstance('s1-o', 'overwatch-panam-s-gift', 1, true, Readiness::Ready, false, 's1-q')];
        $state = $state->withSeat($state->seat(1)->withCards(ZoneKind::Legends, $legends)
            ->withCards(ZoneKind::Hand, [new CardInstance('s1-h', self::SMALL, 1)]));
        $referee = self::referee($state);

        self::assertNotContains('react_activate:s1-o,l1', self::offered($referee, $state));
        self::assertSame('11.30.1.2', $referee->offer($state)?->judge(1, 'react_activate:s1-o,l1')->rule);
    }

    /** The effect resolved to the end, `$target` chosen when a target is asked. */
    private static function resolved(Referee $referee, GameState $state, string $target): GameState
    {
        for ($guard = 0; $guard < 10 && RequestKind::React !== $state->request?->kind; ++$guard) {
            $offer = $referee->offer($state);
            $state = null !== $offer && RequestKind::ChooseTargets === $offer->request->kind
                ? $referee->answer($state, 1, 'choose_targets:' . $target)->state
                : $referee->settle($state)->state;
        }

        return $state;
    }

    /**
     * Seat 0's Unit attacks seat 1's Gig area, in the React Step; seat 1 has `$legend` in its Legends area, `$units` on
     * its field and two ready Eddies.
     *
     * @param list<CardInstance> $units
     */
    private static function react(string $legend, array $units, bool $faceUp = true): GameState
    {
        $state = self::state([self::piece('s0-a', self::BIG)], $units);
        $state = $state->withSeat($state->seat(1)
            ->withCards(ZoneKind::Legends, [new CardInstance('s1-q', $legend, 1, $faceUp, Readiness::Ready)])
            ->withCards(ZoneKind::Eddies, self::eddies(1)));

        return $state->withAttack(new Attack('s0-a', null, AttackStep::React))
            ->withRequest(new PendingRequest(1, RequestKind::React));
    }

    /**
     * Seat 0's Main Phase, `$legend` in its Legends area, a Unit on its field and two ready Eddies.
     *
     * @param list<CardInstance> $hand
     *
     * @return array{Referee, GameState}
     */
    private static function main(string $legend, array $hand = [], bool $faceUp = true): array
    {
        $state = self::state([self::piece('s0-u', self::SMALL)], []);
        $state = $state->withSeat($state->seat(0)
            ->withCards(ZoneKind::Legends, [new CardInstance('s0-q', $legend, 0, $faceUp, Readiness::Ready)])
            ->withCards(ZoneKind::Eddies, self::eddies(0))
            ->withCards(ZoneKind::Hand, $hand))
            ->withRequest(new PendingRequest(0, RequestKind::MainPhase));

        return [self::referee($state), $state];
    }

    /** @return list<CardInstance> */
    private static function eddies(int $seat): array
    {
        return array_map(
            static fn (int $i): CardInstance => new CardInstance(
                sprintf('s%d-e%d', $seat, $i),
                self::SMALL,
                $seat,
                false,
                Readiness::Ready,
            ),
            [1, 2],
        );
    }

    private static function card(GameState $state, ZoneKind $zone, string $id): CardInstance
    {
        foreach ($state->seat((int) str_starts_with($id, 's1'))->cards($zone) as $card) {
            if ($id === $card->id) {
                return $card;
            }
        }

        self::fail(sprintf('%s is not in %s.', $id, $zone->value));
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
        return Referee::for($state, null, self::cards(), self::abilities());
    }

    private static function abilities(): Abilities
    {
        return KnowledgeAbilities::inPlugin(Corpus::ROOT . '/src/Plugin/CyberpunkTCG');
    }

    private static function cards(): AbilityCharacteristics
    {
        return new AbilityCharacteristics(Corpus::tracked(), self::abilities());
    }

    private static function piece(string $id, string $card): CardInstance
    {
        return new CardInstance($id, $card, (int) str_starts_with($id, 's1'), true, Readiness::Ready);
    }

    /**
     * @param list<CardInstance> $zero
     * @param list<CardInstance> $one
     */
    private static function state(array $zero, array $one): GameState
    {
        $deck = static fn (int $seat): array => array_map(
            static fn (int $i): CardInstance => new CardInstance(sprintf('s%d-d%d', $seat, $i), self::SMALL, $seat),
            range(1, 5),
        );
        $seats = [
            (new SeatState(0))->withCards(ZoneKind::Field, $zero)->withCards(ZoneKind::Deck, $deck(0)),
            (new SeatState(1))->withCards(ZoneKind::Field, $one)->withCards(ZoneKind::Deck, $deck(1)),
        ];

        return (new GameState(7, $seats))->withFirstPlayer(0)->withTurn(3, 0, Phase::Main);
    }
}
