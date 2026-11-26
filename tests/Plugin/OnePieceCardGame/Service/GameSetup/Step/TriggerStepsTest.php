<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\TriggerSteps;
use App\Tests\Plugin\OnePieceCardGame\Game\Cost\CostGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Cost\PatchedTexts;
use App\Tests\Plugin\OnePieceCardGame\Game\Effect\EffectGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.26 — the `[Déclenchement]`, `[Double attaque]` and `[Exil]` as a pure function of two states and the
 * fact (`DamageSteps`, `LifeSteps`, `TriggerSteps`), on a real game of the Draft played by the stepwise referee to
 * turn five: Robin's Leader (seat 0) attacks Kaido's (seat 1), whose Counter is declined; each rank is what the
 * session writes — a fact alone, or the imposed steps chained to the next request (ADR 0372).
 *
 * - `EB05-052` Gloriosa — « [Trigger] Draw 2 cards and trash 1 card from your hand. »; `OP17-074` Yamato — no
 *   `[Trigger]`; `OP17-065` Queen — `[Banish]` (`KeywordsTest`); `EB05-055` Nami — « [Trigger] You may trash 1 card
 *   from your hand: … » (`CostTest`).
 */
final class TriggerStepsTest extends TestCase
{
    private const string ROBIN_2000 = 'EB05-033';
    private const string GLORIOSA = 'EB05-052';
    private const string YAMATO = 'OP17-074';
    private const string QUEEN = 'OP17-065';
    private const string NAMI = 'EB05-055';
    private const array NAMES = ['Player 1', 'Player 2'];

    /** The damage that asks a `[Déclenchement]`: `clash` alone, the card on top of the Life, no line yet. */
    public function test_a_trigger_asked_serves_the_clash_alone(): void
    {
        $game = self::lifeTop(self::game(), self::GLORIOSA);
        $top = $game->state->seat(1)->zone(ZoneKind::Life)->ids()[0];
        [$before, $after] = self::rank(self::declined($game));
        $moves = self::moves($before, $after);

        self::assertFalse($moves->partial);
        self::assertSame([RequestKind::Trigger, 1, [$top]], [$after->pending?->kind, $after->pending?->seat,
            $after->pending?->about]);
        self::assertSame(['clash'], array_column($moves->served(new StepNames(0)), 'kind'));
        $served = $moves->served(new StepNames(null));
        self::assertTrue($served[0]['won']);
        self::assertSame(
            [['battle.clash', 0, ['attack' => $served[0]['attack'], 'defense' => $served[0]['defense']]]],
            self::lines($before, $moves, null),
            'the powers compared, and no line of damage before the answer (E5/4.33)',
        );
    }

    /** « Ajouter à ma main »: the card to the hand, by its place to the other seat; the line is the damage's. */
    public function test_a_trigger_declined_is_served_as_a_damage(): void
    {
        $asked = self::asked(self::lifeTop(self::game(), self::GLORIOSA));
        $top = $asked->state->seat(1)->zone(ZoneKind::Life)->ids()[0];
        [$before, $after, $fact] = self::fact($asked, 'add_to_hand:' . $top, 'decline');
        $moves = StepMoves::of($before, $after, $fact, self::reader());

        self::assertFalse($moves->partial);
        $taken = ['from' => ['seat' => 1, 'zone' => 'life'], 'to' => ['seat' => 1, 'zone' => 'hand'],
            'faceDown' => false];
        self::assertSame([['kind' => 'move', 'card' => $top, ...$taken]], $moves->served(new StepNames(1)));
        $position = array_search($top, $after->seat(1)->zone(ZoneKind::Hand)->ids(), true);
        self::assertSame([['kind' => 'move', 'card' => sprintf('s1-hand-%02d', (int) $position), 'hidden' => true,
            ...$taken]], $moves->served(new StepNames(0)));
        self::assertSame([['battle.damage', 1, ['subject' => 'Player 2']]], self::lines($before, $moves, $fact));
        self::assertSame(['imposed', null], TriggerSteps::served($fact, 0), 'the other seat');
        self::assertSame(['imposed', null], TriggerSteps::served($fact, null), 'no seat');
        self::assertSame(['respond_to_trigger', 1], TriggerSteps::served($fact, 1), 'the seat asked');

        [$resumed, $ended] = self::rank(new LiveGame($after));
        $end = self::moves($resumed, $ended);
        self::assertFalse($end->partial, 'the Damage step resumed, then the End');
        self::assertNull($ended->battle);
        self::assertSame([], RankLines::of(42, $resumed, $end, null, self::NAMES, $ended));
    }

