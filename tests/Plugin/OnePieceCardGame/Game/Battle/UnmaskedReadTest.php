<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\KoGuards;
use App\Plugin\OnePieceCardGame\Game\Resolve\Negations;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.27, point 4 — the three cards the compiler's fiche 5.1.30 and the fiche 3.6.26 unmasked, on REAL cards:
 * « When your Leader … attacks or is attacked » (`LeaderAttackEvents`), a replacement that invalidates itself
 * (`SelfNegations`), « Characters with a [Trigger] » counted on the field (`CardFilters`).
 */
final class UnmaskedReadTest extends TestCase
{
    private const string ROCKS_LEADER = 'OP17-039'; // Leader, type Rocks Pirates
    private const string NEWGATE = 'OP17-040';      // [Once Per Turn] When your Leader … attacks or is attacked, …
    private const string ENEL = 'OP05-100';         // [Once Per Turn] If this Character would leave the field, …
    private const string LUFFY = 'OP07-109';        // a [Monkey.D.Luffy] Character
    private const string FULGORA = 'OP17-116';      // [Counter] If you have 2 or more Characters with a [Trigger], …
    private const string CORBEAU = 'OP09-100';      // a Character that prints a [Trigger]

    /** The Leader of the Rocks Pirates attacks: Newgate's window opens with the [When Attacking], its cost asked. */
    public function test_the_window_opens_when_the_leader_attacks(): void
    {
        [$game, $attacker, $defender] = self::board();
        $game = self::leader($game, $attacker);
        [$game, $newgate] = self::put($game, $attacker, self::NEWGATE);

        $asked = self::attack($game, $attacker, sprintf('s%d-c00', $defender));

        self::assertSame([RequestKind::Order, $attacker], [$asked->state->pending?->kind,
            $asked->state->pending?->seat], 'its window and the Leader\'s [When Attacking], ordered by their seat');
        self::assertContains($newgate, self::waiting($asked));
        self::assertSame(SetupGames::bytes($asked->state), SetupGames::bytes(SetupGames::referee()->replay($asked->log)));
    }

    /** FAQ `qa_op17` — attacked, it opens at the timing of the [On Your Opponent's Attack] effects of its side. */
    public function test_the_window_opens_when_the_leader_is_attacked(): void
    {
        [$game, $attacker, $defender] = self::board();
        $game = self::leader($game, $defender);
        [$game, $newgate] = self::put($game, $defender, self::NEWGATE);

        $asked = self::attack($game, $attacker, sprintf('s%d-c00', $defender));

        self::assertContains($newgate, self::waiting($asked));
    }

    /** The attacked card is a Character, not the Leader: nothing opens. */
    public function test_the_window_waits_for_the_leader_only(): void
    {
        [$game, $attacker, $defender] = self::board();
        $game = self::leader($game, $defender);
        [$game, $newgate] = self::put($game, $defender, self::NEWGATE, 'rested');

        $asked = self::attack($game, $attacker, $newgate);

        self::assertNotContains($newgate, self::waiting($asked));
    }

    /**
     * OP05-100 — « If there is a [Monkey.D.Luffy] Character, this effect is negated »: with no Luffy, its replacement
     * of a removal is offered; with one on the field, it is invalid and not offered (8.2.1.1).
     */
    public function test_a_replacement_that_invalidates_itself(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $enel] = FieldGames::place($game, 1, self::ENEL);
        $readers = FieldGames::readers();
        $guards = new KoGuards(new ArtefactFiles(), $readers->conditions, $readers->filters);
        $card = $game->state->seat(1)->cardsById()[$enel];

        self::assertCount(1, $guards->replacements($game->state, 1, $card, 0, true));
        [$game] = FieldGames::place($game, 0, self::LUFFY);
        self::assertSame([], $guards->replacements($game->state, 1, $card, 0, true));
    }

    /**
     * FAQ `qa_op17` — « Characters with a [Trigger] » on the field: the printed [Trigger], unless the Character's
     * effects are negated.
     */
    public function test_characters_with_a_trigger_are_counted_on_the_field(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $first] = FieldGames::place($game, 0, self::CORBEAU);
        [$game] = FieldGames::place($game, 0, self::CORBEAU);
        $condition = self::counter()->instructions()[0]->node('condition');
        self::assertNotNull($condition);
        $conditions = FieldGames::readers()->conditions;
        self::assertTrue($conditions->holds($game->state, 0, $condition, 's0-c00'));

        $negated = new ActiveEffect(1, new Modification(
            ModifiedValue::Negate,
            's1-c00',
            't0.i0',
            keyword: Negations::ALL,
        ), [$first], EffectDuration::ThisTurn);
        $state = StateEffects::replaced($game->state, $game->state->effects->with($negated));

        self::assertFalse($conditions->holds($state, 0, $condition, 's0-c00'));
    }

    /** The three cards are read in full, without a game. */
    public function test_the_three_cards_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach ([self::NEWGATE, self::ENEL, self::FULGORA] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /** @return array{0: LiveGame, 1: int, 2: int} */
    private static function board(): array
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);

        return [BattleGames::withoutCounters($game, 1 - $attacker), $attacker, 1 - $attacker];
    }

    private static function leader(LiveGame $game, int $seat): LiveGame
    {
        return PlayGames::arranged($game, $seat, static function (array $data): array {
            $data['zones']['leader'][0]['card'] = self::ROCKS_LEADER;

            return $data;
        });
    }

    private static function attack(LiveGame $game, int $seat, string $target): LiveGame
    {
        $declared = PlayGames::answer($game, 'declare_attack:' . sprintf('s%d-c00', $seat));

        return PlayGames::answer($declared, 'attack_target:' . $target);
    }

    /** @return list<string> the cards whose effect waits or is asked about */
    private static function waiting(LiveGame $game): array
    {
        $queued = array_map(static fn ($one): string => $one->card, $game->state->resolution->queue);
        $current = $game->state->resolution->current?->effect->card;

        return [...$queued, ...(null === $current ? [] : [$current]), ...($game->state->pending->about ?? [])];
    }

    /** @return array{0: LiveGame, 1: string} the first card of `$seat`'s deck as `$number`, in its Character area */
    private static function put(LiveGame $game, int $seat, string $number, string $state = 'active'): array
    {
        $id = $game->state->seat($seat)->zone(ZoneKind::Deck)->cards[0]->id;
        $game = PlayGames::arranged($game, $seat, static function (array $data) use ($number, $state): array {
            $card = array_shift($data['zones']['deck']);
            $data['zones']['character'][] = ['id' => $card['id'], 'card' => $number, 'arrived' => 0,
                'state' => $state];

            return $data;
        });

        return [$game, $id];
    }

    private static function counter(): CompiledEffect
    {
        foreach ((new ArtefactFiles())->effects(self::FULGORA) as $effect) {
            if ($effect->opensOn('counter')) {
                return $effect;
            }
        }
        self::fail('OP17-116 prints no [Counter].');
    }
}
