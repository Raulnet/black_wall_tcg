<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Mulligan;

use App\Plugin\Riftbound\Exception\MulliganPolicyViolationException;
use App\Plugin\Riftbound\Game\Decision\Mulligan\DeclaredMulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\KeepHandPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganCardView;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganDecision;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganView;
use App\Plugin\Riftbound\Game\Decision\Mulligan\UnplayableFirstTurnPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The three policies and the contract they share.
 *
 * The information rule is tested here rather than trusted, because it is the one property whose
 * violation would make every later measurement look *better* than it is: a policy that could
 * read the shuffle would close the "cost of not knowing" gap to zero and read as perfect.
 */
final class MulliganPolicyTest extends TestCase
{
    private const FURY = 'fury';
    private const CHAOS = 'chaos';

    public function test_keeping_sets_nothing_aside_and_says_so(): void
    {
        $decision = (new KeepHandPolicy())->decide($this->view());

        self::assertSame([], $decision->handIndices);
        self::assertTrue($decision->isKeep());
        self::assertSame('keep', $decision->policyName);
    }

    public function test_a_declared_policy_returns_what_its_caller_stated(): void
    {
        $policy = new DeclaredMulliganPolicy([1, 3]);

        self::assertSame([1, 3], $policy->decide($this->view(seatIndex: 0))->handIndices);
    }

    /**
     * It knows no seat, and the setup already keys policies by one. Carrying that inside was the
     * generality that let two different instructions answer to the single name "declared".
     */
    public function test_a_declared_policy_is_the_same_whatever_seat_consults_it(): void
    {
        $policy = new DeclaredMulliganPolicy([1, 3]);

        self::assertSame(
            $policy->decide($this->view(seatIndex: 0))->handIndices,
            $policy->decide($this->view(seatIndex: 1))->handIndices,
        );
    }

    /** Declaring nothing is a declared keep — it says so rather than looking like an absent one. */
    public function test_declaring_no_position_is_a_declared_keep(): void
    {
        $decision = (new DeclaredMulliganPolicy([]))->decide($this->view());

        self::assertTrue($decision->isKeep());
        self::assertSame('declared:none', $decision->policyName);
    }

    /** Two different instructions are two different strategies, so they carry two names. */
    public function test_the_positions_are_part_of_the_name(): void
    {
        self::assertSame('declared:0,2', (new DeclaredMulliganPolicy([0, 2]))->name());
        self::assertNotSame(
            (new DeclaredMulliganPolicy([0, 2]))->name(),
            (new DeclaredMulliganPolicy([1, 3]))->name(),
        );
    }

    public function test_an_affordable_hand_is_kept_whole(): void
    {
        $view = $this->view(hand: [
            $this->card('a', cost: 1),
            $this->card('b', cost: 2),
            $this->card('c', cost: 2),
            $this->card('d', cost: 1),
        ]);

        self::assertTrue((new UnplayableFirstTurnPolicy())->decide($view)->isKeep());
    }

    /** Two Runes on turn 1 (315.3.b): a 5-cost cannot be played and a 2-cost can. */
    public function test_what_costs_more_than_the_runes_of_turn_one_is_set_aside(): void
    {
        $view = $this->view(hand: [
            $this->card('cheap', cost: 2),
            $this->card('huge', cost: 5),
            $this->card('fine', cost: 1),
        ]);

        self::assertSame([1], (new UnplayableFirstTurnPolicy())->decide($view)->handIndices);
    }

    /**
     * The second clause of `isPayable()`: a Power cost must be coverable by the card's own
     * Domains, and a Domain the Rune Deck never holds can never cover it.
     */
    public function test_a_power_cost_no_rune_of_the_deck_can_supply_is_set_aside(): void
    {
        $view = $this->view(
            hand: [
                $this->card('offcolour', cost: 2, power: 1, domains: ['order']),
                $this->card('oncolour', cost: 2, power: 1, domains: [self::FURY]),
            ],
            runeSupply: [self::FURY => 8, self::CHAOS => 4],
        );

        self::assertSame([0], (new UnplayableFirstTurnPolicy())->decide($view)->handIndices);
    }

    /** Rule 487.7 — the seat going second channels 3, so the same 3-cost is playable for it. */
    public function test_the_seat_going_second_forecasts_one_more_rune(): void
    {
        $hand = [$this->card('three', cost: 3)];
        $policy = new UnplayableFirstTurnPolicy();

        self::assertSame([0], $policy->decide($this->view(hand: $hand, runesAtTurnOne: 2))->handIndices);
        self::assertTrue($policy->decide($this->view(hand: $hand, runesAtTurnOne: 3))->isKeep());
    }

