<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPart;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPlan;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Resolve\PlayerProhibitions;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.27, point 3 — a prohibition moves nothing (`PlayerProhibitions#les-formes`): « you cannot play Character
 * cards during this turn », « you cannot add Life cards to your hand using your own effects during this turn », on
 * REAL cards — and the FAQ answers they follow.
 */
final class PlayerProhibitionsTest extends TestCase
{
    private const string KINEMON = 'OP14-024';  // [On Play] Set up to 3 … DON!! … Then, you cannot play Character cards …
    private const string ALVIDA = 'EB05-021';   // [On Play] Draw 2 … play up to 1 {Cross Guild} … Then, you cannot …
    private const string NEWGATE = 'OP02-004';  // [On Play] … Then, you cannot add Life cards to your hand …
    private const string LIFE_TO_HAND = 'OP02-001'; // [End of Your Turn] Add 1 card from the top of your Life …

    /**
     * OP14-024 played: once its [On Play] resolved, no Character card of the hand is offered, whatever its cost; the
     * prohibition is on the PLAYER and ends with the turn. The game replays to the byte.
     */
    public function test_no_character_is_played_after_the_prohibition(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $kinemon] = ResolveGames::inHand($game, 0, self::KINEMON);
        self::assertNotSame([], self::characterPlays($game->state, ResolveGames::ids($game)));

        $done = PlayGames::effectAnswers(ResolveGames::play($game, $kinemon));

        self::assertTrue(PlayerProhibitions::forbids($done->state, 0, PlayerProhibitions::PLAY_CHARACTER));
        self::assertFalse(PlayerProhibitions::forbids($done->state, 1, PlayerProhibitions::PLAY_CHARACTER));
        self::assertSame([], self::characterPlays($done->state, ResolveGames::ids($done)));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
        $refused = SetupGames::referee()->answer($done, 0, 'play_card:' . self::characters($done->state)[0]);
        self::assertFalse($refused->verdict->isAccepted());

        $ended = PlayGames::answer($done, 'end_main_phase');
        self::assertFalse(PlayerProhibitions::forbids($ended->state, 0, PlayerProhibitions::PLAY_CHARACTER));
    }

    /** FAQ `qa_op14_eb04` (OP14-020): « can I play Character cards using other effects? » — « No, you cannot ». */
    public function test_no_character_is_played_by_an_effect_either(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        $effect = (new ArtefactFiles())->effects(self::ALVIDA)[0];
        [$draw, $play, $cannot] = $effect->instructions();
        unset($draw);
        $current = new ResolvingEffect(new QueuedEffect(0, 's0-c00', self::ALVIDA, 't0', 'on_play'));
        $verbs = FieldGames::readers()->verbs;

        $state = $verbs->apply($game->state, $current, $cannot, []);

        self::assertTrue(PlayerProhibitions::forbids($state, 0, PlayerProhibitions::PLAY_CHARACTER));
        self::assertSame([], $verbs->pick($state, $current, $play)->candidates);
    }

    /**
     * OP02-004 — its own effects add no Life card to its player's hand: neither an instruction nor a cost (FAQ
     * `qa_op02`: « The effect cannot be activated because that activation cost cannot be paid »); the opponent's
     * effects are not concerned.
     */
    public function test_no_life_card_is_added_by_ones_own_effects(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        $cannot = (new ArtefactFiles())->effects(self::NEWGATE)[0]->instructions()[1];
        $add = (new ArtefactFiles())->effects(self::LIFE_TO_HAND)[0]->instructions()[0];
        $mine = new ResolvingEffect(new QueuedEffect(0, 's0-c00', self::NEWGATE, 't0', 'on_play'));
        $theirs = new ResolvingEffect(new QueuedEffect(1, 's1-c00', self::LIFE_TO_HAND, 't0', 'end_of_your_turn'));
        $verbs = FieldGames::readers()->verbs;
        $cost = new CostPart(CostPart::LIFE_TO_HAND, 1, $add->node('target'));
        $plan = new CostPlan(SetupGames::corpus(), FieldGames::readers()->filters);
        self::assertTrue($plan->payable($game->state, 0, 's0-c00', [$cost]));

        $state = $verbs->apply($game->state, $mine, $cannot, []);

        self::assertTrue(PlayerProhibitions::forbids($state, 0, PlayerProhibitions::ADD_LIFE));
        self::assertSame([], $verbs->pick($state, $mine, $add)->candidates);
        self::assertNotSame([], $verbs->pick($state, $theirs, $add)->candidates);
        self::assertFalse($plan->payable($state, 0, 's0-c00', [$cost]));
        self::assertTrue($plan->payable($state, 1, 's1-c00', [$cost]));
    }

    /** The prohibitions read in full; the ones filtered by a base cost stay a gap of the engine, named. */
    public function test_the_cards_of_the_form(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach ([self::KINEMON, 'OP14-020', 'OP02-023'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
        foreach (['OP12-030', 'OP13-023', 'OP13-118'] as $number) {
            $remainders = $coverage->card($number)->remainders;
            self::assertSame('moteur', $remainders[0]->cause, $number);
            self::assertStringContainsString('interdiction faite au joueur', $remainders[0]->missing, $number);
        }
    }

    /**
     * @param list<string> $ids
     *
     * @return list<string>
     */
    private static function characterPlays(GameState $state, array $ids): array
    {
        $characters = self::characters($state);

        return array_values(array_filter(
            $ids,
            static fn (string $id): bool => in_array(substr($id, strlen('play_card:')), $characters, true),
        ));
    }

    /** @return list<string> the Character cards of seat 0's hand */
    private static function characters(GameState $state): array
    {
        $corpus = SetupGames::corpus();
        $cards = array_filter(
            $state->seat(0)->zone(ZoneKind::Hand)->cards,
            static fn ($card): bool => OnePieceCardCategory::Character === $corpus->card($card->cardNumber)->category,
        );

        return array_values(array_map(static fn ($card): string => $card->id, $cards));
    }
}
