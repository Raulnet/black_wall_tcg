<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.20, the fourth group — « … will not become active in your opponent's next Refresh Phase » (ADR 0330,
 * `Resolve/Prohibitions#ne-se-redresse-pas`) on a REAL card and its REAL artefact.
 */
final class WillNotTest extends TestCase
{
    private const string KEEPER = 'OP11-028'; // [On Play] Up to 1 of your opponent's rested Characters will not …

    /**
     * OP11-028 — the opponent's rested Character chosen stays rested through its owner's next Refresh Phase (6.2.4),
     * the effect ends there; the other rested Character is set active; the replay gives the same bytes.
     */
    public function test_the_card_chosen_stays_rested_at_its_owners_next_refresh(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $kept] = FieldGames::place($game, 1, self::KEEPER, 'rested');
        [$game, $other] = FieldGames::place($game, 1, self::KEEPER, 'rested');
        [$game, $card] = ResolveGames::inHand($game, 0, self::KEEPER);

        $asked = ResolveGames::play($game, $card);
        self::assertSame(RequestKind::Target, ResolveGames::offerKind($asked));
        $done = ResolveGames::answer($asked, 'choose_target:' . $kept);
        $effect = $done->state->effects->toArray()[0] ?? [];
        self::assertSame([[$kept], 'next_refresh_phase', 'set_active'], [$effect['cards'] ?? null,
            $effect['until'] ?? null, $effect['verb'] ?? null]);

        $next = ResolveGames::answer($done, 'end_main_phase');

        self::assertSame(1, $next->state->activeSeat);
        self::assertSame(Phase::Main, $next->state->phase);
        $side = $next->state->seat(1)->cardsById();
        self::assertSame(Orientation::Rested, $side[$kept]->orientation, 'kept rested (6.2.4)');
        self::assertSame(Orientation::Active, $side[$other]->orientation);
        self::assertSame([], $next->state->effects->toArray(), 'it ended at that Refresh Phase');
        self::assertSame(SetupGames::bytes($next->state), SetupGames::bytes(SetupGames::referee()->replay($next->log)));
    }

    /** The cards of the corpus read in full: `will_not` on a target its phase fixes. */
    public function test_cards_printing_it_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach (['OP08-022', 'OP16-030', 'OP15-077', 'EB02-021'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }
}
