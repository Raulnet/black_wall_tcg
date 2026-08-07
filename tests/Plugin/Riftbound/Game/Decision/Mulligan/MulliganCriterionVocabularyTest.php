<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Mulligan;

use App\Plugin\Riftbound\Game\Decision\Mulligan\AtLeastOnePlayableCardCriterion;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganCardView;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganCriterion;
use App\Plugin\Riftbound\Game\Decision\Mulligan\TurnOnePlayability;
use PHPUnit\Framework\TestCase;

/**
 * One name for one question, across two layers that do not — and should not — know each other.
 *
 * `openingHandKeep.criterion` is written by `RiftboundResourceKpi`, in the offline hypergeometric
 * layer. `MulliganCriterion::name()` is written by the simulation layer. **Neither directory
 * imports the other**, verified in both directions, and that independence is worth keeping: a KPI
 * computed in closed form has no business depending on the game engine.
 *
 * The price of that independence is a duplicated string literal, and the guard against a
 * duplicated literal is a test that reads both — the idiom `RiftboundUnlimitedCopiesTest` already
 * uses, where two lists derived from different sources are compared so a divergence is a red test
 * rather than a surprise found months later.
 *
 * What a divergence would actually cost, if it went unnoticed: `openingHandKeep.keepable` and a
 * simulated `keepableSimulated` are two numbers of the same shape that are only comparable while
 * they answer the same question. The name is what says they do. Two spellings of one criterion
 * would silently license comparing a closed form against a simulation of something else.
 */
final class MulliganCriterionVocabularyTest extends TestCase
{
    /**
     * The literal `RiftboundResourceKpi::openingHandKeep()` publishes. Restated here on purpose:
     * importing the KPI would create the very dependency this test exists to make unnecessary.
     */
    private const KPI_CRITERION = 'at_least_one_playable_card';

    public function test_the_simulation_and_the_kpi_name_the_same_criterion(): void
    {
        self::assertSame(
            self::KPI_CRITERION,
            (new AtLeastOnePlayableCardCriterion(new TurnOnePlayability()))->name(),
            'The simulated criterion and the KPI payload must name one question, or two numbers '
            . 'of the same shape would be compared as if they answered it.',
        );
    }

    /** And the string the KPI writes is still that one — the half of the pair a rename would break silently. */
    public function test_the_kpi_still_publishes_that_name(): void
    {
        $source = (string) file_get_contents(
            \dirname(__DIR__, 6) . '/src/Plugin/Riftbound/Kpi/RiftboundResourceKpi.php',
        );

        self::assertStringContainsString(
            "'criterion' => '" . self::KPI_CRITERION . "'",
            $source,
            'RiftboundResourceKpi no longer publishes this criterion name — the two layers drifted.',
        );
    }

    /**
     * The criterion wraps `TurnOnePlayability` and must not restate it: three callers read that
     * one rule under three supplies, and their answers are comparable only while it has one home.
     * Same hand, same supply, same answer — asked through the criterion and asked directly.
     */
    public function test_the_criterion_asks_the_shared_playability_rule_and_not_a_copy_of_it(): void
    {
        $playability = new TurnOnePlayability();
        $criterion = new AtLeastOnePlayableCardCriterion($playability);
        $hand = [$this->card(2, 1, ['order']), $this->card(5, 0, [])];

        foreach ([[1, []], [2, ['order' => 1]], [2, ['calm' => 1]], [5, ['order' => 1]]] as [$resources, $supply]) {
            self::assertSame(
                $playability->holdsAPlayableCard($hand, $resources, $supply),
                $criterion->isSatisfied($hand, $resources, $supply),
                sprintf('Diverged at %d resources with %s', $resources, json_encode($supply)),
            );
        }
    }

    /** The name is the interface's contract, so it is asked THROUGH the interface. */
    public function test_it_is_named(): void
    {
        $criterion = $this->criterion();

        self::assertNotSame('', $criterion->name());
        self::assertSame(self::KPI_CRITERION, $criterion->name());
    }

    private function criterion(): MulliganCriterion
    {
        return new AtLeastOnePlayableCardCriterion(new TurnOnePlayability());
    }

    /** @param list<string> $domainIds */
    private function card(int $convertedCost, int $powerCost, array $domainIds): MulliganCardView
    {
        return new MulliganCardView(
            cardId: sprintf('card-%d-%d', $convertedCost, $powerCost),
            name: 'card',
            convertedCost: $convertedCost,
            powerCost: $powerCost,
            domainIds: $domainIds,
        );
    }
}
