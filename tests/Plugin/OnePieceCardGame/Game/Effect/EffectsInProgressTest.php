<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Effect;

use App\Plugin\OnePieceCardGame\Game\Battle\BattleEffects;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffects;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Game\Turn\TurnEffects;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.1 — the effects in progress: their shape, their durations, each ending at the place of its rule and not
 * before, the active seat's first, and what becomes of one whose card leaves its area (3.1.6).
 */
final class EffectsInProgressTest extends TestCase
{
    private const string DICTIONARY = '/src/Plugin/OnePieceCardGame/Resources/Dictionary/durations.json';

    public function test_an_effect_in_progress_serialises_and_rereads_to_the_same_bytes(): void
    {
        $fixed = EffectGames::effect(0, ['s0-c00', 's0-c12'], EffectDuration::ThisBattle, 2000);
        $counted = EffectGames::effect(1, ['s1-c00'], EffectDuration::ThisTurn, null, count: 't1.i0.count');

        self::assertSame(['seat' => 0, 'source' => ['card' => 's0-c00', 'effect' => 't0.i0'], 'modifies' => 'power',
            'amount' => 2000, 'cards' => ['s0-c00', 's0-c12'], 'until' => 'this_battle'], $fixed->toArray());
        self::assertSame(['seat' => 1, 'source' => ['card' => 's1-c00', 'effect' => 't0.i0'], 'modifies' => 'power',
            'count' => 't1.i0.count', 'cards' => ['s1-c00'], 'until' => 'this_turn'], $counted->toArray());
        $effects = new ActiveEffects([$fixed, $counted]);
        $json = json_encode($effects->toArray(), JSON_THROW_ON_ERROR);
        $reread = ActiveEffects::fromArray((array) json_decode($json, true, 512, JSON_THROW_ON_ERROR));
        self::assertSame($json, json_encode($reread->toArray(), JSON_THROW_ON_ERROR));
    }

    public function test_a_payload_an_effect_cannot_carry_is_refused(): void
    {
        $good = EffectGames::effect(0, ['s0-c00'], EffectDuration::ThisTurn)->toArray();
        $broken = [
            'a duration no rule ends' => ['until' => 'until_end_of_your_next_turn'] + $good,
            'amount and count' => ['count' => 't0.i0.count'] + $good,
            'neither' => array_diff_key($good, ['amount' => true]),
            'a third seat' => ['seat' => 2] + $good,
            'a DON!! as its card' => ['cards' => ['s0-d01']] + $good,
            'no card' => ['cards' => []] + $good,
            'an unknown value' => ['modifies' => 'counter'] + $good,
            'a source that is a DON!!' => ['source' => ['card' => 's0-d01', 'effect' => 't0']] + $good,
        ];
        $refused = [];
        foreach ($broken as $label => $payload) {
            try {
                ActiveEffects::fromArray([$payload]);
            } catch (\InvalidArgumentException|\ValueError) {
                $refused[] = $label;
            }
        }
        self::assertSame(array_keys($broken), $refused);
    }

