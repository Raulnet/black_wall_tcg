<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Effect\PermanentReading;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Cost\CostGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.10 — the permanents that are valid OUT of the field, on REAL cards and their REAL artefacts:
 *
 * - OP17-013 (Portgas.D.Ace, cost 6) « If your opponent has a Character with 10000 power or more, give this card in
 *   your hand −2 cost. »: a permanent of the card IN ITS HAND, on itself — the zone its text names (8.1.3.3, 2.7.6);
 * - OP17-063 (Kaido, no Counter printed) « All Character cards in your hand without a Counter have a +1000
 *   Counter. »: a permanent of the card ON THE FIELD, on the Character cards of its player's hand (2.10.3), the
 *   highest Counter applying (2.10.4).
 */
final class OutOfFieldPermanentTest extends TestCase
{
    private const string ACE = 'OP17-013';
    private const string KAIDO = 'OP17-063';     // 12000 power, no Counter printed
    private const string PRISONER = 'OP16-042';  // a Counter of 2000 printed

    public function test_ace_costs_two_less_in_the_hand_while_the_opponent_has_a_character_of_10000_power(): void
    {
        $readers = FieldGames::readers();
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::TEACH);
        [$game, $ace] = ResolveGames::inHand($game, 0, self::ACE);
        $card = static fn (LiveGame $game) => $game->state->seat(0)->cardsById()[$ace];

        self::assertSame(6, $readers->cost->of($game->state, $card($game)), 'no Character of 10000 power: printed');
        self::assertNotContains('play_card:' . $ace, ResolveGames::ids($game), 'five DON!!, cost 6');

        [$game] = CostGames::onField($game, 1, self::KAIDO);
        self::assertSame(4, $readers->cost->of($game->state, $card($game)), 'in the hand: −2');
        self::assertContains('play_card:' . $ace, ResolveGames::ids($game));

        $played = ResolveGames::play($game, $ace);
        $fact = $played->log->facts[$played->log->count() - 1]->toArray();
        self::assertSame(['play_card', 4], [$fact['kind'], $fact['payment']['rest'] ?? null], '2.7.2: four DON!! paid');
        self::assertContains($ace, $played->state->seat(0)->zone(ZoneKind::Character)->ids());
        self::assertSame(6, $readers->cost->of($played->state, $card($played)), 'on the field: printed again');
        $replayed = SetupGames::referee()->replay($played->log);
        self::assertSame(SetupGames::bytes($played->state), SetupGames::bytes($replayed));
    }

    public function test_kaido_gives_the_character_cards_of_its_hand_without_a_counter_a_counter_of_1000(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::TEACH);
        [$game] = CostGames::onField($game, 1, self::KAIDO);
        $game = CostGames::hand($game, 1, [0 => self::KAIDO, 1 => self::PRISONER]);
        [$kaido, $prisoner] = array_slice($game->state->seat(1)->zone(ZoneKind::Hand)->ids(), 0, 2);

        $asked = self::counterStep($game);
        $ids = ResolveGames::ids($asked);
        self::assertContains('counter_character:' . $kaido . ',s1-c00', $ids, 'no Counter printed: +1000 given');
        self::assertContains('counter_character:' . $prisoner . ',s1-c00', $ids);

        $countered = ResolveGames::answer($asked, 'counter_character:' . $kaido . ',s1-c00');
        $prisonerCountered = ResolveGames::answer($asked, 'counter_character:' . $prisoner . ',s1-c00');
        self::assertSame(1000, self::counterAdded($countered));
        self::assertSame(2000, self::counterAdded($prisonerCountered), 'printed 2000: the filter keeps it out');
        self::assertSame(
            SetupGames::bytes($countered->state),
            SetupGames::bytes(SetupGames::referee()->replay($countered->log)),
        );
    }

    /** Without Kaido on the field, a Character card of the hand with no Counter printed has none (2.10.2). */
    public function test_without_kaido_on_the_field_no_counter_is_given(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::TEACH);
        $game = CostGames::hand($game, 1, [0 => self::KAIDO]);
        $kaido = $game->state->seat(1)->zone(ZoneKind::Hand)->ids()[0];

        $asked = self::counterStep($game);

        $offered = RequestKind::Counter === $asked->state->pending?->kind ? ResolveGames::ids($asked) : [];
        self::assertNotContains('counter_character:' . $kaido . ',s1-c00', $offered);
    }

    /** The registry reads both, by the reader of the executor (`PermanentReading`). */
    public function test_the_registry_reads_both_permanents(): void
    {
        $texts = new ArtefactFiles();
        foreach ([self::ACE => 'of', self::KAIDO => 'counters'] as $number => $reader) {
            $t0 = array_values(array_filter(
                $texts->effects($number),
                static fn ($effect): bool => 't0' === $effect->id(),
            ))[0];
            self::assertNotNull(PermanentReading::$reader($t0), $number);
        }
    }

    /** Seat 0 attacks seat 1's Leader with its Leader; the battle brought to the Counter step. */
    private static function counterStep(LiveGame $game): LiveGame
    {
        $game = ResolveGames::answer(ResolveGames::answer($game, 'declare_attack:s0-c00'), 'attack_target:s1-c00');
        while (RequestKind::Block === $game->state->pending?->kind) {
            $game = ResolveGames::answer($game, 'no_block');
        }

        return $game;
    }

    private static function counterAdded(LiveGame $game): ?int
    {
        foreach ($game->state->effects->on('s1-c00') as $modification) {
            if (ModifiedValue::Power === $modification->modifies) {
                return $modification->amount;
            }
        }

        return null;
    }
}
