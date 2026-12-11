<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Ability\EffectKind;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\CompareCondition;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\StreetCred;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\Adjustment;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\GigValues;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\EffectStates;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use PHPUnit\Framework\TestCase;

/**
 * The verbs of the Gigs — cyberpunk E8/2.16: each instruction written as the CardAst of the corpus prints it, on
 * `unit-0-play`'s {PLAY}, the requests answered as written or by `baseline`. Seat 1 holds a d4 at 3 in its Gig area
 * ({@see EffectGames}); seat 0 the dice given, from the d4 up.
 */
final class GigVerbsTest extends TestCase
{
    private const array A_GIG = ['quantifier' => 'a', 'types' => ['gig'], 'text' => 'a Gig'];

    /** 6.4.1, 6.3.3, 10.32: the die first, then a number its faces allow — « up to 4 » on a d4 at 2 offers 2, 1, 0. */
    public function test_an_increase_past_the_highest_face_is_not_offered_and_the_die_stops_at_its_max(): void
    {
        $increase = self::instruction('increase', ['target' => self::A_GIG, 'amount' => ['value' => 4, 'upTo' => true]]);
        [$state, $asked, $gigs] = self::game(EffectGames::state(3, [2]), [$increase]);

        self::assertSame(['choose_targets', 'choose_number'], array_column($asked, 0), '10.32: the Gig, then N');
        self::assertSame(['choose_number:n2', 'choose_number:n1', 'choose_number:n0'], $asked[1][2]);
        self::assertSame([4], self::values($state, 0));
        self::assertSame(
            [['die' => 's0-d4', 'owner' => 0, 'from' => 's0-gig', 'to' => 's0-gig', 'before' => 2, 'after' => 4]],
            $gigs,
        );

        [$atMax, $none] = self::game(EffectGames::state(3, [4]), [$increase], ['choose_targets:s0-d4']);
        self::assertSame([4], self::values($atMax, 0), '6.4.3 EXAMPLE: a max Gig may be chosen, nothing happens');
        self::assertSame(['choose_targets'], array_column($none, 0), 'only 0 is left: no number is asked (10.7)');
    }

    /** 6.4, 10.31.3: an adjustment is signed — `n-1` decrements by 1; `n0` would do nothing (FAQ A25, A82). */
    public function test_an_adjustment_up_to_n_goes_either_way(): void
    {
        $adjust = self::instruction('adjust', ['target' => self::A_GIG, 'amount' => ['value' => 1, 'upTo' => true]]);
        [$state, $asked] = self::game(EffectGames::state(3, [2]), [$adjust], ['choose_number:n-1']);

        self::assertSame(['choose_number:n1', 'choose_number:n-1', 'choose_number:n0'], $asked[1][2]);
        self::assertSame([1], self::values($state, 0));
        self::assertSame(1, StreetCred::of($state, 0));
    }

    /** 6.4.2: a decrease on the rival's d4 at 3 — FAQ A118: a rival Gig may be chosen; 0 is never a face. */
    public function test_a_decrease_stops_at_one(): void
    {
        $decrease = self::instruction('decrease', ['target' => self::A_GIG, 'amount' => ['value' => 3, 'upTo' => true]]);
        [$state, $asked] = self::game(EffectGames::state(3, [2]), [$decrease], ['choose_targets:s1-d4']);

        self::assertSame(['choose_number:n2', 'choose_number:n1', 'choose_number:n0'], $asked[1][2]);
        self::assertSame([1], self::values($state, 1));
        self::assertSame([2], self::values($state, 0));
    }

