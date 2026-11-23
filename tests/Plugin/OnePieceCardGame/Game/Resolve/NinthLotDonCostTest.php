<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche E5/3.6.29, point 4 — « return N of your active DON!! cards to your DON!! deck » as a cost
 * (`Cost/CostPart#don-redressees`), on the REAL card EB02-061.
 */
final class NinthLotDonCostTest extends TestCase
{
    private const string FRANKY = 'EB02-061'; // [When Attacking] [Once Per Turn] You may return 2 of your active …

    public function test_two_active_dons_return_and_the_character_is_set_active(): void
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);
        $game = BattleGames::withoutCounters(FieldGames::allDon($game, $attacker), 1 - $attacker);
        [$game, $franky] = self::put($game, $attacker, self::FRANKY);
        $active = count($game->state->seat($attacker)->donsIn(DonState::Active));
        $life = BattleGames::lifeOf($game->state, $attacker);

        $declared = PlayGames::answer($game, 'declare_attack:' . $franky);
        $asked = PlayGames::answer($declared, 'attack_target:' . sprintf('s%d-c00', 1 - $attacker));
        self::assertContains('apply_effect', ResolveGames::ids($asked));
        $done = ResolveGames::answer($asked, 'apply_effect');

        $side = $done->state->seat($attacker);
        self::assertSame($active - 2, count($side->donsIn(DonState::Active)));
        self::assertSame(Orientation::Active, $side->cardsById()[$franky]->orientation);
        self::assertSame($life - 1, BattleGames::lifeOf($done->state, $attacker));
        self::assertSame(
            SetupGames::bytes($done->state),
            SetupGames::bytes(SetupGames::referee()->replay($done->log)),
        );
    }

    public function test_the_cards_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach ([self::FRANKY, 'EB05-040'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /**
     * The first card of `$seat`'s deck as `$number`, in its Character area, arrived before this turn.
     *
     * @return array{0: LiveGame, 1: string}
     */
    private static function put(LiveGame $game, int $seat, string $number): array
    {
        $id = $game->state->seat($seat)->zone(ZoneKind::Deck)->cards[0]->id;
        $game = PlayGames::arranged($game, $seat, static function (array $data) use ($number): array {
            $card = array_shift($data['zones']['deck']);
            $data['zones']['character'][] = ['id' => $card['id'], 'card' => $number, 'arrived' => 0,
                'state' => 'active'];

            return $data;
        });

        return [$game, $id];
    }
}
