<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.23, point 1 — the `when` events that say where a card leaves from (`Resolve/ZoneEventForms`), opened by
 * `Resolve/ZoneEvents` wherever the card leaves, on REAL cards and their REAL artefacts.
 */
final class ZoneEventsTest extends TestCase
{
    private const string HANCOCK = 'OP07-038'; // Leader: [Your Turn] … can be activated when a Character is removed …
    private const string RAKUYO = 'OP17-016';  // [On Play] K.O. up to 2 of your opponent's Characters with 2000 base …
    private const string WEAK = 'EB01-017';    // [Blocker], 2000 power
    private const string JINBE = 'OP14-045';   // When a card is trashed from your hand by an effect, … gains [Rush] …
    private const string DRAWER = 'EB04-027';  // [On Play] Draw 2 cards and trash 1 card from your hand.
    private const string LUFFY = 'OP11-041';   // Leader: [Your Turn] … can be activated when a card is removed from … Life
    private const string LIFE_TRASHER = 'OP09-107'; // [On Play] If … 3 or more Life cards, trash up to 1 … their Life
    private const string WAITER = 'OP18-060';  // [Once Per Turn] When a Character is played from your trash, draw 2 …
    private const string RAISER = 'OP08-090';  // [On Play] Play up to 1 {SMILE} type Character card … from your trash.
    private const string SMILE = 'OP01-104';   // {SMILE} type, cost 2
    private const string SANJI = 'OP02-026';   // Leader: When you play a Character with no base effect from your hand …
    private const string VANILLA = 'EB01-018'; // no text