    /**
     * 6.7: « You may swap a friendly Gig with a rival Gig » (MaxTac AV) — both move at once, each keeping its value and
     * its owner (1.7.3); the controllers and both Street Creds follow; a swap is no steal (6.7.2).
     */
    public function test_a_swap_exchanges_two_dice_keeping_their_values_and_owners(): void
    {
        $swap = self::instruction('swap', [
            'target' => ['quantifier' => 'a', 'allegiance' => 'friendly', 'types' => ['gig'], 'text' => 'a friendly Gig'],
            'object' => ['quantifier' => 'a', 'allegiance' => 'rival', 'types' => ['gig'], 'text' => 'a rival Gig'],
            'modality' => 'may',
        ]);
        [$state, $asked, $gigs] = self::game(EffectGames::state(3, [2, 5]), [$swap]);

        self::assertSame(['optional_effect', 'choose_targets', 'choose_targets'], array_column($asked, 0));
        self::assertSame([[0, 5], [1, 3]], self::dice($state, 0));
        self::assertSame([[0, 2]], self::dice($state, 1));
        self::assertSame([8, 2], [StreetCred::of($state, 0), StreetCred::of($state, 1)]);
        self::assertSame(['s0-gig', 's1-gig'], [$gigs[0]['from'], $gigs[0]['to']]);
        self::assertSame(['s1-d4', 's1-gig', 's0-gig', 3, 3], [
            $gigs[1]['die'], $gigs[1]['from'], $gigs[1]['to'], $gigs[1]['before'], $gigs[1]['after'],
        ]);
    }

    /**
     * 1.11, 1.13: in overtime, a steal by an effect that brings seat 0 to seven Gigs wins at once, in the middle of the
     * effect; outside overtime the same steal wins nothing (1.10.1: the Start Phase checks).
     */
    public function test_a_steal_by_an_effect_wins_in_overtime(): void
    {
        $steal = self::instruction('steal', ['target' => [
            'quantifier' => 'a', 'allegiance' => 'rival', 'types' => ['gig'], 'text' => 'a rival Gig',
        ]]);
        $six = EffectGames::state(3, [1, 1, 1, 1, 1, 1]);

        [$won, $asked] = self::game($six->withOvertime(2, true), [$steal]);
        self::assertSame(['choose_targets'], array_column($asked, 0));
        self::assertSame(0, $won->result?->winner);
        self::assertSame(GameEnd::Overtime, $won->result->cause);
        self::assertNull($won->request, '1.17: nobody is asked anything more');
        self::assertCount(7, $won->seat(0)->dice(ZoneKind::Gig));
        self::assertSame([1, 3], self::dice($won, 0)[6], '1.7.3: the die keeps its owner and its value');

        [$stolen] = self::game($six, [$steal]);
        self::assertNull($stolen->result);
        self::assertSame([], $stolen->seat(1)->dice(ZoneKind::Gig));
        self::assertNull(StreetCred::of($stolen, 1), '11.2.3: no Gig, Null');
    }

    /** 6.5, 6.5.1: a die takes another's value; a value not on its faces cannot be set — the part fails. */
    public function test_a_set_takes_another_gig_s_value_unless_its_faces_lack_it(): void
    {
        $set = self::instruction('set', [
            'target' => self::A_GIG,
            'object' => ['quantifier' => 'another', 'types' => ['gig'], 'text' => 'another Gig'],
        ]);
        [$state, $asked] = self::game(EffectGames::state(3, [2, 5]), [$set], ['choose_targets:s0-d6', 'choose_targets:s0-d4']);
        self::assertNotContains('choose_targets:s0-d6', $asked[1][2], '« another Gig »: not the one set');
        self::assertSame([2, 2], self::values($state, 0));

        [$failed] = self::game(EffectGames::state(3, [2, 5]), [$set], ['choose_targets:s0-d4', 'choose_targets:s0-d6']);
        self::assertSame([2, 5], self::values($failed, 0), '6.5.1: a d4 has no 5');
    }

    /** A reroll draws the die's new value from the game's chance (ADR 0665): one draw, the same seed the same value. */
    public function test_a_reroll_draws_from_the_chance_of_the_game(): void
    {
        $reroll = self::instruction('reroll', ['target' => self::A_GIG, 'frequency' => 'once']);
        $origin = EffectGames::state(3, [2]);
        [$state, , $gigs] = self::game($origin, [$reroll], ['choose_targets:s0-d4']);
        [$again] = self::game($origin, [$reroll], ['choose_targets:s0-d4']);

        self::assertSame($origin->randomDraws + 1, $state->randomDraws, 'one draw');
        self::assertContains(self::values($state, 0)[0], range(1, 4));
        self::assertSame(self::values($state, 0), self::values($again, 0));
        self::assertSame([2, self::values($state, 0)[0]], [$gigs[0]['before'], $gigs[0]['after']]);
    }

