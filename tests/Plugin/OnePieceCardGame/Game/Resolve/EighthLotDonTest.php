<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Resolve\GiveDonByEffect;
use App\Plugin\OnePieceCardGame\Game\Resolve\SearchForms;
use App\Plugin\OnePieceCardGame\Game\Resolve\Verbs;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.25, point 6 — the DON!! to several (`GiveDonByEffect#chacun`) and « reveal up to a total of 2 X or Y
 * cards » (`SearchForms#au-total`) — on REAL cards and their REAL artefacts.
 */
final class EighthLotDonTest extends TestCase
{
    private const string CHOPPER = 'OP08-001'; // Give up to 3 of your {Animal} or {Drum Kingdom} type …
    private const string ANIMAL = 'EB01-006';  // an {Animal} type Character
    private const string TOTAL = 'EB05-014';   // … reveal up to a total of 2 [Megalo] or {Neptunian} type cards …

    /** The recipients first, then one rested DON!! each, taken with no choice left. */
    public function test_several_recipients_one_don_each(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $first] = FieldGames::place($game, 0, self::ANIMAL);
        [$game, $second] = FieldGames::place($game, 0, self::ANIMAL);
        $game = PlayGames::arranged($game, 0, static function (array $data): array {
            foreach ($data['don'] as $index => $don) {
                $data['don'][$index] = ['id' => $don['id'], 'state' => 'rested'];
            }

            return $data;
        });
        $instruction = (new ArtefactFiles())->effects(self::CHOPPER)[0]->instructions()[0];
        $current = new ResolvingEffect(new QueuedEffect(0, 's0-c00', self::CHOPPER, 't0', 'activate_main'));
        $verbs = FieldGames::readers()->verbs;
        $recipient = (string) $instruction->node('recipient')?->id();

        self::assertTrue(GiveDonByEffect::several($instruction));
        self::assertSame($recipient, Verbs::asked($game->state, $current, $instruction));
        $chosen = Verbs::designating($game->state, $current, $instruction, $recipient, [$first, $second]);
        $target = (string) $instruction->node('target')?->id();
        self::assertSame($target, Verbs::asked($game->state, $chosen, $instruction));
        $dons = $verbs->pick($game->state, $chosen, $instruction)->only();
        self::assertIsArray($dons);
        self::assertCount(2, $dons);
        $done = Verbs::designating($game->state, $chosen, $instruction, $target, $dons);

        $state = $verbs->apply($game->state, $done, $instruction, []);

        self::assertSame([1, 1], [self::given($state, $first), self::given($state, $second)]);
    }

    /** « up to a total of 2 »: read, one count over the descriptions. */
    public function test_a_reveal_up_to_a_total_is_read(): void
    {
        $effect = (new ArtefactFiles())->effects(self::TOTAL)[0];
        self::assertNull(SearchForms::gap($effect->instructions()[1], [$effect->instructions()[0]]));
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_forms_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach ([self::CHOPPER, 'OP14-105', self::TOTAL, 'OP04-046', 'OP12-116', 'OP15-101', 'OP18-061'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    private static function given(GameState $state, string $card): int
    {
        return count(array_filter(
            $state->seat(0)->donsGivenTo($card),
            static fn (DonCard $don): bool => DonState::Given === $don->state,
        ));
    }
}
