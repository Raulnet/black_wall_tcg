<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\CurrentPower;
use App\Plugin\CyberpunkTCG\Game\Engine\Answer;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedEffect;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;
use PHPUnit\Framework\TestCase;

/**
 * Play a card — cyberpunk E8/2.8, on the Main Phase declared by hand (`TurnStates::main()`: 3 €$ payable, `s0-m8`
 * then the Legends `s0-l1` and `s0-l2`; in hand the Unit `s0-m1` of cost 2, the Unit `s0-m2` of cost 9, the Gear
 * `s0-m3` of cost 1, the Program `s0-m4` of cost 3; `s0-m5` a ready Unit of the field wearing the Gear `s0-m10`;
 * `s0-l3` a face-up Legend of cost 2 without Sell Tag).
 */
final class MainPhasePlayTest extends TestCase
{
    public function test_a_unit_enters_the_field_ready_with_lag_and_the_main_phase_stays_open(): void
    {
        $main = TurnStates::main();
        $referee = self::referee();

        $played = $referee->answer($main, 0, 'play_unit:s0-m1');

        self::assertTrue($played->isAccepted());
        self::assertSame(['s0-m8', 's0-l1'], $played->paid, 'Eddies first, then the Legends');
        $unit = self::card($played->state, ZoneKind::Field, 's0-m1');
        self::assertSame([true, Readiness::Ready, true], [$unit->faceUp, $unit->readiness, $unit->lag], '4.6, 4.7');
        self::assertNotContains('s0-m1', self::ids($played->state, ZoneKind::Hand));
        self::assertSame([], $played->skipped, 'a Unit without {PLAY} skips nothing');
        self::assertSame(['seat' => 0, 'kind' => 'main_phase'], $played->state->request?->toArray());
        self::assertNull($referee->advance($played->state), 'no imposed step: the request stays open');
        self::assertSame([], GameStateInvariants::violations($played->state));
        self::assertSame([], GameStateInvariants::conservation($main, $played->state));

        $trigger = self::replaced($main, ZoneKind::Hand, 's0-m1', 'unit-2-play');
        self::assertSame(
            [['card' => 's0-m1', 'printed' => 'unit-2-play', 'genre' => 'play', 'rule' => '11.24.1']],
            self::skipped($referee->answer($trigger, 0, 'play_unit:s0-m1')),
            'its {PLAY} is skipped and named, never resolved (ADR 0692)',
        );
    }

    public function test_a_gear_is_equipped_and_a_unit_wearing_two_gears_reads_both_powers(): void
    {
        $main = self::replaced(
            self::replaced(
                self::replaced(TurnStates::main(), ZoneKind::Field, 's0-m5', 'unit-3-p6'),
                ZoneKind::Field,
                's0-m10',
                'gear-2-p3',
            ),
            ZoneKind::Hand,
            's0-m3',
            'gear-1-sell-text-p2',
        );

        $played = self::referee()->answer($main, 0, 'play_gear:s0-m3,s0-m5');

        self::assertTrue($played->isAccepted());
        self::assertSame(['s0-m8'], $played->paid);
        $gear = self::card($played->state, ZoneKind::Field, 's0-m3');
        self::assertSame(
            ['s0-m5', null, false, true],
            [$gear->equippedTo, $gear->readiness, $gear->lag, $gear->faceUp],
            '11.9.1.3: in its holder\'s area, no orientation of its own',
        );
        self::assertSame(11, (new CurrentPower(new SlugCharacteristics()))->of($played->state, 's0-m5'), '6 + 3 + 2');
        self::assertSame(
            [['card' => 's0-m3', 'printed' => 'gear-1-sell-text-p2', 'genre' => 'equip', 'rule' => '11.9.4']],
            self::skipped($played),
        );
        self::assertSame([], GameStateInvariants::violations($played->state));
        self::assertSame([], GameStateInvariants::conservation($main, $played->state));

        $onLegend = self::referee()->answer($main, 0, 'play_gear:s0-m3,s0-l3');
        self::assertSame('s0-l3', self::card($onLegend->state, ZoneKind::Legends, 's0-m3')->equippedTo, '4.10.2');
        self::assertSame([], GameStateInvariants::violations($onLegend->state));
    }

    public function test_a_gear_without_a_holder_is_refused_and_not_offered(): void
    {
        $main = TurnStates::main();
        $zero = $main->seat(0);
        $bare = $main->withSeat($zero->withCards(ZoneKind::Field, [])->withCards(
            ZoneKind::Legends,
            array_map(static fn (CardInstance $legend): CardInstance => $legend->withFaceUp(false), $zero->cards(
                ZoneKind::Legends,
            )),
        ));
        $referee = self::referee();

        $kinds = array_map(static fn ($action): string => $action->kind->value, $referee->offer($bare)->actions ?? []);
        self::assertNotContains('play_gear', $kinds, '4.10.1: no friendly Unit nor face-up Legend');
        $refused = $referee->answer($bare, 0, 'play_gear:s0-m3,s0-l2');
        self::assertSame([false, '4.10.1'], [$refused->isAccepted(), $refused->verdict->rule]);
        self::assertSame($bare, $refused->state, '11.7.1.2: nothing changes');
        self::assertSame('4.10', $referee->answer($bare, 0, 'play_gear:s0-m3')->verdict->rule);
    }

