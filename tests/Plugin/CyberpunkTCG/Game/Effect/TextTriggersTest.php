<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Effect\EffectEngine;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Occurrence;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Seen;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\EffectInvariants;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The triggers written in words — cyberpunk E8/2.18: each line shaped as the CardAst of the corpus prints it
 * (6th-street, rita-wheeler, sandevistan, hanako-arasaka), heard where the engine emits its event or reaches its
 * moment.
 */
final class TextTriggersTest extends TestCase
{
    /** 10.16.3 and its example: two Gigs stolen at once, « When a friendly Unit steals a Gig » is pending twice. */
    public function test_two_gigs_stolen_at_once_make_two_pending_effects(): void
    {
        $state = self::placed(TurnStates::main(), 0, 's0-m6', 'unit-3-listen');
        $engine = self::engine(['unit-3-listen' => [self::when(['steal'], [
            'quantifier' => 'a', 'allegiance' => 'friendly', 'types' => ['unit'], 'text' => 'a friendly Unit',
        ], ['quantifier' => 'a', 'types' => ['gig'], 'text' => 'a Gig'])]]);
        $dice = [
            ['die' => new DieIdentity(1, DieShape::D4), 'value' => 3, 'seat' => 1],
            ['die' => new DieIdentity(1, DieShape::D6), 'value' => 2, 'seat' => 1],
        ];

        $steals = new Occurrence('steal', 0, new Seen('s0-m5', 'unit-3', 0), null, $dice);
        [$heard, $count, $left] = $engine->heard($state, $steals);

        self::assertSame(2, $count);
        self::assertSame([], $left);
        self::assertCount(2, $heard->effects->pending);
        self::assertSame([], EffectInvariants::violations($heard->withRequest(null)), 'its caller closes the request');
        [, $rival] = $engine->heard($state, new Occurrence('steal', 1, new Seen('s1-m2', 'unit-3', 1), null, $dice));
        self::assertSame(0, $rival, 'a rival Unit is not a friendly one');
    }

    /** @return iterable<string, array{array<string, mixed>, Occurrence}> */
    public static function families(): iterable
    {
        $unit = ['quantifier' => 'a', 'allegiance' => 'friendly', 'types' => ['unit'], 'text' => 'a friendly Unit'];
        $rival = ['quantifier' => 'a', 'allegiance' => 'rival', 'types' => ['unit'], 'text' => 'a rival Unit'];
        $mine = new Seen('s0-m5', 'unit-3', 0);
        $theirs = new Seen('s1-m2', 'unit-3', 1);
        $die = [['die' => new DieIdentity(1, DieShape::D4), 'value' => 3, 'seat' => 1]];
        $gig = ['quantifier' => 'a', 'types' => ['gig'], 'text' => 'a Gig'];

        yield 'attack (yorinobu)' => [self::when(['attack'], $unit, null), new Occurrence('attack', 0, $mine)];
        yield 'play (judy)' => [
            self::when(['play'], ['ref' => 'you', 'text' => 'you'], $unit),
            new Occurrence('play', 0, null, $mine),
        ];
        $won = new Occurrence('win_fight', 0, $mine, $theirs);
        yield 'win_fight (satori)' => [self::when(['win_fight'], $unit, $rival), $won];
        $lost = new Occurrence('lose_fight', 0, $mine, $theirs);
        yield 'lose_fight (maelstrom-zealots)' => [self::when(['lose_fight'], $unit, null), $lost];
        yield 'defeat (river-ward)' => [self::when(['defeat'], null, $unit), new Occurrence('defeat', 1, null, $mine)];
        yield 'adjust (meredith)' => [self::when(['adjust'], null, $gig), new Occurrence('adjust', 0, dice: $die)];
        yield 'swap (meredith)' => [self::when(['swap'], null, $gig), new Occurrence('swap', 0, dice: $die)];
        // E8/2.23.3: each fighter of a fight (11.4.2.2.1), a Gig rolled in (8.6.5) and a Gig rolled (11.6)
        $fought = new Occurrence('fight', 1, $theirs, $mine);
        yield 'fight (reboot-optics)' => [self::when(['fight'], $rival, null), $fought];
        $you = ['ref' => 'you', 'text' => 'you'];
        $fixer = [...$gig, 'zone' => 'fixer_area'];
        $rolled = [['die' => new DieIdentity(0, DieShape::D4), 'value' => 4, 'seat' => 0]];
        $rolledIn = new Occurrence('roll_in', 0, dice: $rolled);
        yield 'roll_in (kerry#0)' => [self::when(['roll_in'], $you, $fixer), $rolledIn];
        $faced = [...$gig, 'states' => ['min', 'max']];
        yield 'roll (kerry#1)' => [self::when(['roll'], $you, $faced), new Occurrence('roll', 0, dice: $rolled)];
    }