    /**
     * THE SECRET — a `[Déclenchement]` declined reads, for the other seat and without a seat, as a simple damage: the
     * same moves end to end, the same journal lines, the same counts, and no step kind that says a question was asked.
     */
    public function test_a_trigger_declined_reads_as_a_simple_damage_to_the_other_seat(): void
    {
        $simple = self::lifeTop(self::game(), self::YAMATO);
        $trigger = self::lifeTop(self::game(), self::GLORIOSA);
        $top = $trigger->state->seat(1)->zone(ZoneKind::Life)->ids()[0];
        [$simpleBefore, $simpleAfter] = self::rank(self::declined($simple));
        $plain = [[$simpleBefore, $simpleAfter, null]];
        [$askedBefore, $askedAfter] = self::rank(self::declined($trigger));
        [$factBefore, $factAfter, $fact] = self::fact(new LiveGame($askedAfter), 'add_to_hand:' . $top, 'decline');
        [$resumed, $ended] = self::rank(new LiveGame($factAfter));
        $declined = [[$askedBefore, $askedAfter, null], [$factBefore, $factAfter, $fact], [$resumed, $ended, null]];

        foreach ([0, null] as $viewer) {
            self::assertSame(self::read($plain, $viewer), self::read($declined, $viewer), 'viewer ' . $viewer);
        }
        self::assertSame(self::counts($simpleAfter), self::counts($ended));
    }

    /**
     * « Révéler et activer »: the card revealed into no zone (`revealed` for the other seat), `battle.trigger`; the
     * ranks where its effect applies stay `partial` (ADR 0419) — the move to the trash read in their difference.
     */
    public function test_a_trigger_activated_reveals_its_card_and_its_effect_stays_partial(): void
    {
        $asked = self::asked(self::lifeTop(self::game(), self::GLORIOSA));
        $top = $asked->state->seat(1)->zone(ZoneKind::Life)->ids()[0];
        [$before, $after, $fact] = self::fact($asked, 'reveal_trigger:' . $top, 'activate');
        $moves = StepMoves::of($before, $after, $fact, self::reader());

        self::assertFalse($moves->partial);
        $revealed = ['from' => ['seat' => 1, 'zone' => 'life'], 'to' => ['seat' => 1, 'zone' => 'outside'],
            'faceDown' => false];
        self::assertSame([['kind' => 'move', 'card' => $top, ...$revealed]], $moves->served(new StepNames(1)));
        self::assertSame(
            [['kind' => 'move', 'card' => $top, 'revealed' => 's1-life-00', ...$revealed]],
            $moves->served(new StepNames(0)),
        );
        self::assertSame(
            [['battle.damage', 1, ['subject' => 'Player 2']],
                ['battle.trigger', 1, ['subject' => 'Player 2', 'number' => self::GLORIOSA]]],
            self::lines($before, $moves, $fact),
        );
        self::assertSame(['respond_to_trigger', 1], TriggerSteps::served($fact, 0), 'an activation is public');

        [$resolving, $asking] = self::rank(new LiveGame($after));
        self::assertTrue(self::moves($resolving, $asking)->partial, 'the effect resolves: draw 2, a target asked');
        $chosen = ResolveGames::answer(new LiveGame($asking), ResolveGames::ids(new LiveGame($asking))[0], self::referee());
        [$aftermath, $ended] = self::rank($chosen);
        $end = self::moves($aftermath, $ended);
        self::assertNotNull($aftermath->resolution->current, 'the trash of « trash 1 card » applies in this rank');
        self::assertTrue($end->partial, 'the effect still applies: partial');
        self::assertContains(
            ['kind' => 'move', 'card' => $top, 'from' => ['seat' => 1, 'zone' => 'outside'],
            'to' => ['seat' => 1, 'zone' => 'trash'], 'faceDown' => false],
            $end->served(new StepNames(0)),
            'the card to the trash, read in the difference',
        );
        self::assertNull($ended->battle);
        self::assertSame([], RankLines::of(44, $aftermath, $end, null, self::NAMES, $ended));
    }

