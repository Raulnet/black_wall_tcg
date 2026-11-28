<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalKey;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.16 — the Damage step and the End of a battle as a pure function of two states (`DamageSteps`), on a
 * real game of the Draft played by the stepwise referee to turn five: Robin's Leader (seat 0) attacks, seat 1 (Kaido)
 * holds one Counter card and declines it (or uses it), and the imposed steps that follow are chained to the next
 * request — the rank the session writes (ADR 0372). The served moves: `clash`, then the Life card taken or the
 * Character K.O.'d (its DON!! first), then `expire`; the line of the step; what stays `partial`.
 *
 * - `EB05-033` Nico Robin — Counter 2000 (`CounterTest`); `OP01-012` — a Character without text, attacked;
 * - `OP17-074` Yamato — no `[Trigger]` (`KeywordsTest`);
 * - `OP09-083` Van Augur — « [On K.O.] Draw 1 card. » (`KnockOutTest`).
 */
final class DamageStepsTest extends TestCase
{
    private const string ROBIN_2000 = 'EB05-033';
    private const string CHARACTER = 'OP01-012';
    private const string YAMATO = 'OP17-074';
    private const string AUGUR = 'OP09-083';
    private const array NAMES = ['Player 1', 'Player 2'];

    public function test_a_damage_to_the_leader_serves_the_clash_then_the_life_card_private_to_its_owner(): void
    {
        $game = self::lifeTop(self::game(), self::YAMATO);
        $top = $game->state->seat(1)->zone(ZoneKind::Life)->ids()[0];
        [$before, $after] = self::rank(self::declined($game, 's1-c00'));
        $moves = self::moves($before, $after);

        self::assertFalse($moves->partial);
        $clash = self::clash($before, 's1-c00');
        self::assertTrue($clash['won']);
        $taken = ['from' => ['seat' => 1, 'zone' => 'life'], 'to' => ['seat' => 1, 'zone' => 'hand'],
            'faceDown' => false];
        foreach ([null, 1] as $viewer) {
            self::assertSame([$clash, ['kind' => 'move', 'card' => $top, ...$taken]], $moves->served(new StepNames(
                $viewer,
            )));
        }
        $position = array_search($top, $after->seat(1)->zone(ZoneKind::Hand)->ids(), true);
        self::assertSame(
            [$clash, ['kind' => 'move', 'card' => sprintf('s1-hand-%02d', (int) $position), 'hidden' => true,
                ...$taken]],
            $moves->served(new StepNames(0)),
            'the other seat: the card by its place in the hand',
        );
        self::assertNull($after->battle);
        self::assertLine($before, $moves, JournalKey::BattleDamage, 1, ['subject' => 'Player 2']);
    }

    public function test_a_character_knocked_out_without_don_serves_the_clash_then_its_move_to_the_trash(): void
    {
        [$game, $target] = self::target(self::CHARACTER);
        [$before, $after] = self::rank(self::declined($game, $target));
        $moves = self::moves($before, $after);

        self::assertFalse($moves->partial);
        self::assertSame([self::clash($before, $target), ['kind' => 'ko', 'card' => $target], ['kind' => 'move',
            'card' => $target,
            'from' => ['seat' => 1, 'zone' => 'character'], 'to' => ['seat' => 1, 'zone' => 'trash'],
            'faceDown' => false]], $moves->served(new StepNames(0)));
        self::assertTrue($moves->served(new StepNames(null))[0]['won']);
        self::assertLine($before, $moves, JournalKey::BattleKo, 1, ['number' => self::CHARACTER]);
    }

    public function test_a_character_knocked_out_with_don_serves_its_don_rested_before_its_move(): void
    {
        [$game, $target] = self::target(self::CHARACTER);
        $game = BattleGames::donGivenTo($game, 1, $target, 2);
        [$before, $after] = self::rank(self::declined($game, $target));
        $moves = self::moves($before, $after);

        self::assertFalse($moves->partial);
        $served = $moves->served(new StepNames(1));
        self::assertSame(['clash', 'ko', 'don', 'move'], array_column($served, 'kind'), 'E5/4.20: ko first');
        self::assertSame(['kind' => 'don', 'seat' => 1, 'count' => 2, 'from' => 'given', 'to' => 'rested',
            'card' => $target], $served[2]);
        self::assertSame([$target, 'trash'], [$served[3]['card'], $served[3]['to']['zone']]);
        self::assertCount(0, $after->seat(1)->donsGivenTo($target));
    }

