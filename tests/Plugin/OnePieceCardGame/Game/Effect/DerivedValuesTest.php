<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Effect;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Battle\BattleApplier;
use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Battle\PrintedPower;
use App\Plugin\OnePieceCardGame\Game\Battle\UnknownPowers;
use App\Plugin\OnePieceCardGame\Game\Effect\CountedValues;
use App\Plugin\OnePieceCardGame\Game\Effect\NoPermanentEffects;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Play\CurrentCost;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.1 — the power and the cost DERIVED at each read: printed (or a base set, the highest, 4.9.2.1), plus the
 * effects in progress, plus 1000 per DON!! during its owner's turn (6.5.5.2); a cost never below zero outside the
 * calculation (1.3.6.2); a power printed « - » unknown, and kept out of battle by the provisional restriction.
 */
final class DerivedValuesTest extends TestCase
{
    public function test_the_power_is_printed_or_based_plus_the_effects_plus_the_don_of_its_owners_turn(): void
    {
        $game = BattleGames::atTurn(14, TurnGames::KOALA, TurnGames::KOALA, 3);
        $seat = BattleGames::active($game);
        $mine = EffectGames::leader($seat);
        $theirs = EffectGames::leader(1 - $seat);
        $game = BattleGames::donGivenTo(BattleGames::donGivenTo($game, $seat, $mine, 2), 1 - $seat, $theirs, 3);
        $power = new CurrentPower(SetupGames::corpus());
        $printed = (int) SetupGames::corpus()->card(EffectGames::card($game->state, $theirs)->cardNumber)->power;

        $game = EffectGames::with(
            $game,
            EffectGames::effect($seat, [$mine], EffectDuration::ThisTurn, 3000, ModifiedValue::BasePower),
            EffectGames::effect(1 - $seat, [$mine], EffectDuration::ThisTurn, 7000, ModifiedValue::BasePower),
            EffectGames::effect($seat, [$mine], EffectDuration::ThisTurn, 1000),
            EffectGames::effect(1 - $seat, [$mine], EffectDuration::ThisTurn, -500),
            EffectGames::effect($seat, [$theirs], EffectDuration::ThisTurn, -30000),
        );
        $state = $game->state;
        self::assertSame(7000 + 1000 - 500 + 2000, $power->of($state, $seat, EffectGames::card($state, $mine)));
        self::assertSame(
            $printed - 30000,
            $power->of($state, 1 - $seat, EffectGames::card($state, $theirs)),
            'negative (1.3.6.1), and its three DON!! count only during its owner\'s turn',
        );
    }

    /** A Count is counted at each read, never frozen: one more card in the trash, one more step. */
    public function test_a_count_is_recomputed_at_each_read(): void
    {
        $game = BattleGames::atTurn(14, TurnGames::KOALA, TurnGames::KOALA, 3);
        $seat = BattleGames::active($game);
        $trash = new class () implements CountedValues {
            public function of(GameState $state, Modification $modification): int
            {
                return 1000 * $state->seat(0)->zone(ZoneKind::Trash)->count();
            }
        };
        $power = new CurrentPower(SetupGames::corpus(), new NoPermanentEffects(), $trash);
        $leader = EffectGames::leader(1 - $seat);
        $game = EffectGames::with(
            $game,
            EffectGames::effect(1 - $seat, [$leader], EffectDuration::UntilStartOfYourNextTurn, null, count: 't0.c'),
        );
        $before = $power->of($game->state, 1 - $seat, EffectGames::card($game->state, $leader));

        $moved = PlayGames::arranged($game, 0, static function (array $data): array {
            $data['zones']['trash'][] = array_diff_key(array_shift($data['zones']['deck']), ['state' => true]);

            return $data;
        });
        self::assertSame(
            (int) $before + 1000,
            $power->of($moved->state, 1 - $seat, EffectGames::card($moved->state, $leader)),
        );
    }

    /** After a rewind, the power is that of the state rewound to — effects and all. */
    public function test_after_a_rewind_the_power_is_that_of_the_state_rewound_to(): void
    {
        $game = TurnGames::turns(TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA), 2);
        $seat = (int) $game->state->activeSeat;
        $leader = EffectGames::leader($seat);
        $origin = EffectGames::with($game, EffectGames::effect($seat, [$leader], EffectDuration::ThisTurn, 3000));
        $power = new CurrentPower(SetupGames::corpus());
        $printed = (int) SetupGames::corpus()->card(EffectGames::card($origin->state, $leader)->cardNumber)->power;
        self::assertSame($printed + 3000, $power->of($origin->state, $seat, EffectGames::card($origin->state, $leader)));

        $later = TurnGames::endMainPhase($origin);
        self::assertSame($printed, $power->of($later->state, $seat, EffectGames::card($later->state, $leader)));

