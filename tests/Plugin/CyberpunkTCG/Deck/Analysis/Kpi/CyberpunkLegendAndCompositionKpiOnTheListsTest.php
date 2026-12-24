<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulationBuilder;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationAsts;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkCompositionKpi;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkLegendKpi;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckLegality;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkRamLimits;
use App\Repository\DeckCardRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `legend_profile`, `ram_profile`, `composition` and `legality` on the imported lists of `Resources/Decks/` (cyberpunk
 * E5/2.6), the population built as `CyberpunkDeckPopulationBuilderTest` builds it. The expected values are those of
 * the survey (0.1, `#familles-de-kpi` and its measures), never recomputed here.
 */
final class CyberpunkLegendAndCompositionKpiOnTheListsTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    private CyberpunkDeckPopulationBuilder $builder;

    private Game $game;

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $game = $entityManager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        $this->builder = new CyberpunkDeckPopulationBuilder(new CyberpunkPopulationAsts(\dirname(__DIR__, 6)));
    }

    public function testGigControlHasNoLegendThatCanJoinTheField(): void
    {
        $payload = (new CyberpunkLegendKpi())->legendProfile($this->population('gig control GGY'));

        self::assertSame(0, $payload['can_join_field']);
        self::assertSame([null, null, null], array_column($payload['legends'], 'cost'));
        self::assertSame(['Green', 'Yellow', 'Green'], array_column($payload['legends'], 'color'));
        self::assertSame([['spend'], [], ['call', 'spend']], array_column($payload['legends'], 'keywords'));
    }

    public function testOlaRrgHasTwoLegendsThatCanJoinTheFieldVAtFiveAndAdamSmasherAtNine(): void
    {
        $payload = (new CyberpunkLegendKpi())->legendProfile($this->population('ola rrg'));
        $byName = array_column($payload['legends'], null, 'name');

        self::assertSame(2, $payload['can_join_field']);
        self::assertSame(5, $byName['V: Streetkid']['cost']);
        self::assertTrue($byName['V: Streetkid']['can_join_field']);
        self::assertContains('go_solo', $byName['V: Streetkid']['keywords']);
        $adam = $this->named($byName, 'Adam Smasher');
        self::assertSame(9, $adam['cost']);
        self::assertContains('go_solo', $adam['keywords']);
        $saburo = $this->named($byName, 'Saburo');
        self::assertNull($saburo['cost']);
        self::assertFalse($saburo['can_join_field']);
    }

    public function testGigControlRamProfileIsGreenFourUsedThreeAndYellowTwoUsedTwo(): void
    {
        $colors = self::composition()->ramProfile($this->population('gig control GGY'))['colors'];

        self::assertSame(['limit' => 4, 'max_used' => 3, 'margin' => 1], $colors['Green']);
        self::assertSame(['limit' => 2, 'max_used' => 2, 'margin' => 0], $colors['Yellow']);
        self::assertSame(['limit' => 0, 'max_used' => null, 'margin' => null], $colors['Red']);
        self::assertSame(['limit' => 0, 'max_used' => null, 'margin' => null], $colors['Blue']);
    }

    public function testRelicSmasherUsesItsWholeYellowRam(): void
    {
        $colors = self::composition()->ramProfile($this->population('relic smasher'))['colors'];

        self::assertSame(['limit' => 6, 'max_used' => 6, 'margin' => 0], $colors['Yellow']);
    }

    public function testGigControlCompositionIsTheSurveys(): void
    {
        $payload = self::composition()->composition($this->population('gig control GGY'));

        self::assertSame(40, $payload['main_size']);
        self::assertSame(['Legend' => 0, 'Unit' => 15, 'Gear' => 12, 'Program' => 13], $payload['by_type']);
        self::assertSame(['Red' => 0, 'Green' => 26, 'Blue' => 0, 'Yellow' => 14], $payload['by_color']);
        self::assertSame(
            ['cost:1' => 12, 'cost:2' => 11, 'cost:3' => 8, 'cost:4' => 2, 'cost:5' => 5, 'cost:7' => 2],
            $payload['by_cost'],
        );
        self::assertSame(['with' => 25, 'without' => 15], $payload['by_sell_tag']);
        // every card that prints a power: the survey's Units (2:6 4:2 7:2 8:5) and the twelve Gears (0:3 1:3 2:6)
        self::assertSame(
            ['power:0' => 3, 'power:1' => 3, 'power:2' => 12, 'power:4' => 2, 'power:7' => 2, 'power:8' => 5,
                'power:none' => 13],
            $payload['by_power'],
        );
    }

    public function testTheLegalityOfGigControlIsItsChecklistCopied(): void
    {
        $deck = $this->deck('gig control GGY');
        $legality = static::getContainer()->get(CyberpunkDeckLegality::class);
        \assert($legality instanceof CyberpunkDeckLegality);
        $checks = $legality->checks($deck, $this->sections($deck));

        $payload = self::composition()->legality($checks)[CyberpunkCompositionKpi::LEGALITY];

        self::assertCount(\count($checks), $payload['checks']);
        self::assertSame(0, $payload['statuses']['fail']);
        self::assertContains('7.3.4', $payload['rules']);
        foreach ($checks as $index => $check) {
            self::assertSame($check->rule, $payload['checks'][$index]['rule']);
            self::assertSame($check->status, $payload['checks'][$index]['status']);
        }
    }

    public function testEveryListHasItsFourPayloadsSerialisableAsJson(): void
    {
        $decks = $this->entityManager->getRepository(Deck::class)->findBy(['game' => $this->game, 'imported' => true]);
        self::assertCount(9, $decks);
        foreach ($decks as $deck) {
            $population = $this->builder->of($this->sections($deck));
            $payloads = [
                ...(new CyberpunkLegendKpi())->payloads($population),
                ...self::composition()->payloads($population),
            ];

            self::assertSame(['legend_profile', 'ram_profile', 'composition'], array_keys($payloads));
            $json = (string) json_encode($payloads, \JSON_PRESERVE_ZERO_FRACTION);
            self::assertSame($payloads, json_decode($json, true), (string) $deck->getName());
            self::assertSame($population->mainSize(), $payloads['composition']['main_size']);
            self::assertSame($population->mainSize(), array_sum($payloads['composition']['by_type']));
        }
    }

    private static function composition(): CyberpunkCompositionKpi
    {
        return new CyberpunkCompositionKpi(new CyberpunkRamLimits());
    }

    /**
     * @param array<string, array<string, mixed>> $byName
     *
     * @return array<string, mixed>
     */
    private function named(array $byName, string $prefix): array
    {
        foreach ($byName as $name => $legend) {
            if (str_starts_with($name, $prefix)) {
                return $legend;
            }
        }
        self::fail(\sprintf('No Legend named « %s… ».', $prefix));
    }

    private function population(string $name): CyberpunkDeckPopulation
    {
        return $this->builder->of($this->sections($this->deck($name)));
    }

    private function deck(string $name): Deck
    {
        $decks = $this->entityManager->getRepository(Deck::class)->findBy(['game' => $this->game, 'imported' => true]);
        foreach ($decks as $deck) {
            if (mb_strtolower((string) $deck->getName()) === $name) {
                return $deck;
            }
        }
        self::markTestSkipped(\sprintf('The list « %s » is not in the test database (make db-test).', $name));
    }

    /** @return array<string, list<DeckCard>> */
    private function sections(Deck $deck): array
    {
        $repository = static::getContainer()->get(DeckCardRepository::class);
        \assert($repository instanceof DeckCardRepository);

        return $repository->findByDeckGroupedBySection($deck);
    }
}