    /** The Counter makes the attack fail; the End drops it: `expire`, the power served back to what it was. */
    public function test_a_failed_attack_serves_the_clash_alone_and_the_end_drops_the_counter(): void
    {
        $asked = self::asked(self::game(0), 's1-c00');
        $hand = $asked->state->seat(1)->zone(ZoneKind::Hand)->ids();
        $countered = self::answer($asked, 'counter_character:' . $hand[0] . ',s1-c00');
        [$before, $after] = self::rank($countered);
        $moves = self::moves($before, $after);

        self::assertFalse($moves->partial, 'the rank starts at the Counter step, at rest');
        $clash = self::clash($before, 's1-c00');
        self::assertFalse($clash['won']);
        self::assertSame($clash['defense'] - 2000, self::power($asked->state, 1, 's1-c00'));
        self::assertSame(
            [$clash, ['kind' => 'expire', 'seat' => 1, 'cards' => ['s1-c00'], 'modifies' => 'power']],
            $moves->served(new StepNames(0)),
        );
        self::assertSame(self::power($asked->state, 1, 's1-c00'), self::power($after, 1, 's1-c00'));
        self::assertLine($before, $moves, JournalKey::BattleFailed, 0, [
            'attack' => $clash['attack'],
            'defense' => $clash['defense'],
        ]);
    }

    /**
     * E5/4.32 — Koala's list holds no effect an attack opens: with seat 1's hand emptied, neither a block nor a counter
     * is offered, and the rank that starts at the Attack step chains the Block, Counter, Damage steps and the End —
     * served as one that starts at the Damage step, the crossed steps writing nothing of their own.
     */
    public function test_a_rank_from_the_attack_step_is_served_as_one_from_the_damage_step(): void
    {
        $bare = self::fromAttack(ResolveGames::ROBIN, ResolveGames::KOALA, 1, $placed);
        foreach (['s1-c00' => 'life', $placed => 'character'] as $target => $from) {
            [$before, $after] = self::rank(self::answer($bare, 'attack_target:' . $target));
            $moves = self::moves($before, $after);
            self::assertSame('attack', $before->battle?->toArray()['step'], $target);
            self::assertNull($before->pending, $target);

            self::assertFalse($moves->partial, $target);
            $clash = self::clash($before, $target);
            self::assertTrue($clash['won'], $target);
            $served = $moves->served(new StepNames(null));
            $kinds = 'character' === $from ? ['clash', 'ko', 'move'] : ['clash', 'move'];
            self::assertSame($kinds, array_column($served, 'kind'), $target);
            self::assertSame($clash, $served[0], $target);
            self::assertSame($from, $served[count($kinds) - 1]['from']['zone'], $target);
            self::assertNull($after->battle, $target);
            foreach ([0, 1] as $viewer) {
                $again = self::moves(GameState::fromArray($before->toArray()), GameState::fromArray($after->toArray()));
                self::assertSame(
                    json_encode($moves->served(new StepNames($viewer))),
                    json_encode($again->served(new StepNames($viewer))),
                    $target . ': pure',
                );
            }
        }
        [$before, $after] = self::rank(self::answer($bare, 'attack_target:s1-c00'));
        self::assertLine($before, self::moves($before, $after), JournalKey::BattleDamage, 1, ['subject' => 'Player 2']);
        [$before, $after] = self::rank(self::answer($bare, 'attack_target:' . $placed));
        self::assertLine($before, self::moves($before, $after), JournalKey::BattleKo, 1, ['number' => self::CHARACTER]);

        $gloriosa = self::lifeTop($bare, 'EB05-052');
        [$before, $after] = self::rank(self::answer($gloriosa, 'attack_target:s1-c00'));
        $moves = self::moves($before, $after);
        self::assertSame(RequestKind::Trigger, $after->pending?->kind, 'a [Trigger] asked: the rank ends there');
        self::assertFalse($moves->partial, 'the [Trigger] asked');
        self::assertSame([self::clash($before, 's1-c00')], $moves->served(new StepNames(null)));
    }

