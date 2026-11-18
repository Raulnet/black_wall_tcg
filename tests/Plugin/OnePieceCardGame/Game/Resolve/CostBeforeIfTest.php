<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Cost\CostGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.14, ADR 0264 — an effect that prints a cost before its two points and a « si » after: the cost is ALWAYS
 * proposed, whatever the condition, and the « si » is read AFTER the cost, on the state the cost produced; declined,
 * the effect is not activated even when the « si » already holds (8.3.1.4). On REAL cards of the decks. An effect with
 * no cost whose head « si » is false stays not proposed (ADR 0263): `HeadConditionTest`, `FixedValueTest` (OP16-058),
 * `OnlyCharactersTest` (OP16-022); OP17-063 on the field since an earlier turn is in `SecondSliceTest`.
 */
final class CostBeforeIfTest extends TestCase
{
    private const string YAMATO = 'EB05-046'; // « [On Your Opponent's Attack] You may trash 1 card from your hand: If
    // you have 10 or more cards in your trash, your Leader's base power becomes 7000 during this turn. »
    private const string KONG_GUN = 'OP17-098'; // « [Main] You may rest 6 of your DON!! cards: If there is a
    // Character with a cost of 12 or more, K.O. up to 2 of your opponent's Characters with a cost of 6 or less. »
    private const string QUEEN = 'EB04-032'; // « [Activate: Main] [Once Per Turn] You may rest 2 of your DON!!
    // cards: If your Leader has the {Animal Kingdom Pirates} type, add up to 1 DON!! card … and rest it. »
    private const string PERFORMERS = 'OP17-061'; // « [On Play] DON!! −1: If your Leader has the {Animal Kingdom
    // Pirates} type, add up to 1 card from the top of your deck to the top of your Life cards. »

    /** @return iterable<string, array{0: int, 1: int}> the trash before the cost, the Leader's base power after it */
    public static function trashes(): iterable
    {
        yield '8 cards: 9 after the cost, the « si » false' => [8, 5000];
        yield '9 cards: 10 after the cost, the « si » made true BY the cost' => [9, 7000];
        yield '10 cards: 11 after the cost' => [10, 7000];
    }

    /** EB05-046 at the three bounds: the cost proposed, paid, the « si » read on the trash the cost made. */
    #[DataProvider('trashes')]
    public function test_the_if_is_read_after_the_cost(int $trash, int $power): void
    {
        [$asked, $yamato] = self::yamatoAsked($trash);
        $hand = $asked->state->seat(1)->zone(ZoneKind::Hand)->count();

        $paid = self::paid($asked);

        self::assertCount($trash + 1, $paid->state->seat(1)->zone(ZoneKind::Trash)->cards, 'the cost stays paid');
        self::assertSame($hand - 1, $paid->state->seat(1)->zone(ZoneKind::Hand)->count());
        self::assertSame($power, self::leaderBase($paid));
        self::assertSame([EffectOutcome::EXECUTED, null], self::outcome($paid, $yamato));
        self::assertSame(SetupGames::bytes($paid->state), SetupGames::bytes(SetupGames::referee()->replay($paid->log)));
    }

    /**
     * EB05-046 with 12 cards in the trash — the « si » already holds: the cost declined, the effect is not activated
     * (8.3.1.4, ADR 0264: no effect « for free »); paid, the Leader's base power becomes 7000.
     */
    public function test_a_declined_cost_gives_nothing_even_when_the_if_already_holds(): void
    {
        [$asked, $yamato] = self::yamatoAsked(12);

        $declined = ResolveGames::answer($asked, 'decline_effect');
        self::assertSame(5000, self::leaderBase($declined));
        self::assertCount(12, $declined->state->seat(1)->zone(ZoneKind::Trash)->cards);
        self::assertSame([EffectOutcome::NOT_ACTIVATED, '8.3.1.4'], self::outcome($declined, $yamato));

        $paid = self::paid($asked);
        self::assertSame(7000, self::leaderBase($paid));
        self::assertCount(13, $paid->state->seat(1)->zone(ZoneKind::Trash)->cards);
    }

    /**
     * OP17-098, no Character of cost 12 or more: its `[Main]` prints a cost of its own before its « si », so the Event
     * is offered (ADR 0264) — before, not (ADR 0263); played, the six DON!! asked, rested, and nothing is K.O.'d.
     */
    public function test_an_event_main_with_its_own_cost_is_offered_whatever_the_if(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        $game = PlayGames::arranged($game, 0, static function (array $data): array {
            foreach (array_keys($data['don']) as $index) {
                $data['don'][$index] = ['id' => $data['don'][$index]['id'], 'state' => 'active'];
            }

            return $data;
        });
        [$game, $theirs] = CostGames::onField($game, 1, 'EB04-018'); // cost 4: a target, were the « si » true
        [$game, $event] = ResolveGames::inHand($game, 0, self::KONG_GUN);
        self::assertContains('play_card:' . $event, ResolveGames::ids($game));

        $asked = ResolveGames::play($game, $event);
        self::assertSame([RequestKind::Choice, [$event]], [$asked->state->pending?->kind,
            $asked->state->pending?->about]);
        $active = count($asked->state->seat(0)->donsIn(DonState::Active));
        $paid = ResolveGames::answer($asked, 'apply_effect');
        if (RequestKind::Pay === ResolveGames::offerKind($paid)) {
            $paid = ResolveGames::answer($paid, 'pay_cost');
        }

        self::assertCount($active - 6, $paid->state->seat(0)->donsIn(DonState::Active), 'rest 6, paid');
        self::assertContains($theirs, $paid->state->seat(1)->zone(ZoneKind::Character)->ids(), 'nothing K.O.\'d');
        self::assertSame(RequestKind::Main, $paid->state->pending?->kind);
    }

