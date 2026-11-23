<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Resolve\FieldTargets;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.24, point 4 — a selector of SEVERAL descriptions (`Selector.any`, 8.4.4): one quantity on the cards any
 * of them designates, on the field and in a search of the deck — on REAL cards and their REAL artefacts.
 */
final class SeventhLotSelectorsTest extends TestCase
{
    private const string RAYLEIGH_COUNTER = 'EB04-009'; // [Counter] Up to 1 of your Characters or [Silvers Rayleigh]
    private const string DON_OR_CHARACTER = 'OP09-036'; // rest up to 1 of your opponent's DON!! cards or Characters …
    private const string SANJI_OR_EVENT = 'EB04-029';   // reveal up to 1 [Sanji] or Event card
    private const string SANJI = 'EB01-014';             // a [Sanji] Character
    private const string EVENT = 'EB01-009';             // an Event
    private const string WEAK = 'EB01-017';              // a Character of cost 2
    private const string BIG = 'OP17-093';               // a Character of cost 8

    /** « your Characters or [Silvers Rayleigh] »: the player's Characters, never the opponent's. */
    public function test_two_descriptions_on_the_field(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $mine] = FieldGames::place($game, 0, self::WEAK);
        [$game, $theirs] = FieldGames::place($game, 1, self::WEAK);
        $target = self::instruction(self::RAYLEIGH_COUNTER, 't1', 0)->node('target') ?? self::fail('no target');
        self::assertNull(FieldTargets::gap($target, 'gains'));

        $pick = (new FieldTargets(FieldGames::readers()->filters))->pick(
            $game->state,
            self::current($mine),
            $target,
            'gains',
        );
        self::assertContains($mine, $pick->candidates);
        self::assertNotContains($theirs, $pick->candidates);
    }

    /** « your opponent's DON!! cards or Characters with a cost of 6 or less »: its active DON!! and such Characters. */
    public function test_a_don_or_a_character(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 1);
        [$game, $weak] = FieldGames::place($game, 1, self::WEAK);
        [$game, $big] = FieldGames::place($game, 1, self::BIG);
        $target = self::instruction(self::DON_OR_CHARACTER, 't0', 0)->node('target') ?? self::fail('no target');
        self::assertNull(FieldTargets::gap($target, 'rest'));

        $pick = (new FieldTargets(FieldGames::readers()->filters))->pick(
            $game->state,
            self::current($weak),
            $target,
            'rest',
        );
        $dons = array_filter($pick->candidates, static fn (string $id): bool => str_starts_with($id, 's1-d'));
        self::assertNotSame([], $dons, 'the opponent\'s active DON!!');
        self::assertContains($weak, $pick->candidates);
        self::assertNotContains($big, $pick->candidates, 'a cost of 8');
    }

    /** « reveal up to 1 [Sanji] or Event card »: in the deck, a [Sanji] and an Event, nothing else. */
    public function test_two_descriptions_in_the_deck(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        $game = PlayGames::arranged($game, 0, static function (array $data): array {
            $data['zones']['deck'][0]['card'] = self::SANJI;
            $data['zones']['deck'][1]['card'] = self::EVENT;
            $data['zones']['deck'][2]['card'] = self::WEAK;

            return $data;
        });
        $deck = $game->state->seat(0)->zone(ZoneKind::Deck)->ids();
        $target = self::instruction(self::SANJI_OR_EVENT, 't0', 1)->node('target') ?? self::fail('no target');

        $found = FieldGames::readers()->filters->candidates($game->state, 0, ZoneKind::Deck, $target);
        self::assertContains($deck[0], $found);
        self::assertContains($deck[1], $found);
        self::assertNotContains($deck[2], $found);
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_forms_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach ([self::RAYLEIGH_COUNTER, 'OP12-019', self::DON_OR_CHARACTER, 'EB03-012', 'EB03-061', 'ST26-002',
            self::SANJI_OR_EVENT, 'OP07-013', 'OP12-014', 'OP12-028', 'OP12-034', 'OP12-071'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    private static function current(string $card): ResolvingEffect
    {
        return new ResolvingEffect(new QueuedEffect(0, $card, 'EB01-017', 't0', 'main'));
    }

    private static function instruction(string $number, string $effect, int $index): Node
    {
        foreach ((new ArtefactFiles())->effects($number) as $compiled) {
            if ($effect === $compiled->id()) {
                return $compiled->instructions()[$index];
            }
        }
        self::fail('no effect ' . $effect . ' on ' . $number);
    }
}
