<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche E5/3.6.29, point 8 — the verb `change_attack_target` (`FieldVerbForms#changer-la-cible`), on the REAL card
 * OP16-080: « Change the target of that attack to this Leader or to one of your {Blackbeard Pirates} type Character
 * cards ».
 */
final class NinthLotRetargetTest extends TestCase
{
    private const string TEACH = 'OP16-080';    // [On Your Opponent's Attack] [Once Per Turn] You may trash 1 card …
    private const string SHOCK = 'OP12-113';    // a card with a [Trigger]
    private const string COST_TWO = 'OP01-012'; // a Character, no text

    public function test_the_attack_is_aimed_at_the_leader_instead(): void
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);
        $defender = 1 - $attacker;
        $game = PlayGames::arranged($game, $defender, static function (array $data): array {
            $data['zones']['leader'][0]['card'] = self::TEACH;
            $data['zones']['hand'][0]['card'] = self::SHOCK;

            return $data;
        });
        $shock = $game->state->seat($defender)->zone(ZoneKind::Hand)->ids()[0];
        [$game, $rested] = self::put($game, $defender, self::COST_TWO, 'rested');
        $leader = sprintf('s%d-c00', $defender);

        $declared = PlayGames::answer($game, 'declare_attack:' . sprintf('s%d-c00', $attacker));
        $asked = PlayGames::answer($declared, 'attack_target:' . $rested);
        while ($attacker === $asked->state->pending?->seat) { // the attacking Leader's own « you may », declined
            $asked = ResolveGames::answer($asked, 'decline_effect');
        }
        self::assertSame($rested, $asked->state->battle?->target);
        $done = self::answered($asked, ['apply_effect', 'choose_target:' . $shock, 'pay_cost',
            'choose_target:' . $leader]);

        self::assertSame($leader, $done->state->battle?->target);
        self::assertContains($shock, $done->state->seat($defender)->zone(ZoneKind::Trash)->ids());
        self::assertSame(
            SetupGames::bytes($done->state),
            SetupGames::bytes(SetupGames::referee()->replay($done->log)),
        );
    }

    public function test_the_cards_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach (['EB01-038', 'OP14-060', self::TEACH, 'ST36-005'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /**
     * Each answer of `$wanted` the offer holds, in order, until the battle's target changed or none is offered.
     *
     * @param list<string> $wanted
     */
    private static function answered(LiveGame $game, array $wanted): LiveGame
    {
        foreach ($wanted as $id) {
            if (in_array($id, ResolveGames::ids($game), true)) {
                $game = ResolveGames::answer($game, $id);
            }
        }

        return $game;
    }

    /**
     * The first card of `$seat`'s deck as `$number`, in its Character area, arrived before this turn.
     *
     * @return array{0: LiveGame, 1: string}
     */
    private static function put(LiveGame $game, int $seat, string $number, string $state): array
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
}