    /** A reading is pure: the same bytes from the states re-read, for each reader. */
    public function test_the_moves_are_pure(): void
    {
        [$before, $after] = self::rank(self::declined(self::game(), 's1-c00'));
        foreach ([null, 0, 1] as $viewer) {
            $again = self::moves(GameState::fromArray($before->toArray()), GameState::fromArray($after->toArray()));
            self::assertSame(
                json_encode(self::moves($before, $after)->served(new StepNames($viewer))),
                json_encode($again->served(new StepNames($viewer))),
            );
        }
        self::assertTrue(StepMoves::of($before, $after, null)->partial, 'no power reader: partial');
    }

    /**
     * Each until its fiche: a K.O. that opens an `[On K.O.]`, and a rank from the Attack step in which an effect
     * resolved — Koala's Leader `OP12-081`, « when this Leader attacks » (E5/4.32: `DamageSteps#attaque`) — `partial`;
     * the `[On K.O.]` served all the same, before its card's departure, with its line (E5/4.19). A Life card with a
     * `[Trigger]` and a [Double attaque] are served since E5/4.26 (`TriggerStepsTest`),
     * a Leader hit without Life since E5/4.28 (`EndStepsTest`).
     */
    public function test_what_is_not_this_step_stays_partial(): void
    {
        [$augur, $target] = self::target(self::AUGUR);
        $cases = [
            'on K.O.' => self::declined($augur, $target),
        ];
        foreach ($cases as $case => $declined) {
            [$before, $after] = self::rank($declined);
            $moves = self::moves($before, $after);
            self::assertTrue($moves->partial, $case);
            $lines = RankLines::of(40, $before, $moves, null, self::NAMES);
            self::assertSame(
                [['effect.resolve', ['number' => self::AUGUR, 'window' => 'on_ko']]],
                array_map(static fn ($line): array => [$line->key, $line->params], $lines),
                $case . ': its effect is served, its line written (E5/4.19)',
            );
            $served = $moves->served(new StepNames(null));
            $kinds = array_map(static fn (array $move): string => $move['kind'] . ':' . ($move['card'] ?? ''), $served);
            $effect = array_search('effect:' . $target, $kinds, true);
            $gone = array_search('move:' . $target, $kinds, true);
            self::assertIsInt($effect, $case);
            self::assertIsInt($gone, $case);
            self::assertLessThan($gone, $effect, '[En cas de KO] activated on the field, then it leaves (10.2.17.1)');
        }

        $koala = self::fromAttack(ResolveGames::KOALA, ResolveGames::ROBIN, 1, $placed);
        [$before, $after] = self::rank(self::answer($koala, 'attack_target:s1-c00'));
        self::assertSame('attack', $before->battle?->toArray()['step']);
        self::assertNotSame(json_encode($before->resolution->toArray()), json_encode($after->resolution->toArray()));
        $moves = self::moves($before, $after);
        self::assertTrue($moves->partial, 'from the Attack step, an effect resolved in the rank');
        self::assertSame(
            [['effect.resolve', 0, ['number' => 'OP12-081', 'window' => 'when']]],
            array_map(
                static fn ($line): array => [$line->key, $line->seat, $line->params],
                RankLines::of(40, $before, $moves, null, self::NAMES),
            ),
            'its effect has its line (E5/4.19), the rank stays partial',
        );
    }

    /**
     * Turn five of `$list0` against `$list1`, a rested Character `OP01-012` of seat 1 placed (`$placed`), seat
     * `$bare`'s hand emptied — no counter —, and seat 0's Leader declared attacking: the `attack_target` request.
     *
     * @param-out string $placed
     */
    private static function fromAttack(string $list0, string $list1, int $bare, ?string &$placed): LiveGame
    {
        [$game, $placed] = FieldGames::place(ResolveGames::atTurnFive($list0, $list1), 1, self::CHARACTER, 'rested');

        return self::answer(BattleGames::withoutCounters($game, $bare), 'declare_attack:s0-c00');
    }

    /**
     * Turn five, seat 1's hand one Counter card (Robin, 2000), seat 0's Leader given `$dons` DON!! (three: 8000), and
     * — `$number` — a rested Character of seat 1 placed first (its identity in `$placed`).
     */
    private static function game(int $dons = 3, ?string $number = null, ?string &$placed = null): LiveGame
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        if (null !== $number) {
            [$game, $placed] = FieldGames::place($game, 1, $number, 'rested');
        }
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

