<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkGigKpi;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkKpiTable;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The Gigs and Street Cred family on the imported lists — cyberpunk E5/2.8. The counts to find are the survey's
 * (`0.2-…md#mesures-gigs`), which counts the Legends with the main deck: here the main deck's copies are `copies` and
 * the Legends are named apart, so gig_control's `set` is « 4 » there and 3 + Padre here.
 */
final class CyberpunkGigKpiOnTheListsTest extends KernelTestCase
{
    public function testGigControlChangesItsGigsAndReadsItsStreetCredParity(): void
    {
        $population = $this->population('gig control');
        $kpi = new CyberpunkGigKpi();
        $changes = $kpi->gigChanges($population)['by_genre'];

        self::assertSame(6, $changes['adjust']['copies']);
        self::assertSame(6, $changes['adjust']['amount_total']);
        self::assertSame(3, $changes['set']['copies']);
        self::assertSame(['Padre: Man of the Cross'], array_column($changes['set']['legends'], 'name'));
        self::assertSame(3, $changes['swap']['copies']);
        self::assertSame(1, \count($changes['reroll']['legends']));

        $streetCred = $kpi->streetCredConditions($population)['readings'];
        self::assertSame(['parity'], array_column($streetCred, 'form'));
        self::assertSame(2, $streetCred[0]['copies']);
        self::assertSame(0.5, $streetCred[0]['dice_probability']['ascending']['by_turn'][3]);
    }

    public function testOlaRrgReadsAGigOfEightOrMore(): void
    {
        $readings = (new CyberpunkGigKpi())->gigConditions($this->population('OLA RRG'))['readings'];
        $eight = array_values(array_filter(
            $readings,
            static fn (array $row): bool => 'value_threshold' === $row['form'] && false === $row['params']['for_each'],
        ));

        self::assertCount(1, $eight);
        self::assertSame(3, $eight[0]['copies']);
        self::assertSame(CyberpunkKpiTable::round(5 / 12), $eight[0]['dice_probability']['descending']['by_turn'][1]);
        self::assertSame(0.0, $eight[0]['dice_probability']['ascending']['by_turn'][2]);
    }

    public function testEveryRuleTheGigKpisCiteIsInTheRulebook(): void
    {
        $payloads = (new CyberpunkGigKpi())->payloads($this->population('Relic Smasher'));
        $rulebook = (string) file_get_contents(
            \dirname(__DIR__, 6).'/src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md',
        );

        foreach ($payloads as $id => $payload) {
            self::assertSame([], $payload['unread'] ?? [], $id);
            foreach ($payload['rules'] as $rule) {
                $pattern = '/^(#{5} )?'.preg_quote($rule, '/').' /m';
                self::assertMatchesRegularExpression($pattern, $rulebook, \sprintf('%s cites %s', $id, $rule));
            }
        }
    }

    private function population(string $name): CyberpunkDeckPopulation
    {
        self::bootKernel();
        $population = PopulationOf::imported(static::getContainer(), $name);
        if (null === $population) {
            self::markTestSkipped(\sprintf('The deck « %s » is not in the test database (make db-test).', $name));
        }

        return $population;
    }
}
