<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Cost\CostGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.15 — a cost that makes its own card leave the field (`Cost/CostApplier`, `TRASH_THIS`), and
 * `[Once Per Turn]`: the activation is retained BEFORE the cost is paid (10.2.13.5), so that the card the cost moves
 * is a new card that forgets it (10.2.13.4, 3.1.6). On the REAL card `OP17-061` (Lead Performers) « [Activate: Main]
 * You may trash this Character: Play up to 1 [King], [Queen], or [Jack] from your hand. » — as printed, then with a
 * `[Once Per Turn]` added (no card of the lists prints both: the defect was not reachable by the decks).
 */
final class CostThatLeavesTest extends TestCase
{
    private const string PERFORMERS = 'OP17-061';
    private const string QUEEN = 'EB04-032';

    public function test_trash_this_character_then_play_a_queen(): void
    {
        $this->played(SetupGames::referee());
    }

    public function test_a_once_per_turn_paid_by_leaving_the_field_is_not_remembered_off_the_field(): void
    {
        $state = $this->played(DraftRules::referee(SetupGames::corpus(), self::oncePerTurn()))->state;

        self::assertSame([], $state->resolution->activated, '10.2.13.4: the card left by its cost');
    }

    private function played(Referee $referee): \App\Plugin\OnePieceCardGame\Game\LiveGame
    {
        $game = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);
        [$game, $performers] = CostGames::onField($game, 0, self::PERFORMERS);
        [$game, $queen] = ResolveGames::inHand($game, 0, self::QUEEN);
        $action = 'activate_effect:' . $performers . '=1';
        self::assertContains($action, ResolveGames::ids($game, $referee));

        $asked = ResolveGames::answer($game, $action, $referee);
        self::assertContains($performers, $asked->state->seat(0)->zone(ZoneKind::Trash)->ids(), 'the cost paid');
        self::assertSame(RequestKind::Target, ResolveGames::offerKind($asked, $referee));
        $done = ResolveGames::answer($asked, 'choose_target:' . $queen, $referee);
        if (RequestKind::Choice === ResolveGames::offerKind($done, $referee)) { // the Queen's own [On Play] cost
            $done = ResolveGames::answer($done, 'decline_effect', $referee);
        }

        self::assertContains($queen, $done->state->seat(0)->zone(ZoneKind::Character)->ids());
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes($referee->replay($done->log)));

        return $done;
    }

    /** OP17-061's `[Activate: Main]` with a `[Once Per Turn]` restriction added; every other artefact as compiled. */
    private static function oncePerTurn(): CompiledTexts
    {
        return new class () implements CompiledTexts {
            private ArtefactFiles $files;

            public function __construct()
            {
                $this->files = new ArtefactFiles();
            }

            public function windows(string $number): array
            {
                return $this->files->windows($number);
            }

            public function effects(string $number): array
            {
                return array_map(static function (CompiledEffect $effect): CompiledEffect {
                    if ('OP17-061' !== $effect->number || 't1' !== $effect->id()) {
                        return $effect;
                    }
                    $data = $effect->node->data;
                    $data['restrictions'] = [['keyword' => 'once_per_turn', 'value' => null]];

                    return new CompiledEffect($effect->number, $effect->section, new Node($data));
                }, $this->files->effects($number));
            }
        };
    }
}
