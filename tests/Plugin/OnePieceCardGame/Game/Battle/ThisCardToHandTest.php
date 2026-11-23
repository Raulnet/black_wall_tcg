<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.27, point 2 — « add this card to your hand » (`ThisCardToHand#cette-carte`): the card itself, from the
 * zone where it is — no zone during its `[Trigger]`, the trash during its `[On K.O.]` — on REAL cards.
 */
final class ThisCardToHandTest extends TestCase
{
    private const string SHOCK = 'OP12-113'; // [Trigger] K.O. up to 1 of … cost of 1 or less and add this card to …
    private const string HAWKINS = 'P-071';  // [On K.O.] You may add this Character card to your hand.

    /**
     * 10.1.5.3 « sauf indication contraire » — the [Trigger] revealed resolves with its card in no zone, and the card
     * goes to its owner's HAND, not to the trash; the game replays to the byte.
     */
    public function test_a_trigger_adds_its_own_card_to_the_hand(): void
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);
        $defender = 1 - $attacker;
        $game = BattleGames::withoutCounters($game, $defender);
        $game = PlayGames::arranged($game, $defender, static function (array $data): array {
            $data['zones']['life'][0]['card'] = self::SHOCK;

            return $data;
        });
        $card = $game->state->seat($defender)->zone(ZoneKind::Life)->ids()[0];

        $asked = self::attack($game, $attacker, sprintf('s%d-c00', $defender));
        self::assertSame(RequestKind::Trigger, $asked->state->pending?->kind);
        $done = PlayGames::effectAnswers(PlayGames::answer($asked, 'reveal_trigger:' . $card));

        $side = $done->state->seat($defender);
        self::assertContains($card, $side->zone(ZoneKind::Hand)->ids());
        self::assertNotContains($card, $side->zone(ZoneKind::Trash)->ids());
        self::assertSame([], $done->state->resolution->outside);
        self::assertSame([], GameStateInvariants::violations($done->state));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** 10.2.17.1 — the [On K.O.] resolves from the trash: the card itself goes from the trash to the hand. */
    public function test_an_on_ko_adds_its_own_card_from_the_trash(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        $game = PlayGames::arranged($game, 0, static function (array $data): array {
            $card = array_shift($data['zones']['hand']);
            unset($card['state'], $card['faceUp']);
            array_unshift($data['zones']['trash'], ['card' => self::HAWKINS] + $card);

            return $data;
        });
        $card = $game->state->seat(0)->zone(ZoneKind::Trash)->ids()[0];
        $effect = (new ArtefactFiles())->effects(self::HAWKINS)[0];
        $instruction = $effect->instructions()[0];
        $current = new ResolvingEffect(new QueuedEffect(0, $card, self::HAWKINS, $effect->id(), 'on_ko'));
        $verbs = FieldGames::readers()->verbs;

        self::assertSame([$card], $verbs->pick($game->state, $current, $instruction)->candidates);
        $state = $verbs->apply($game->state, $current, $instruction, [$card]);

        self::assertContains($card, $state->seat(0)->zone(ZoneKind::Hand)->ids());
        self::assertNotContains($card, $state->seat(0)->zone(ZoneKind::Trash)->ids());
        self::assertSame([], GameStateInvariants::violations($state));
    }

    /** The eight cards of the form show no `ast` gap on the `add` any more; three are read in full. */
    public function test_the_cards_of_the_form(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach (['OP07-102', 'OP07-103', 'OP12-109', self::SHOCK, self::HAWKINS, 'ST09-002', 'ST09-009',
            'ST20-003'] as $number) {
            foreach ($coverage->card($number)->remainders as $remainder) {
                self::assertStringNotContainsString('`from` absent', $remainder->missing, $number);
            }
        }
        self::assertSame([], $coverage->card(self::HAWKINS)->remainders);
    }

    private static function attack(LiveGame $game, int $seat, string $target): LiveGame
    {
        $declared = PlayGames::answer($game, 'declare_attack:' . sprintf('s%d-c00', $seat));

        return BattleGames::leaderActionDeclined(PlayGames::answer($declared, 'attack_target:' . $target));
    }
}
