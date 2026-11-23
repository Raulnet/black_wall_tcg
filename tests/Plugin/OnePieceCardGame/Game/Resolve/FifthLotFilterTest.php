<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.22, fourth slice — the filters (`Resolve/CardFilters`: a list of types, a counted value, `between`; the
 * Leader's type among a list, `Resolve/Conditions`), on REAL cards and their REAL artefacts.
 */
final class FifthLotFilterTest extends TestCase
{
    private const string COUNTED_KO = 'OP04-112'; // [On Play] K.O. up to 1 … with a cost equal to or less than the …
    private const string WEAK = 'EB01-017';       // a Character, cost 1

    /** A list of types (`value.any`): one of them printed is enough (2.4); none, the card is not designated. */
    public function test_a_list_of_types_holds_when_one_type_is_printed(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        $filters = FieldGames::readers()->filters;
        $leader = $game->state->seat(0)->zone(ZoneKind::Leader)->cards[0];
        $types = SetupGames::corpus()->card($leader->cardNumber)->types;

        $one = self::typeFilter([$types[0], 'No Such Type']);
        $none = self::typeFilter(['No Such Type', 'Nor This One']);

        self::assertTrue($filters->hold($game->state, 0, $leader, [$one]));
        self::assertFalse($filters->hold($game->state, 0, $leader, [$none]));
    }

    /**
     * OP04-112 — « a cost equal to or less than the total of your and your opponent's Life cards »: counted when the
     * filter is judged, for the player of the effect; the Character of cost 1 may be K.O.'d.
     */
    public function test_a_counted_cost_is_read_at_the_resolution(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $weak] = FieldGames::place($game, 1, self::WEAK);
        [$game, $card] = ResolveGames::inHand($game, 0, self::COUNTED_KO);

        $asked = ResolveGames::play($game, $card);
        self::assertContains('choose_target:' . $weak, ResolveGames::ids($asked));
        $done = PlayGames::effectAnswers(ResolveGames::answer($asked, 'choose_target:' . $weak));

        self::assertContains($weak, $done->state->seat(1)->zone(ZoneKind::Trash)->ids());
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_forms_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        $numbers = ['EB04-002', 'OP05-076', 'EB03-029', 'OP02-037', 'EB05-013', self::COUNTED_KO, 'OP05-102',
            'EB05-051', 'EB01-002', 'EB02-011', 'OP07-032', 'OP05-091'];
        foreach ($numbers as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /** @param list<string> $types */
    private static function typeFilter(array $types): Node
    {
        return new Node(['filter' => 'type', 'value' => ['any' => array_map(
            static fn (string $type): array => ['reference' => 'type', 'text' => $type],
            $types,
        )]]);
    }
}
