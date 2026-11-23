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
use PHPUnit\Framework\TestCase;

/**
 * Fiche E5/3.6.29, point 7 — the permanent `cannot`: « This Character cannot attack a Leader on the turn in which it
 * is played » (`Effect/PermanentReading#pas-le-leader-le-tour-joue`), on the REAL card OP03-004.
 */
final class NinthLotPermanentTest extends TestCase
{
    private const string MARCO = 'OP03-004';    // This Character cannot attack a Leader on the turn … [DON!! x1] [Rush]
    private const string COST_TWO = 'OP01-012'; // a Character, no text

    /** Played this turn, [Rush] by its DON!!: a rested Character is a target, the Leader is not. */
    public function test_played_this_turn_it_attacks_characters_only(): void
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);
        [$game, $marco] = self::put($game, $attacker, self::MARCO, $game->state->turn);
        $game = BattleGames::donGivenTo($game, $attacker, $marco, 1);
        [$game, $rested] = self::put($game, 1 - $attacker, self::COST_TWO, 0, 'rested');

        $targets = PlayGames::ids(PlayGames::answer($game, 'declare_attack:' . $marco));
        self::assertContains('attack_target:' . $rested, $targets);
        self::assertNotContains('attack_target:' . sprintf('s%d-c00', 1 - $attacker), $targets);
    }

    /** Arrived before this turn, the Leader is a target again. */
    public function test_on_a_later_turn_it_attacks_the_leader(): void
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);
        [$game, $marco] = self::put($game, $attacker, self::MARCO, 0);

        $targets = PlayGames::ids(PlayGames::answer($game, 'declare_attack:' . $marco));
        self::assertContains('attack_target:' . sprintf('s%d-c00', 1 - $attacker), $targets);
    }

    public function test_the_card_is_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        self::assertSame([], $coverage->card(self::MARCO)->remainders);
    }

    /**
     * The first card of `$seat`'s deck as `$number`, in its Character area, arrived on `$turn`.
     *
     * @return array{0: LiveGame, 1: string}
     */
    private static function put(LiveGame $game, int $seat, string $number, int $turn, string $state = 'active'): array
    {
        $id = $game->state->seat($seat)->zone(ZoneKind::Deck)->cards[0]->id;
        $game = PlayGames::arranged($game, $seat, static function (array $data) use ($number, $turn, $state): array {
            $card = array_shift($data['zones']['deck']);
            $data['zones']['character'][] = ['id' => $card['id'], 'card' => $number, 'arrived' => $turn,
                'state' => $state];

            return $data;
        });

        return [$game, $id];
    }
}