    /** EB05-055 — the cost refused (8.3.1.4): the effect not activated, its card still to the trash (10.1.5.3). */
    public function test_a_trigger_whose_cost_is_refused_still_sends_its_card_to_the_trash(): void
    {
        $referee = CostGames::referee(new PatchedTexts(self::NAMI, 'g0'))->stepwise();
        $asked = self::asked(self::lifeTop(self::game(), self::NAMI), $referee);
        $top = $asked->state->seat(1)->zone(ZoneKind::Life)->ids()[0];
        [, $revealed] = self::fact($asked, 'reveal_trigger:' . $top, 'activate', $referee);
        [, $costAsked] = self::rank(new LiveGame($revealed), $referee);
        self::assertSame(RequestKind::Choice, $costAsked->pending?->kind);
        $refused = ResolveGames::answer(new LiveGame($costAsked), 'decline_effect', $referee);
        [$aftermath, $ended] = self::rank($refused, $referee);
        $moves = self::moves($aftermath, $ended);

        self::assertFalse($moves->partial);
        self::assertSame(['kind' => 'move', 'card' => $top, 'from' => ['seat' => 1, 'zone' => 'outside'],
            'to' => ['seat' => 1, 'zone' => 'trash'], 'faceDown' => false], $moves->served(new StepNames(0))[0]);
        self::assertSame($top, $ended->seat(1)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertNull($ended->battle);
    }

    /** [Double attaque] (granted): two Life cards, in order, two lines; a `[Déclenchement]` asked splits them. */
    public function test_double_attack_serves_two_damages_in_order(): void
    {
        $game = self::doubled(self::lifeTop(self::lifeTop(self::game(), self::YAMATO), self::YAMATO, 1));
        $life = $game->state->seat(1)->zone(ZoneKind::Life)->ids();
        [$before, $after] = self::rank(self::declined($game));
        $moves = self::moves($before, $after);

        self::assertFalse($moves->partial);
        $served = $moves->served(new StepNames(null));
        self::assertSame(['clash', 'move', 'move'], array_slice(array_column($served, 'kind'), 0, 3));
        self::assertSame([$life[0], $life[1]], [$served[1]['card'], $served[2]['card']]);
        self::assertSame(
            [['battle.clash', 0, ['attack' => $served[0]['attack'], 'defense' => $served[0]['defense']]], ['battle.damage', 1, ['subject' => 'Player 2']],
                ['battle.damage', 1, ['subject' => 'Player 2']]],
            self::lines($before, $moves, null),
        );

        $split = self::doubled(self::lifeTop(self::lifeTop(self::game(), self::GLORIOSA), self::YAMATO, 1));
        [$askedBefore, $askedAfter] = self::rank(self::declined($split));
        self::assertSame(['clash'], array_column(self::moves($askedBefore, $askedAfter)->served(new StepNames(0)), 'kind'));
        self::assertSame(1, $askedAfter->battle?->damages);
        [, $factAfter] = self::fact(new LiveGame($askedAfter), 'add_to_hand:' . $life[0], 'decline');
        [$resumed, $ended] = self::rank(new LiveGame($factAfter));
        $second = self::moves($resumed, $ended);
        self::assertFalse($second->partial, 'the second damage, at the Damage step resumed');
        self::assertSame($life[1], $second->served(new StepNames(1))[0]['card']);
        self::assertSame([['battle.damage', 1, ['subject' => 'Player 2']]], self::lines($resumed, $second, null));
    }

    /** [Exil] (Queen): the Life card to the trash, face up, by its identity to all; no `[Déclenchement]` asked. */
    public function test_banish_serves_the_life_card_to_the_trash(): void
    {
        [$game, $queen] = FieldGames::place(self::lifeTop(self::game(0), self::GLORIOSA), 0, self::QUEEN);
        for ($given = 0; $given < 5; ++$given) {
            [$game] = FieldGames::give($game, 0, $queen);
        }
        $top = $game->state->seat(1)->zone(ZoneKind::Life)->ids()[0];
        [$before, $after] = self::rank(self::declined($game, $queen));
        $moves = self::moves($before, $after);

        self::assertFalse($moves->partial);
        $banished = ['kind' => 'move', 'card' => $top, 'from' => ['seat' => 1, 'zone' => 'life'],
            'to' => ['seat' => 1, 'zone' => 'trash'], 'faceDown' => false];
        foreach ([null, 0, 1] as $viewer) {
            self::assertSame($banished, $moves->served(new StepNames($viewer))[1]);
        }
        $served = $moves->served(new StepNames(null));
        self::assertSame(
            [['battle.clash', 0, ['attack' => $served[0]['attack'], 'defense' => $served[0]['defense']]], ['battle.banish', 1, ['number' => self::GLORIOSA]]],
            self::lines($before, $moves, null),
        );
        self::assertSame(RequestKind::Main, $after->pending?->kind);
    }

    /** A reading is pure: the same bytes from the states re-read, for each reader, at each rank of a trigger. */
    public function test_the_moves_are_pure(): void
    {
        $asked = self::asked(self::lifeTop(self::game(), self::GLORIOSA));
        $top = $asked->state->seat(1)->zone(ZoneKind::Life)->ids()[0];
        foreach (['add_to_hand' => 'decline', 'reveal_trigger' => 'activate'] as $action => $option) {
            [$before, $after, $fact] = self::fact($asked, $action . ':' . $top, $option);
            foreach ([null, 0, 1] as $viewer) {
                $again = StepMoves::of(GameState::fromArray($before->toArray()), GameState::fromArray(
                    $after->toArray(),
                ), $fact, self::reader());
                self::assertSame(
                    json_encode(StepMoves::of($before, $after, $fact, self::reader())->served(new StepNames($viewer))),
                    json_encode($again->served(new StepNames($viewer))),
                );
            }
        }
    }

    /**
     * What a reader reads of a run of ranks: the kind of each step (no fact), its moves end to end, its lines.
     *
     * @param list<array{GameState, GameState, StepFact|null}> $ranks
     *
     * @return array{kinds: list<string>, moves: list<array<string, mixed>>, lines: list<array<int, mixed>>}
     */
    private static function read(array $ranks, ?int $viewer): array
    {
        $read = ['kinds' => [], 'moves' => [], 'lines' => []];
        foreach ($ranks as [$before, $after, $fact]) {
            $moves = StepMoves::of($before, $after, $fact, self::reader());
            self::assertFalse($moves->partial);
            $read['kinds'][] = TriggerSteps::served($fact, $viewer)[0];
            $read['moves'] = [...$read['moves'], ...$moves->served(new StepNames($viewer))];
            $read['lines'] = [...$read['lines'], ...self::lines($before, $moves, $fact)];
        }
        $read['kinds'] = array_values(array_unique($read['kinds']));

        return $read;
    }

    /** @return list<array<int, mixed>> the key, seat and params of each line the rank writes */
    private static function lines(GameState $before, StepMoves $moves, ?StepFact $fact): array
    {
        return array_map(
            static fn (JournalEntry $line): array => [$line->key, $line->seat, $line->params],
            RankLines::of(40, $before, $moves, $fact, self::NAMES),
        );
    }

    /** @return array<int, array<string, int>> the count of each zone of each seat */
    private static function counts(GameState $state): array
    {
        $counts = [];
        foreach ($state->seats as $seat) {
            foreach (ZoneKind::cardZones() as $kind) {
                $counts[$seat->seat][$kind->value] = $seat->zone($kind)->count();
            }
        }

        return $counts;
    }

    /**
     * The fact `$actionId` answered alone — the rank the session writes for it —, and that fact as its line reads.
     *
     * @return array{GameState, GameState, StepFact}
     */
    private static function fact(LiveGame $game, string $actionId, string $option, ?Referee $referee = null): array
    {
        $answered = ResolveGames::answer($game, $actionId, $referee ?? self::referee());

        return [$game->state, $answered->state, new StepFact(TriggerSteps::FACT, 1, $option)];
    }

    /** Turn five, seat 1's hand one Counter card, seat 0's Leader given `$dons` DON!! (three: 8000). */
    private static function game(int $dons = 3): LiveGame
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        for ($given = 0; $given < $dons; ++$given) {
            [$game] = FieldGames::give($game, 0, 's0-c00');
        }

        return PlayGames::arranged($game, 1, static function (array $data): array {
            $hand = $data['zones']['hand'];
            $kept = [array_shift($hand)];
            $kept[0]['card'] = self::ROBIN_2000;
            $data['zones']['deck'] = [...$data['zones']['deck'], ...$hand];
            $data['zones']['hand'] = $kept;

            return $data;
        });
    }

