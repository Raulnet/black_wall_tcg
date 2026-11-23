<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\PlayForms;
use App\Plugin\OnePieceCardGame\Game\Resolve\Shuffles;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.25, point 1 — « … then shuffle your deck » (3.2.4) on the game's generator (ADR 0342), and with it the
 * searches of the whole deck it closes: `play` from the deck, `reveal` from the deck — on REAL cards and their REAL
 * artefacts.
 */
final class EighthLotShuffleTest extends TestCase
{
    private const string OROCHI = 'OP01-098'; // [On Play] Reveal up to 1 [Artificial Devil Fruit SMILE] from …
    private const string SMILE = 'OP01-116';
    private const string SMILEY = 'OP01-069'; // [On K.O.] Play up to 1 [Smiley] from your deck, then shuffle your deck.

    /** The shuffle moves the generator by one, keeps the cards of the deck, and is the same on the same state. */
    public function test_the_shuffle_draws_on_the_games_generator(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        $instruction = self::instruction(self::SMILEY, 1);
        self::assertNull(Shuffles::gap($instruction));
        $current = new ResolvingEffect(new QueuedEffect(0, 's0-c00', self::SMILEY, 't0', 'on_ko'));
        $verbs = FieldGames::readers()->verbs;

        $once = $verbs->apply($game->state, $current, $instruction, []);
        $again = $verbs->apply($game->state, $current, $instruction, []);

        $before = $game->state->seat(0)->zone(ZoneKind::Deck)->ids();
        $after = $once->seat(0)->zone(ZoneKind::Deck)->ids();
        self::assertSame($game->state->draws + 1, $once->draws);
        self::assertNotSame($before, $after);
        self::assertEqualsCanonicalizing($before, $after);
        self::assertSame(SetupGames::bytes($once), SetupGames::bytes($again));
        $theirs = $game->state->seat(1)->zone(ZoneKind::Deck)->ids();
        self::assertSame($theirs, $once->seat(1)->zone(ZoneKind::Deck)->ids());
    }

    /** « Play up to 1 [Smiley] from your deck »: the whole deck, read. */
    public function test_a_play_from_the_whole_deck_is_read(): void
    {
        self::assertNull(PlayForms::gap(self::instruction(self::SMILEY, 0), false));
        self::assertSame(ZoneKind::Deck, PlayForms::from(self::instruction(self::SMILEY, 0)));
    }

    /**
     * OP01-098 Kurozumi Orochi played: its owner searches the deck for OP01-116, adds it to the hand, then the deck is
     * shuffled — and the game replays to the same bytes.
     */
    public function test_a_game_that_shuffles_replays_to_the_byte(): void
    {
        [$game, $orochi, $smile] = self::orochi();

        $asked = ResolveGames::play($game, $orochi);
        self::assertSame(RequestKind::Target, $asked->state->pending?->kind);
        self::assertContains('choose_target:' . $smile, ResolveGames::ids($asked));
        $draws = $asked->state->draws;

        $done = ResolveGames::answer($asked, 'choose_target:' . $smile);

        self::assertContains($smile, $done->state->seat(0)->zone(ZoneKind::Hand)->ids());
        self::assertNotContains($smile, $done->state->seat(0)->zone(ZoneKind::Deck)->ids());
        self::assertSame($draws + 1, $done->state->draws, 'the deck shuffled once, on the game\'s generator');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_forms_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach ([self::SMILEY, 'OP02-030', 'OP08-071', 'OP08-073', 'ST03-007', self::OROCHI] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /** @return array{0: LiveGame, 1: string, 2: string} Orochi in the hand, a SMILE in the middle of the deck */
    private static function orochi(): array
    {
        $game = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);
        [$game, $orochi] = ResolveGames::inHand($game, 0, self::OROCHI);
        $smile = $game->state->seat(0)->zone(ZoneKind::Deck)->cards[10]->id;
        $game = PlayGames::arranged($game, 0, static function (array $data): array {
            foreach ($data['zones']['deck'] as $index => $card) {
                $data['zones']['deck'][$index]['card'] = 10 === $index ? self::SMILE : 'OP01-084';
            }

            return $data;
        });

        return [$game, $orochi, $smile];
    }

    private static function instruction(string $number, int $index): Node
    {
        return (new ArtefactFiles())->effects($number)[0]->instructions()[$index]
            ?? self::fail('no instruction ' . $index . ' on ' . $number);
    }
}
