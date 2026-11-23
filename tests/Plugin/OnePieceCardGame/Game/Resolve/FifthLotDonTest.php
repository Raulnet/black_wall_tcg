<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.22, third slice — the DON!! (`Resolve/Conditions#les-don-comptees`,
 * `Resolve/GiveDonByEffect#les-autres-formes`, `Resolve/FieldTargets`: the opponent's DON!! rested), on REAL cards
 * and their REAL artefacts.
 */
final class FifthLotDonTest extends TestCase
{
    private const string ANY_GIVEN = 'OP13-061'; // [On Play] If you have any DON!! cards given, add up to 1 DON!! …
    private const string TO_NAMED = 'OP13-006';  // [On Play] Give up to 2 rested DON!! cards to 1 of your [Monkey.D…
    private const string LUFFY = 'EB02-010';     // a [Monkey.D.Luffy]
    private const string THEIRS = 'OP15-008';    // [On Play] Give up to 3 of your opponent's rested DON!! cards to 1…
    private const string WEAK = 'EB01-017';      // a Character

    /** « If you have any DON!! cards given »: none given, nothing; one given, the DON!! is added rested (3.9.3). */
    public function test_any_don_given_is_counted(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $card] = ResolveGames::inHand($game, 0, self::ANY_GIVEN);
        $deck = count($game->state->seat(0)->donsIn(DonState::Deck));

        $none = PlayGames::effectAnswers(ResolveGames::play($game, $card));
        self::assertSame($deck, count($none->state->seat(0)->donsIn(DonState::Deck)));

        $leader = $game->state->seat(0)->zone(ZoneKind::Leader)->ids()[0];
        [$given] = FieldGames::give($game, 0, $leader);
        $added = self::largest(ResolveGames::play($given, $card));
        self::assertSame($deck - 1, count($added->state->seat(0)->donsIn(DonState::Deck)));
        $replayed = SetupGames::referee()->replay($added->log);
        self::assertSame(SetupGames::bytes($added->state), SetupGames::bytes($replayed));
    }

    /** « to 1 of your [Monkey.D.Luffy] cards »: a name alone, the player's Leader and Characters of that name. */
    public function test_don_are_given_to_a_card_named_alone(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        $game = self::rested($game, 0);
        [$game, $luffy] = FieldGames::place($game, 0, self::LUFFY);
        [$game, $card] = ResolveGames::inHand($game, 0, self::TO_NAMED);

        $done = self::largest(ResolveGames::play($game, $card));

        self::assertCount(2, self::heldBy($done, 0, $luffy));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** « Give up to 3 of your opponent's rested DON!! cards to 1 of your opponent's Characters »: the other seat. */
    public function test_the_opponents_don_are_given_to_the_opponents_character(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        $game = self::rested($game, 1);
        [$game, $weak] = FieldGames::place($game, 1, self::WEAK);
        [$game, $card] = ResolveGames::inHand($game, 0, self::THEIRS);

        $done = self::largest(ResolveGames::play($game, $card));

        self::assertCount(3, self::heldBy($done, 1, $weak));
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_forms_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        $numbers = [self::ANY_GIVEN, 'OP15-005', 'OP04-028', self::TO_NAMED, 'P-096', 'OP01-013',
            'OP15-026', 'OP13-042', 'OP06-112', 'OP04-021'];
        foreach ($numbers as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /** Each question of the effect answered by its LAST action — the largest number of DON!! — up to the Main phase. */
    private static function largest(LiveGame $game): LiveGame
    {
        while (in_array(PlayGames::kind($game), [RequestKind::Target, RequestKind::Choice], true)) {
            $ids = ResolveGames::ids($game);
            $game = ResolveGames::answer($game, $ids[count($ids) - 1]);
        }

        return $game;
    }

    /** `$seat`'s first three active DON!! of the cost area rested. */
    private static function rested(LiveGame $game, int $seat): LiveGame
    {
        return PlayGames::arranged($game, $seat, static function (array $data): array {
            $left = 3;
            foreach ($data['don'] as $index => $don) {
                if ('active' === $don['state'] && $left-- > 0) {
                    $data['don'][$index]['state'] = 'rested';
                }
            }

            return $data;
        });
    }

    /** @return list<DonCard> the DON!! of `$seat` given to `$holder` */
    private static function heldBy(LiveGame $game, int $seat, string $holder): array
    {
        return array_values(array_filter(
            $game->state->seat($seat)->dons,
            static fn (DonCard $don): bool => $holder === $don->holder,
        ));
    }
}
