<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Declared;

use App\Plugin\OnePieceCardGame\Game\Chance;
use App\Plugin\OnePieceCardGame\Game\Declared\Declaration;
use App\Plugin\OnePieceCardGame\Game\Declared\DeclarationRefused;
use App\Plugin\OnePieceCardGame\Game\Declared\DeclaredDraws;
use App\Plugin\OnePieceCardGame\Game\Declared\Undeclared;
use App\Plugin\OnePieceCardGame\Game\Policy\DeclaredAnswers;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyChance;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\NewGameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/5.4, ADR 0495 — the draws and the CPU answers of a game without a seed: declared rank by rank, the rank
 * being the counter the state carries; nothing drawn, and a rank past the declaration THROWS (point 2).
 */
final class DeclaredDrawsTest extends TestCase
{
    public function test_a_game_without_a_seed_draws_nothing_from_its_chance_nor_from_a_policy(): void
    {
        $state = self::state(null);
        foreach ([
            static fn () => Chance::shuffle($state, [1, 2, 3]),
            static fn () => Chance::between($state, 0, 1),
            static fn () => (new PolicyChance(null, 1))->pick(2),
        ] as $draw) {
            try {
                $draw();
                self::fail('A game without a seed drew.');
            } catch (Undeclared) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_a_declared_order_puts_the_cards_named_on_top_and_keeps_the_others_beneath(): void
    {
        $cards = self::cards(['A', 'B', 'A', 'C', 'D']);
        $draws = new DeclaredDraws([['C', 'A'], ['D', 'C', 'B', 'A', 'A'], 1]);

        $ids = static fn (array $order): array => array_map(
            static fn (CardInstance $card): string => $card->id,
            $order,
        );

        [$after, $order] = $draws->shuffle(self::state(null), $cards);
        self::assertSame(['c3', 'c0', 'c1', 'c2', 'c4'], $ids($order));
        self::assertSame(1, $after->draws);
        [$after, $order] = $draws->shuffle($after, $cards);
        self::assertSame(['c4', 'c3', 'c1', 'c0', 'c2'], $ids($order));
        [$after, $pick] = $draws->between($after, 0, 1);
        self::assertSame([3, 1], [$after->draws, $pick]);
    }

    public function test_the_rank_is_the_counter_of_the_state_so_a_state_taken_back_meets_the_same_draw(): void
    {
        $draws = new DeclaredDraws([[], [], 1, ['B']]);
        $taken = self::state(null)->withDraws(3);

        self::assertSame(['c1', 'c0'], array_map(
            static fn (CardInstance $card): string => $card->id,
            $draws->shuffle($taken, self::cards(['A', 'B']))[1],
        ));
        $cards = self::cards(['A', 'B']);
        self::assertEquals($draws->shuffle($taken, $cards), $draws->shuffle($taken, $cards));
    }

    public function test_a_rank_past_the_declaration_throws_and_a_draw_that_does_not_fit_is_refused(): void
    {
        $draws = new DeclaredDraws([['Z'], 2, 0]);
        $at = static fn (int $rank): GameState => self::state(null)->withDraws($rank);
        $refused = DeclarationRefused::class;
        $cases = [
            'past the declaration' => [Undeclared::class, static fn () => $draws->shuffle($at(3), [])],
            'a number not shuffled' => [$refused, static fn () => $draws->shuffle($at(0), self::cards(['A']))],
            'a pick out of range' => [$refused, static fn () => $draws->between($at(1), 0, 1)],
            'an order where a pick is drawn' => [$refused, static fn () => $draws->between($at(0), 0, 1)],
            'a pick where a deck is shuffled' => [$refused, static fn () => $draws->shuffle($at(2), [])],
        ];
        foreach ($cases as $label => [$class, $draw]) {
            try {
                $draw();
                self::fail($label . ' was drawn.');
            } catch (Undeclared|DeclarationRefused $exception) {
                self::assertSame($class, $exception::class, $label);
            }
        }
    }

    public function test_declared_answers_are_judged_by_the_offer_and_ranked_by_the_policy_counter(): void
    {
        $offer = new Offer(new PendingRequest(1, RequestKind::Mulligan), [
            new LegalAction(ActionKind::KeepHand),
            new LegalAction(ActionKind::RedrawHand),
        ]);
        $answers = new DeclaredAnswers(1, ['redraw_hand', 'keep_hand', 'play_first']);

        $first = $answers->choose($offer, new PolicyChance(null, 1));
        self::assertSame(['redraw_hand', 1], [$first->actionId, $first->chance->picks]);
        self::assertSame('keep_hand', $answers->choose($offer, $first->chance)->actionId);
        try {
            $answers->choose($offer, new PolicyChance(null, 1, 2));
            self::fail('An answer the offer does not hold was given.');
        } catch (DeclarationRefused $refused) {
            self::assertSame(RequestKind::Mulligan->rule(), $refused->rule);
        }
        $this->expectException(Undeclared::class);
        $answers->choose($offer, new PolicyChance(null, 1, 3));
    }

    public function test_a_declaration_writes_the_setup_then_appends_its_shuffles_and_its_answers(): void
    {
        $declaration = Declaration::setup(['A'], ['B'], 1)
            ->thenShuffled(['C'])
            ->answering(1, ['keep_hand'])
            ->answering(1, ['end_main_phase'])
            ->answering(0, ['play_first']);

        self::assertSame([['A'], ['B'], 1, ['C']], $declaration->draws);
        self::assertSame([['play_first'], ['keep_hand', 'end_main_phase']], $declaration->answers);
    }

    private static function state(?int $seed): GameState
    {
        $deck = array_fill(0, NewGameState::DECK_SIZE, 'X');

        return NewGameState::from($seed, 'no-artefacts', 'L', $deck, 'L', $deck);
    }

    /**
     * @param list<string> $numbers
     *
     * @return list<CardInstance>
     */
    private static function cards(array $numbers): array
    {
        return array_map(
            static fn (int $index, string $number): CardInstance => new CardInstance('c' . $index, $number),
            array_keys($numbers),
            $numbers,
        );
    }
}
