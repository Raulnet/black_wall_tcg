<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Request;

use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Tests\Plugin\CyberpunkTCG\Game\State\States;
use PHPUnit\Framework\TestCase;

/**
 * At any state: one request at most, its seat, the complete list of its actions; anything else is refused with the
 * rule of the request (cyberpunk E8/1.2). The requests are posed by hand — no rule produces one yet.
 */
final class OfferTest extends TestCase
{
    public function test_a_state_with_no_request_offers_nothing(): void
    {
        self::assertNull(LegalActions::offer(States::placed()));
        self::assertNull(LegalActions::offer(States::midGame()));
    }

    public function test_who_goes_first_offers_both_answers_to_the_seat_chosen(): void
    {
        $offer = $this->offer(1, RequestKind::FirstOrSecond);

        self::assertSame(1, $offer->request->seat);
        self::assertSame(['go_first', 'go_second'], $this->ids($offer));
    }

    public function test_the_mulligan_offers_keeping_and_using_it(): void
    {
        self::assertSame(['keep_hand', 'use_mulligan'], $this->ids($this->offer(0, RequestKind::Mulligan)));
    }

    public function test_the_identifiers_depend_on_no_seed_and_no_order(): void
    {
        $request = new PendingRequest(0, RequestKind::Mulligan);
        $seeded = LegalActions::offer(States::placed(7)->withRequest($request));
        $declared = LegalActions::offer(States::placed(null)->withRequest($request));
        $reversed = new Offer($request, [
            new LegalAction(ActionKind::UseMulligan),
            new LegalAction(ActionKind::KeepHand),
        ]);

        self::assertNotNull($seeded);
        self::assertNotNull($declared);
        self::assertSame($this->ids($seeded), $this->ids($declared));
        self::assertSame($this->ids($seeded), $this->ids($reversed));
    }

    public function test_an_action_of_the_offer_by_the_seat_asked_is_accepted(): void
    {
        $verdict = $this->offer(1, RequestKind::FirstOrSecond)->judge(1, 'go_second');

        self::assertTrue($verdict->isAccepted());
        self::assertSame(ActionKind::GoSecond, $verdict->action?->kind);
    }

    public function test_the_other_seat_is_refused_by_the_rule_of_the_request(): void
    {
        $verdict = $this->offer(1, RequestKind::FirstOrSecond)->judge(0, 'go_first');

        self::assertFalse($verdict->isAccepted());
        self::assertSame('7.5.2', $verdict->rule);
        self::assertSame('Seat 0 is not asked: the `first_or_second` request waits for seat 1.', $verdict->reason);
    }

    public function test_an_action_off_the_list_is_refused_by_the_rule_of_the_request(): void
    {
        $offer = $this->offer(0, RequestKind::Mulligan);

        foreach (['go_first', 'mulligan', 'keep_hand:s0-m1', 'pass'] as $id) {
            $verdict = $offer->judge(0, $id);
            self::assertFalse($verdict->isAccepted(), $id);
            self::assertSame('7.9.2', $verdict->rule, $id);
        }
    }

    public function test_the_offer_serialises_with_its_request_and_its_actions(): void
    {
        $json = json_encode($this->offer(0, RequestKind::Mulligan)->toArray(), JSON_THROW_ON_ERROR);

        self::assertSame(
            '{"request":{"seat":0,"kind":"mulligan","label":"Mulligan ou garder","rule":"7.9.2"},"legalActions":['
            . '{"id":"keep_hand","kind":"keep_hand","label":"Garder sa main","rule":"7.9.2","designates":[]},'
            . '{"id":"use_mulligan","kind":"use_mulligan","label":"Mulligan","rule":"7.9.3","designates":[]}]}',
            $json,
        );
    }

    public function test_an_identifier_carries_what_the_action_designates_in_its_order(): void
    {
        self::assertSame('keep_hand', (new LegalAction(ActionKind::KeepHand))->id);
        self::assertSame('go_first:s1-m3,s0-l1', (new LegalAction(ActionKind::GoFirst, ['s1-m3', 's0-l1']))->id);
    }

    public function test_a_designation_that_is_not_an_identity_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new LegalAction(ActionKind::GoFirst, ['s0-m1,s0-m2']);
    }

    public function test_an_empty_offer_is_refused(): void
    {
        $this->expectException(\LogicException::class);
        new Offer(new PendingRequest(0, RequestKind::Mulligan), []);
    }

    public function test_an_action_offered_twice_is_refused(): void
    {
        $this->expectException(\LogicException::class);
        new Offer(new PendingRequest(0, RequestKind::Mulligan), [
            new LegalAction(ActionKind::KeepHand),
            new LegalAction(ActionKind::KeepHand),
        ]);
    }

    public function test_an_action_of_another_request_is_refused(): void
    {
        $this->expectException(\LogicException::class);
        new Offer(new PendingRequest(0, RequestKind::Mulligan), [new LegalAction(ActionKind::GoFirst)]);
    }

    private function offer(int $seat, RequestKind $kind): Offer
    {
        $state = States::placed();
        if (RequestKind::Mulligan === $kind) {
            $state = $state->withFirstPlayer($seat);
        }
        $offer = LegalActions::offer($state->withRequest(new PendingRequest($seat, $kind)));
        self::assertNotNull($offer);

        return $offer;
    }

    /** @return list<string> */
    private function ids(Offer $offer): array
    {
        return array_map(static fn (LegalAction $action): string => $action->id, $offer->actions);
    }
}
