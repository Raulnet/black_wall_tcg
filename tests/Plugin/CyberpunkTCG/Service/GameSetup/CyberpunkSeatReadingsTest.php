<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Effect\ProgramCost;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkAwaiting;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkOfferPrices;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSeatMask;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSeatReadings;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStepView;
use App\Tests\Plugin\CyberpunkTCG\Game\Engine\Setups;
use PHPUnit\Framework\TestCase;

/**
 * What the projection serves beside the board so that the screen computes nothing — cyberpunk E9/4.2, readings 5, 8,
 * 9, 10, 11, 13 to 17 and the d20 of the setup, each on a declared game recorded for the e2e (`cyberpunk-board`,
 * `cyberpunk-turn`), played on by the pure engine. Without a base.
 */
final class CyberpunkSeatReadingsTest extends TestCase
{
    /** Reading 5: the €$ each card of its hand asks — its own hand only; a cost change in force is counted. */
    public function test_the_cost_of_each_card_of_the_hand_is_served_to_its_seat_only(): void
    {
        $points = new BoardPoints();
        $state = BoardPoints::state('cyberpunk-board', 'refused');
        $costs = self::readings($points, $state, 0)['costs'];

        self::assertSame(
            array_map(static fn (CardInstance $card): string => $card->id, $state->seat(0)->cards(ZoneKind::Hand)),
            array_column($costs, 'id'),
        );
        self::assertSame(['id' => 's0-m04', 'cost' => 3], $costs[0], 'Augmented Negotiators prints 3');
        self::assertSame([], array_filter(
            self::readings($points, $state, 1)['costs'],
            static fn (array $cost): bool => str_starts_with($cost['id'], 's0-'),
        ), 'never a card of the other hand');
        self::assertCount(
            \count($state->seat(0)->cards(ZoneKind::Hand)) + \count($state->seat(1)->cards(ZoneKind::Hand)),
            self::readings($points, $state, null)['costs'],
            'both hands without a seat',
        );

        // Carnage at the Colosseum, printed 6, « -1 €$ for each friendly Gig with 8+ value »: one Gig (d10 at 9).
        $pass = self::inHand(BoardPoints::state('cyberpunk-board', 'pass'), 's0-m05', 'carnage-at-the-colosseum');
        $carnage = array_column(self::readings($points, $pass, 0)['costs'], 'cost', 'id')['s0-m05'];
        self::assertSame(5, $carnage);
        self::assertSame(
            (new ProgramCost($points->cards->abilities(), null, $points->cards->reader()))
                ->of($pass, 0, 'carnage-at-the-colosseum', 6),
            $carnage,
        );
    }

    /** Reading 8: the price of each offer — a card played, a call, a sale (no price). */
    public function test_each_offer_is_served_with_its_price(): void
    {
        $points = new BoardPoints();
        $sell = self::offers($points, BoardPoints::state('cyberpunk-board', 'sell'));
        self::assertArrayHasKey('sell_for_turn:s0-m37', $sell);
        self::assertNull($sell['sell_for_turn:s0-m37'], 'a sale pays nothing: it gives');
        self::assertArrayHasKey('pass_turn', $sell);
        self::assertNull($sell['pass_turn']);
        $play = self::offers($points, BoardPoints::state('cyberpunk-board', 'play-unit'));
        self::assertSame(2, $play['play_unit:s0-m01'] ?? null, 'Corpo Security prints 2');

        $call = self::offers($points, BoardPoints::state('cyberpunk-board', 'call-legend'));
        self::assertSame(1, $call['call_legend:s0-legends-00'] ?? null, '11.14.1');
        $gear = self::offers($points, BoardPoints::state('cyberpunk-board', 'play-gear'));
        self::assertSame(2, $gear['play_gear:s0-m19,s0-m04'] ?? null, 'Riot Shield prints 2');
        self::assertArrayHasKey('attack:s0-m04,s1-m01', $gear);
        self::assertNull($gear['attack:s0-m04,s1-m01'], 'an attack costs nothing (9.3.3)');
    }