    /**
     * EB04-032 under Robin's Leader (no {Animal Kingdom Pirates}): offered (ADR 0264), its two DON!! rested, its
     * `[Once Per Turn]` retained — activated, its cost paid, and resolved with nothing to apply (10.2.13.1) — and no
     * DON!! added.
     */
    public function test_once_per_turn_is_spent_when_the_cost_is_paid_and_the_if_is_false(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $queen] = CostGames::onField($game, 0, self::QUEEN);
        $action = 'activate_effect:' . $queen . '=1';
        self::assertContains($action, ResolveGames::ids($game));
        $dons = count($game->state->seat(0)->dons) - count($game->state->seat(0)->donsIn(DonState::Deck));

        $paying = ResolveGames::answer($game, $action);
        $done = RequestKind::Pay === ResolveGames::offerKind($paying)
            ? ResolveGames::answer($paying, 'pay_cost')
            : $paying;

        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame([['card' => $queen, 'effect' => 't1']], $done->state->resolution->activated);
        self::assertNotContains($action, ResolveGames::ids($done), '10.2.13.1: activated and resolved');
        $field = count($done->state->seat(0)->dons) - count($done->state->seat(0)->donsIn(DonState::Deck));
        self::assertSame($dons, $field, 'no DON!! added: the « si » read after the cost, false');
    }

    /**
     * OP17-061 under Robin's Leader: `DON!! −1:` is a cost with no « You may », and the ACTION is optional (ADR 0251) —
     * asked whatever the condition; done, the DON!! is returned and the « si », read after it, adds no Life.
     */
    public function test_a_don_minus_action_is_asked_whatever_the_if(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $card] = ResolveGames::inHand($game, 0, self::PERFORMERS);
        $life = BattleGames::lifeOf($game->state, 0);

        $asked = ResolveGames::play($game, $card);
        self::assertSame([RequestKind::Choice, [$card]], [$asked->state->pending?->kind,
            $asked->state->pending?->about]);
        $inDeck = count($asked->state->seat(0)->donsIn(DonState::Deck));
        $paying = ResolveGames::answer($asked, 'apply_effect');
        $pays = array_values(array_filter(
            ResolveGames::ids($paying),
            static fn (string $id): bool => str_starts_with($id, 'pay_cost'),
        ));
        $done = ResolveGames::answer($paying, $pays[0]);

        self::assertCount($inDeck + 1, $done->state->seat(0)->donsIn(DonState::Deck));
        self::assertSame($life, BattleGames::lifeOf($done->state, 0));
        self::assertSame([EffectOutcome::EXECUTED, null], self::outcome($done, $card));
    }

    /**
     * Robin attacks Teach's Leader at turn 5, Yamato on Teach's field and `$trash` cards in Teach's trash: Yamato's
     * « You may » cost, asked of Teach before the Block step.
     *
     * @return array{0: LiveGame, 1: string}
     */
    private static function yamatoAsked(int $trash): array
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::TEACH);
        [$game, $yamato] = CostGames::onField($game, 1, self::YAMATO);
        $game = PlayGames::arranged($game, 1, static function (array $data) use ($trash): array {
            $all = [...$data['zones']['trash'], ...$data['zones']['deck']];
            foreach ($all as $index => $card) {
                unset($all[$index]['state'], $all[$index]['faceUp']);
            }
            $data['zones']['trash'] = array_slice($all, 0, $trash);
            $data['zones']['deck'] = array_slice($all, $trash);

            return $data;
        });
        $declared = PlayGames::answer($game, 'declare_attack:s0-c00');
        $asked = BattleGames::leaderActionDeclined(PlayGames::answer($declared, 'attack_target:s1-c00'));
        self::assertSame([RequestKind::Choice, 1, [$yamato]], [$asked->state->pending?->kind,
            $asked->state->pending?->seat, $asked->state->pending?->about]);
        self::assertSame(['apply_effect', 'decline_effect'], ResolveGames::ids($asked));
        self::assertCount($trash, $asked->state->seat(1)->zone(ZoneKind::Trash)->cards);

        return [$asked, $yamato];
    }

    /** « Yes »: the first card of the hand chosen through the buffer, and paid. */
    private static function paid(LiveGame $asked): LiveGame
    {
        $game = ResolveGames::answer($asked, 'apply_effect');
        while (!$game->buffer->isEmpty()) {
            $pick = array_values(array_filter(
                ResolveGames::ids($game),
                static fn (string $id): bool => str_starts_with($id, 'pay_cost')
                    || str_starts_with($id, 'choose_target:'),
            ));
            $game = ResolveGames::answer($game, $pick[0]);
        }
        self::assertTrue($game->buffer->isEmpty());

        return $game;
    }

    private static function leaderBase(LiveGame $game): ?int
    {
        $leader = $game->state->seat(1)->zone(ZoneKind::Leader)->cards[0];

        return FieldGames::readers()->power->base($game->state, $leader);
    }

    /** @return array{0: string|null, 1: string|null} the status and the rule of `$card`'s last outcome */
    private static function outcome(LiveGame $game, string $card): array
    {
        foreach ($game->state->resolution->outcomes as $outcome) {
            if ($card === $outcome->card) {
                return [$outcome->status, $outcome->missing];
            }
        }

        return [null, null];
    }
}