    /** @return array{LiveGame, string} the game with a rested Character `$number` of seat 1, and its identity */
    private static function target(string $number): array
    {
        $game = self::game(3, $number, $placed);

        return [$game, (string) $placed];
    }

    private static function lifeTop(LiveGame $game, string $number, int $position = 0): LiveGame
    {
        return PlayGames::arranged($game, 1, static function (array $data) use ($number, $position): array {
            $data['zones']['life'][$position]['card'] = $number;

            return $data;
        });
    }

    /** The attack on `$target` taken to the `counter` request — Kaido's leader action declined, no block. */
    private static function asked(LiveGame $game, string $target): LiveGame
    {
        $declared = self::answer($game, 'declare_attack:s0-c00');

        return self::until(self::answer($declared, 'attack_target:' . $target), RequestKind::Counter);
    }

    /** The attack on `$target`, the Counter declined: the battle at its Damage step, at rest. */
    private static function declined(LiveGame $game, string $target): LiveGame
    {
        return self::answer(self::asked($game, $target), 'no_counter');
    }

    /**
     * The rank the session writes after `$game` (ADR 0372): the imposed steps chained to the next request or the end.
     *
     * @return array{GameState, GameState}
     */
    private static function rank(LiveGame $game): array
    {
        $state = $game->state;
        for ($steps = 0; null !== ($next = self::referee()->step($state)); ++$steps) {
            self::assertLessThan(200, $steps);
            $state = $next->state;
        }

        return [$game->state, $state];
    }

    /** The steps of the referee taken to a `$kind` request: Kaido's leader action declined, a block refused. */
    private static function until(LiveGame $game, RequestKind $kind): LiveGame
    {
        for ($steps = 0; $kind !== $game->state->pending?->kind; ++$steps) {
            self::assertLessThan(40, $steps, $kind->value . ' is asked');
            $pending = $game->state->pending?->kind;
            if (RequestKind::Choice === $pending || RequestKind::Block === $pending) {
                $game = self::answer($game, RequestKind::Choice === $pending ? 'decline_effect' : 'no_block');
                continue;
            }
            $next = self::referee()->step($game->state);
            self::assertNotNull($next, 'a step towards ' . $kind->value);
            $game = new LiveGame($next->state);
        }

        return $game;
    }

    /** @return array<string, mixed> the `clash` the state before serves, read by the engine's reader */
    private static function clash(GameState $before, string $target): array
    {
        return ['kind' => 'clash', 'attacker' => 's0-c00', 'target' => $target,
            'attack' => self::power($before, 0, 's0-c00'), 'defense' => self::power($before, 1, $target),
            'won' => self::power($before, 0, 's0-c00') >= self::power($before, 1, $target)];
    }

    /** @param array<string, int|string> $params */
    private static function assertLine(
        GameState $before,
        StepMoves $moves,
        JournalKey $key,
        int $seat,
        array $params,
    ): void {
        $lines = RankLines::of(40, $before, $moves, null, self::NAMES);
        self::assertCount(2, $lines, 'the powers compared, then the result (E5/4.33)');
        $clash = $moves->served(new StepNames(null))[0];
        self::assertSame(
            ['battle.clash', 0, ['attack' => $clash['attack'], 'defense' => $clash['defense']]],
            [$lines[0]->key, $lines[0]->seat, $lines[0]->params],
            'the attacker\'s line, its two powers',
        );
        self::assertSame([$key->value, $seat, $params], [$lines[1]->key, $lines[1]->seat, $lines[1]->params]);
    }

    private static function moves(GameState $before, GameState $after): StepMoves
    {
        return StepMoves::of($before, $after, null, self::reader());
    }

    private static function power(GameState $state, int $seat, string $card): int
    {
        return (int) self::reader()->of($state, $seat, $state->seat($seat)->cardsById()[$card]);
    }

    private static function reader(): CurrentPower
    {
        return FieldGames::readers()->power;
    }

    private static function answer(LiveGame $game, string $actionId): LiveGame
    {
        return ResolveGames::answer($game, $actionId, self::referee());
    }

    private static function referee(): Referee
    {
        return SetupGames::referee()->stepwise();
    }
}
