<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Policy\NotForNothing;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyChance;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.21, the sixth point — « Choose a cost and reveal 1 card from the top of your opponent's deck. If the
 * revealed card has the chosen cost, … » (ADR 0327, `Resolve/ChosenValues`), on a REAL card and its REAL artefact.
 */
final class ChooseACostTest extends TestCase
{
    private const string SABRE = 'OP11-081';    // [Main] Choose a cost and reveal 1 card … K.O. up to 1 …
    private const string COST_TWO = 'OP04-011'; // a Character card with a cost of 2

    /**
     * The player announces a cost from 0 to 10 (eleven answers, ADR 0327); the top card of the opponent's deck is
     * revealed, both see it; it has the cost announced: the K.O. asks its target. Announced otherwise, nothing more.
     */
    public function test_the_cost_announced_is_read_on_the_card_revealed(): void
    {
        foreach (['choose_value=2' => RequestKind::Target, 'choose_value=3' => RequestKind::Main] as $answer => $then) {
            [$game, $card, $top] = self::arranged();

            $asked = ResolveGames::play($game, $card);
            self::assertSame(RequestKind::Choice, ResolveGames::offerKind($asked));
            $values = array_map(static fn (int $value): string => 'choose_value=' . $value, range(0, 10));
            sort($values);
            self::assertSame($values, ResolveGames::ids($asked));
            $done = ResolveGames::answer($asked, $answer);

            self::assertSame($then, ResolveGames::offerKind($done), $answer);
            self::assertSame([$top], $done->state->resolution->revealed, 'both players saw it');
            self::assertSame($top, $done->state->seat(1)->zone(ZoneKind::Deck)->ids()[0], 'it stays on top');
            self::assertSame('v' . substr($answer, -1), $done->log->facts[count($done->log->facts) - 1]->option);
            $replayed = SetupGames::referee()->replay($done->log);
            self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes($replayed));
        }
    }

    /** The default policy answers the request of a number from its own chance: the same seed, the same value. */
    public function test_the_default_policy_announces_a_value_by_its_seed(): void
    {
        [$game, $card] = self::arranged();
        $offer = SetupGames::referee()->offer(ResolveGames::play($game, $card));
        self::assertNotNull($offer);

        $first = (new NotForNothing())->choose($offer, new PolicyChance(7, 0));
        $again = (new NotForNothing())->choose($offer, new PolicyChance(7, 0));

        self::assertSame($first->actionId, $again->actionId);
        self::assertStringStartsWith('choose_value=', $first->actionId);
    }

    /** The five cards of the corpus that print it are read in full, without a game. */
    public function test_cards_printing_it_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach (['OP11-066', 'OP11-071', 'OP11-073', 'OP11-079', self::SABRE] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /**
     * Seat 0 holds the card, every DON!! active; the top card of seat 1's deck has a cost of 2, and seat 1 a Character.
     *
     * @return array{0: LiveGame, 1: string, 2: string} the game, the card in hand, the top card of the opponent's deck
     */
    private static function arranged(): array
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game] = FieldGames::place($game, 1, self::COST_TWO);
        [$game, $card] = ResolveGames::inHand($game, 0, self::SABRE);
        $game = PlayGames::arranged($game, 1, static function (array $data): array {
            $data['zones']['deck'][0]['card'] = self::COST_TWO;

            return $data;
        });

        return [$game, $card, $game->state->seat(1)->zone(ZoneKind::Deck)->ids()[0]];
    }
}
