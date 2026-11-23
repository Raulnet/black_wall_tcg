<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Resolve\ReplacementActions;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.24, point 5 — two more actions of a replacement: « trash 1 Event or Stage card from your hand » (one of
 * its categories) and « return this Character to the owner's hand » — on REAL cards and their REAL artefacts.
 */
final class SeventhLotReplacementTest extends TestCase
{
    private const string EVENT_OR_STAGE = 'EB01-008'; // … would be K.O.'d by an effect, you may trash 1 Event or Stage …
    private const string RETURN_THIS = 'OP10-049';    // … would be removed …, you may return this Character … instead
    private const string EVENT = 'EB01-009';
    private const string STAGE = 'EB01-011';
    private const string WEAK = 'EB01-017';

    /** Each Event and each Stage of the hand is a way; a Character card is not. */
    public function test_one_of_two_categories_from_the_hand(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $card] = FieldGames::place($game, 1, self::EVENT_OR_STAGE);
        $game = PlayGames::arranged($game, 1, static function (array $data): array {
            foreach ([self::EVENT, self::STAGE, self::WEAK] as $index => $number) {
                $data['zones']['hand'][$index]['card'] = $number;
            }

            return $data;
        });
        $hand = $game->state->seat(1)->zone(ZoneKind::Hand)->ids();
        $effect = self::effect(self::EVENT_OR_STAGE);
        self::assertSame(ReplacementActions::TRASH_HAND, ReplacementActions::form($effect->instructions()[0]));

        $ways = (new ReplacementActions(FieldGames::readers()->filters))->ways(
            $game->state,
            new QueuedEffect(1, $card, self::EVENT_OR_STAGE, 't0', 'replacement'),
            $effect,
        );
        self::assertContains([$hand[0]], $ways);
        self::assertContains([$hand[1]], $ways);
        self::assertNotContains([$hand[2]], $ways);
    }

    /** The card that prints it goes to its owner's hand. */
    public function test_this_character_returned_to_the_hand(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $card] = FieldGames::place($game, 1, self::RETURN_THIS);
        $effect = self::effect(self::RETURN_THIS);
        $queued = new QueuedEffect(1, $card, self::RETURN_THIS, 't0', 'replacement');
        $actions = new ReplacementActions(FieldGames::readers()->filters);
        self::assertSame([[]], $actions->ways($game->state, $queued, $effect));

        $state = $actions->applied($game->state, $queued, $effect, []);
        self::assertContains($card, $state->seat(1)->zone(ZoneKind::Hand)->ids());
        self::assertNotContains($card, $state->seat(1)->zone(ZoneKind::Character)->ids());
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_forms_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach ([self::EVENT_OR_STAGE, self::RETURN_THIS] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    private static function effect(string $number): CompiledEffect
    {
        foreach ((new ArtefactFiles())->effects($number) as $effect) {
            if (null !== $effect->node->node('replaces')) {
                return $effect;
            }
        }
        self::fail($number . ' prints no replacement.');
    }
}
