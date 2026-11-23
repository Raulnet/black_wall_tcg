<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.21, second slice — « Reveal 1 card from the top of your deck » (`Resolve/SearchForms#reveler-du-dessus`),
 * the « si » on the card revealed and « If you do » (`Resolve/DesignatedConditions`), the card revealed played
 * (`Resolve/PlayForms#la-carte-revelee`), on REAL cards and their REAL artefacts.
 */
final class FourthLotRevealTest extends TestCase
{
    private const string GORO = 'OP15-065'; // [On Play] Reveal 1 card … If the revealed card has a cost of 2 or less, …
    private const string IVANKOV = 'ST12-010'; // [On Play] Reveal 1 card … and play up to 1 Character card …
    private const string ASHURA = 'OP07-036';   // [Main] … Then, you may rest 1 of your Characters … If you do, rest …
    private const string COST_TWO = 'OP04-011'; // a Character card with a cost of 2
    private const string COST_NINE = 'ST22-003'; // a Character card with a cost of 9

    /**
     * OP15-065 — the top card is revealed and stays on top (FAQ `qa_st-22`, `ST22-003`: « you will return the revealed
     * card to the top of your deck face-down »); its cost is read: 2, a DON!! is added rested; the state after the fact
     * names the card revealed (`EffectResolution#revelees`) until the next one, the replay gives the same bytes.
     */
    public function test_the_card_revealed_is_read_and_stays_on_top(): void
    {
        foreach ([self::COST_TWO => 1, self::COST_NINE => 0] as $top => $added) {
            [$game, $card, $revealed] = self::withTop(self::GORO, $top);
            $deck = count($game->state->seat(0)->donsIn(DonState::Deck));

            $played = ResolveGames::play($game, $card);
            self::assertSame([$revealed], $played->state->resolution->revealed, 'both players saw it');
            $done = RequestKind::Target === ResolveGames::offerKind($played)
                ? ResolveGames::answer($played, self::named($played, 'choose_target:'))
                : $played;

            $side = $done->state->seat(0);
            self::assertSame($revealed, $side->zone(ZoneKind::Deck)->ids()[0], 'it stays on top');
            self::assertSame($deck - $added, count($side->donsIn(DonState::Deck)), $top);
            $replayed = SetupGames::referee()->replay($done->log);
            self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes($replayed));
        }
    }

    /** ST12-010 — the card revealed, a Character card with a cost of 2, is played from the deck (ADR 0252: no cost). */
    public function test_the_card_revealed_is_played(): void
    {
        [$game, $card, $revealed] = self::withTop(self::IVANKOV, self::COST_TWO);

        $asked = ResolveGames::play($game, $card);
        self::assertSame(RequestKind::Target, ResolveGames::offerKind($asked));
        self::assertContains('choose_target:' . $revealed, ResolveGames::ids($asked));
        $done = PlayGames::effectAnswers(ResolveGames::answer($asked, 'choose_target:' . $revealed));

        $side = $done->state->seat(0);
        self::assertContains($revealed, $side->zone(ZoneKind::Character)->ids());
        self::assertNotContains($revealed, $side->zone(ZoneKind::Deck)->ids());
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * OP07-036 — « Then, you may rest 1 of your Characters with a cost of 3 or more. If you do, rest up to 1 of your
     * opponent's Characters »: applied, the opponent's Character is rested; declined, nothing is asked after it.
     */
    public function test_if_you_do_reads_the_you_may_before_it(): void
    {
        foreach (['apply_effect' => Orientation::Rested, 'decline_effect' => Orientation::Active] as $answer => $then) {
            $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
            [$game, $mine] = FieldGames::place($game, 0, self::GORO);
            [$game, $theirs] = FieldGames::place($game, 1, self::COST_TWO);
            [$game, $card] = ResolveGames::inHand($game, 0, self::ASHURA);

            $game = ResolveGames::play($game, $card);
            $game = ResolveGames::answer($game, 'choose_nothing'); // the +3000: nobody
            self::assertSame(RequestKind::Choice, ResolveGames::offerKind($game));
            $game = ResolveGames::answer($game, self::named($game, $answer));
            if ('apply_effect' === $answer) {
                $game = RequestKind::Target === ResolveGames::offerKind($game)
                    && in_array('choose_target:' . $mine, ResolveGames::ids($game), true)
                    ? ResolveGames::answer($game, 'choose_target:' . $mine) : $game;
                self::assertSame(Orientation::Rested, $game->state->seat(0)->cardsById()[$mine]->orientation);
                $game = ResolveGames::answer($game, 'choose_target:' . $theirs);
            }

            self::assertSame(RequestKind::Main, ResolveGames::offerKind($game), $answer);
            self::assertSame($then, $game->state->seat(1)->cardsById()[$theirs]->orientation, $answer);
            $replayed = SetupGames::referee()->replay($game->log);
            self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes($replayed));
        }
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_forms_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        $numbers = [self::GORO, self::IVANKOV, self::ASHURA, 'EB01-029', 'OP01-060', 'OP04-011', 'OP06-119', 'OP08-049',
            'ST11-001', 'ST22-003', 'OP08-096', 'OP17-117', 'OP16-035', 'OP09-103'];
        foreach ($numbers as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /** The decision answer of the offer whose identifier starts with `$prefix`'s kind (`apply_effect`, …). */
    private static function named(LiveGame $game, string $prefix): string
    {
        foreach (ResolveGames::ids($game) as $id) {
            if (str_starts_with($id, $prefix)) {
                return $id;
            }
        }
        self::fail(sprintf('No answer %s in %s.', $prefix, implode(', ', ResolveGames::ids($game))));
    }

    /**
     * `$card` in seat 0's hand, the top card of its deck `$top`, at turn five.
     *
     * @return array{0: LiveGame, 1: string, 2: string} the game, the card in hand, the top card of the deck
     */
    private static function withTop(string $card, string $top): array
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $id] = ResolveGames::inHand($game, 0, $card);
        $game = PlayGames::arranged($game, 0, static function (array $data) use ($top): array {
            $data['zones']['deck'][0]['card'] = $top;

            return $data;
        });

        return [$game, $id, $game->state->seat(0)->zone(ZoneKind::Deck)->ids()[0]];
    }
}