    /** E8/2.23.3, 11.6: « When you roll a min or max value on a Gig » — a d4 showing 2 is neither (FAQ A147). */
    public function test_a_roll_neither_min_nor_max_is_not_heard(): void
    {
        $state = self::placed(TurnStates::main(), 0, 's0-m6', 'unit-3-listen');
        $gig = ['quantifier' => 'a', 'types' => ['gig'], 'text' => 'a Gig', 'states' => ['min', 'max']];
        $engine = self::engine(['unit-3-listen' => [self::when(['roll'], ['ref' => 'you', 'text' => 'you'], $gig)]]);
        $die = static fn (int $value): array => [['die' => new DieIdentity(0, DieShape::D4), 'value' => $value,
            'seat' => 0]];

        [, $middle] = $engine->heard($state, new Occurrence('roll', 0, dice: $die(2)));
        [, $min] = $engine->heard($state, new Occurrence('roll', 0, dice: $die(1)));
        [, $theirs] = $engine->heard($state, new Occurrence('roll', 1, dice: $die(4)));

        self::assertSame([0, 1, 0], [$middle, $min, $theirs], 'neither; the min; a rival\'s roll is not yours');
    }

    /**
     * One family of event each (E8/2.18): the line the corpus prints for it, heard once where the engine emits it.
     *
     * @param array<string, mixed> $line
     */
    #[DataProvider('families')]
    public function test_each_family_of_event_is_heard_once(array $line, Occurrence $event): void
    {
        $state = self::placed(TurnStates::main(), 0, 's0-m6', 'unit-3-listen');
        $engine = self::engine(['unit-3-listen' => [$line]]);

        [$heard, $count, $left] = $engine->heard($state, $event);

        self::assertSame([1, []], [$count, $left]);
        self::assertSame('s0-m6', $heard->effects->pending[0]->source->id);
    }

    /** FAQ A101, A135: « The first time this Unit is spent each turn » triggers once, its mark kept for the turn. */
    public function test_the_first_time_each_turn_triggers_once(): void
    {
        $state = self::placed(TurnStates::main(), 0, 's0-m5', 'unit-3-rita');
        $engine = self::engine(['unit-3-rita' => [self::line(0, [
            'kind' => 'text', 'timing' => 'first_time_each_turn',
            'text' => 'The first time this Unit is spent each turn',
            'event' => ['kind' => 'event', 'verbs' => ['spend'], 'target' => [
                'ref' => 'this', 'types' => ['unit'], 'text' => 'this Unit',
            ], 'passive' => true, 'text' => 'this Unit is spent'],
        ])]]);
        $spent = new Occurrence('spend', 0, target: new Seen('s0-m5', 'unit-3-rita', 0));

        [$first, $once] = $engine->heard($state, $spent);
        [$second, $twice] = $engine->heard($first, $spent);

        self::assertSame([1, 0], [$once, $twice]);
        self::assertCount(1, $first->effects->oncePerTurn);
        self::assertCount(1, $second->effects->pending, 'the second spend pends nothing');
        [, $other] = $engine->heard($state, new Occurrence('spend', 0, target: new Seen('s0-m6', 'unit-3', 0)));
        self::assertSame(0, $other, 'another Unit spent is not this one');
    }

    /** 8.16.1: « At the end of your turn » is pending at its own step, resolved before the effects of this turn end. */
    public function test_the_end_of_your_turn_has_its_step_before_the_end_of_the_effects(): void
    {
        $state = self::withDeck(self::placed(TurnStates::main(), 0, 's0-m5', 'unit-3-eot'), 0);
        $referee = Referee::for($state, null, new SlugCharacteristics(), new LineAbilities([
            'unit-3-eot' => [self::line(1, ['kind' => 'text', 'timing' => 'end_of_your_turn',
                'text' => 'At the end of your turn'])],
        ]));

        [$steps, $state] = self::until($referee, $referee->answer($state, 0, 'pass_turn')->state, 'begin_turn');

        $triggers = array_search('end_of_turn_triggers', $steps, true);
        self::assertIsInt($triggers);
        self::assertGreaterThan($triggers, array_search('end_of_turn_effects', $steps, true));
        self::assertContains('d0-1', array_map(static fn (CardInstance $c): string => $c->id, $state->seat(0)->cards(
            ZoneKind::Hand,
        )), 'drew 1');
    }

