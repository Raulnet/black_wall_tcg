<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Card\Characteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Awaited;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Occurrence;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Seen;
use App\Plugin\CyberpunkTCG\Game\Effect\Lasting;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Persistents;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\DelayedTiming;
use App\Plugin\CyberpunkTCG\Game\State\Effect\DelayedTrigger;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectSource;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Game\Turn\AttackReading;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use PHPUnit\Framework\TestCase;

/**
 * The events and the conditions left — cyberpunk E8/2.23.3: each condition on a line played by the board of
 * {@see EffectGames} (« If … , draw 1 »), each created trigger and each bound read on a board of corpus cards, seat 0
 * the controller of the effect, `s0-a` its Unit, `s1-x` and `s1-y` seat 1's.
 */
final class EventsAndConditionsTest extends TestCase
{
    private const string UNIT = '6th-street-recruits';

    /** Arasaka Emergency Radioport: « If this Unit has {Blocker} » — read on the keyword lines of the card (11.26). */
    public function test_a_condition_has_reads_the_keyword_the_piece_prints(): void
    {
        $has = ['kind' => 'condition', 'test' => 'has', 'subject' => ['ref' => 'this', 'types' => ['unit'],
            'text' => 'this Unit'], 'keyword' => 'blocker', 'text' => 'this Unit has {Blocker}'];
        $line = LineAbilities::play(0, [LineAbilities::draw(1)], $has);
        $blocker = ['index' => 1, 'text' => '{Blocker} (…)', 'genre' => 'keyword', 'rule' => '11.26',
            'status' => 'read', 'keywords' => ['blocker']];

        self::assertSame([1, 0], [self::drawn([$line, $blocker]), self::drawn([$line])]);
    }

    /** Nocturne Op55 N1: « If your fixer area is empty » — every die out of it (7.8.1). */
    public function test_a_condition_empty_reads_the_fixer_area(): void
    {
        $empty = ['kind' => 'condition', 'test' => 'empty', 'zone' => 'fixer_area', 'text' => 'your fixer area …'];
        $line = LineAbilities::play(0, [LineAbilities::draw(1)], $empty);
        $all = array_fill(0, \count(DieShape::cases()), 1);

        self::assertSame([1, 0], [self::drawn([$line], $all), self::drawn([$line])]);
    }

    /** Dying Night: « if this Unit is named "V" » — its printed name, case aside (3.9). */
    public function test_a_condition_named_reads_the_printed_name(): void
    {
        $named = static fn (string $name): array => ['kind' => 'condition', 'test' => 'named', 'subject' => [
            'ref' => 'this', 'types' => ['unit'], 'text' => 'this Unit'], 'name' => $name, 'text' => 'named'];
        $reader = new class () implements CharacteristicsReader {
            public function characteristics(string $card): Characteristics
            {
                $slug = (new SlugCharacteristics())->characteristics($card);

                return new Characteristics(
                    $slug->type,
                    $slug->cost,
                    $slug->sellTag,
                    $slug->power,
                    $slug->effectText,
                    $slug->call,
                    $slug->play,
                    $slug->triggers,
                    $slug->tags,
                    EffectGames::CARD === $card ? 'V' : null,
                );
            }
        };

        $v = LineAbilities::play(0, [LineAbilities::draw(1)], $named('v'));
        $jackie = LineAbilities::play(0, [LineAbilities::draw(1)], $named('Jackie'));

        self::assertSame([1, 0], [self::drawn([$v], [], $reader), self::drawn([$jackie], [], $reader)]);
    }

    /**
     * Jackie Welles: « you may decrease a friendly Gig by up to 2. If it becomes a min Gig, draw 1 » — a d4 at 2 ends
     * at 1, its min (11.6.1); a d6 at 5 ends at 3 at least, not its min.
     */
    public function test_a_condition_becomes_reads_the_gig_the_instruction_changed(): void
    {
        $effects = self::effects('jackie-welles-pour-one-out-for-me');
        $line = LineAbilities::play(0, $effects);

        $min = self::drawn([$line], [2], null, ['choose_targets:s0-d4']);
        $higher = self::drawn([$line], [2, 5], null, ['choose_targets:s0-d6']);

        self::assertSame([1, 0], [$min, $higher]);
    }

    /**
     * Fool on the Hill: « A Rival chooses whether you add them to your hand or trash them. If you trash them, draw 2 »
     * — the condition looks for a `trash` among the instructions this effect did (10.3.3): trashed, 2 revealed and 2
     * drawn leave the deck; added, the 2 revealed only.
     */
    public function test_a_condition_looks_for_what_the_effect_did(): void
    {
        $line = LineAbilities::play(0, self::effects('fool-on-the-hill'));
        $left = static function (string $option) use ($line): int {
            $state = EffectGames::state(6);
            $referee = EffectGames::referee($state, [$line]);
            [$after] = HandAndDeckGames::run($referee, $state, [$option]);

            return \count($after->seat(0)->cards(ZoneKind::Deck));
        };

        self::assertSame([2, 4], [$left('choose_option:o1'), $left('choose_option:o0')]);
    }