    public function test_a_program_is_paid_then_trashed_its_effect_skipped_and_counted(): void
    {
        $main = self::replaced(TurnStates::main(), ZoneKind::Hand, 's0-m4', 'program-3-sell-text');

        $played = self::referee()->answer($main, 0, 'play_program:s0-m4');

        self::assertTrue($played->isAccepted());
        self::assertSame(['s0-m8', 's0-l1', 's0-l2'], $played->paid);
        $trash = $played->state->seat(0)->cards(ZoneKind::Trash);
        self::assertSame(['s0-m4', true, null], [$trash[0]->id, $trash[0]->faceUp, $trash[0]->readiness], '4.14');
        self::assertNotContains('s0-m4', self::ids($played->state, ZoneKind::Hand));
        self::assertSame(
            [['card' => 's0-m4', 'printed' => 'program-3-sell-text', 'genre' => 'program', 'rule' => '4.14']],
            self::skipped($played),
        );
        self::assertSame([], GameStateInvariants::violations($played->state));
        self::assertSame([], GameStateInvariants::conservation($main, $played->state));
    }

    public function test_a_spent_legend_played_to_the_field_stays_spent_and_its_gears_follow(): void
    {
        $main = TurnStates::main();
        $zero = $main->seat(0);
        $legends = array_map(
            static fn (CardInstance $card): CardInstance => 's0-l3' === $card->id
                ? $card->withReadiness(Readiness::Spent)
                : $card,
            $zero->cards(ZoneKind::Legends),
        );
        $legends[] = TurnStates::card('s0-m12', 'gear-1', 0, true, null)->withEquippedTo('s0-l3');
        $main = $main->withSeat($zero->withCards(ZoneKind::Legends, $legends));
        self::assertSame([], GameStateInvariants::violations($main));

        $played = self::referee()->answer($main, 0, 'play_legend:s0-l3');

        self::assertTrue($played->isAccepted());
        self::assertSame(['s0-m8', 's0-l1'], $played->paid, 'it does not pay for itself');
        $legend = self::card($played->state, ZoneKind::Field, 's0-l3');
        self::assertSame([true, Readiness::Spent, true], [$legend->faceUp, $legend->readiness, $legend->lag], 'A24');
        self::assertSame('s0-l3', self::card($played->state, ZoneKind::Field, 's0-m12')->equippedTo, '4.12');
        self::assertSame(['s0-l1', 's0-l2'], self::ids($played->state, ZoneKind::Legends));
        self::assertSame([], $played->skipped);
        self::assertSame([], GameStateInvariants::violations($played->state));
        self::assertSame([], GameStateInvariants::conservation($main, $played->state));
    }

    public function test_a_card_that_cannot_be_paid_changes_nothing_and_a_play_replays(): void
    {
        $main = TurnStates::main();
        $referee = self::referee();

        $refused = $referee->answer($main, 0, 'play_unit:s0-m2');
        self::assertSame([false, '11.1.2'], [$refused->isAccepted(), $refused->verdict->rule]);
        self::assertSame($main, $refused->state, '11.7.1.2');

        $played = $referee->answer($main, 0, 'play_gear:s0-m3,s0-m5');
        self::assertNotNull($played->fact);
        self::assertSame(
            $played->state->toArray(),
            (new FactLog($main))->append($played->fact)->replay($referee)->toArray(),
        );
        self::assertFalse($referee->plays($main), '`attack` and `pass_turn` are not played yet: no CPU is asked');
        self::assertFalse($referee->answer($main, 0, 'pass_turn')->isAccepted());
    }

    private static function referee(): Referee
    {
        return Referee::for(TurnStates::main(), null, new SlugCharacteristics());
    }

    /** @return list<array{card: string, printed: string, genre: string, rule: string}> */
    private static function skipped(Answer $answer): array
    {
        return array_map(static fn (SkippedEffect $effect): array => $effect->toArray(), $answer->skipped);
    }

    /** The card `$id` of seat 0's `$zone` given the corpus key `$card`, everything else kept. */
    private static function replaced(GameState $state, ZoneKind $zone, string $id, string $card): GameState
    {
        $seat = $state->seat(0);

        return $state->withSeat($seat->withCards($zone, array_map(
            static fn (CardInstance $one): CardInstance => $one->id === $id
                ? new CardInstance($id, $card, 0, $one->faceUp, $one->readiness, $one->lag, $one->equippedTo)
                : $one,
            $seat->cards($zone),
        )));
    }

    private static function card(GameState $state, ZoneKind $zone, string $id): CardInstance
    {
        foreach ($state->seat(0)->cards($zone) as $card) {
            if ($card->id === $id) {
                return $card;
            }
        }
        self::fail(sprintf('%s is not in the %s area.', $id, $zone->value));
    }

    /** @return list<string> */
    private static function ids(GameState $state, ZoneKind $zone): array
    {
        return array_map(static fn (CardInstance $card): string => $card->id, $state->seat(0)->cards($zone));
    }
}