        $back = SetupGames::referee()->rewind($later, 0);
        self::assertSame(SetupGames::bytes($origin->state), SetupGames::bytes($back->state));
        self::assertSame($printed + 3000, $power->of($back->state, $seat, EffectGames::card($back->state, $leader)));
    }

    /** 2.7.6, 1.3.6.2: the cost raised and reduced, never below zero outside the calculation; « - » stays unknown. */
    public function test_the_cost_is_derived_and_never_below_zero(): void
    {
        [$game, $card, $printed] = $this->aPlayCostingTwoOrMore();
        $seat = (int) $game->state->activeSeat;
        $cost = new CurrentCost(SetupGames::corpus());
        $at = static fn (int ...$amounts): ?int => $cost->of(EffectGames::with($game, ...array_map(
            static fn (int $amount) => EffectGames::effect(
                $seat,
                [$card],
                EffectDuration::ThisTurn,
                $amount,
                ModifiedValue::Cost,
            ),
            $amounts,
        ))->state, EffectGames::card($game->state, $card));

        self::assertSame($printed + 2, $at(2));
        self::assertSame(0, $at(-20));
        self::assertSame($printed + 1, $at(-20, 21), '1.3.6.2.1: the negative value counts in the calculation');
        $based = EffectGames::with($game, EffectGames::effect(
            $seat,
            [$card],
            EffectDuration::ThisTurn,
            12,
            ModifiedValue::BaseCost,
        ), EffectGames::effect(
            $seat,
            [$card],
            EffectDuration::ThisTurn,
            9,
            ModifiedValue::BaseCost,
        ));
        self::assertSame(12, $cost->of($based->state, EffectGames::card($game->state, $card)), '4.9.2.2: the highest');
    }

    /** The current cost is the offer's AND the payment's, the same number. */
    public function test_the_current_cost_is_offered_and_paid_at_the_same_number(): void
    {
        [$game, $card, $printed] = $this->aPlayCostingTwoOrMore();
        $seat = (int) $game->state->activeSeat;
        $active = count($game->state->seat($seat)->donsIn(DonState::Active));
        $cheaper = EffectGames::with($game, EffectGames::effect(
            $seat,
            [$card],
            EffectDuration::ThisTurn,
            -1,
            ModifiedValue::Cost,
        ));

        $open = PlayGames::answer($cheaper, 'play_card:' . $card);
        self::assertSame($printed - 1, SetupGames::referee()->offer($open)?->request->amount);
        $paid = PlayGames::answer($open, 'pay_cost');
        self::assertSame($printed - 1, $paid->log->facts[0]->payment->rested);

        $dearer = EffectGames::with($game, EffectGames::effect(
            $seat,
            [$card],
            EffectDuration::ThisTurn,
            $active - $printed + 1,
            ModifiedValue::Cost,
        ));
        self::assertNotContains('play_card:' . $card, PlayGames::of($dearer, ActionKind::PlayCard));
    }

    /**
     * 2.6, PROVISIONAL: a Leader or Character whose power the corpus prints « - » is unknown — never zero —, neither an
     * attacker nor a target, refused when a fact names it, and named by `UnknownPowers`.
     */
    public function test_a_power_printed_dash_is_unknown_and_kept_out_of_every_battle(): void
    {
        $game = BattleGames::atTurn(13, TurnGames::ROBIN, TurnGames::ROBIN, 3);
        $seat = BattleGames::active($game);
        $dash = static fn (string $number): bool => OnePieceCardCategory::Character
            === SetupGames::corpus()->card($number)->category && null === SetupGames::corpus()->card($number)->power;
        [$game, $attacker] = EffectGames::placed($game, $seat, $dash, 'active');
        [$game, $target] = EffectGames::placed($game, 1 - $seat, $dash, 'rested');
        $unknown = new UnknownPowers(new PrintedPower(SetupGames::corpus()));

        self::assertNull((new CurrentPower(SetupGames::corpus()))->of(
            $game->state,
            $seat,
            EffectGames::card($game->state, $attacker),
        ));
        self::assertSame([$attacker, $target], array_values(array_intersect(
            $unknown->onField($game->state),
            [$attacker, $target],
        )));
        $attacks = PlayGames::of($game, ActionKind::DeclareAttack);
        self::assertContains('declare_attack:' . EffectGames::leader($seat), $attacks);
        self::assertNotContains('declare_attack:' . $attacker, $attacks);
        $declared = PlayGames::answer($game, 'declare_attack:' . EffectGames::leader($seat));
        self::assertSame(
            ['attack_target:' . EffectGames::leader(1 - $seat)],
            PlayGames::of($declared, ActionKind::AttackTarget),
        );

        $this->expectException(\DomainException::class);
        (new BattleApplier(BattleGames::rights()))->apply(
            $game->state,
            new Fact($seat, FactKind::DeclareAttack, [$attacker]),
        );
    }

    /** @return array{0: \App\Plugin\OnePieceCardGame\Game\LiveGame, 1: string, 2: int} */
    private function aPlayCostingTwoOrMore(): array
    {
        $game = TurnGames::turns(TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA), 4);
        foreach (PlayGames::of($game, ActionKind::PlayCard) as $play) {
            $card = substr($play, strlen('play_card:'));
            $cost = SetupGames::corpus()->card(EffectGames::card($game->state, $card)->cardNumber)->cost;
            if (null !== $cost && $cost >= 2) {
                return [new \App\Plugin\OnePieceCardGame\Game\LiveGame($game->state), $card, $cost];
            }
        }
        self::fail('the fifth turn offers a play of cost 2 or more');
    }
}
