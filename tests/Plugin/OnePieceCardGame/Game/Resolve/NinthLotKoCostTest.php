<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche E5/3.6.29, point 3 — the costs that K.O. or place (`Cost/FieldCosts#mettre-ko`, `#ko-d-un-lieu`,
 * `#l-un-ou-l-autre`), on REAL cards and their REAL artefacts.
 */
final class NinthLotKoCostTest extends TestCase
{
    private const string MORIA = 'OP14-080';    // [Activate: Main] [Once Per Turn] You may K.O. 1 of your {Thriller …
    private const string MOUSSE = 'OP06-084';   // {Thriller Bark Pirates}, [On K.O.] Up to 1 of your Leader or …
    private const string KAMAKIRI = 'OP06-102'; // [Activate: Main] [Once Per Turn] You may place 1 Stage with a cost …
    private const string FRANKY = 'OP18-066';   // [Activate: Main] You may K.O. 1 of your Stages with a cost of 5 …
    private const string STAGE = 'EB02-041';    // a Stage, cost 1

    /**
     * « K.O. 1 of your {Thriller Bark Pirates} type Characters »: a K.O. — its `[On K.O.]` opens, and waits AFTER the
     * effect the cost activates (the FAQ, `qa_op14_eb04`).
     */
    public function test_a_character_knocked_out_as_a_cost_opens_its_on_ko_after_the_effect(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        $game = PlayGames::arranged($game, 0, static function (array $data): array {
            $data['zones']['leader'][0]['card'] = self::MORIA;

            return $data;
        });
        [$game, $mousse] = FieldGames::place($game, 0, self::MOUSSE);

        $paid = self::paid(self::activated($game, 's0-c00'), $mousse);
        self::assertSame('on_ko', $paid->state->resolution->current?->effect->window, 'its [On K.O.] asks a target');
        $sources = array_map(
            static fn ($effect): string => $effect->modification->sourceCard,
            $paid->state->effects->effects,
        );
        self::assertContains('s0-c00', $sources, 'the Leader\'s effect resolved BEFORE the [On K.O.]');
        self::assertContains($mousse, $paid->state->seat(0)->zone(ZoneKind::Trash)->ids());

        $done = PlayGames::effectAnswers($paid);
        self::assertNull($done->state->resolution->current);
        self::assertSame(
            SetupGames::bytes($done->state),
            SetupGames::bytes(SetupGames::referee()->replay($done->log)),
        );
    }

    /** « K.O. 1 of your Stages with a cost of 5 or less » as a cost: the Stage placed in its trash (ADR 0346). */
    public function test_a_stage_knocked_out_as_a_cost_goes_to_the_trash(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $franky] = FieldGames::place($game, 0, self::FRANKY);
        [$game, $stage] = FieldGames::place($game, 0, self::STAGE, 'active', 'stage');

        $done = PlayGames::effectAnswers(self::paid(self::activated($game, $franky), $stage));

        self::assertContains($stage, $done->state->seat(0)->zone(ZoneKind::Trash)->ids());
        self::assertSame([], $done->state->seat(0)->zone(ZoneKind::Stage)->ids());
        self::assertSame(
            SetupGames::bytes($done->state),
            SetupGames::bytes(SetupGames::referee()->replay($done->log)),
        );
    }

    /** « place 1 Stage with a cost of 1 at the bottom of the owner's deck »: the OPPONENT's too (FAQ `qa_op06`). */
    public function test_a_stage_of_either_player_is_placed_in_its_owners_deck(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $kamakiri] = FieldGames::place($game, 0, self::KAMAKIRI);
        [$game, $stage] = FieldGames::place($game, 1, self::STAGE, 'active', 'stage');

        $done = PlayGames::effectAnswers(self::paid(self::activated($game, $kamakiri), $stage));

        $deck = $done->state->seat(1)->zone(ZoneKind::Deck)->ids();
        self::assertSame($stage, $deck[count($deck) - 1]);
        self::assertSame(
            SetupGames::bytes($done->state),
            SetupGames::bytes(SetupGames::referee()->replay($done->log)),
        );
    }

    public function test_the_cards_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach (['EB05-048', 'EB05-049', 'OP14-079', self::MORIA, 'P-144', 'OP18-063', self::FRANKY, 'OP18-072',
            self::KAMAKIRI, 'OP06-111', 'OP06-114', 'OP05-087'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /** The `[Activate: Main]` of `$card` activated (its first activable effect). */
    private static function activated(LiveGame $game, string $card): LiveGame
    {
        $ids = array_values(array_filter(
            ResolveGames::ids($game),
            static fn (string $id): bool => str_starts_with($id, 'activate_effect:' . $card),
        ));
        self::assertNotEmpty($ids, implode(' ', ResolveGames::ids($game)));

        return ResolveGames::answer($game, $ids[0]);
    }

    /** The cost paid with `$card` when it is asked (one candidate: paid with no question). */
    private static function paid(LiveGame $game, string $card): LiveGame
    {
        for ($answers = 0; $answers < 4; ++$answers) {
            $ids = ResolveGames::ids($game);
            $id = in_array('choose_target:' . $card, $ids, true) && !$game->buffer->isEmpty()
                ? 'choose_target:' . $card
                : (in_array('pay_cost', $ids, true) ? 'pay_cost' : null);
            if (null === $id) {
                return $game;
            }
            $game = ResolveGames::answer($game, $id);
        }

        return $game;
    }
}
