<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclarationRefused;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredGame;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredPoint;
use App\Plugin\CyberpunkTCG\Game\Effect\ActivationCost;
use App\Plugin\CyberpunkTCG\Game\Effect\Lasting;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\AttackPermits;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Persistents;
use App\Plugin\CyberpunkTCG\Game\Effect\Restriction\Restrictions;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\AttackRules;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\PassRules;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectSource;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectWhile;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use App\Tests\Plugin\CyberpunkTCG\Game\Declared\TurnDeclarations;
use PHPUnit\Framework\TestCase;

/**
 * The attack by an effect and the prohibitions with a duration — cyberpunk E8/2.23.2: each written as the CardAst of
 * the corpus prints it (the card named on each test). A resolution is played on the board of {@see EffectGames}; a
 * lasting effect is read on a board of corpus cards, seat 0 the controller of the effect, `s1-x` and `s1-y` seat 1's
 * Units, `s0-a` seat 0's.
 */
final class AttackAndProhibitionsTest extends TestCase
{
    private const string UNIT = '6th-street-recruits';

    /** Chrome Reverie: « A rival Unit can't attack until your next turn » — one chosen, nothing else stored (10.23). */
    public function test_a_prohibition_resolved_names_its_unit_and_no_amount(): void
    {
        $state = EffectGames::state();
        $referee = EffectGames::referee($state, [LineAbilities::play(0, [self::effects('chrome-reverie')[0]])]);
        [$after] = HandAndDeckGames::run($referee, $state, ['choose_targets:s1-m2']);

        $all = $after->effects->lasting;
        $lasting = end($all);
        self::assertNotFalse($lasting);
        self::assertSame(
            [['s1-m2'], null, EffectDuration::UntilYourNextTurn, 'effects.0'],
            [$lasting->cards, $lasting->amount, $lasting->duration, $lasting->at],
        );
    }

    /** Chrome Reverie on seat 1's turn: its Unit can't attack (2.6), another can; at seat 0's next turn it ends. */
    public function test_a_prohibition_to_attack_holds_then_ends_at_its_controller_s_next_turn(): void
    {
        $until = EffectDuration::UntilYourNextTurn;
        $state = self::lasting(self::board(4, 1), 'chrome-reverie', 'effects.0', ['s1-x'], $until);
        $rules = self::attackRules();

        self::assertSame('2.6', $rules->refusal($state, 1, self::attack('s1-x', 's0-gig'))?->rule);
        self::assertNull($rules->refusal($state, 1, self::attack('s1-y', 's0-gig')), 'another rival Unit');
        [$ended] = Lasting::ended($state->withTurn(5, 0, Phase::Start), $until, 0);
        self::assertSame([], $ended->effects->lasting, 'its controller\'s next turn: it has ended');
        [$kept] = Lasting::ended($state, EffectDuration::ThisTurn, 1);
        self::assertCount(1, $kept->effects->lasting, 'not at the end of the rival\'s turn');
    }

    /**
     * Mox Inciters: « A rival Unit must attack next turn if it can » — not on the turn it began (it starts the next),
     * then seat 1 cannot pass while that Unit can attack (FAQ A92, A93), and can once it cannot.
     */
    public function test_an_obligation_to_attack_starts_next_turn_and_forbids_passing_while_it_can(): void
    {
        $begun = self::lasting(self::board(3, 0), 'mox-inciters', 'effects.0', ['s1-x'], EffectDuration::NextTurn);
        $next = $begun->withTurn(4, 1, Phase::Main);
        $rules = self::attackRules();
        $pass = new PassRules($rules, self::permits());
        $passTurn = new LegalAction(ActionKind::PassTurn, []);

        self::assertSame([], self::restrictions()->obliged($begun, 1), 'it begins on the turn after');
        self::assertSame(['s1-x'], self::restrictions()->obliged($next, 1));
        self::assertSame('2.1', $pass->refusal($next, 1, $passTurn)?->rule, 'it can attack: it must');
        $spent = $next->withSeat($next->seat(1)->withCards(ZoneKind::Field, [
            self::unit('s1-x', self::UNIT, 1)->withReadiness(Readiness::Spent),
            self::unit('s1-y', self::UNIT, 1),
        ]));
        self::assertNull($pass->refusal($spent, 1, $passTurn), 'it cannot attack: the turn may pass');
        [$ended] = Lasting::ended($next, EffectDuration::ThisTurn, 1);
        self::assertSame([], $ended->effects->lasting, 'the end of that next turn ends it');
    }

