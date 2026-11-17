<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Play\PlayedEvents;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Cost\CostGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.11, seconde tranche — the family 5 of schema 1.7, on Koala's Leader (OP12-081, seat 1) and REAL cards of
 * the lists played by seat 0 (Kaido's list): « [Once Per Turn] This effect can be activated when your opponent plays a
 * Character with a base cost of 8 or more, or when your opponent plays a Character using a Character's effect. Your
 * opponent adds 1 card from the top of their Life cards to their hand. »
 *
 * - a window `when` on « plays a Character » (3.7.3: « jouée » = placed in the Character area), opened by `Placement`;
 * - two events linked by `or`: either opens it, both holding for one card is ONE opening (8.1.3.1);
 * - `Cause.of`: « using a Character's effect » — the card whose effect plays it is a Character card (2.2.2, 8.1.1),
 *   judged by its printed category wherever it is; an Event or a Leader is no Character;
 * - the declared window (ADR 0257): a `choice` to Koala's player; done, the opponent's top Life card goes to their
 *   hand (3.10.2), and `[Once Per Turn]` is spent.
 */
final class PlayWindowTest extends TestCase
{
    private const string KOALA = 'OP12-081';
    private const string NEWGATE = 'OP16-003';  // Character, cost 8, [On Play] « You may reveal 2 … »
    private const string CURIEL = 'OP16-004';   // Character, cost 7, no text
    private const string RIPLEY = 'EB05-047';   // Character, cost 4, « gains +12 cost », [On Play] plays cost ≤ 2
    private const string USOPP = 'OP17-080';    // Character, cost 2
    private const string PERFORMERS = 'OP17-061'; // Character, [Activate: Main] « … play up to 1 [Queen] … »
    private const string QUEEN = 'OP17-065';    // Character, cost 9
    private const string NOJIKO = 'EB05-057';   // Character, cost 2, a [Trigger]
    private const string OLVIA = 'EB05-056';    // Character, cost 1, « [Trigger] Play this card. »
    private const string FRIGHTEN = 'OP14-118'; // Event, « [Trigger] Play up to 1 Character card … »
    private const string TEACH_ST = 'ST27-003'; // Character, « [On K.O.] Play up to 1 … from your trash rested. »
    private const string TEACH_LEADER = 'OP09-081'; // a Leader

    public function test_a_character_of_base_cost_8_played_from_the_hand_opens_the_window_koala_is_asked(): void
    {
        [$game, $newgate] = self::board(self::NEWGATE);
        $life = $game->state->seat(0)->zone(ZoneKind::Life)->ids();

        $asked = self::toKoala(ResolveGames::play($game, $newgate));

        self::assertSame([RequestKind::Choice, 1, ['s1-c00']], [$asked->state->pending?->kind,
            $asked->state->pending?->seat, $asked->state->pending?->about]);
        self::assertSame(['apply_effect', 'decline_effect'], ResolveGames::ids($asked));
        $done = self::untilMain(ResolveGames::answer($asked, 'apply_effect'));
        self::assertSame([['s1-c00', 't1', EffectOutcome::EXECUTED, null]], self::koala($done));
        self::assertSame(array_slice($life, 1), $done->state->seat(0)->zone(ZoneKind::Life)->ids(), '3.10.2: the top');
        self::assertContains($life[0], $done->state->seat(0)->zone(ZoneKind::Hand)->ids(), 'to their hand');
        self::assertSame([['card' => 's1-c00', 'effect' => 't1']], $done->state->resolution->activated);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    public function test_declined_the_life_stays_and_the_once_per_turn_is_not_spent(): void
    {
        [$game, $newgate] = self::board(self::NEWGATE);
        $life = $game->state->seat(0)->zone(ZoneKind::Life)->ids();

        $asked = self::toKoala(ResolveGames::play($game, $newgate));
        $declined = self::untilMain(ResolveGames::answer($asked, 'decline_effect'));

        self::assertSame([['s1-c00', 't1', EffectOutcome::NOT_ACTIVATED, '8.1.2']], self::koala($declined));
        self::assertSame($life, $declined->state->seat(0)->zone(ZoneKind::Life)->ids());
        self::assertSame([], $declined->state->resolution->activated, '10.2.13.1: a declined effect is not spent');
    }

    public function test_a_character_of_cost_7_played_from_the_hand_opens_nothing(): void
    {
        [$game, $curiel] = self::board(self::CURIEL);

        $played = ResolveGames::play($game, $curiel);

        self::assertSame([RequestKind::Main, 0], [$played->state->pending?->kind, $played->state->pending?->seat]);
        self::assertSame([], self::koala($played));
    }

    /**
     * Ripley (cost 4, « This Character gains +12 cost »: 16 on the field) opens nothing when played from the hand — the
     * BASE cost is read (4.9.2), not the current one; its [On Play] plays Usopp (cost 2) from the trash: a Character
     * played by a Character's effect, which opens the window.
     */
    public function test_a_character_played_by_a_characters_effect_opens_the_window_and_the_base_cost_is_read(): void
    {
        [$game, $ripley] = self::board(self::RIPLEY);
        [$game, $usopp] = self::inTrash($game, 0, self::USOPP);

        $played = ResolveGames::play($game, $ripley);
        self::assertSame([], self::koala($played), 'base cost 4, current 16: c0 does not hold');
        $asked = self::toKoala(self::ripleyPlays($played, $usopp));

        self::assertContains($usopp, $asked->state->seat(0)->zone(ZoneKind::Character)->ids());
        self::assertSame([RequestKind::Choice, 1, ['s1-c00']], [$asked->state->pending?->kind,
            $asked->state->pending?->seat, $asked->state->pending?->about]);
        $done = self::untilMain(ResolveGames::answer($asked, 'apply_effect'));
        self::assertSame([['s1-c00', 't1', EffectOutcome::EXECUTED, null]], self::koala($done));
    }

    /** Queen (base cost 9) played by the effect of Lead Performers, a Character: both events hold, ONE opening. */
    public function test_both_events_holding_for_one_card_open_the_window_once(): void
    {
        [$game, $performers] = self::board(self::PERFORMERS, true);
        [$game, $queen] = ResolveGames::inHand($game, 0, self::QUEEN);

        $activated = ResolveGames::answer($game, 'activate_effect:' . $performers . '=1');
        $activated = self::answered($activated, 'choose_target:' . $queen);
        $asked = self::toKoala($activated);

        self::assertContains($queen, $asked->state->seat(0)->zone(ZoneKind::Character)->ids());
        $queued = array_filter(
            [...$asked->state->resolution->queue, ...array_filter([$asked->state->resolution->current?->effect])],
            static fn (QueuedEffect $effect): bool => self::KOALA === $effect->number,
        );
        self::assertCount(1, $queued, '8.1.3.1: one event, one activation');
        $done = self::untilMain(ResolveGames::answer($asked, 'apply_effect'));
        self::assertSame([['s1-c00', 't1', EffectOutcome::EXECUTED, null]], self::koala($done));
    }

    /**
     * « using a Character's effect », judged by the printed CATEGORY of the card whose effect plays it (2.2.2, 8.1.1):
     * a Character on the field, the [Trigger] of a Character card (in no zone, 10.1.5.3), the [On K.O.] of a Character
     * in the trash (10.2.17.2) open the window; the [Trigger] of an Event, a Leader's effect, the action do not.
     */
    public function test_the_cause_is_a_character_by_its_category_wherever_it_is(): void
    {
        [$game, $nojiko] = CostGames::onField(self::koalaGame(), 0, self::NOJIKO);
        $readers = FieldGames::readers();
        $events = new PlayedEvents(new ArtefactFiles(), SetupGames::corpus(), $readers->filters);
        $opened = static fn (?string $cause): int => count($events->opened($game->state, 0, $nojiko, $cause));

        self::assertSame(1, $opened(self::RIPLEY), 'a Character on the field');
        self::assertSame(1, $opened(self::OLVIA), 'the [Trigger] of a Character card');
        self::assertSame(1, $opened(self::TEACH_ST), 'the [On K.O.] of a Character in the trash');
        self::assertSame(0, $opened(self::FRIGHTEN), 'the [Trigger] of an Event');
        self::assertSame(0, $opened(self::TEACH_LEADER), 'a Leader\'s effect');
        self::assertSame(0, $opened(null), 'the action of 6.5.3: no cause');
        self::assertSame(0, count($events->opened($game->state, 1, 's1-c00', self::RIPLEY)), 'not a Character played');
    }

    /** Kaido's list (seat 0) against Koala's (seat 1), turn 5, seat 0 asked `main` with all ten DON!! active. */
    private static function koalaGame(): LiveGame
    {
        return FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::KOALA), 0);
    }

    /** @return array{0: LiveGame, 1: string} the game and the card `$number`, in seat 0's hand or on its field */
    private static function board(string $number, bool $onField = false): array
    {
        $game = self::koalaGame();

        return $onField ? CostGames::onField($game, 0, $number) : ResolveGames::inHand($game, 0, $number);
    }

    /**
     * The last card of `$seat`'s hand becomes `$number` and goes on top of its trash.
     *
     * @return array{0: LiveGame, 1: string}
     */
    private static function inTrash(LiveGame $game, int $seat, string $number): array
    {
        $hand = $game->state->seat($seat)->zone(ZoneKind::Hand)->cards;
        $id = $hand[count($hand) - 1]->id;
        $game = PlayGames::arranged($game, $seat, static function (array $data) use ($number): array {
            $card = array_pop($data['zones']['hand']);
            unset($card['state'], $card['faceUp']);
            array_unshift($data['zones']['trash'], ['card' => $number] + $card);

            return $data;
        });

        return [$game, $id];
    }

    /** Ripley's [On Play]: its « You may » cost paid (the first card of the hand trashed), then Usopp chosen. */
    private static function ripleyPlays(LiveGame $game, string $usopp): LiveGame
    {
        $game = ResolveGames::answer($game, 'apply_effect');
        $first = $game->state->seat(0)->zone(ZoneKind::Hand)->ids()[0];
        $game = self::answered($game, 'choose_target:' . $first);
        if (RequestKind::Pay === ResolveGames::offerKind($game)) {
            $game = ResolveGames::answer($game, 'pay_cost');
        }

        return self::answered($game, 'choose_target:' . $usopp);
    }

    /** `$id` answered if it is offered; the game unchanged otherwise (a single choice taken without a request). */
    private static function answered(LiveGame $game, string $id): LiveGame
    {
        return in_array($id, ResolveGames::ids($game), true) ? ResolveGames::answer($game, $id) : $game;
    }

    /** Seat 0's own requests refused until Koala's player is asked. */
    private static function toKoala(LiveGame $game): LiveGame
    {
        while (0 === $game->state->pending?->seat && RequestKind::Main !== $game->state->pending->kind) {
            $ids = ResolveGames::ids($game);
            $refusal = array_values(array_filter($ids, static fn (string $id): bool => str_starts_with($id, 'decline')
                || 'choose_nothing' === $id))[0] ?? $ids[0];
            $game = ResolveGames::answer($game, $refusal);
        }

        return $game;
    }

    /** What follows Koala's answer, refused, until seat 0's Main phase is asked again. */
    private static function untilMain(LiveGame $game): LiveGame
    {
        return self::toKoala($game);
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: string|null}> Koala's outcomes of the last fact */
    private static function koala(LiveGame $game): array
    {
        return array_map(
            static fn (EffectOutcome $outcome): array => [$outcome->card, $outcome->effect, $outcome->status,
                $outcome->missing],
            array_values(array_filter(
                $game->state->resolution->outcomes,
                static fn (EffectOutcome $outcome): bool => self::KOALA === $outcome->number,
            )),
        );
    }
}