    /** 8.6.2.2: « At the start of your turn » of the turn player's pieces only, pending at `start_of_turn_effects`. */
    public function test_the_start_of_your_turn_is_pending_for_the_turn_player_only(): void
    {
        $state = self::placed(TurnStates::main(), 1, 's1-m2', 'unit-3-sot');
        $state = self::withDeck(self::withDeck($state, 1), 0);
        $referee = Referee::for($state, null, new SlugCharacteristics(), new LineAbilities([
            'unit-3-sot' => [self::line(1, ['kind' => 'text', 'timing' => 'start_of_your_turn',
                'text' => 'At the start of your turn'])],
        ]));

        $state = $referee->answer($state, 0, 'pass_turn')->state;
        $pending = null;
        while (null !== $step = $referee->advance($state)) {
            $state = $step->state;
            if ('start_of_turn_effects' === $step->step->value) {
                $pending = \count($state->effects->pending);
                break;
            }
        }

        self::assertSame(1, $state->activeSeat);
        self::assertSame(1, $pending, 'seat 1\'s line, at the start of seat 1\'s turn');
    }

    /**
     * @param array<string, list<array<string, mixed>>> $lines
     */
    private static function engine(array $lines): EffectEngine
    {
        return new EffectEngine(new SlugCharacteristics(), new LineAbilities($lines));
    }

    /**
     * @param list<string>              $verbs
     * @param array<string, mixed>|null $actor
     * @param array<string, mixed>|null $target
     *
     * @return array<string, mixed>
     */
    private static function when(array $verbs, ?array $actor, ?array $target): array
    {
        return self::line(0, ['kind' => 'text', 'timing' => 'when', 'text' => 'When …', 'event' => array_filter([
            'kind' => 'event', 'verbs' => $verbs, 'actor' => $actor, 'target' => $target, 'text' => '…',
        ], static fn (mixed $value): bool => null !== $value)]);
    }

    /**
     * A triggered line drawing 1.
     *
     * @param array<string, mixed> $trigger
     *
     * @return array<string, mixed>
     */
    private static function line(int $index, array $trigger): array
    {
        return ['index' => $index, 'text' => 'a triggered line', 'genre' => 'triggered', 'rule' => '10.16',
            'status' => 'read', 'ability' => ['triggers' => [$trigger], 'quick' => false, 'cost' => null,
                'condition' => null, 'effects' => [LineAbilities::draw(1)]]];
    }

    /** `$id`, on `$seat`'s field, becomes the printed card `$card`. */
    private static function placed(GameState $state, int $seat, string $id, string $card): GameState
    {
        $owner = $state->seat($seat);

        return $state->withSeat($owner->withCards(ZoneKind::Field, array_map(
            static fn (CardInstance $one): CardInstance => $id === $one->id
                ? new CardInstance($id, $card, $seat, true, $one->readiness, $one->lag, $one->equippedTo)
                : $one,
            $owner->cards(ZoneKind::Field),
        )));
    }

    private static function withDeck(GameState $state, int $seat): GameState
    {
        return $state->withSeat($state->seat($seat)->withCards(ZoneKind::Deck, [
            new CardInstance(sprintf('d%d-1', $seat), 'unit-1-c', $seat),
            new CardInstance(sprintf('d%d-2', $seat), 'unit-1-d', $seat),
            new CardInstance(sprintf('d%d-3', $seat), 'unit-1-e', $seat),
        ]));
    }

    /** @return array{list<string>, GameState} the steps taken, up to and with `$last` */
    private static function until(Referee $referee, GameState $state, string $last): array
    {
        $steps = [];
        while (null !== $step = $referee->advance($state)) {
            $state = $step->state;
            $steps[] = $step->step->value;
            if ($last === $step->step->value) {
                break;
            }
        }

        return [$steps, $state];
    }
}
