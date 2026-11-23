<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Play\Placement;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\PlayByEffect;
use App\Plugin\OnePieceCardGame\Game\Resolve\PlayForms;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.25, point 2 — `play` of more than one card (ADR 0343): placed in the order of the selection, the limit of
 * five (3.7.6.1) asked in the middle of the instruction, which then goes on — on REAL cards and their REAL artefacts.
 */
final class EighthLotPlaySeveralTest extends TestCase
{
    private const string BONNEY = 'EB05-001'; // … draw 2 cards and play up to 2 Character cards with 2000 power or less
    private const string SMALL = 'OP01-098';  // a Character of 2000 power

    /** « up to 2 » is read, and offered as one verified answer in the order of the selection. */
    public function test_two_cards_are_read_and_chosen_in_the_order_of_the_selection(): void
    {
        self::assertNull(PlayForms::gap(self::play(), false));
        [$game] = self::game(1);
        $pick = FieldGames::readers()->verbs->pick($game->state, self::current(), self::play());

        self::assertTrue($pick->bySelection);
        self::assertSame([0, 1, 2], $pick->sizes);
    }

    /** With room for both, the two are placed, in the order they were selected. */
    public function test_with_room_both_are_placed_in_order(): void
    {
        [$game, $hand] = self::game(1);
        $chosen = [$hand[1], $hand[0]];

        $state = FieldGames::readers()->verbs->apply($game->state, self::current(), self::play(), $chosen);

        $characters = $state->seat(0)->zone(ZoneKind::Character)->ids();
        self::assertSame($chosen, array_slice($characters, -2));
        self::assertFalse(PlayByEffect::waiting($state));
    }

    /**
     * At four Characters, the first card makes five; the second asks which goes (`discard_character`), and the
     * instruction waits. The discard made, the same instruction applied again places the second card only.
     */
    public function test_the_limit_of_five_asks_in_the_middle_and_the_instruction_goes_on(): void
    {
        [$game, $hand] = self::game(4);
        $verbs = FieldGames::readers()->verbs;
        $chosen = [$hand[0], $hand[1]];

        $asked = $verbs->apply($game->state, self::current(), self::play(), $chosen);

        self::assertSame(RequestKind::DiscardCharacter, $asked->pending?->kind);
        self::assertSame([$hand[1]], $asked->pending->about);
        self::assertTrue(PlayByEffect::waiting($asked));
        $characters = $asked->seat(0)->zone(ZoneKind::Character)->ids();
        self::assertCount(5, $characters);
        self::assertContains($hand[0], $characters);
        self::assertContains($hand[1], $asked->seat(0)->zone(ZoneKind::Hand)->ids());

        $discarded = Placement::discarded($asked, 0, $characters[0])->withPending(null);
        $done = $verbs->apply($discarded, self::current(), self::play(), $chosen);

        $characters = $done->seat(0)->zone(ZoneKind::Character)->ids();
        self::assertCount(5, $characters);
        self::assertSame($chosen, array_values(array_slice($characters, -2)));
        self::assertNull($done->pending);
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_form_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach ([self::BONNEY, 'EB05-035', 'EB05-054', 'OP16-019', 'OP16-059'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /** @return array{0: LiveGame, 1: list<string>} `$onField` Characters in place, two small ones first in the hand */
    private static function game(int $onField): array
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        for ($i = 0; $i < $onField; ++$i) {
            [$game] = FieldGames::place($game, 0, self::SMALL);
        }
        $game = PlayGames::arranged($game, 0, static function (array $data): array {
            $data['zones']['hand'][0]['card'] = self::SMALL;
            $data['zones']['hand'][1]['card'] = self::SMALL;

            return $data;
        });
        $hand = array_slice($game->state->seat(0)->zone(ZoneKind::Hand)->ids(), 0, 2);

        return [$game, $hand];
    }

    private static function current(): ResolvingEffect
    {
        return new ResolvingEffect(new QueuedEffect(0, 's0-c00', self::BONNEY, 't0', 'on_play'));
    }

    private static function play(): Node
    {
        return (new ArtefactFiles())->effects(self::BONNEY)[0]->instructions()[1]
            ?? self::fail('no play on ' . self::BONNEY);
    }
}