    /**
     * « Move a Gear from this Legend to an unequipped friendly Unit » (Panam Palmer) on an {ATTACK} of `s0-m5`, which
     * carries `s0-m10`: the Gear is equipped to the Unit chosen, last of its area.
     */
    public function test_a_gear_moves_from_the_source_to_an_unequipped_unit(): void
    {
        $move = self::instruction('move', [
            'target' => ['quantifier' => 'a', 'types' => ['gear'], 'text' => 'a Gear'],
            'source' => ['ref' => 'this', 'types' => ['legend'], 'text' => 'this Legend'],
            'object' => ['quantifier' => 'a', 'states' => ['unequipped'], 'allegiance' => 'friendly', 'types' => ['unit'],
                'text' => 'an unequipped friendly Unit'],
        ]);
        $origin = EffectGames::state();
        $field = $origin->seat(0)->cards(ZoneKind::Field);
        $field[0] = new CardInstance('s0-m5', 'unit-3-atk', 0, true, $field[0]->readiness);
        $origin = $origin->withSeat($origin->seat(0)->withCards(ZoneKind::Field, $field));
        $referee = Referee::for($origin, null, new SlugCharacteristics(), new LineAbilities([
            'unit-3-atk' => [LineAbilities::play(0, [$move], null, 'attack')],
        ]));
        $attack = self::first($referee, $origin, 'attack:s0-m5,');
        [$state, $asked] = self::play($referee, $referee->answer($origin, 0, $attack)->state, [], true);

        self::assertSame(['choose_targets:s0-m10'], $asked[0][2], 'the Gear equipped to the source');
        self::assertNotContains('choose_targets:s0-m5', $asked[1][2], 'an equipped Unit is no candidate');
        foreach ($state->seat(0)->cards(ZoneKind::Field) as $card) {
            if ('s0-m10' === $card->id) {
                self::assertSame('s0-m6', $card->equippedTo);
            }
        }
    }

    /**
     * « Draw 1 for each friendly value-pair of Gigs » (Hanako Arasaka): 6.6.1, a die counts in one pair — a d4, a d6
     * and a d8 at 2 are ONE pair, a d10 at 5 none.
     */
    public function test_a_for_each_value_pair_counts_each_die_once(): void
    {
        $draw = LineAbilities::draw(1, ['countedAt' => 'resolution', 'forEach' => [
            'quantifier' => 'each', 'allegiance' => 'friendly', 'types' => ['value_pair'],
            'text' => 'each friendly value-pair of Gigs',
        ]]);
        $origin = EffectGames::state(3, [2, 2, 2, 5]);
        [$state] = self::game($origin, [$draw]);

        self::assertSame(1, GigValues::pairs($origin, 0, ['allegiance' => 'friendly']));
        self::assertCount(\count(EffectGames::hand($origin)), EffectGames::hand($state), 'one played, one drawn');
    }

    /**
     * « If your Street Cred differs from a Rival's by 10+ » (Dexter DeShawn, One Last Chance): `|you − Rival|`, either
     * way; a Null Street Cred is no number (11.2.3).
     */
    public function test_a_difference_of_street_creds_reads_either_way_and_null_is_no_number(): void
    {
        $compare = new CompareCondition();
        $condition = ['kind' => 'condition', 'test' => 'compare', 'difference' => true, 'comparison' => 'ge',
            'value' => 10, 'left' => ['property' => 'street_cred', 'of' => ['ref' => 'you']],
            'right' => ['property' => 'street_cred', 'of' => ['quantifier' => 'a', 'players' => ['rival']]]];
        $holds = static fn (GameState $state): bool => $compare->holds(
            Resolving::of($state, new LineAbilities(['unit-3' => [LineAbilities::play(0, [])]]), new SlugCharacteristics()),
            $condition,
        );
        $behind = EffectStates::resolving(RequestKind::ChooseTargets);
        $at = static fn (GameState $state, int $seat, int $value): GameState => $state->withSeat($state->seat($seat)
            ->withDice(ZoneKind::Gig, [new GigDie($seat, DieShape::D20, $value)]));

        self::assertNull($compare->unread($condition));
        self::assertSame('compare: its difference', $compare->unread(['value' => 'x'] + $condition));
        self::assertFalse($holds($behind), '11.2.3: seat 0 has no Gig');
        self::assertTrue($holds($at($behind, 0, 13)), '13 against 3');
        self::assertFalse($holds($at($behind, 0, 12)), '12 against 3: 9');
        self::assertTrue($holds($at($at($behind, 1, 13), 0, 1)), '1 against 13: either way');
    }