    /**
     * Cyberpsychosis: « If that Unit steals or fights, defeat it at the end of this turn » — the fight of the Unit
     * given the power, heard after the resolution, is marked for the turn (`since: resolution`); another Unit's is not.
     */
    public function test_an_event_since_the_resolution_is_marked_for_its_unit(): void
    {
        $trigger = new DelayedTrigger(
            new EffectSource('s0-src', 'cyberpsychosis', 0, null, null, false),
            0,
            0,
            'effects.1',
            DelayedTiming::EndOfThisTurn,
            4,
            [new Binding('effects.0.target', ['s0-a'])],
        );
        $state = self::board();
        $state = $state->withEffects($state->effects->withDelayed([$trigger]));
        $awaited = new Awaited(Corpus::cards()->abilities());
        $fights = static fn (string $id): Occurrence => new Occurrence(
            'fight',
            0,
            new Seen($id, self::UNIT, 0),
            new Seen('s1-x', self::UNIT, 1),
        );

        [$marked] = $awaited->heard($state, $fights('s0-a'));
        [$other] = $awaited->heard($state, $fights('s0-b'));

        $about = array_map(static fn ($mark): ?string => $mark->about, $marked->effects->oncePerTurn);
        self::assertSame(['s0-a'], $about);
        self::assertSame([], $other->effects->oncePerTurn);
        self::assertCount(1, $marked->effects->delayed, 'it still waits for the end of the turn');
    }

    /**
     * Safety Override: « The next time a friendly Unit loses a fight this turn » — the Unit chosen at resolution
     * (`effects.0.trigger.event.actor`), its next loss pends the effect with the opposing Unit bound; another Unit's
     * loss does not.
     */
    public function test_the_next_time_a_chosen_unit_loses_a_fight_its_created_trigger_fires(): void
    {
        $state = self::delayed(self::board(), 'safety-override', 's0-a');
        $awaited = new Awaited(Corpus::cards()->abilities());
        $loses = static fn (string $id): Occurrence => new Occurrence(
            'lose_fight',
            0,
            new Seen($id, self::UNIT, 0),
            new Seen('s1-x', self::UNIT, 1),
        );

        [$other, $none] = $awaited->heard($state, $loses('s0-b'));
        [$fired, $one] = $awaited->heard($state, $loses('s0-a'));

        self::assertSame([0, 1, []], [$none, $one, $fired->effects->delayed]);
        self::assertCount(1, $other->effects->delayed, 'it still waits');
        $bound = array_map(static fn (Binding $b): array => [$b->at, $b->cards], $fired->effects->pending[0]->bound);
        self::assertContains(['effects.0.trigger.event.target', ['s1-x']], $bound);
    }

    /** Appetite for Destruction: « wins a fight by 3+ power » — the winner's Power against the opposing Unit's. */
    public function test_the_next_time_a_unit_wins_by_a_margin_reads_both_powers(): void
    {
        $state = self::delayed(self::board(), 'appetite-for-destruction', 's0-a');
        $awaited = new Awaited(Corpus::cards()->abilities());
        $wins = static fn (int $power): Occurrence => new Occurrence(
            'win_fight',
            0,
            new Seen('s0-a', self::UNIT, 0, power: $power),
            new Seen('s1-x', self::UNIT, 1, power: 2),
        );

        self::assertSame([0, 1], [$awaited->heard($state, $wins(4))[1], $awaited->heard($state, $wins(5))[1]]);
    }

    /**
     * Reboot Optics, ADR 0702: « The next time a rival Unit fights this turn, it doesn't defeat the opposing friendly
     * Unit » — resolved, an effect bounded to that Unit's next fight is written on the Unit chosen.
     */
    public function test_a_bound_is_written_on_the_rival_unit_chosen(): void
    {
        $state = EffectGames::state();
        $referee = EffectGames::referee($state, [LineAbilities::play(0, self::effects('reboot-optics'))]);
        [$after] = HandAndDeckGames::run($referee, $state, ['choose_targets:s1-m2']);

        $all = $after->effects->lasting;
        $lasting = end($all);
        self::assertNotFalse($lasting);
        self::assertSame(
            [['s1-m2'], null, EffectDuration::NextTimeThisTurn, 'effects.0.effects.0'],
            [$lasting->cards, $lasting->amount, $lasting->duration, $lasting->at],
        );
        self::assertSame([], $after->effects->delayed, 'a bound, not a created trigger');
    }

