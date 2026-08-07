<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Mulligan;

use App\Plugin\Riftbound\Game\Decision\Mulligan\HoldsComboPiecesCriterion;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganCardView;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * The second criterion, and the three ways of getting it wrong that were known before it existed.
 *
 * Its definition is borrowed from KPI 6 rather than restated — "at least one card of **every**
 * group" — so a simulated value and `comboProbabilities` stay two readings of one question. Each
 * test below pins one half of that borrowing.
 */
final class HoldsComboPiecesCriterionTest extends TestCase
{
    /**
     * **The trap this criterion was written around.** A `guaranteed` group is the Chosen Champion,
     * which starts in the Champion Zone and is played from there (108.3.d, 419.1.a) — it is never
     * drawn, so looking for it in hand answers "combo not assembled" on a hand that assembles it.
     * The same mistake made KPI 6 read 3 to 10 times too low the first time it was measured.
     */
    public function test_a_guaranteed_group_is_satisfied_without_being_held(): void
    {
        $criterion = new HoldsComboPiecesCriterion('champion x gear', [
            ['cards' => ['champion-1'], 'guaranteed' => true],
            ['cards' => ['gear-1', 'gear-2'], 'guaranteed' => false],
        ]);

        self::assertSame(1, $criterion->requiredGroupCount(), 'Only the drawn group has to be found.');
        self::assertTrue($criterion->isSatisfied($this->hand(['gear-2']), 3, []));
        self::assertFalse($criterion->isSatisfied($this->hand(['champion-1']), 3, []));
    }

    /** Every group, not any group: a hand holding two cards of one group and none of the other has nothing. */
    public function test_every_group_must_be_represented(): void
    {
        $criterion = new HoldsComboPiecesCriterion('two halves', [
            ['cards' => ['a-1', 'a-2']],
            ['cards' => ['b-1']],
        ]);

        self::assertFalse($criterion->isSatisfied($this->hand(['a-1', 'a-2']), 9, []));
        self::assertTrue($criterion->isSatisfied($this->hand(['a-2', 'b-1']), 9, []));
    }

    /**
     * Resources and rune supply are ignored on purpose. Assembling a combo is a question about
     * which cards are held; folding "and I can pay for them" into it would make this criterion a
     * conjunction of two plans, which the step forbids summing.
     */
    public function test_it_ignores_the_resources_and_the_rune_supply(): void
    {
        $criterion = new HoldsComboPiecesCriterion('expensive', [['cards' => ['a-1']]]);
        $hand = $this->hand(['a-1']);

        self::assertTrue($criterion->isSatisfied($hand, 0, []));
        self::assertTrue($criterion->isSatisfied($hand, 99, ['order' => 9]));
    }

    /** A combo whose every group is guaranteed is genuinely always assembled — a real answer, not an accident. */
    public function test_a_fully_guaranteed_combo_is_always_satisfied(): void
    {
        $criterion = new HoldsComboPiecesCriterion('all guaranteed', [
            ['cards' => ['champion-1'], 'guaranteed' => true],
        ]);

        self::assertSame(0, $criterion->requiredGroupCount());
        self::assertTrue($criterion->isSatisfied($this->hand([]), 3, []));
    }

    /** A combo with no group at all would answer "yes" for every hand ever measured — a column of 1.0 that reads as a finding. */
    public function test_a_combo_with_no_group_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new HoldsComboPiecesCriterion('empty', []);
    }

    /**
     * The name carries the combo, because a deck has many. Two plans measured into one field
     * under one name would look comparable — the lesson `MulliganPolicyCatalog` already paid for
     * when `declared` turned out to name a family rather than a strategy.
     */
    public function test_the_name_distinguishes_two_combos_of_one_deck(): void
    {
        $first = new HoldsComboPiecesCriterion('lux loop', [['cards' => ['a-1']]]);
        $second = new HoldsComboPiecesCriterion('ivern engine', [['cards' => ['a-1']]]);

        self::assertNotSame($first->name(), $second->name());
        self::assertStringStartsWith(HoldsComboPiecesCriterion::NAME . ':', $first->name());
    }

    /**
     * @param list<string> $cardIds
     * @return list<MulliganCardView>
     */
    private function hand(array $cardIds): array
    {
        return array_map(
            static fn (string $cardId): MulliganCardView => new MulliganCardView(
                cardId: $cardId,
                name: $cardId,
                convertedCost: 3,
                powerCost: 0,
                domainIds: [],
            ),
            $cardIds,
        );
    }
}