    /** E5-5: with effects in progress, still no key of the serialised state carries a power or a cost. */
    public function test_no_key_of_a_state_with_effects_carries_a_power_or_a_cost(): void
    {
        $game = EffectGames::with(
            TurnGames::turns(TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA), 2),
            EffectGames::effect(0, ['s0-c00'], EffectDuration::ThisTurn, -3, ModifiedValue::Cost),
            EffectGames::effect(1, ['s1-c00'], EffectDuration::ThisTurn, null, count: 't1.i0.count'),
        );
        $keys = [];
        $walk = static function (array $data) use (&$walk, &$keys): void {
            foreach ($data as $key => $value) {
                if (is_string($key)) {
                    $keys[] = $key;
                }
                if (is_array($value)) {
                    $walk($value);
                }
            }
        };
        $walk($game->state->toArray());
        self::assertContains('until', $keys);
        foreach ($keys as $key) {
            self::assertDoesNotMatchRegularExpression('/power|cost|counter|life_value|puissance/i', $key);
        }
    }

    /** The engine's durations are the dictionary's that a rule ends, by identifier and rule; the others are not. */
    public function test_the_durations_are_those_of_the_dictionary_that_a_rule_ends(): void
    {
        $dictionary = json_decode(
            (string) file_get_contents(dirname(__DIR__, 5) . self::DICTIONARY),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        $ruled = [];
        $named = [];
        foreach ($dictionary['durations'] as $duration) {
            if (null === $duration['rule']) {
                $named[] = $duration['id'];
            } else {
                $ruled[$duration['id']] = $duration['rule'];
            }
        }
        $engine = [];
        foreach (EffectDuration::cases() as $case) {
            $engine[$case->value] = $case->rule();
        }
        $literal = ['until_end_of_opponents_next_end_phase' => '6.6.1.3',
            'until_end_of_opponents_next_turn' => '6.6.1.3'];
        $ruled += $literal; // fiche 3.6.5: written by the literal reading of their words, at the place that ends them
        $ruled['next_refresh_phase'] = '6.2.4'; // ADR 0330: the `phase` of a `will_not`, not a duration of the dictionary
        ksort($ruled);
        ksort($engine);
        self::assertSame($ruled, $engine);
        self::assertSame(
            ['until_end_of_opponents_next_end_phase', 'until_end_of_opponents_next_turn', 'until_end_of_your_next_turn'],
            $named,
            'the durations the rulebook does not make expire: two read literally, the third not written',
        );
    }

    /**
     * 6.6.1.2, 6.6.1.3, 6.2.1 — each duration ends at its place: « this turn » in the End phase, both seats'; « until
     * the start of your next turn » at the Refresh phase of its seat's next turn — not at the other seat's.
     */
    public function test_each_turn_duration_ends_at_its_place_and_not_before(): void
    {
        $game = TurnGames::turns(TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA), 2);
        $active = (int) $game->state->activeSeat;
        $other = 1 - $active;
        $turn = $game->state->turn;
        $game = EffectGames::with(
            $game,
            EffectGames::effect($active, [EffectGames::leader($active)], EffectDuration::ThisTurn),
            EffectGames::effect($other, [EffectGames::leader($other)], EffectDuration::ThisTurn),
            $mine = EffectGames::effect($active, [EffectGames::leader($active)], EffectDuration::UntilStartOfYourNextTurn),
            EffectGames::effect($other, [EffectGames::leader($other)], EffectDuration::UntilStartOfYourNextTurn),
        );
        self::assertCount(4, $game->state->effects->effects, 'nothing ends during the Main phase');

        $next = TurnGames::endMainPhase($game);
        self::assertSame([$turn + 1, $other], [$next->state->turn, $next->state->activeSeat]);
        self::assertSame([$mine->toArray()], $next->state->effects->toArray(), 'only the active seat\'s 6.2.1 is left');

        $after = TurnGames::endMainPhase($next);
        self::assertSame($active, $after->state->activeSeat);
        self::assertTrue($after->state->effects->isEmpty(), '6.2.1 at the Refresh of its own seat\'s next turn');
        self::assertSame(
            SetupGames::bytes($after->state),
            SetupGames::bytes(SetupGames::referee()->replay($after->log)),
            'the replay from the origin with its effects is the same to the byte',
        );
    }

    /** 6.6.1.2 then 6.6.1.3: the active seat's « this turn » effects end first, then the other's. */
    public function test_the_active_seats_turn_effects_end_first_then_the_others(): void
    {
        $game = TurnGames::turns(TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA), 2);
        $active = (int) $game->state->activeSeat;
        $theirs = EffectGames::effect(1 - $active, [EffectGames::leader(1 - $active)], EffectDuration::ThisTurn);
        $state = EffectGames::with(
            $game,
            EffectGames::effect($active, [EffectGames::leader($active)], EffectDuration::ThisTurn),
            $theirs,
        )->state;
        $effects = new TurnEffects();

        $first = $effects->thisTurnEffectsEnd($state, $active);
        self::assertSame([$theirs->toArray()], $first->effects->toArray());
        self::assertTrue($effects->thisTurnEffectsEnd($first, 1 - $active)->effects->isEmpty());
    }

    /**
     * 7.1.5.3, 7.1.5.4 — « for this battle » ends at the End of the battle, the active seat's then the other's, after
     * counting in its Damage step; « this turn » outlives the battle.
     */
    public function test_battle_effects_count_in_the_battle_and_end_with_it(): void
    {
        $game = BattleGames::atTurn(14, TurnGames::KOALA, TurnGames::KOALA, 3);
        $seat = BattleGames::active($game);
        $declared = PlayGames::answer($game, 'declare_attack:' . EffectGames::leader($seat));
        $turnLong = EffectGames::effect($seat, [EffectGames::leader($seat)], EffectDuration::ThisTurn);
        $defence = EffectGames::effect(1 - $seat, [EffectGames::leader(1 - $seat)], EffectDuration::ThisBattle, 20000);
        $attack = EffectGames::effect($seat, [EffectGames::leader($seat)], EffectDuration::ThisBattle, 500);
        $declared = EffectGames::with($declared, $turnLong, $defence, $attack);
        $life = BattleGames::lifeOf($declared->state, 1 - $seat);

        $ordered = new BattleEffects(new ArtefactFiles());
        $first = $ordered->thisBattleEffectsEnd($declared->state, $seat);
        self::assertSame([$turnLong->toArray(), $defence->toArray()], $first->effects->toArray());

        $done = BattleGames::declined(PlayGames::answer($declared, 'attack_target:' . EffectGames::leader(1 - $seat)));
        self::assertNull($done->state->battle);
        self::assertSame($life, BattleGames::lifeOf($done->state, 1 - $seat), 'the +20000 for this battle counted');
        self::assertSame([$turnLong->toArray()], $done->state->effects->toArray());
    }

    /**
     * 3.1.6 — a card leaving the Character or Stage area is a new card: the effects applied to it there do not follow
     * it (an effect on two cards keeps the other); a card leaving another zone keeps them.
     */
    public function test_an_effect_on_a_card_leaving_its_area_does_not_follow_it(): void
    {
        $game = BattleGames::atTurn(13, TurnGames::KOALA, TurnGames::KOALA, 3);
        $seat = BattleGames::active($game);
        [$game, [$character]] = BattleGames::characters($game, $seat, [['active', 0]]);
        $hand = $game->state->seat($seat)->zone(ZoneKind::Hand)->cards[0]->id;
        $both = EffectGames::effect($seat, [$character, EffectGames::leader($seat)], EffectDuration::ThisTurn);
        $state = EffectGames::with(
            $game,
            $both,
            EffectGames::effect($seat, [$character], EffectDuration::ThisTurn),
            $inHand = EffectGames::effect($seat, [$hand], EffectDuration::ThisTurn, -1, ModifiedValue::Cost),
        )->state;

        $moved = MoveCard::inGame($state, $seat, $character, ZoneKind::Character, ZoneKind::Trash);
        $left = new ActiveEffect($seat, $both->modification, [EffectGames::leader($seat)], EffectDuration::ThisTurn);
        self::assertSame([$left->toArray(), $inHand->toArray()], $moved->effects->toArray());
        $discarded = MoveCard::inGame($moved, $seat, $hand, ZoneKind::Hand, ZoneKind::Trash);
        self::assertSame($moved->effects->toArray(), $discarded->effects->toArray(), '3.1.6 names two areas only');
    }

    /** A Character K.O. in a battle (10.2.1.2) leaves its area through the same move: its effects are gone. */
    public function test_a_character_knocked_out_loses_its_effects(): void
    {
        $game = BattleGames::atTurn(13, TurnGames::KOALA, TurnGames::KOALA, 3);
        $seat = BattleGames::active($game);
        [$game, [$target]] = BattleGames::characters($game, 1 - $seat, [['rested', 2]]);
        $game = EffectGames::with($game, EffectGames::effect(1 - $seat, [$target], EffectDuration::ThisTurn, -9000));

        $done = BattleGames::attack($game, EffectGames::leader($seat), $target);
        self::assertSame($target, $done->state->seat(1 - $seat)->zone(ZoneKind::Trash)->cards[0]->id);
        self::assertTrue($done->state->effects->isEmpty());
    }

    public function test_the_invariants_refuse_an_effect_on_no_card_or_outliving_its_battle(): void
    {
        $state = TurnGames::turns(TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA), 2)->state;
        $nowhere = new ActiveEffect(
            0,
            new Modification(ModifiedValue::Power, 's0-c00', 't0', 1000),
            ['s1-c77'],
            EffectDuration::ThisTurn,
        );
        $battle = EffectGames::effect(0, ['s0-c00'], EffectDuration::ThisBattle);

        self::assertCount(1, $this->violations($state, $nowhere));
        self::assertCount(1, $this->violations($state, $battle));
    }

    /** @return list<string> */
    private function violations(GameState $state, ActiveEffect $effect): array
    {
        return GameStateInvariants::violations(StateEffects::replaced($state, new ActiveEffects([$effect])));
    }
}
