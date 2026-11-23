<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Battle\AttackRights;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Resolve\Prohibitions;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.24, point 7 — « Up to 1 of your {Dressrosa} type Characters can also attack active Characters during this
 * turn »: the actor designated by the effect, an effect in progress `can attack` that lets it target an active
 * Character of the opponent while it lasts — on REAL cards and their REAL artefacts.
 */
final class SeventhLotActorsTest extends TestCase
{
    private const string PERMIT = 'OP04-080'; // [On Play] Up to 1 of your {Dressrosa} type Characters can also attack …
    private const string WEAK = 'EB01-017';

    public function test_the_actor_designated_may_attack_an_active_character(): void
    {
        $readers = FieldGames::readers();
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $attacker] = FieldGames::place($game, 0, self::WEAK);
        [$game, $other] = FieldGames::place($game, 0, self::WEAK);
        [$game, $active] = FieldGames::place($game, 1, self::WEAK);
        $instruction = (new ArtefactFiles())->effects(self::PERMIT)[0]->instructions()[0];
        self::assertTrue(Prohibitions::handles($instruction));
        self::assertNull(Prohibitions::gap($instruction));
        $rights = new AttackRights($readers->keywords);
        self::assertNotContains($active, $rights->targets($game->state, $attacker), 'an active Character: no target');

        $current = new ResolvingEffect(new QueuedEffect(0, $attacker, self::PERMIT, 't0', 'on_play'));
        $state = $readers->verbs->apply($game->state, $current, $instruction, [$attacker]);

        self::assertContains($active, $rights->targets($state, $attacker), 'the actor designated');
        self::assertNotContains($active, $rights->targets($state, $other), 'another Character');
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_form_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach ([self::PERMIT, 'OP01-112', 'OP11-082', 'OP11-119', 'EB03-008', 'EB04-050', 'OP11-014', 'OP11-084',
            'OP11-010'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }
}
