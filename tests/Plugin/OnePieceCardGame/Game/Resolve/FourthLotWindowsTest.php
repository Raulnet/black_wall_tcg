<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\BlockProhibitions;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.21, third slice — « Your opponent cannot activate [Blocker] » (`Resolve/BlockProhibitions`) and the window
 * « When a DON!! card on your field is returned to your DON!! deck » (`Resolve/DonReturnedEvents`), on REAL cards and
 * their REAL artefacts.
 */
final class FourthLotWindowsTest extends TestCase
{
    private const string SHANKS = 'P-097';     // [On Play]/[When Attacking] Your opponent cannot activate [Blocker] …
    private const string LIMEJUICE = 'OP09-014'; // [On Play] Your opponent cannot activate up to 1 [Blocker] Character …
    private const string WEAK = 'EB01-017';    // [Blocker], 2000 power
    private const string STRONG = 'ST20-001';  // [Blocker], 6000 power
    private const string REIJU = 'OP06-042';   // Leader: [Your Turn] [Once Per Turn] When a DON!! card … returned …
    private const string MARINEFORD = 'OP16-078'; // Stage: [Activate: Main] DON!! −1, You may rest this Stage: Draw 1 …
    private const string RAKUYO = 'OP17-016';  // [On Play] K.O. up to 2 of your opponent's Characters with 2000 base …
    private const string LABOON = 'OP15-035';  // If your Character with 7000 base power or less would be removed … rest 2

    /** P-097 — on the PLAYER: none of their cards may block during this turn, a Character played afterwards included. */
    public function test_the_opponent_cannot_block_this_turn(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $blocker] = FieldGames::place($game, 1, self::WEAK);
        [$game, $card] = ResolveGames::inHand($game, 0, self::SHANKS);
        self::assertFalse(BlockProhibitions::forbids($game->state, $blocker, 1));

        $done = PlayGames::effectAnswers(ResolveGames::play($game, $card));

        self::assertTrue(BlockProhibitions::forbids($done->state, $blocker, 1));
        self::assertTrue(BlockProhibitions::forbids($done->state, 's1-c40', 1), 'any card of theirs');
        self::assertFalse(BlockProhibitions::forbids($done->state, 's0-c40', 0), 'not the effect\'s player');
        $effect = $done->state->effects->toArray()[0] ?? [];
        self::assertSame([1, 'this_turn', 'block'], [$effect['player'] ?? null, $effect['until'] ?? null,
            $effect['verb'] ?? null]);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * OP09-014 — up to 1 of the opponent's [Blocker] Characters with 4000 power or less, chosen by the effect's player
     * (8.4.4): the 2000 one may be chosen, the 6000 one is not offered; the one chosen may not block.
     */
    public function test_up_to_one_blocker_with_little_power_cannot_block(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $weak] = FieldGames::place($game, 1, self::WEAK);
        [$game, $strong] = FieldGames::place($game, 1, self::STRONG);
        [$game, $card] = ResolveGames::inHand($game, 0, self::LIMEJUICE);

        $asked = ResolveGames::play($game, $card);
        self::assertSame(RequestKind::Target, ResolveGames::offerKind($asked));
        self::assertSame(0, $asked->state->pending?->seat, 'the effect\'s player chooses');
        self::assertSame(['choose_nothing', 'choose_target:' . $weak], ResolveGames::ids($asked));
        $done = ResolveGames::answer($asked, 'choose_target:' . $weak);

        self::assertTrue(BlockProhibitions::forbids($done->state, $weak, 1));
        self::assertFalse(BlockProhibitions::forbids($done->state, $strong, 1));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * OP06-042 — a cost `DON!! −1` returns one DON!! of the Leader's field to the DON!! deck: the Leader's `when` window
     * opens, and its card is drawn once the Stage's effect is resolved (8.6.3).
     */
    public function test_a_don_returned_by_a_cost_opens_the_window(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        $game = self::leader($game, 0, self::REIJU);
        [$game, $stage] = FieldGames::place($game, 0, self::MARINEFORD, 'active', 'stage');
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();

        $activated = ResolveGames::answer($game, 'activate_effect:' . $stage . '=1');
        $paid = RequestKind::Pay === ResolveGames::offerKind($activated)
            ? ResolveGames::answer($activated, self::paying($activated))
            : $activated;
        $done = PlayGames::effectAnswers($paid);

        $side = $done->state->seat(0);
        self::assertSame($hand + 1 - 1 + 1, $side->zone(ZoneKind::Hand)->count(), 'the Stage: +1 −1; the Leader: +1');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * OP15-035 — two Characters it protects K.O.'d by ONE instruction leave at the same time: one application of the
     * replacement keeps both, no second request (FAQ `faq_op15-eb04`: « rest two of your cards to keep both Characters
     * on the field »; `qa_op17`, `OP17-021`: « rest 1 of your cards, and neither Character leaves the field »).
     */
    public function test_one_replacement_keeps_every_character_threatened_together(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $laboon] = FieldGames::place($game, 1, self::LABOON);
        [$game, $other] = FieldGames::place($game, 1, self::WEAK);
        [$game, $card] = ResolveGames::inHand($game, 0, self::RAKUYO);

        $asked = ResolveGames::play($game, $card);
        $both = array_values(array_filter(
            ResolveGames::ids($asked),
            static fn (string $id): bool => str_contains($id, $laboon) && str_contains($id, $other),
        ));
        self::assertCount(1, $both);
        $threatened = ResolveGames::answer($asked, $both[0]);
        self::assertSame([RequestKind::Choice, 1], [ResolveGames::offerKind($threatened),
            $threatened->state->pending?->seat]);
        $replace = array_values(array_filter(
            ResolveGames::ids($threatened),
            static fn (string $id): bool => str_starts_with($id, 'apply_replacement'),
        ));
        $done = ResolveGames::answer($threatened, $replace[0]);

        self::assertSame(RequestKind::Main, ResolveGames::offerKind($done), 'no second request');
        $field = $done->state->seat(1)->zone(ZoneKind::Character)->ids();
        self::assertContains($laboon, $field);
        self::assertContains($other, $field);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_forms_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        $numbers = [self::SHANKS, self::LIMEJUICE, 'OP08-111', 'OP01-120', 'OP02-061', 'OP11-013', 'ST21-016',
            self::REIJU, 'EB02-035', 'EB03-033', 'OP02-071', 'OP09-061', 'ST10-011', self::LABOON, 'OP17-021', 'OP15-098'];
        foreach ($numbers as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /** The answer of the `pay` request that settles it in one answer (`pay_cost…`). */
    private static function paying(LiveGame $game): string
    {
        foreach (ResolveGames::ids($game) as $id) {
            if (str_starts_with($id, 'pay_cost')) {
                return $id;
            }
        }
        self::fail('No answer pays the cost in one.');
    }

    /** `$seat`'s Leader becomes `$number` (the identity stays). */
    private static function leader(LiveGame $game, int $seat, string $number): LiveGame
    {
        return PlayGames::arranged($game, $seat, static function (array $data) use ($number): array {
            $data['zones']['leader'][0]['card'] = $number;

            return $data;
        });
    }
}
