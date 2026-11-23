<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Request;

use App\Plugin\OnePieceCardGame\Game\Policy\ArrangedAnswer;
use App\Plugin\OnePieceCardGame\Game\Policy\NotForNothing;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyChance;
use App\Plugin\OnePieceCardGame\Game\Policy\RandomLegalAction;
use App\Plugin\OnePieceCardGame\Game\Policy\RandomLegalKind;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\Arrangement;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.17, ADR 0301, ADR 0310 — the VERIFIED answer: described once in the offer, judged when the seat composes
 * it, answered by a policy without enumerating.
 */
final class ArrangementTest extends TestCase
{
    private const array CARDS = ['s0-c01', 's0-c02', 's0-c03', 's0-c04', 's0-c05'];

    /** The judgement: the kind, cards among the candidates and each once, a size allowed, no value without sides. */
    public function test_an_order_is_judged_without_enumerating(): void
    {
        $arrangement = new Arrangement(ActionKind::PlaceInOrder, self::CARDS, [5]);

        self::assertSame(
            'place_in_order:s0-c05,s0-c01,s0-c04,s0-c02,s0-c03',
            $arrangement->judge('place_in_order:s0-c05,s0-c01,s0-c04,s0-c02,s0-c03')?->id,
            'one of the 120 orders, none listed',
        );
        foreach ([
            'place_in_order:s0-c05,s0-c01,s0-c04,s0-c02',         // a card left out
            'place_in_order:s0-c05,s0-c05,s0-c04,s0-c02,s0-c03',  // one card twice
            'place_in_order:s0-c05,s0-c01,s0-c04,s0-c02,s0-c06',  // not a candidate
            'place_in_order:s0-c05,s0-c01,s0-c04,s0-c02,s0-c03=1', // a top count without sides
            'choose_target:s0-c05,s0-c01,s0-c04,s0-c02,s0-c03',   // another kind
        ] as $refused) {
            self::assertNull($arrangement->judge($refused), $refused);
        }
    }

    /** With sides, the top count is owed, from 0 to the number of cards placed. */
    public function test_with_sides_the_top_count_is_owed(): void
    {
        $arrangement = new Arrangement(ActionKind::PlaceInOrder, ['s0-c01', 's0-c02'], [2], true);

        self::assertSame(1, $arrangement->judge('place_in_order:s0-c02,s0-c01=1')?->value);
        self::assertNotNull($arrangement->judge('place_in_order:s0-c02,s0-c01=0'));
        self::assertNotNull($arrangement->judge('place_in_order:s0-c02,s0-c01=2'));
        self::assertNull($arrangement->judge('place_in_order:s0-c02,s0-c01=3'));
        self::assertNull($arrangement->judge('place_in_order:s0-c02,s0-c01'));
        self::assertSame('top1', Arrangement::option(1));
        self::assertSame(1, Arrangement::top('top1'));
        self::assertNull(Arrangement::top('o1'));
    }

    /**
     * The offer: the verified answer beside the enumerated actions, served under `arrangements`, judged by `judge()`;
     * a kind both enumerated and verified is refused.
     */
    public function test_the_offer_serves_and_judges_a_verified_answer(): void
    {
        $offer = self::offer();

        $ids = array_map(static fn (LegalAction $one): string => $one->id, $offer->actions);
        self::assertSame(['choose_nothing'], $ids);
        self::assertSame([['kind' => 'choose_target', 'label' => 'Choisir cette cible', 'candidates' => self::CARDS,
            'sizes' => [1, 2], 'sides' => false, 'required' => []]], $offer->toArray()['arrangements']);
        self::assertTrue($offer->judge(0, 'choose_target:s0-c03,s0-c01')->isAccepted());
        self::assertFalse($offer->judge(0, 'choose_target:s0-c03,s0-c01,s0-c02')->isAccepted());
        self::assertFalse($offer->judge(1, 'choose_target:s0-c03')->isAccepted(), 'another seat');

        $this->expectException(\LogicException::class);
        new Offer(
            new PendingRequest(0, RequestKind::Target),
            [new LegalAction(ActionKind::ChooseTarget, ['s0-c01'])],
            [new Arrangement(ActionKind::ChooseTarget, self::CARDS, [2])],
        );
    }

    /**
     * The policies answer it from their own chance: the same seed, the same answer, always one the offer accepts —
     * `random_legal:kind` and `not_for_nothing:kind` draw its kind like any other, `random_legal:action` weighs it as
     * one entry.
     */
    public function test_a_policy_answers_it_deterministically_and_legally(): void
    {
        $offer = self::offer();
        foreach ([new RandomLegalKind(), new NotForNothing(), new RandomLegalAction()] as $policy) {
            for ($seed = 1; $seed <= 30; ++$seed) {
                $answer = $policy->choose($offer, new PolicyChance($seed, 0));
                self::assertTrue($offer->judge(0, $answer->actionId)->isAccepted(), $answer->actionId);
                self::assertSame($answer->actionId, $policy->choose($offer, new PolicyChance($seed, 0))->actionId);
            }
        }
        $sides = new Arrangement(ActionKind::PlaceInOrder, self::CARDS, [5], true);
        $drawn = ArrangedAnswer::drawn($sides, new PolicyChance(7, 1));
        self::assertNotNull($sides->judge($drawn->actionId));
        self::assertSame(7, $drawn->chance->picks, 'one size, five cards, one top count');
    }

    private static function offer(): Offer
    {
        return new Offer(
            new PendingRequest(0, RequestKind::Target),
            [new LegalAction(ActionKind::ChooseNothing)],
            [new Arrangement(ActionKind::ChooseTarget, self::CARDS, [2, 1])],
        );
    }
}