    /** Seat 0's Leader granted [Double attaque] for the turn. */
    private static function doubled(LiveGame $game): LiveGame
    {
        $granted = new Modification(ModifiedValue::Keyword, 's0-c00', 't0.i0', keyword: 'double_attack');

        return EffectGames::with($game, new ActiveEffect(0, $granted, ['s0-c00'], EffectDuration::ThisTurn));
    }

    private static function lifeTop(LiveGame $game, string $number, int $position = 0): LiveGame
    {
        return PlayGames::arranged($game, 1, static function (array $data) use ($number, $position): array {
            $data['zones']['life'][$position]['card'] = $number;

            return $data;
        });
    }

    /** The attack of `$attacker` on seat 1's Leader, the Counter declined, taken to the `trigger` request. */
    private static function asked(LiveGame $game, ?Referee $referee = null): LiveGame
    {
        $referee ??= self::referee();
        [, $after] = self::rank(self::declined($game, 's0-c00', $referee), $referee);
        self::assertSame(RequestKind::Trigger, $after->pending?->kind);

        return new LiveGame($after);
    }

    /** The attack of `$attacker` on seat 1's Leader, the Counter declined: the battle at its Damage step, at rest. */
    private static function declined(LiveGame $game, string $attacker = 's0-c00', ?Referee $referee = null): LiveGame
    {
        $referee ??= self::referee();
        $declared = ResolveGames::answer($game, 'declare_attack:' . $attacker, $referee);
        $aimed = self::until(ResolveGames::answer($declared, 'attack_target:s1-c00', $referee), $referee);

        return ResolveGames::answer($aimed, 'no_counter', $referee);
    }

