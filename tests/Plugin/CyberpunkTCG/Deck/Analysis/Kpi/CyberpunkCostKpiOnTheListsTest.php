<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkCostKpi;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The €$ and cost family on the imported lists of `Resources/Decks/` (cyberpunk E5/2.5): `ola_rrg` has two Legends
 * that can join the field (V: Streetkid at 5 €$, Adam Smasher at 9), `gig_control_ggy` none.
 */
final class CyberpunkCostKpiOnTheListsTest extends KernelTestCase
{
    private const array FIRST = [1 => 2, 2 => 5, 3 => 6, 4 => 7, 5 => 8, 6 => 9, 7 => 10, 8 => 11, 9 => 12, 10 => 13];

    public function testOlaRrgHasBothTablesAndRetainsVStreetkid(): void
    {
        $budget = (new CyberpunkCostKpi())->budgetByTurn($this->population('OLA RRG'));
        $gone = $budget['legend_gone'];

        self::assertIsArray($gone);
        self::assertSame('V: Streetkid', $gone['legend']['name']);
        self::assertSame(5, $gone['legend']['cost']);
        self::assertSame(2, $gone['by_seat']['first']['gone_on']);
        self::assertSame(2, $gone['by_seat']['second']['gone_on']);
        self::assertSame(5, $gone['by_seat']['first']['by_turn'][3]['ceiling']);
        self::assertSame(6, $budget['legends_kept']['by_seat']['first']['by_turn'][3]['ceiling']);
    }

    public function testGigControlHasTheLegendsKeptTableOnly(): void
    {
        $budget = (new CyberpunkCostKpi())->budgetByTurn($this->population('gig control GGY'));

        self::assertArrayHasKey('legend_gone', $budget);
        self::assertNull($budget['legend_gone']);
        self::assertSame(self::FIRST, array_map(
            static fn (array $row): int => $row['ceiling'],
            $budget['legends_kept']['by_seat']['first']['by_turn'],
        ));
        self::assertSame(4, $budget['legends_kept']['by_seat']['second']['by_turn'][1]['ceiling']);
    }

    public function testGigControlCostCurveIsItsComposition(): void
    {
        $curve = (new CyberpunkCostKpi())->costCurve($this->population('gig control GGY'));

        self::assertSame(
            ['cost:1' => 12, 'cost:2' => 11, 'cost:3' => 8, 'cost:4' => 2, 'cost:5' => 5, 'cost:7' => 2],
            $curve['by_cost'],
        );
        self::assertSame(0, $curve['without_cost']);
        self::assertSame(round(105 / 40, 6), $curve['average_cost']);
    }

    /**
     * gig control GGY on turn 1. Its main deck, 40 cards, by printed cost: 1:12 2:11 3:8 4:2 5:5 7:2; C(40, 7) = 18 643
     * 560.
     *
     * - `spend_all`, first seat (ceiling 2, 7 cards seen): the ceiling is filled exactly by a 2 or by two 1s, the 17
     *   copies of cost 3 or more fill nothing; it fails with no 2 and at most one 1 among the 7:
     *   C(17, 7) + 12 · C(17, 6) = 19 448 + 12 · 12 376 = 167 960, so 1 − 167 960 / 18 643 560 = 0.990991;
     * - `curve_top`, first seat: 2 · P(a 2 seen) + 1 · P(no 2, a 1 seen)
     *   = 2 · (1 − C(29, 7) / C(40, 7)) + (C(29, 7) − C(17, 7)) / C(40, 7), C(29, 7) = 1 560 780: 1.91524;
     * - `curve_top`, second seat (ceiling 4): E(top) = Σ over c = 1…4 of P(a card of cost c to 4 seen), 33, 21, 10 and
     *   2 copies: 4 − (C(7, 7) + C(19, 7) + C(30, 7) + C(38, 7)) / C(40, 7)
     *   = 4 − (1 + 50 388 + 2 035 800 + 12 620 256) / 18 643 560 = 3.211178.
     */
    public function testGigControlPlayabilityOnTurnOne(): void
    {
        $playability = (new CyberpunkCostKpi())->playability($this->population('gig control GGY'));
        $spendAll = $playability['spend_all']['by_seat'];
        $curveTop = $playability['curve_top']['by_seat'];

        self::assertEqualsWithDelta(1 - 167960 / 18643560, $spendAll['first']['by_turn'][1], 0.000001);
        self::assertEqualsWithDelta(
            2 * (1 - 1560780 / 18643560) + (1560780 - 19448) / 18643560,
            $curveTop['first']['by_turn'][1],
            0.000001,
        );
        self::assertEqualsWithDelta(
            4 - (1 + 50388 + 2035800 + 12620256) / 18643560,
            $curveTop['second']['by_turn'][1],
            0.000001,
        );
    }

    /**
     * The turn D a Legend with a cost leaves for the field: the first turn whose Legends-kept ceiling pays it. Relic
     * Smasher's Rogue Amendiares: Preem Solo costs 7, its two other Legends have none: first seat 2, 5, 6, 7 → 4,
     * second 4, 5, 6, 7 → 4. YYR's Adam Smasher: Ender of Legends costs 9: first 2, 5, 6, 7, 8, 9 → 6, second 4, 5, 6,
     * 7, 8, 9 → 6.
     */
    public function testRelicSmasherLosesItsLegendOnTurnFourAndYyrOnTurnSix(): void
    {
        $lists = [
            'Relic Smasher YYY' => ['Rogue Amendiares: Preem Solo', 7, 4],
            'YYR' => ['Adam Smasher: Ender of Legends', 9, 6],
        ];
        foreach ($lists as $name => [$legend, $cost, $turn]) {
            $gone = (new CyberpunkCostKpi())->budgetByTurn($this->population($name))['legend_gone'];

            self::assertIsArray($gone, $name);
            self::assertSame($legend, $gone['legend']['name']);
            self::assertSame($cost, $gone['legend']['cost']);
            self::assertSame($turn, $gone['by_seat']['first']['gone_on'], $name);
            self::assertSame($turn, $gone['by_seat']['second']['gone_on'], $name);
        }
    }

    public function testEveryListHasItsThreePayloadsWithProbabilitiesInRange(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $game = $entityManager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        $decks = $entityManager->getRepository(Deck::class)->findBy(['game' => $game, 'imported' => true]);
        self::assertCount(10, $decks);
        foreach ($decks as $deck) {
            $population = $this->population((string) $deck->getName());
            $payloads = (new CyberpunkCostKpi())->payloads($population);

            self::assertSame(['budget_by_turn', 'cost_curve', 'playability'], array_keys($payloads));
            $json = (string) json_encode($payloads, \JSON_PRESERVE_ZERO_FRACTION);
            self::assertSame($payloads, json_decode($json, true), (string) $deck->getName());
            foreach (['first', 'second'] as $seat) {
                foreach ($payloads['playability']['spend_all']['by_seat'][$seat]['by_turn'] as $probability) {
                    self::assertGreaterThanOrEqual(0.0, $probability);
                    self::assertLessThanOrEqual(1.0, $probability);
                }
            }
        }
    }

    private function population(string $name): CyberpunkDeckPopulation
    {
        self::bootKernel();
        $population = PopulationOf::imported(static::getContainer(), $name);
        if (null === $population) {
            self::markTestSkipped(\sprintf('The list « %s » is not in the test database (make db-test).', $name));
        }

        return $population;
    }
}