    /** Rule 117.1 caps the choice at two, whatever a hand of four unplayable cards suggests. */
    public function test_a_wholly_unplayable_hand_still_sets_aside_only_two(): void
    {
        $view = $this->view(hand: [
            $this->card('a', cost: 6),
            $this->card('b', cost: 9),
            $this->card('c', cost: 7),
            $this->card('d', cost: 8),
        ]);

        $decision = (new UnplayableFirstTurnPolicy())->decide($view);

        self::assertCount(2, $decision->handIndices);
        // The declared tie-break: costliest first, so the 9 and the 8 go.
        self::assertSame([1, 3], $decision->handIndices);
    }

    /** Equal costs break by hand position, so the same hand always yields the same decision. */
    public function test_equal_costs_break_by_hand_position(): void
    {
        $view = $this->view(hand: [
            $this->card('a', cost: 5),
            $this->card('b', cost: 5),
            $this->card('c', cost: 5),
        ]);

        self::assertSame([0, 1], (new UnplayableFirstTurnPolicy())->decide($view)->handIndices);
    }

    /**
     * @return iterable<string, array{MulliganPolicy}>
     */
    public static function policies(): iterable
    {
        yield 'keep' => [new KeepHandPolicy()];
        yield 'declared' => [new DeclaredMulliganPolicy([0, 2])];
        yield 'unplayable_first_turn' => [new UnplayableFirstTurnPolicy()];
    }

    #[DataProvider('policies')]
    public function test_every_policy_is_named_and_deterministic(MulliganPolicy $policy): void
    {
        $view = $this->view(hand: [
            $this->card('a', cost: 1),
            $this->card('b', cost: 7),
            $this->card('c', cost: 3),
            $this->card('d', cost: 6),
        ]);

        self::assertNotSame('', $policy->name());
        self::assertSame($policy->name(), $policy->decide($view)->policyName);
        self::assertSame($policy->decide($view)->handIndices, $policy->decide($view)->handIndices);
    }

    /**
     * The information rule, asserted on the type rather than on good behaviour: a policy is
     * handed a `MulliganView`, and a `MulliganView` has no way to reach a deck order, the
     * opponent's hand or the seed. A policy that wanted them would have to change this
     * signature, which is visible in review.
     */
    #[DataProvider('policies')]
    public function test_a_policy_can_only_be_handed_the_masked_view(MulliganPolicy $policy): void
    {
        $parameter = (new \ReflectionMethod($policy, 'decide'))->getParameters()[0];

        self::assertSame(MulliganView::class, (string) $parameter->getType());

        $exposed = array_map(
            static fn (\ReflectionProperty $p): string => $p->getName(),
            (new \ReflectionClass(MulliganView::class))->getProperties(\ReflectionProperty::IS_PUBLIC),
        );
        sort($exposed);

        self::assertSame(
            ['hand', 'opponentHandCount', 'runeSupply', 'runesAtTurnOne', 'seatIndex'],
            $exposed,
        );
    }

    public function test_a_decision_without_a_policy_name_is_refused(): void
    {
        $this->expectException(MulliganPolicyViolationException::class);

        new MulliganDecision('', []);
    }

    public function test_setting_aside_three_cards_is_refused_on_rule_117_1(): void
    {
        try {
            new MulliganDecision('greedy', [0, 1, 2]);
            self::fail('A decision beyond rule 117.1 should be refused.');
        } catch (MulliganPolicyViolationException $e) {
            self::assertSame('117.1', $e->rule);
            self::assertSame('greedy', $e->policyName);
        }
    }

    public function test_setting_the_same_card_aside_twice_is_refused(): void
    {
        $this->expectException(MulliganPolicyViolationException::class);

        new MulliganDecision('confused', [1, 1]);
    }

    /**
     * @param list<MulliganCardView> $hand
     * @param array<string, int>     $runeSupply
     */
    private function view(
        int $seatIndex = 0,
        array $hand = [],
        array $runeSupply = [self::FURY => 6, self::CHAOS => 6],
        int $runesAtTurnOne = MulliganView::RUNES_PER_CHANNEL_PHASE,
    ): MulliganView {
        return new MulliganView($seatIndex, $hand, $runeSupply, $runesAtTurnOne, 4);
    }

    /**
     * @param list<string> $domains
     */
    private function card(string $id, int $cost, int $power = 0, array $domains = [self::FURY]): MulliganCardView
    {
        return new MulliganCardView($id, ucfirst($id), $cost, $power, $domains);
    }
}
