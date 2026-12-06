<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkAstKpi;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkAttackKpi;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkTextKpi;
use App\Plugin\CyberpunkTCG\Query\CyberpunkFacetDictionary;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The KPIs of the compiled text on the imported lists — cyberpunk E5/2.7. The values to find are the survey's
 * (`0.1-…md#familles-de-kpi`, its `## Mesures`), never recomputed here: hanako_control « Draw and hand » 18, ola_rry
 * « Destruction » 9, gig_control 12 `{Blocker}` and 5 `{Quick}`; printed power 10 or more: ola_rry 3, gig_control 0.
 */
final class CyberpunkTextKpiOnTheListsTest extends KernelTestCase
{
    public function testHanakoControlDrawAndHandIsEighteen(): void
    {
        $groups = self::text()->effectGroups($this->population('Hanako Control'))['by_group'];

        self::assertSame(18, $groups['hand']['copies']);
        self::assertSame(16, $groups['discard_trash']['copies']);
    }

    public function testOlaRryDestructionIsNineAndThreeUnitsStealTwo(): void
    {
        $population = $this->population('ola RRY');

        self::assertSame(9, self::text()->effectGroups($population)['by_group']['destruction']['copies']);
        self::assertSame(3, (new CyberpunkAttackKpi())->stealPower($population)['two_or_more']['copies']);
    }

    public function testGigControlHasTwelveBlockersAndFiveQuick(): void
    {
        $population = $this->population('gig control');
        $reactions = (new CyberpunkAttackKpi())->reactions($population);

        self::assertSame(12, $reactions['blocker']['copies']);
        self::assertSame(5, $reactions['quick']['copies']);
        self::assertSame(12, self::text()->keywords($population)['by_keyword']['blocker']['carried']['copies']);
        self::assertSame(0, (new CyberpunkAttackKpi())->stealPower($population)['two_or_more']['copies']);
        self::assertSame([], (new CyberpunkAstKpi())->astStatus($population)['not_complete']);
    }

    public function testEveryRuleTheTextKpisCiteIsInTheRulebook(): void
    {
        $population = $this->population('OLA RRG');
        $payloads = self::text()->payloads($population) + (new CyberpunkAstKpi())->payloads($population)
            + (new CyberpunkAttackKpi())->payloads($population);
        $rulebook = (string) file_get_contents(
            \dirname(__DIR__, 6).'/src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md',
        );

        foreach ($payloads as $id => $payload) {
            foreach ($payload['rules'] as $rule) {
                $pattern = '/^(#{5} )?'.preg_quote($rule, '/').' /m';
                self::assertMatchesRegularExpression($pattern, $rulebook, \sprintf('%s cites %s', $id, $rule));
            }
        }
    }

    private static function text(): CyberpunkTextKpi
    {
        return new CyberpunkTextKpi(new CyberpunkFacetDictionary(\dirname(__DIR__, 6)));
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
