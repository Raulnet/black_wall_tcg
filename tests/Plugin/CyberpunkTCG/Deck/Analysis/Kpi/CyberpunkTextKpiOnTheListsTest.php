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
 * (`0.1-…md#familles-de-kpi`, its `## Mesures`), never recomputed here: hanako_control_bbg « Draw and hand » 18,
 * ola_rry « Destruction » 9, gig_control_ggy 12 `{Blocker}` and 5 `{Quick}`; printed power 10 or more: ola_rry 3,
 * gig_control_ggy 0.
 */
final class CyberpunkTextKpiOnTheListsTest extends KernelTestCase
{
    public function testHanakoControlDrawAndHandIsEighteen(): void
    {
        $groups = self::text()->effectGroups($this->population('Hanako Control BBG'))['by_group'];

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
        $population = $this->population('gig control GGY');
        $reactions = (new CyberpunkAttackKpi())->reactions($population);

        self::assertSame(12, $reactions['blocker']['copies']);
        self::assertSame(5, $reactions['quick']['copies']);
        self::assertSame(12, self::text()->keywords($population)['by_keyword']['blocker']['carried']['copies']);
        self::assertSame(0, (new CyberpunkAttackKpi())->stealPower($population)['two_or_more']['copies']);
        self::assertSame([], (new CyberpunkAstKpi())->astStatus($population)['not_complete']);
    }

    /**
     * gig control GGY (40 cards), C(40, 7) = 18 643 560 for the 7 cards seen on turn 1.
     *
     * - `attackers`: its 15 Units by cost, 2:3 3:5 5:5 7:2, none `{Adrenaline}`; a Unit attacks on turn T when it was
     *   seen and affordable on T − 1. First seat, turn 2 (ceiling 2 on turn 1): 3 copies, 1 − C(37, 7) / C(40, 7)
     *   = 1 − 10 295 472 / 18 643 560 = 0.447773; second seat, turn 2 (ceiling 4): 8 copies, 1 − 3 365 856 /
     *   18 643 560 = 0.819463; first seat, turn 3 (ceiling 5, 8 cards seen on turn 2): 13 copies,
     *   1 − C(27, 8) / C(40, 8) = 1 − 2 220 075 / 76 904 685 = 0.971132;
     * - `reactions.blocker`: Corpo Security, Augmented Negotiators, Mandibular Upgrade, Riot Shield, 3 each, print
     *   `{Blocker}`: 12 copies, turn 1 1 − C(28, 7) / C(40, 7) = 1 − 1 184 040 / 18 643 560 = 0.936491;
     * - `verbs.draw`: Zetatech Faceplate, Afterparty at Lizzie's, Peace Offering (3 each), Take Control, Memory
     *   Relapse (2 each) print « draw »: 13 copies, turn 1 1 − C(27, 7) / C(40, 7) = 1 − 888 030 / 18 643 560;
     * - `keywords.quick.carried`: Synapse Burnout (3) and Take Control (2): 5 copies, turn 5 (11 cards seen)
     *   1 − C(35, 11) / C(40, 11) = 1 − 417 225 900 / 2 311 801 440 = 0.819523.
     */
    public function testGigControlAttackersReactionsVerbsAndKeywordsAreSeen(): void
    {
        $population = $this->population('gig control GGY');
        $attack = new CyberpunkAttackKpi();
        $attackers = $attack->attackers($population);
        $blocker = $attack->reactions($population)['blocker'];
        $draw = self::text()->verbs($population)['by_verb']['draw'];
        $quick = self::text()->keywords($population)['by_keyword']['quick']['carried'];

        self::assertSame(15, $attackers['units']);
        self::assertEqualsWithDelta(1 - 10295472 / 18643560, $attackers['by_seat']['first']['by_turn'][2], 0.000001);
        self::assertEqualsWithDelta(1 - 3365856 / 18643560, $attackers['by_seat']['second']['by_turn'][2], 0.000001);
        self::assertEqualsWithDelta(1 - 2220075 / 76904685, $attackers['by_seat']['first']['by_turn'][3], 0.000001);
        self::assertSame(12, $blocker['copies']);
        self::assertEqualsWithDelta(1 - 1184040 / 18643560, $blocker['probability']['first']['by_turn'][1], 0.000001);
        self::assertSame(13, $draw['copies']);
        self::assertEqualsWithDelta(1 - 888030 / 18643560, $draw['probability']['second']['by_turn'][1], 0.000001);
        self::assertSame(5, $quick['copies']);
        self::assertEqualsWithDelta(
            1 - 417225900 / 2311801440,
            $quick['probability']['first']['by_turn'][5],
            0.000001,
        );
    }

    /**
     * Hanako Control BBG's `cost_changes`, read from the printed text: Nocturne OP55 N1 (3) « play this Program for 1
     * €$ » is `this_card`, and its « {Go Solo} for -2 €$ » is `another`; Lizzy Wizzy: Delicate Weapon (2) plays a
     * Program « for free » and Chrome Reverie (3) calls a Legend « for free »: `free` 5. Any kind: 3 + 2 + 3 = 8
     * copies, turn 1 1 − C(32, 7) / C(40, 7) = 1 − 3 365 856 / 18 643 560 = 0.819463. Alt Cunningham's -1 €$ is a
     * Legend's, named and not counted.
     */
    public function testHanakoControlCostChanges(): void
    {
        $changes = (new CyberpunkAstKpi())->costChanges($this->population('Hanako Control BBG'));

        self::assertSame(3, $changes['by_kind']['this_card']['copies']);
        self::assertSame(3, $changes['by_kind']['another']['copies']);
        self::assertSame(5, $changes['by_kind']['free']['copies']);
        self::assertSame(8, $changes['any']['copies']);
        self::assertEqualsWithDelta(
            1 - 3365856 / 18643560,
            $changes['any']['probability']['first']['by_turn'][1],
            0.000001,
        );
        self::assertFalse($changes['applied']);
    }

    /**
     * IDEAL BLUE MONO BBB's 19 Units by printed power: 2 (4 copies), 3 (2), 4 (4), 6 (4), 7 (1), 8 (2) steal
     * ⌊P / 10⌋ + 1 = 1 Gig each, 17 copies; Placide: Voodoo Sentinel, power 10, steals 2, 2 copies. Two or more,
     * turn 1 on its 44 cards: 1 − C(42, 7) / C(44, 7) = 1 − (37 · 36) / (44 · 43) = 1 − 1 332 / 1 892 = 0.295983.
     */
    public function testIdealBlueMonoStealPower(): void
    {
        $steal = (new CyberpunkAttackKpi())->stealPower($this->population('IDEAL BLUE MONO BBB'));

        self::assertSame(['steals:1' => 17, 'steals:2' => 2], $steal['by_steals']);
        self::assertSame(0, $steal['no_power']);
        self::assertSame(2, $steal['two_or_more']['copies']);
        self::assertEqualsWithDelta(
            1 - 1332 / 1892,
            $steal['two_or_more']['probability']['first']['by_turn'][1],
            0.000001,
        );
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