    /** Reading 9: what « Info » shows of each card the seat sees — and nothing of a card it does not. */
    public function test_info_serves_the_text_keywords_and_ram_of_each_card_seen(): void
    {
        $points = new BoardPoints();
        $state = BoardPoints::state('cyberpunk-board', 'play-gear');
        $cards = self::readings($points, $state, 0)['cards'];

        self::assertSame(['name', 'text', 'keywords', 'keywordDefinitions', 'ram'], array_keys($cards['riot-shield']));
        self::assertContains('blocker', $cards['riot-shield']['keywords']);
        self::assertNotEmpty($cards['riot-shield']['text']);
        self::assertSame(['color' => 'Green', 'amount' => 2], $cards['riot-shield']['ram']);
        $seen = [];
        foreach (CyberpunkSeatMask::state($state, 0, $points->cards->abilities())['seats'] as $seat) {
            foreach ($seat['zones'] as $zone) {
                foreach ($zone as $card) {
                    if (isset($card['card'])) {
                        $seen[] = $card['card'];
                    }
                }
            }
        }
        self::assertEqualsCanonicalizing(array_values(array_unique($seen)), array_keys($cards));
        foreach ($state->seat(1)->cards(ZoneKind::Hand) as $hidden) {
            if (!\in_array($hidden->card, $seen, true)) {
                self::assertArrayNotHasKey($hidden->card, $cards, 'a card of the rival hand only');
            }
        }
    }

    /** Reading 10: the holder's power before the Gear, beside the power after. */
    public function test_a_gear_played_serves_the_holder_power_before_it(): void
    {
        $points = new BoardPoints();
        [, $view] = $points->answer(BoardPoints::state('cyberpunk-board', 'play-gear'), 0, 'play_gear:s0-m19,s0-m04');

        self::assertSame(['played' => null, 'holder' => 3, 'holderBefore' => 2], $view['powers'], 'Riot Shield +1');
    }

    /** Reading 11: the fight names the attack it fought, ended in the state it leaves. */
    public function test_the_fight_names_its_attacker_and_its_target(): void
    {
        $points = new BoardPoints();
        [$state] = $points->answer(BoardPoints::state('cyberpunk-board', 'attack-unit'), 0, 'attack:s0-m04,s1-m01');
        $fight = null;
        $ranks = $points->until($state, 0, static fn (GameState $one): bool => null === $one->attack);
        foreach ($ranks as [$before, , $step]) {
            if ('fight' === $step?->step->value) {
                $fight = CyberpunkStepView::imposed($step, $before);
            }
        }

        self::assertNotNull($fight);
        self::assertSame(['attacker' => 's0-m04', 'target' => 's1-m01'], $fight['fought']);
    }

    /** Readings 13 and 14: the React Step names the attack; the Main Phase label follows the seat reading it. */
    public function test_the_request_names_the_attack_and_its_label_follows_the_reader(): void
    {
        $points = new BoardPoints();
        [$state] = $points->answer(BoardPoints::state('cyberpunk-board', 'attack-gig'), 0, 'attack:s0-m04,s1-gig');
        $react = $points->until($state, 0, static fn (GameState $one): bool => 'react' === $one->request?->kind->value);
        $state = [] === $react ? $state : $react[\count($react) - 1][1];
        $awaiting = self::awaiting($points, $state, 0);
        self::assertSame(['attacker' => 's0-m04', 'target' => 's1-gig'], $awaiting['attack']);
        self::assertSame('Augmented Negotiators attaque le Gig area. Réagir ?', $awaiting['question']);
        self::assertSame($awaiting, self::awaiting($points, $state, 1), 'the same for both seats');

        [$passed] = $points->answer(BoardPoints::state('cyberpunk-board', 'pass'), 0, 'pass_turn');
        $ranks = $points->until(
            $passed,
            0,
            static fn (GameState $one): bool => 'main_phase' === $one->request?->kind->value,
        );
        self::assertNotEmpty($ranks);
        $cpu = $ranks[\count($ranks) - 1][1];
        self::assertSame(1, $cpu->request?->seat);
        self::assertSame('Main Phase · à vous', self::awaiting($points, $cpu, 1)['label']);
        self::assertSame('Main Phase · à l\'adversaire', self::awaiting($points, $cpu, 0)['label']);
        self::assertSame('Main Phase', self::awaiting($points, $cpu, null)['label']);
    }

