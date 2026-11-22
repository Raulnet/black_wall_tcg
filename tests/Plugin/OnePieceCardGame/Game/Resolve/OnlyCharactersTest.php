<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.12, ADR 0262 — the Leader OP16-022 Monkey.D.Luffy « [Activate: Main] [Once Per Turn] If the only
 * Characters on your field are {Impel Down} type Characters, set up to 2 of your DON!! cards as active. »: at least
 * one Character, and every one {Impel Down} (2.4); none at all, the condition fails (« null == false »).
 */
final class OnlyCharactersTest extends TestCase
{
    private const string LUFFY_LIST = 'demonstration-luffy-vert-bleu';
    private const string ACE_LIST = 'demonstration-ace-rouge';
    private const string LEADER = 's0-c00';
    private const string BUNKOV = 'OP16-025';  // {Impel Down}
    private const string ARLONG = 'OP16-023';  // {Fish-Man}, {Impel Down}, {The Sun Pirates}
    private const string RAKUYO = 'OP17-016';  // {Whitebeard Pirates}

    /**
     * A head « if » that fails: the effect is offered, said idle (ADR 0309, fiche 3.6.16); activated, its `[Once Per
     * Turn]` is retained and no DON!! is set active. No Character at all: the condition fails (ADR 0262).
     */
    public function test_no_character_the_condition_fails_and_nothing_is_set_active(): void
    {
        self::nothingSetActive(self::game([]));
    }

    /** An {Impel Down} Character and a {Whitebeard Pirates} one: not « the only », nothing is set active. */
    public function test_an_impel_down_character_and_another_type_sets_nothing_active(): void
    {
        self::nothingSetActive(self::game([self::BUNKOV, self::RAKUYO]));
    }

    /**
     * Idle with no Character; Bunkov is played in the same turn — the condition comes to hold, and the effect is no
     * longer idle (nothing was activated, nothing consumed).
     */
    public function test_no_longer_idle_in_the_same_turn_once_the_condition_holds(): void
    {
        $game = FieldGames::allDon(self::game([]), 0);
        [$game, $bunkov] = ResolveGames::inHand($game, 0, self::BUNKOV);
        self::assertContains('activate_effect:' . self::LEADER . '=0', ResolveGames::idle($game));

        $played = ResolveGames::play($game, $bunkov);

        self::assertSame($game->state->turn, $played->state->turn);
        self::assertContains('activate_effect:' . self::LEADER . '=0', ResolveGames::ids($played));
        self::assertNotContains('activate_effect:' . self::LEADER . '=0', ResolveGames::idle($played));
    }

    /**
     * Bunkov and Arlong, both {Impel Down}: offered; « up to 2 » of its RESTED DON!! of the cost area (a DON!! given
     * is neither active nor rested, 4.4.2) — two chosen, two set active; once per turn.
     */
    public function test_only_impel_down_characters_sets_two_don_active_once_per_turn(): void
    {
        $game = self::game([self::BUNKOV, self::ARLONG]);
        $rested = count($game->state->seat(0)->donsIn(DonState::Rested));
        self::assertGreaterThanOrEqual(3, $rested);

        $asked = ResolveGames::answer($game, 'activate_effect:' . self::LEADER . '=0');
        self::assertSame(EffectOutcome::EXECUTED, $asked->state->resolution->outcomes[0]->status ?? null);
        self::assertSame(RequestKind::Target, $asked->state->pending?->kind);
        $two = array_values(array_filter(
            ResolveGames::ids($asked),
            static fn (string $id): bool => 2 === substr_count($id, 's0-d'),
        ));
        self::assertNotEmpty($two, 'up to 2: a choice of two');
        $done = ResolveGames::answer($asked, $two[0]);

        self::assertCount($rested - 2, $done->state->seat(0)->donsIn(DonState::Rested));
        self::assertNotContains('activate_effect:' . self::LEADER . '=0', ResolveGames::ids($done), 'once per turn');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    private static function nothingSetActive(LiveGame $game): void
    {
        self::assertSame(RequestKind::Main, $game->state->pending?->kind);
        $action = 'activate_effect:' . self::LEADER . '=0';
        self::assertContains($action, ResolveGames::idle($game), 'offered, idle (ADR 0309)');
        $rested = count($game->state->seat(0)->donsIn(DonState::Rested));

        $done = ResolveGames::answer($game, $action);

        self::assertSame(RequestKind::Main, $done->state->pending?->kind, 'nothing to choose: the clause is blocked');
        self::assertCount($rested, $done->state->seat(0)->donsIn(DonState::Rested), 'no DON!! set active');
        self::assertNotContains($action, ResolveGames::ids($done), '[Once Per Turn] retained (10.2.13.1)');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * Seat 0 (Luffy's list) at turn 5, its DON!! rested, `$characters` on its field.
     *
     * @param list<string> $characters
     */
    private static function game(array $characters): LiveGame
    {
        $game = ResolveGames::atTurnFive(self::LUFFY_LIST, self::ACE_LIST);
        foreach ($characters as $number) {
            [$game] = FieldGames::place($game, 0, $number);
        }

        return PlayGames::arranged($game, 0, static function (array $data): array {
            foreach ($data['don'] as $index => $don) {
                if ('active' === $don['state']) {
                    $data['don'][$index]['state'] = 'rested';
                }
            }

            return $data;
        });
    }
}