    /** 6.4, 10.31.3: the numbers of an adjustment, and the change each makes. */
    public function test_an_adjustment_offers_signed_numbers_bounded_by_the_faces(): void
    {
        $node = static fn (string $verb, array $amount): Effect => new Effect(
            EffectKind::Instruction,
            $verb,
            $verb,
            fields: self::instruction($verb, ['target' => self::A_GIG, 'amount' => $amount]),
        );
        $d8 = new GigDie(0, DieShape::D8, 7);

        self::assertSame([-2, 1, -1, 0], Adjustment::numbers($node('adjust', ['value' => 2, 'upTo' => true]), $d8));
        self::assertSame([1, -1], Adjustment::numbers($node('adjust', ['value' => 1]), $d8));
        self::assertSame([], Adjustment::numbers($node('increase', ['value' => 2]), $d8), 'a printed 2 leaves the d8');
        self::assertTrue(Adjustment::asks($node('adjust', ['value' => 1])), 'its direction');
        self::assertFalse(Adjustment::asks($node('increase', ['value' => 1])));
        self::assertSame([-2, 2, -3], [
            Adjustment::delta('adjust', 2, Adjustment::DECREASE),
            Adjustment::delta('adjust', 2, null),
            Adjustment::delta('decrease', 3, null),
        ]);
    }

    /**
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>
     */
    private static function instruction(string $verb, array $fields): array
    {
        return ['kind' => 'instruction', 'verb' => $verb, 'text' => $verb, ...$fields];
    }

    /**
     * @param list<array<string, mixed>> $effects
     * @param list<string>               $answers
     *
     * @return array{GameState, list<array{string, string, list<string>}>, list<array<string, mixed>>}
     */
    private static function game(GameState $origin, array $effects, array $answers = []): array
    {
        $referee = EffectGames::referee($origin, [LineAbilities::play(0, $effects)]);

        return self::play($referee, EffectGames::play($referee, $origin)->state, $answers, true);
    }

    /**
     * Every step and request until the game rests in a Main Phase or ends — each request answered by the first of
     * `$answers` offered (each used once), else by `baseline`.
     *
     * @param list<string> $answers
     *
     * @return array{GameState, list<array{string, string, list<string>}>, list<array<string, mixed>>}
     */
    private static function play(Referee $referee, GameState $state, array $answers, bool $played = false): array
    {
        if (!$played) {
            $state = EffectGames::play($referee, $state)->state;
        }
        $asked = [];
        $gigs = [];
        for ($guard = 0; $guard < 20; ++$guard) {
            $settled = $referee->settle($state);
            foreach ($settled->steps as $step) {
                array_push($gigs, ...(array) ($step->revealed['gigs'] ?? []));
            }
            $state = $settled->state;
            $offer = $referee->offer($state);
            if (null !== $state->result || RequestKind::MainPhase === $state->request?->kind || null === $offer) {
                break;
            }
            $ids = array_map(static fn (LegalAction $action): string => $action->id, $offer->actions);
            $chosen = array_values(array_intersect($answers, $ids))[0]
                ?? CpuBehaviour::Baseline->profile()->answer($offer)->actionId;
            $answers = array_values(array_diff($answers, [$chosen]));
            $asked[] = [(string) $state->request?->kind->value, $chosen, $ids];
            $state = $referee->answer($state, (int) $state->request?->seat, $chosen)->state;
        }

        return [$state, $asked, $gigs];
    }

    private static function first(Referee $referee, GameState $state, string $prefix): string
    {
        foreach ($referee->offer($state)->actions ?? [] as $action) {
            if (str_starts_with($action->id, $prefix)) {
                return $action->id;
            }
        }

        self::fail(sprintf('No action %s… is offered.', $prefix));
    }

    /** @return list<int> */
    private static function values(GameState $state, int $seat): array
    {
        return array_map(static fn (GigDie $die): int => $die->value, $state->seat($seat)->dice(ZoneKind::Gig));
    }

    /** @return list<array{int, int}> each die of the seat's Gig area: its owner and its value */
    private static function dice(GameState $state, int $seat): array
    {
        return array_map(
            static fn (GigDie $die): array => [$die->owner, $die->value],
            $state->seat($seat)->dice(ZoneKind::Gig),
        );
    }
}