    /** Reading 15: an answer's step cites the rule of the action played, the one its offer served. */
    public function test_an_answer_cites_the_rule_of_its_action(): void
    {
        $points = new BoardPoints();
        [, $sold] = $points->answer(BoardPoints::state('cyberpunk-board', 'sell'), 0, 'sell_for_turn:s0-m37');
        [, $called] = $points->answer(BoardPoints::state('cyberpunk-board', 'call-legend'), 0, 'call_legend:s0-l1');

        self::assertSame(['8.11.1', 'main_phase'], [$sold['rule'], $sold['request']]);
        self::assertSame('11.14.2.1', $called['rule']);
    }

    /** Readings 16 and 17: the rule of the end; nobody asked during the End of Turn check. */
    public function test_the_end_cites_its_rule_and_the_end_of_turn_asks_nobody(): void
    {
        $points = new BoardPoints('cyberpunk-turn');
        $over = BoardPoints::state('cyberpunk-turn', 'game-over');
        self::assertSame(
            ['winner' => 0, 'cause' => 'seven_gigs', 'rule' => '1.10'],
            self::readings($points, $over, 0)['result'],
        );
        self::assertNull(self::readings($points, BoardPoints::state('cyberpunk-turn', 'main-phase'), 0)['result']);

        $end = BoardPoints::state('cyberpunk-turn', 'end-of-turn');
        self::assertSame('end', $end->phase?->value);
        self::assertNull(LegalActions::offer($end, $points->cards->reader(), $points->cards->abilities()));
        self::assertNotNull($points->referee->advance($end), 'an imposed step: 8.16 → 8.18 ask nobody');
    }

    /** The d20 of the setup: rank 0 serves the origin and no request; the first step serves both throws. */
    public function test_the_d20_is_served_by_the_first_step_of_a_new_game(): void
    {
        $origin = Setups::origin('gig_control_ggy.txt', 'hanako_control_bbg.txt', 7);
        $cards = (new BoardPoints())->cards;
        self::assertNull(LegalActions::offer($origin, $cards->reader(), $cards->abilities()), 'nobody asked at rank 0');

        $referee = Referee::for($origin, null, $cards->reader(), $cards->abilities());
        $step = $referee->advance($origin);
        self::assertNotNull($step);
        $view = CyberpunkSeatMask::step(CyberpunkStepView::imposed($step, $origin), $origin, $step->state, 0);
        self::assertSame('roll_for_chooser', $view['step']);
        self::assertArrayHasKey('revealed', $view);
        self::assertNotEmpty($view['revealed'], 'the two d20 and the seat who chooses, in sight of both (7.5.1)');
    }

    /** @return array<string, mixed> */
    private static function readings(BoardPoints $points, GameState $state, ?int $viewer): array
    {
        $abilities = $points->cards->abilities();
        $served = null === $viewer ? $state->toArray() : CyberpunkSeatMask::state($state, $viewer, $abilities);

        return CyberpunkSeatReadings::of($state, $viewer, $served, $points->cards);
    }

    /** @return array<string, int|null> the price served of each action offered to the seat asked, by id */
    private static function offers(BoardPoints $points, GameState $state): array
    {
        $offer = $points->referee->offer($state);
        self::assertNotNull($offer);
        $prices = new CyberpunkOfferPrices($points->cards->reader(), $points->cards->abilities());
        $seat = $offer->request->seat;
        $served = CyberpunkSeatMask::actions($offer, $state, $seat, $points->cards->abilities(), $prices);

        return array_column($served, 'cost', 'id');
    }

    /** @return array<string, mixed> */
    private static function awaiting(BoardPoints $points, GameState $state, ?int $viewer): array
    {
        $offer = $points->referee->offer($state);
        self::assertNotNull($offer);

        return (array) CyberpunkAwaiting::of($offer->toArray()['request'], $state, $viewer, $points->cards->corpus());
    }

    /** The state, the card `$id` of seat 0's hand printed `$card` instead — a cost change put in the hand. */
    private static function inHand(GameState $state, string $id, string $card): GameState
    {
        $seat = $state->seat(0);

        return $state->withSeat($seat->withCards(ZoneKind::Hand, array_map(
            static fn (CardInstance $one): CardInstance => $one->id === $id
                ? new CardInstance($one->id, $card, $one->owner, $one->faceUp, $one->readiness)
                : $one,
            $seat->cards(ZoneKind::Hand),
        )));
    }
}