    /** Yorinobu Arasaka: « It can attack rival Units this turn » — the Unit played with Lag attacks a spent one. */
    public function test_a_permission_lifts_the_lag_against_rival_units_this_turn(): void
    {
        $board = self::board(3, 0);
        $lagging = $board->withSeat($board->seat(0)->withCards(ZoneKind::Field, [
            self::unit('s0-a', self::UNIT, 0)->withLag(true),
        ]));
        $spent = $lagging->withSeat($lagging->seat(1)->withCards(ZoneKind::Field, [
            self::unit('s1-x', self::UNIT, 1)->withReadiness(Readiness::Spent),
        ]));
        $rules = self::attackRules();

        self::assertSame('9.3.1.1', $rules->refusal($spent, 0, self::attack('s0-a', 's1-x'))?->rule, 'no permission');
        $yorinobu = 'yorinobu-arasaka-steel-dragon';
        $permitted = self::lasting($spent, $yorinobu, 'effects.1', ['s0-a'], EffectDuration::ThisTurn);
        self::assertNull($rules->refusal($permitted, 0, self::attack('s0-a', 's1-x')));
    }

    /**
     * Gunpoint Diplomacy: « The next time this Unit attacks this turn, it may attack ready Units » — a ready Unit is a
     * valid target for that attack (ADR 0543), and the permission is gone once the Unit has attacked.
     */
    public function test_the_next_attack_may_target_a_ready_unit_once(): void
    {
        $at = 'effects.0.options.0.effects.0';
        $next = EffectDuration::NextTimeThisTurn;
        $state = self::lasting(self::board(3, 0), 'gunpoint-diplomacy', $at, ['s0-a'], $next);
        $rules = self::attackRules();

        self::assertSame('9.3.2.1', $rules->refusal(self::board(3, 0), 0, self::attack('s0-a', 's1-x'))?->rule);
        self::assertNull($rules->refusal($state, 0, self::attack('s0-a', 's1-x')), 'the ready Unit is a valid target');
        $attacked = Lasting::attacked($state, 's0-a');
        self::assertSame([], $attacked->effects->lasting, 'its next attack has come');
        self::assertSame($state, Lasting::attacked($state, 's0-b'), 'another Unit\'s attack ends nothing');
    }

    /**
     * Gunpoint Diplomacy resolved: the friendly Unit chosen holds both effects (« Give this Unit … »: this Unit is the
     * one given them), each bound to the Unit seat 0 chose (FAQ A111, A112).
     */
    public function test_the_effects_given_are_held_by_the_unit_chosen(): void
    {
        $state = EffectGames::state();
        $referee = EffectGames::referee($state, [LineAbilities::play(0, self::effects('gunpoint-diplomacy'))]);
        [$after] = HandAndDeckGames::run($referee, $state, ['choose_targets:s0-m6']);

        $held = array_map(
            static fn (LastingEffect $lasting): array => [$lasting->cards, $lasting->duration->value],
            $after->effects->lasting,
        );
        self::assertContains([['s0-m6'], 'next_time_this_turn'], $held);
        self::assertContains([['s0-m6'], 'this_turn'], $held);
    }