    /** OP07-038 — a Character K.O.'d by the effect of the Leader's player: its declared window asks its player. */
    public function test_a_character_removed_by_your_effect_opens_the_window(): void
    {
        $game = self::removing();
        $leader = $game->state->seat(0)->zone(ZoneKind::Leader)->cards[0]->id;

        self::assertSame([RequestKind::Choice, 0, [$leader]], [ResolveGames::offerKind($game),
            $game->state->pending?->seat, $game->state->pending?->about]);
        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes(SetupGames::referee()->replay($game->log)));
    }

    /** OP14-045 — a card trashed from the hand by an effect: the Character gains [Rush], its effect executed. */
    public function test_a_card_trashed_from_the_hand_by_an_effect_opens_the_window(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $jinbe] = FieldGames::place($game, 0, self::JINBE);
        [$game, $card] = ResolveGames::inHand($game, 0, self::DRAWER);

        $done = PlayGames::effectAnswers(ResolveGames::play($game, $card));

        self::assertContains([$jinbe, EffectOutcome::EXECUTED], self::outcomes($done));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** OP11-041 — a card of the opponent's Life trashed by an effect: the Leader's declared window asks its player. */
    public function test_a_card_removed_from_a_life_opens_the_window(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        $game = self::leader($game, 0, self::LUFFY);
        $leader = $game->state->seat(0)->zone(ZoneKind::Leader)->cards[0]->id;
        [$game, $card] = ResolveGames::inHand($game, 0, self::LIFE_TRASHER);
        $life = $game->state->seat(1)->zone(ZoneKind::Life)->count();
        self::assertGreaterThanOrEqual(3, $life);

        $asked = ResolveGames::play($game, $card);
        while (RequestKind::Target === ResolveGames::offerKind($asked)) {
            $asked = ResolveGames::answer($asked, ResolveGames::ids($asked)[1] ?? ResolveGames::ids($asked)[0]);
        }

        self::assertSame($life - 1, $asked->state->seat(1)->zone(ZoneKind::Life)->count());
        self::assertSame([RequestKind::Choice, 0, [$leader]], [ResolveGames::offerKind($asked),
            $asked->state->pending?->seat, $asked->state->pending?->about]);
    }

    /** OP18-060 — a Character played from the trash by an effect opens it; one played from the hand does not. */
    public function test_a_character_played_from_your_trash_opens_the_window(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game] = FieldGames::place($game, 0, self::WAITER);
        [$game, $smile] = self::trashed($game, 0, self::SMILE);
        [$game, $card] = ResolveGames::inHand($game, 0, self::RAISER);

        $asked = ResolveGames::play($game, $card);
        self::assertContains('choose_target:' . $smile, ResolveGames::ids($asked));
        $done = PlayGames::effectAnswers(ResolveGames::answer($asked, 'choose_target:' . $smile));

        self::assertContains($smile, $done->state->seat(0)->zone(ZoneKind::Character)->ids());
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();
        self::assertSame($hand - 1 + 2 - 1, $done->state->seat(0)->zone(ZoneKind::Hand)->count(), 'draw 2, trash 1');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));

        [$fromHand, $other] = ResolveGames::inHand($game, 0, self::SMILE);
        $played = PlayGames::effectAnswers(ResolveGames::play($fromHand, $other));
        self::assertSame($hand - 1, $played->state->seat(0)->zone(ZoneKind::Hand)->count(), 'from the hand: nothing');
    }

    /**
     * OP02-026 — a Character with no base effect played from the hand (4.9.2, `CardFilters#sans-effet-de-base`): two
     * DON!! set active again; one with a text opens nothing.
     */
    public function test_a_character_with_no_base_effect_played_from_your_hand_opens_the_window(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        $game = ResolveGames::keep(self::leader($game, 0, self::SANJI), 0, 'character', 0);
        [$plain, $vanilla] = ResolveGames::inHand($game, 0, self::VANILLA);
        [$texted, $other] = ResolveGames::inHand($game, 0, self::SMILE);

        $asked = ResolveGames::play($plain, $vanilla);
        self::assertSame(RequestKind::Target, ResolveGames::offerKind($asked));
        $two = ResolveGames::ids($asked)[2] ?? '';
        self::assertSame(2, substr_count($two, ',') + 1, 'up to 2 of the DON!! rested');
        $done = PlayGames::effectAnswers(ResolveGames::answer($asked, $two));
        $none = PlayGames::effectAnswers(ResolveGames::play($texted, $other));

        $active = static fn (LiveGame $g): int => count($g->state->seat(0)->donsIn(DonState::Active));
        self::assertSame($active($game) - 5 + 2, $active($done), 'cost 5 paid, two set active again');
        self::assertSame($active($game) - 2, $active($none), 'cost 2 paid, nothing more');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_events_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        $numbers = [self::HANCOCK, 'OP08-046', 'OP09-080', 'OP13-078', 'OP16-041', self::JINBE, 'OP14-049',
            'OP08-105', self::LUFFY, self::WAITER, 'OP14-041', self::SANJI,
            'EB03-003', 'OP02-045'];
        foreach ($numbers as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /** Seat 0, its Leader OP07-038, plays OP17-016 and K.O.s seat 1's 2000 Character. */
    private static function removing(): LiveGame
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        $game = self::leader($game, 0, self::HANCOCK);
        [$game, $weak] = FieldGames::place($game, 1, self::WEAK);
        [$game, $card] = ResolveGames::inHand($game, 0, self::RAKUYO);

        $asked = ResolveGames::play($game, $card);
        $chosen = array_values(array_filter(
            ResolveGames::ids($asked),
            static fn (string $id): bool => str_contains($id, $weak),
        ));

        return ResolveGames::answer($asked, $chosen[0]);
    }

    /**
     * The first card of `$seat`'s hand becomes `$number`, on top of its trash.
     *
     * @return array{0: LiveGame, 1: string}
     */
    private static function trashed(LiveGame $game, int $seat, string $number): array
    {
        $id = $game->state->seat($seat)->zone(ZoneKind::Hand)->cards[0]->id;
        $game = PlayGames::arranged($game, $seat, static function (array $data) use ($number): array {
            $card = array_shift($data['zones']['hand']);
            array_unshift($data['zones']['trash'], ['id' => $card['id'], 'card' => $number, 'arrived' => 1]);

            return $data;
        });

        return [$game, $id];
    }

    /** @return list<array{0: string, 1: string}> each outcome's card and status */
    private static function outcomes(LiveGame $game): array
    {
        return array_map(
            static fn (EffectOutcome $outcome): array => [$outcome->card, $outcome->status],
            $game->state->resolution->outcomes,
        );
    }

    /** `$seat`'s Leader becomes `$number` (the identity stays). */
    private static function leader(LiveGame $game, int $seat, string $number): LiveGame
    {
        return PlayGames::arranged($game, $seat, static function (array $data) use ($number): array {
            $data['zones']['leader'][0]['card'] = $number;

            return $data;
        });
    }
}
