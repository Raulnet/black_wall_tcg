<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Resolve\CopiedPower;
use App\Plugin\OnePieceCardGame\Game\Resolve\FieldVerbForms;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.24, point 2, ADR 0305 — a base power that « becomes the same as » another card's power: the CURRENT power
 * of the card named, read once when the instruction resolves, then held — on REAL cards and their REAL artefacts.
 */
final class SeventhLotCopiedPowerTest extends TestCase
{
    private const string SELECTED = 'EB01-061'; // [When Attacking] … the same as the selected Character's power
    private const string LEADER = 'OP16-055';   // [DON!! x1] [When Attacking] … your opponent's Leader's power
    private const string STRONG = 'OP17-093';   // a Character of cost 8
    private const string WEAK = 'EB01-017';     // 2000 power

    /** The selected Character's current power becomes the base; a DON!! given to it afterwards changes nothing. */
    public function test_the_selected_characters_power_is_copied_once(): void
    {
        $readers = FieldGames::readers();
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 1);
        [$game, $card] = FieldGames::place($game, 0, self::SELECTED);
        [$game, $theirs] = FieldGames::place($game, 1, self::STRONG);
        $instruction = (new ArtefactFiles())->effects(self::SELECTED)[1]->instructions()[1];
        self::assertNull(FieldVerbForms::gap($instruction));
        $current = new ResolvingEffect(
            new QueuedEffect(0, $card, self::SELECTED, 't1', 'when_attacking'),
            designated: ['t1.i0.target' => [$theirs]],
        );
        $copied = (int) $readers->power->of($game->state, 1, $game->state->seat(1)->cardsById()[$theirs]);

        $state = $readers->verbs->apply($game->state, $current, $instruction, [$card]);
        self::assertSame($copied, $readers->power->of($state, 0, $state->seat(0)->cardsById()[$card]));
        [$later] = FieldGames::give(new LiveGame($state), 1, $theirs);
        self::assertSame($copied, $readers->power->of($later->state, 0, $later->state->seat(0)->cardsById()[$card]));
    }

    /** None selected (« up to 1 » answered with none): the action is impossible, nothing is fixed (1.3.2). */
    public function test_nothing_selected_fixes_nothing(): void
    {
        $readers = FieldGames::readers();
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $card] = FieldGames::place($game, 0, self::WEAK);
        $instruction = (new ArtefactFiles())->effects(self::SELECTED)[1]->instructions()[1];
        $current = new ResolvingEffect(new QueuedEffect(0, $card, self::SELECTED, 't1', 'when_attacking'));

        self::assertNull(CopiedPower::fixed($game->state, $current, $instruction, $readers->filters));
    }

    /** The opponent's Leader's current power is copied. */
    public function test_the_opponents_leader_power_is_copied(): void
    {
        $readers = FieldGames::readers();
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $card] = FieldGames::place($game, 0, self::WEAK);
        $instruction = (new ArtefactFiles())->effects(self::LEADER)[1]->instructions()[0];
        $current = new ResolvingEffect(new QueuedEffect(0, $card, self::LEADER, 't1', 'when_attacking'));
        $leader = $game->state->seat(1)->zone(ZoneKind::Leader)->cards[0];

        $state = $readers->verbs->apply($game->state, $current, $instruction, [$card]);
        self::assertSame($readers->power->of($game->state, 1, $leader), $readers->power->of(
            $state,
            0,
            $state->seat(0)->cardsById()[$card],
        ));
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_form_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach ([self::SELECTED, self::LEADER, 'EB04-052', 'OP06-009', 'OP16-036', 'OP18-082'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }
}
