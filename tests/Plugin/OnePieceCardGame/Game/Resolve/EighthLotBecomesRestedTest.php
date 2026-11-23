<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\RestedEvents;
use App\Plugin\OnePieceCardGame\Game\Resolve\WindowEvents;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.25, point 3 — « When this Character becomes rested » (8.1.3.1.1, `RestedEvents`), opened at the
 * declaration of an attack and by an effect that rests it, its cause read — on REAL cards and their REAL artefacts.
 */
final class EighthLotBecomesRestedTest extends TestCase
{
    private const string RESTS = 'OP14-032'; // [Your Turn] When this Character becomes rested, rest up to 1 …
    private const string BY_CHARACTER = 'OP14-070'; // When this Character becomes rested by your opponent's Character's
    private const string SMALL = 'OP01-098';     // a Character of cost 1

    /**
     * OP14-032 attacks: the declaration rests it, its window opens with the attack's effects (7.1.1.3), and rests the
     * opponent's active Character of cost 1; the game replays to the same bytes.
     */
    public function test_the_declaration_of_an_attack_opens_it(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $attacker] = FieldGames::place($game, 0, self::RESTS);
        [$game, $victim] = FieldGames::place($game, 1, self::SMALL);

        $declared = PlayGames::answer($game, 'declare_attack:' . $attacker);
        $aimed = ResolveGames::answer($declared, 'attack_target:s1-c00');

        self::assertSame(RequestKind::Target, ResolveGames::offerKind($aimed));
        self::assertContains('choose_target:' . $victim, ResolveGames::ids($aimed));
        $done = ResolveGames::answer($aimed, 'choose_target:' . $victim);
        $rested = array_values(array_filter(
            $done->state->seat(1)->zone(ZoneKind::Character)->cards,
            static fn ($card): bool => $card->id === $victim,
        ));
        self::assertSame(Orientation::Rested, $rested[0]->orientation ?? null);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * Between two states: OP14-070 rested by an effect of the opponent's Character opens; by its own player's effect,
     * or by the opponent's Leader's, it does not. OP14-032 opens whatever rests it.
     */
    public function test_an_effect_that_rests_it_and_the_cause(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $guarded] = FieldGames::place($game, 0, self::BY_CHARACTER);
        [$game, $plain] = FieldGames::place($game, 0, self::RESTS);
        [$game, $theirs] = FieldGames::place($game, 1, self::SMALL);
        $before = $game->state;
        $after = self::rested($before, [$guarded, $plain]);
        $events = new RestedEvents(new ArtefactFiles(), SetupGames::corpus());

        self::assertSame([$guarded, $plain], self::cards($events->between($before, $after, 1, $theirs)));
        self::assertSame([$plain], self::cards($events->between($before, $after, 0, $guarded)));
        self::assertSame([$plain], self::cards($events->between($before, $after, 1, 's1-c00')));
        self::assertSame([], $events->between($after, $after, 1, $theirs), 'already rested: no event');
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_window_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach (['OP14-027', 'OP14-028', self::RESTS, 'OP14-035', self::BY_CHARACTER, 'OP14-119'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
        $window = (new ArtefactFiles())->effects(self::RESTS)[0]->node->nodes('windows')[0];
        self::assertNull(WindowEvents::gap($window));
    }

    /** @param list<string> $ids the Characters of seat 0 turned rested */
    private static function rested(GameState $state, array $ids): GameState
    {
        $side = $state->seat(0);
        $cards = array_map(
            static fn ($card) => in_array($card->id, $ids, true) ? $card->withOrientation(Orientation::Rested) : $card,
            $side->zone(ZoneKind::Character)->cards,
        );

        return $state->withSeat($side->withZone(new CardZone(
            ZoneKind::Character,
            $cards,
        )));
    }

    /**
     * @param list<QueuedEffect> $opened
     *
     * @return list<string>
     */
    private static function cards(array $opened): array
    {
        return array_map(static fn (QueuedEffect $queued): string => $queued->card, $opened);
    }
}