    /**
     * Reboot Optics, ADR 0702: the bound holds during that fight — the friendly Unit loses undefeated, as Gunpoint
     * Diplomacy's permission holds for its attack (ADR 0543) —, is spent by it, and the end of the turn ends it.
     */
    public function test_the_bound_holds_during_the_next_fight_then_expires(): void
    {
        $state = self::lasting(self::board(), 'reboot-optics', 'effects.0.effects.0', ['s1-x']);
        $reading = new AttackReading(Corpus::cards());

        self::assertFalse($reading->defeatedInFight($state, 's0-a', 0, 's1-x'), 'held during its fight');
        self::assertTrue($reading->defeatedInFight($state, 's0-a', 0, 's1-y'), 'another rival Unit defeats');
        self::assertSame($state, Lasting::attacked($state, 's1-x'), 'its attack does not spend it, its fight does');
        $fought = Lasting::fought($state, ['s1-x', 's0-a']);
        self::assertSame([], $fought->effects->lasting, 'spent by that fight');
        self::assertTrue($reading->defeatedInFight($fought, 's0-a', 0, 's1-x'), 'its next fight defeats again');
        [$ended] = Lasting::ended($state, EffectDuration::ThisTurn, 1);
        self::assertSame([], $ended->effects->lasting, 'no fight this turn: the end of the turn ends it');
    }

    /**
     * Nocturne Op55 N1: « A friendly Legend may use {Go Solo} for -2 €$ this turn, to a minimum of 1 €$ » — the
     * Legend chosen pays 2 less, never under 1, and a cost already under the minimum is not raised (11.29.1).
     */
    public function test_a_legend_uses_go_solo_cheaper_never_under_its_minimum(): void
    {
        $state = self::lasting(self::board(), 'nocturne-op55-n1', 'effects.0.options.2.effects.0', ['s0-l'], 0);
        $persistents = new Persistents(Corpus::cards()->abilities(), Corpus::cards());
        $cost = static fn (int $printed, string $legend): int => $persistents->useCost(
            $state,
            0,
            'go_solo',
            $printed,
            $legend,
        );

        self::assertSame([2, 1, 1, 4], [$cost(4, 's0-l'), $cost(2, 's0-l'), $cost(1, 's0-l'), $cost(4, 's0-k')]);
    }

    /**
     * How many cards seat 0 drew once `unit-0-play` is played with the lines `$lines`.
     *
     * @param list<array<string, mixed>> $lines
     * @param list<int>                  $gigs
     * @param list<string>               $answers
     */
    private static function drawn(
        array $lines,
        array $gigs = [],
        ?CharacteristicsReader $reader = null,
        array $answers = [],
    ): int {
        $state = EffectGames::state(3, $gigs);
        $referee = Referee::for($state, null, $reader ?? new SlugCharacteristics(), new LineAbilities([
            EffectGames::CARD => $lines,
        ]));
        $before = \count($state->seat(0)->cards(ZoneKind::Deck));
        [$after] = HandAndDeckGames::run($referee, $state, $answers);

        return $before - \count($after->seat(0)->cards(ZoneKind::Deck));
    }

    /** @return list<array<string, mixed>> the effects of line `$line` of `$card`'s CardAst */
    private static function effects(string $card, int $line = 0): array
    {
        $path = Corpus::ROOT . '/src/Plugin/CyberpunkTCG/Resources/Knowledge/CardAst/' . $card . '.json';
        $ast = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($ast);

        return $ast['lines'][$line]['ability']['effects'];
    }

    /** Seat 0's `s0-a` and `s0-b`, seat 1's `s1-x` and `s1-y`, ready, two Gigs each; seat 1's turn 4. */
    private static function board(): GameState
    {
        $seats = [];
        foreach ([0 => ['s0-a', 's0-b'], 1 => ['s1-x', 's1-y']] as $one => $ids) {
            $seats[] = (new SeatState($one))
                ->withCards(ZoneKind::Field, array_map(
                    static fn (string $id): CardInstance => new CardInstance(
                        $id,
                        self::UNIT,
                        $one,
                        true,
                        Readiness::Ready,
                    ),
                    $ids,
                ))
                ->withDice(ZoneKind::Gig, [new GigDie($one, DieShape::D4, 2), new GigDie($one, DieShape::D6, 3)]);
        }

        return (new GameState(7, $seats))->withFirstPlayer(0)->withTurn(4, 1, Phase::Main);
    }

    /** The created trigger of `$card`'s line 0, at `effects.0`, waiting for the Unit `$unit` chosen at resolution. */
    private static function delayed(GameState $state, string $card, string $unit): GameState
    {
        $trigger = new DelayedTrigger(
            new EffectSource('s0-src', $card, 0, null, null, false),
            0,
            0,
            'effects.0',
            DelayedTiming::NextTimeThisTurn,
            $state->turn,
            [new Binding('effects.0.trigger.event.actor', [$unit])],
        );

        return $state->withEffects($state->effects->withDelayed([$trigger]));
    }

    /** @param list<string> $cards */
    private static function lasting(
        GameState $state,
        string $source,
        string $at,
        array $cards,
        int $seat = 0,
    ): GameState {
        $duration = str_starts_with($at, 'effects.0.options') ? EffectDuration::ThisTurn
            : EffectDuration::NextTimeThisTurn;
        $lasting = new LastingEffect(
            new EffectSource('s0-src', $source, $seat, null, null, false),
            $seat,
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
}