    /** Memory Relapse, Pacifica: « It can't ready until your next turn » — the Start Phase's ready skips it (10.23). */
    public function test_a_unit_that_can_t_ready_is_named_by_the_prohibition(): void
    {
        $until = EffectDuration::UntilYourNextTurn;
        $state = self::lasting(self::board(4, 1), 'memory-relapse', 'effects.1', ['s1-x'], $until);

        self::assertSame('memory-relapse', self::restrictions()->forbids($state, 'ready', 's1-x', 1)?->card);
        self::assertNull(self::restrictions()->forbids($state, 'ready', 's1-y', 1));
    }

    /** Muamar Reyes: « A friendly Unit can't be defeated in a fight this turn » — it loses, undefeated (A185). */
    public function test_a_unit_that_can_t_be_defeated_in_a_fight_is_named_by_the_prohibition(): void
    {
        $at = 'effects.0.options.0.effects.0';
        $state = self::lasting(self::board(3, 0), 'muamar-reyes-el-capita-n', $at, ['s0-a'], EffectDuration::ThisTurn);

        self::assertSame('muamar-reyes-el-capita-n', self::restrictions()->forbids($state, 'defeat', 's0-a', 0)?->card);
        self::assertNull(self::restrictions()->forbids($state, 'defeat', 's1-x', 1));
    }

    /**
     * Chrome Fang: « rival Units can't steal friendly Gigs with value higher than their power » — a class of Units, no
     * card bound; a Gig of the power's value stays stealable (FAQ A59), and the effect survives its source (A58).
     */
    public function test_a_prohibition_to_steal_filters_the_gigs_by_the_attacker_s_power(): void
    {
        $state = self::lasting(self::board(4, 1), 'chrome-fang', 'effects.0', [], EffectDuration::UntilYourNextTurn);
        $restrictions = self::restrictions();

        self::assertNotNull($restrictions->barsSteal($state, 's1-x', 1, 4, new GigDie(0, DieShape::D6, 5)));
        self::assertNull($restrictions->barsSteal($state, 's1-x', 1, 4, new GigDie(0, DieShape::D6, 4)), 'A59');
        self::assertNull($restrictions->barsSteal($state, 's0-a', 0, 4, new GigDie(1, DieShape::D6, 5)), 'friendly');
    }

    /** Synapse Burnout: « +1 power for each friendly face-up Legend while fighting rival Units this turn » (A252). */
    public function test_a_power_had_while_fighting_is_counted_at_resolution(): void
    {
        $state = EffectGames::state();
        $referee = EffectGames::referee($state, [LineAbilities::play(0, self::effects('synapse-burnout'))]);
        [$after] = HandAndDeckGames::run($referee, $state, ['choose_targets:s0-m5']);

        $all = $after->effects->lasting;
        $lasting = end($all);
        self::assertNotFalse($lasting);
        $faceUp = \count(array_filter(
            $state->seat(0)->cards(ZoneKind::Legends),
            static fn (CardInstance $legend): bool => $legend->faceUp,
        ));
        self::assertSame(
            [['s0-m5'], $faceUp, EffectWhile::WhileFighting, EffectDuration::ThisTurn],
            [$lasting->cards, $lasting->amount, $lasting->while, $lasting->duration],
        );
    }

    /** Johnny Silverhand: « This effect costs -1 €$ for each friendly Gig with 8+ value » — never below 0 (A137). */
    public function test_an_activation_cost_falls_for_each_gig_it_counts(): void
    {
        $ability = Corpus::cards()->abilities()->abilities('johnny-silverhand-rocking-renegade')->lines[0]->ability;
        self::assertNotNull($ability);
        $seat = static fn (int ...$values): SeatState => (new SeatState(0))->withDice(ZoneKind::Gig, array_map(
            static fn (DieShape $shape, int $value): GigDie => new GigDie(0, $shape, $value),
            \array_slice(array_reverse(DieShape::cases()), 0, \count($values)), // the d20 first: any value up to 20
            $values,
        ));

        self::assertSame(2, ActivationCost::eddies($ability, $seat(3, 5)));
        self::assertSame(1, ActivationCost::eddies($ability, $seat(3, 8)));
        self::assertSame(0, ActivationCost::eddies($ability, $seat(8, 9, 10)), 'to a minimum of 0');
    }

