<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Mulligan;

use App\Plugin\Riftbound\Exception\MulliganPolicyViolationException;
use App\Plugin\Riftbound\Game\Decision\Mulligan\DeclaredMulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\KeepHandPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganCardView;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganView;
use App\Plugin\Riftbound\Game\Decision\Mulligan\UnplayableFirstTurnPolicy;
use PHPUnit\Framework\TestCase;

/**
 * Reading a policy back from its written form.
 *
 * The property worth guarding is the **round trip**: what a policy calls itself is what resolves
 * back to it. Without that, a stored measurement and a command line could name the same strategy
 * differently and nobody would notice until two numbers were compared that should not have been.
 */
final class MulliganPolicyCatalogTest extends TestCase
{
    public function test_every_named_policy_resolves_back_to_itself(): void
    {
        $catalog = new MulliganPolicyCatalog();

        foreach ($catalog->names() as $name) {
            self::assertSame($name, $catalog->fromSpec($name, 0)->name(), 'the round trip must hold');
        }
    }

    public function test_the_two_names_are_the_policies_own(): void
    {
        $catalog = new MulliganPolicyCatalog();

        self::assertInstanceOf(KeepHandPolicy::class, $catalog->fromSpec(KeepHandPolicy::NAME, 0));
        self::assertInstanceOf(
            UnplayableFirstTurnPolicy::class,
            $catalog->fromSpec(UnplayableFirstTurnPolicy::NAME, 0),
        );
    }

    /** Hand positions are the third form: `DeclaredMulliganPolicy` as a caller supplies it. */
    public function test_hand_positions_build_a_declared_policy(): void
    {
        $policy = (new MulliganPolicyCatalog())->fromSpec('0,2', seatIndex: 1);

        self::assertInstanceOf(DeclaredMulliganPolicy::class, $policy);
        self::assertSame([0, 2], $policy->decide($this->view(seatIndex: 1))->handIndices);
    }

    /**
     * The round trip that matters for a **stored** value: what the policy calls itself resolves
     * back to it. `0,2` is what a caller types, `declared:0,2` is what a measurement records.
     */
    public function test_the_canonical_name_of_a_declared_policy_resolves_back(): void
    {
        $catalog = new MulliganPolicyCatalog();
        $typed = $catalog->fromSpec('0,2', 0);

        self::assertSame($typed->name(), $catalog->fromSpec($typed->name(), 0)->name());
        self::assertSame('declared:0,2', $typed->name());
    }

    public function test_a_declared_keep_round_trips_too(): void
    {
        $catalog = new MulliganPolicyCatalog();
        $policy = $catalog->fromSpec('declared:none', 0);

        self::assertSame('declared:none', $policy->name());
        self::assertSame([], $policy->decide($this->view())->handIndices);
    }

    public function test_spacing_around_positions_is_tolerated(): void
    {
        $policy = (new MulliganPolicyCatalog())->fromSpec(' 1 , 3 ', seatIndex: 0);

        self::assertSame([1, 3], $policy->decide($this->view())->handIndices);
    }

    public function test_a_single_position_is_a_list_of_one(): void
    {
        $policy = (new MulliganPolicyCatalog())->fromSpec('2', seatIndex: 0);

        self::assertSame([2], $policy->decide($this->view())->handIndices);
    }

    /** Rule 117.1 is enforced by the decision, not by the catalogue — but it is enforced. */
    public function test_three_positions_are_refused_when_the_policy_decides(): void
    {
        $policy = (new MulliganPolicyCatalog())->fromSpec('0,1,2', seatIndex: 0);

        $this->expectException(MulliganPolicyViolationException::class);

        $policy->decide($this->view());
    }

    public function test_an_unknown_name_is_refused_and_says_what_to_write(): void
    {
        try {
            (new MulliganPolicyCatalog())->fromSpec('aggressive', 0);
            self::fail('an unknown policy name should be refused');
        } catch (MulliganPolicyViolationException $e) {
            self::assertSame('117', $e->rule);
            self::assertStringContainsString(KeepHandPolicy::NAME, $e->getMessage());
            self::assertStringContainsString(UnplayableFirstTurnPolicy::NAME, $e->getMessage());
        }
    }

    /** No aliases: a second spelling would be a second name for one measurable behaviour. */
    public function test_an_abbreviation_is_not_accepted(): void
    {
        $this->expectException(MulliganPolicyViolationException::class);

        (new MulliganPolicyCatalog())->fromSpec('unplayable', 0);
    }

    private function view(int $seatIndex = 0): MulliganView
    {
        $hand = [];
        for ($i = 0; $i < 4; $i++) {
            $hand[] = new MulliganCardView("c{$i}", "Card {$i}", 1, 0, ['fury']);
        }

        return new MulliganView($seatIndex, $hand, ['fury' => 12], 2, 4);
    }
}