    /**
     * The rank the session writes after `$game` (ADR 0372): the imposed steps chained to the next request or the end.
     *
     * @return array{GameState, GameState}
     */
    private static function rank(LiveGame $game, ?Referee $referee = null): array
    {
        $referee ??= self::referee();
        $state = $game->state;
        for ($steps = 0; null !== ($next = $referee->step($state)); ++$steps) {
            self::assertLessThan(200, $steps);
            $state = $next->state;
        }

        return [$game->state, $state];
    }

    /** The steps of the referee taken to the `counter` request: Kaido's leader action declined, a block refused. */
    private static function until(LiveGame $game, Referee $referee): LiveGame
    {
        for ($steps = 0; RequestKind::Counter !== $game->state->pending?->kind; ++$steps) {
            self::assertLessThan(40, $steps, 'counter is asked');
            $pending = $game->state->pending?->kind;
            if (RequestKind::Choice === $pending || RequestKind::Block === $pending) {
                $game = ResolveGames::answer($game, RequestKind::Choice === $pending ? 'decline_effect' : 'no_block', $referee);
                continue;
            }
            $next = $referee->step($game->state);
            self::assertNotNull($next, 'a step towards counter');
            $game = new LiveGame($next->state);
        }

        return $game;
    }

    private static function moves(GameState $before, GameState $after): StepMoves
    {
        return StepMoves::of($before, $after, null, self::reader());
    }

    private static function reader(): CurrentPower
    {
        return FieldGames::readers()->power;
    }

    private static function referee(): Referee
    {
        return SetupGames::referee()->stepwise();
    }
}
