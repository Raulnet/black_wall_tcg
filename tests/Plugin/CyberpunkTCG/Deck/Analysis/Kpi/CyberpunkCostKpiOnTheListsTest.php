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
 * that can join the field (V: Streetkid at 5 €$, Adam Smasher at 9), `gig_control` none.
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
        $budget = (new CyberpunkCostKpi())->budgetByTurn($this->population('gig control'));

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
        $curve = (new CyberpunkCostKpi())->costCurve($this->population('gig control'));

        self::assertSame(
            [
                ['cost' => 1, 'copies' => 12], ['cost' => 2, 'copies' => 11], ['cost' => 3, 'copies' => 8],
                ['cost' => 4, 'copies' => 2], ['cost' => 5, 'copies' => 5], ['cost' => 7, 'copies' => 2],
            ],
            $curve['by_cost'],
        );
        self::assertSame(0, $curve['without_cost']);
        self::assertSame(round(105 / 40, 6), $curve['average_cost']);
    }

    public function testEveryListHasItsThreePayloadsWithProbabilitiesInRange(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $game = $entityManager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        $decks = $entityManager->getRepository(Deck::class)->findBy(['game' => $game, 'imported' => true]);
        self::assertCount(8, $decks);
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
