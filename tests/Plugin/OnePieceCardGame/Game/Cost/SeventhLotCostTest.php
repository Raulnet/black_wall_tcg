<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPart;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPlan;
use App\Plugin\OnePieceCardGame\Game\Cost\CostReading;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.24, point 7 — a cost « … other than this Character »: judged against the card of the effect the cost
 * activates (8.4.4.3), on REAL cards and their REAL artefacts.
 */
final class SeventhLotCostTest extends TestCase
{
    private const string PLACE_OTHER = 'OP05-056'; // [On Play] You may place 1 of your Characters other than this …
    private const string WEAK = 'EB01-017';

    /** The card of the effect is not among what the cost may take; another Character is, and paying is possible. */
    public function test_other_than_this_character_in_a_cost(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $card] = FieldGames::place($game, 0, self::PLACE_OTHER);
        $plan = new CostPlan(SetupGames::corpus(), FieldGames::readers()->filters);
        $part = self::part(self::PLACE_OTHER);

        self::assertSame([], $plan->candidates($game->state, 0, $part, $card), 'itself only: nothing');
        self::assertFalse($plan->payable($game->state, 0, $card, [$part]));
        [$game, $other] = FieldGames::place($game, 0, self::WEAK);
        self::assertSame([$other], $plan->candidates($game->state, 0, $part, $card));
        self::assertSame([$other], $plan->pick($game->state, 0, [$part], $card)?->candidates);
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_form_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach ([self::PLACE_OTHER, 'OP04-111', 'OP08-047', 'OP18-056', 'ST22-005'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    private static function part(string $number): CostPart
    {
        foreach ((new ArtefactFiles())->effects($number) as $effect) {
            $cost = $effect->node->node('cost');
            if (null !== $cost) {
                $parts = CostReading::parts($cost);
                self::assertIsArray($parts);

                return $parts[0];
            }
        }
        self::fail($number . ' prints no cost.');
    }
}