    /**
     * Jacked-In Voodoo Boy: « can't attack unless you played a Program this turn » — on turn 6 of the declared game,
     * refused before seat 1 plays Peace Offering (FAQ A120), offered after it (A121).
     */
    public function test_an_event_looked_back_on_this_turn_lifts_the_prohibition(): void
    {
        $answers = array_values(array_diff(TurnDeclarations::SEAT_1, ['play_program:s1-m14', 'decline_effect']));
        $cards = Corpus::cards();
        try {
            DeclaredGame::of(
                TurnDeclarations::origin(),
                TurnDeclarations::declaration([1 => $answers]),
                $cards,
                $cards->abilities(),
            )->to(DeclaredPoint::end());
            self::fail('Jacked-In Voodoo Boy attacked without a Program played.');
        } catch (DeclarationRefused $refused) {
            self::assertStringContainsString('`attack:s1-m01,s0-m04` is refused by 2.6', $refused->getMessage());
        }
        $whole = TurnDeclarations::declaration();
        $played = DeclaredGame::of(TurnDeclarations::origin(), $whole, $cards, $cards->abilities())
            ->to(DeclaredPoint::request(RequestKind::React, 0, 6));
        self::assertSame('s1-m01', $played->state->attack?->attacker);
    }

    /** @return list<array<string, mixed>> the effects of line `$line` of `$card`'s CardAst */
    private static function effects(string $card, int $line = 0): array
    {
        $path = Corpus::ROOT . '/src/Plugin/CyberpunkTCG/Resources/Knowledge/CardAst/' . $card . '.json';
        $ast = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($ast);

        return $ast['lines'][$line]['ability']['effects'];
    }

    /** Seat 0's `s0-a`, seat 1's `s1-x` and `s1-y`, all ready, two Gigs each; turn `$turn`, `$seat` active. */
    private static function board(int $turn, int $seat): GameState
    {
        $seats = [];
        foreach ([0 => ['s0-a'], 1 => ['s1-x', 's1-y']] as $one => $ids) {
            $seats[] = (new SeatState($one))
                ->withCards(ZoneKind::Field, array_map(
                    static fn (string $id): CardInstance => self::unit($id, self::UNIT, $one),
                    $ids,
                ))
                ->withDice(ZoneKind::Gig, [new GigDie($one, DieShape::D4, 2), new GigDie($one, DieShape::D6, 3)]);
        }

        return (new GameState(7, $seats))->withFirstPlayer(0)->withTurn($turn, $seat, Phase::Main);
    }

    /** @param list<string> $cards */
    private static function lasting(
        GameState $state,
        string $source,
        string $at,
        array $cards,
        EffectDuration $duration,
    ): GameState {
        $lasting = new LastingEffect(
            new EffectSource('s0-src', $source, 0, null, null, false),
            0,
            0,
            $at,
            $cards,
            null,
            $duration,
            null,
            $state->turn,
        );

        return $state->withEffects($state->effects->withLasting([...$state->effects->lasting, $lasting]));
    }

    private static function unit(string $id, string $card, int $seat): CardInstance
    {
        return new CardInstance($id, $card, $seat, true, Readiness::Ready);
    }

    private static function attack(string $attacker, string $target): LegalAction
    {
        return new LegalAction(ActionKind::Attack, [$attacker, $target]);
    }

    private static function cards(): AbilityCharacteristics
    {
        return Corpus::cards();
    }

    private static function permits(): AttackPermits
    {
        return new AttackPermits(new Persistents(self::cards()->abilities(), self::cards()));
    }

    private static function attackRules(): AttackRules
    {
        return new AttackRules(self::permits());
    }

    private static function restrictions(): Restrictions
    {
        return Restrictions::of(self::cards()) ?? throw new \LogicException('The corpus reads the CardAst.');
    }
}
