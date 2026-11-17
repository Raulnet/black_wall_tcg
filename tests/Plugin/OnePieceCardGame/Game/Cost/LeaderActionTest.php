<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Policy\CpuAnswers;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.4.1, ADR 0251 — Kaido's Leader, OP17-058 « [When Attacking]/[On Your Opponent's Attack] [Once Per Turn]
 * DON!! −1: Give up to 1 of your opponent's Characters −2000 power during this turn. », over two turns: the action is
 * offered on its own turn and on the opponent's; `[Once Per Turn]` counts per turn, and only an effect activated and
 * resolved uses it (10.2.13.1, 10.2.13.3) — declined, it is not activated (8.3.1.4), so the next attack asks again.
 */
final class LeaderActionTest extends TestCase
{
    private const string KAIDO = 's0-c00';
    private const string ROBIN = 's1-c00';

    public function test_the_leader_action_on_both_turns_once_per_turn(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);
        $robin = [];
        for ($index = 0; $index < 3; ++$index) {
            [$game, $robin[]] = CostGames::onField($game, 1, 'EB04-018'); // cost 4, 4000, an [On Play] only
        }

        // Turn 5, Kaido's: [When Attacking] — asked, done; −2000 on a Robin Character until the end of this turn.
        $asked = $this->aimed($game, self::KAIDO, self::ROBIN, 'when_attacking');
        $done = $this->done($asked, $robin[0]);
        self::assertSame([['card' => self::KAIDO, 'effect' => 't0']], $done->state->resolution->activated);
        self::assertSame([[$robin[0]], -2000, 'this_turn'], $this->modifier($done));
        $turnSix = PlayGames::answer(BattleGames::declined($done), 'end_main_phase');
        self::assertSame([1, []], [$turnSix->state->activeSeat, $turnSix->state->resolution->activated]);
        self::assertSame([], $turnSix->state->effects->toArray(), '« during this turn »: gone with turn 5');

        // Turn 6, Robin's: [On Your Opponent's Attack] — asked at the first attack, declined: not activated.
        $first = $this->aimed($turnSix, $robin[0], self::KAIDO, 'on_opponents_attack');
        $declined = ResolveGames::answer($first, 'decline_effect');
        self::assertSame([EffectOutcome::NOT_ACTIVATED, '8.3.1.4'], $this->outcome($declined));
        self::assertSame([], $declined->state->resolution->activated, '10.2.13.3: neither activated nor resolved');

        // The second attack asks again; done, the restriction used for this turn.
        $second = $this->aimed(BattleGames::declined($declined), $robin[1], self::KAIDO, 'on_opponents_attack');
        $again = $this->done($second, $robin[1]);
        self::assertSame([['card' => self::KAIDO, 'effect' => 't0']], $again->state->resolution->activated);

        // The third attack does not ask: not activated by 10.2.13.3, nothing returned.
        $inDeck = count($again->state->seat(0)->donsIn(DonState::Deck));
        $declared = PlayGames::answer(BattleGames::declined($again), 'declare_attack:' . $robin[2]);
        $third = PlayGames::answer($declared, 'attack_target:' . self::KAIDO);
        self::assertNotSame(RequestKind::Choice, $third->state->pending?->kind);
        self::assertSame([EffectOutcome::NOT_ACTIVATED, '10.2.13.3'], $this->outcome($third));
        self::assertCount($inDeck, $third->state->seat(0)->donsIn(DonState::Deck));
        self::assertSame(SetupGames::bytes($third->state), SetupGames::bytes(SetupGames::referee()->replay($third->log)));
    }

    /** 8.3.1.3 — Kaido's DON!! all in the DON!! deck when Robin attacks: the cost cannot be settled, nothing is asked. */
    public function test_no_don_on_the_field_asks_nothing(): void
    {
        $turnSix = PlayGames::answer(ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN), 'end_main_phase');
        $emptied = PlayGames::arranged($turnSix, 0, static function (array $data): array {
            foreach (array_keys($data['don']) as $index) {
                $data['don'][$index] = ['id' => $data['don'][$index]['id'], 'state' => 'deck'];
            }

            return $data;
        });

        $declared = PlayGames::answer($emptied, 'declare_attack:' . self::ROBIN);
        $aimed = PlayGames::answer($declared, 'attack_target:' . self::KAIDO);

        self::assertNotSame(RequestKind::Choice, $aimed->state->pending?->kind);
        self::assertSame([EffectOutcome::NOT_ACTIVATED, '8.3.1.3'], $this->outcome($aimed));
    }

    /** The attack declared and aimed; Kaido's seat is asked whether to do the action of its Leader. */
    private function aimed(LiveGame $game, string $attacker, string $target, string $window): LiveGame
    {
        $declared = PlayGames::answer($game, 'declare_attack:' . $attacker);
        $asked = PlayGames::answer($declared, 'attack_target:' . $target);
        self::assertSame([RequestKind::Choice, 0, [self::KAIDO]], [$asked->state->pending?->kind,
            $asked->state->pending?->seat, $asked->state->pending?->about]);
        self::assertSame(['apply_effect', 'decline_effect'], ResolveGames::ids($asked));
        self::assertSame($window, $asked->state->resolution->current?->effect->window);

        return $asked;
    }

    /** « Yes »: one DON!! returned by a `pay_cost`, then the one Character chosen given −2000. */
    private function done(LiveGame $asked, string $character): LiveGame
    {
        $inDeck = count($asked->state->seat(0)->donsIn(DonState::Deck));
        $paying = ResolveGames::answer($asked, 'apply_effect');
        $offer = SetupGames::referee()->offer($paying);
        self::assertNotNull($offer);
        self::assertSame([RequestKind::Pay, 1], [$offer->request->kind, $paying->buffer->dueReturn]);
        $pays = array_values(array_filter(
            array_map(static fn ($action): string => $action->id, CpuAnswers::of($offer)->actions ?? []),
            static fn (string $id): bool => str_starts_with($id, 'pay_cost'),
        ));
        $choosing = ResolveGames::answer($paying, $pays[0]);
        self::assertSame([EffectOutcome::EXECUTED, null], $this->outcome($choosing));
        self::assertCount($inDeck + 1, $choosing->state->seat(0)->donsIn(DonState::Deck));
        self::assertSame(RequestKind::Target, $choosing->state->pending?->kind, 'up to 1: the player chooses');

        return ResolveGames::answer($choosing, 'choose_target:' . $character);
    }

    /** @return array{0: string|null, 1: string|null} the status and the rule of the Leader's outcome since the last fact */
    private function outcome(LiveGame $game): array
    {
        foreach ($game->state->resolution->outcomes as $outcome) {
            if (self::KAIDO === $outcome->card) {
                return [$outcome->status, $outcome->missing];
            }
        }

        return [null, null];
    }

    /** @return array{0: mixed, 1: mixed, 2: mixed} the cards, the amount and the duration of the one effect in progress */
    private function modifier(LiveGame $game): array
    {
        $effect = $game->state->effects->toArray()[0] ?? [];

        return [$effect['cards'] ?? null, $effect['amount'] ?? null, $effect['until'] ?? null];
    }
}
