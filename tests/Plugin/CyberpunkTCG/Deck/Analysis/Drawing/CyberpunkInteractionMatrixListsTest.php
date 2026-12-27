<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkInteractionMatrix;
use App\Plugin\CyberpunkTCG\Deck\Build\Interaction\CyberpunkBuildInteractions;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The matrix cards × keys — cyberpunk E7/2.1 — of the ten reference lists `make db-test` imports, prepared from
 * the graph `CyberpunkBuildInteractions` serves: its dimensions are the counts of the survey
 * (`docs/tasks/cyberpunk/E7-vues-des-interactions/0.1-ce-que-la-matrice-et-le-sankey-demandent.md#mesures-cp-e7-0-1`)
 * — linked cards, keys, rules, the non-empty cells of the cards' rows, the cells a card both provides and demands,
 * the cells of the rules' rows (one per served link rule → key).
 */
final class CyberpunkInteractionMatrixListsTest extends KernelTestCase
{
    /**
     * list name => [linked cards, keys, of which unfed, of which rival, rules, non-empty card cells, both,
     * rule cells]
     */
    private const array SURVEY = [
        'gig control GGY' => [16, 10, 0, 4, 3, 41, 6, 6],
        'BBG Heavy draw' => [19, 10, 2, 0, 3, 51, 4, 5],
        'Hanako Control BBG' => [18, 13, 2, 3, 3, 51, 4, 5],
        'IDEAL BLUE MONO BBB' => [22, 9, 0, 0, 4, 54, 2, 6],
        'OLA RRG' => [17, 13, 0, 3, 4, 40, 5, 7],
        'OLA RRG Jackie' => [17, 12, 0, 3, 4, 38, 4, 7],
        'ola RRY' => [14, 12, 0, 2, 5, 34, 4, 8],
        'YYR River' => [19, 14, 0, 3, 5, 46, 3, 9],
        'Relic Smasher YYY' => [17, 10, 0, 1, 6, 36, 3, 9],
        'YYR' => [16, 13, 0, 3, 5, 35, 3, 8],
    ];

    public function test_the_dimensions_of_each_list_are_the_counts_of_the_survey(): void
    {
        self::bootKernel();
        $manager = self::getContainer()->get('doctrine.orm.entity_manager');
        \assert($manager instanceof EntityManagerInterface);
        $game = $manager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $interactions = self::getContainer()->get(CyberpunkBuildInteractions::class);
        \assert($interactions instanceof CyberpunkBuildInteractions);
        $measured = [];
        foreach ($manager->getRepository(Deck::class)->findBy(['game' => $game]) as $deck) {
            $measured[(string) $deck->getName()] = $this->dimensions(
                (new CyberpunkInteractionMatrix())->matrix($interactions->of($deck)),
            );
        }
        ksort($measured);
        $expected = self::SURVEY;
        ksort($expected);

        self::assertSame($expected, $measured);
    }

    /**
     * @param array{columns: list<array<string, mixed>>, rows: list<array<string, mixed>>} $matrix
     *
     * @return list<int>
     */
    private function dimensions(array $matrix): array
    {
        $cards = array_values(array_filter($matrix['rows'], static fn (array $row): bool => 'card' === $row['kind']));
        $cells = array_merge([], ...array_map(static fn (array $row): array => array_filter($row['cells']), $cards));

        return [
            \count($cards),
            \count($matrix['columns']),
            \count(array_filter($matrix['columns'], static fn (array $column): bool => 'unfed' === $column['flag'])),
            \count(array_filter($matrix['columns'], static fn (array $column): bool => 'rival' === $column['flag'])),
            \count($matrix['rows']) - \count($cards),
            \count($cells),
            \count(array_filter($cells, static fn (array $cell): bool => 'both' === $cell['sense'])),
            \count(array_merge([], ...array_map(
                static fn (array $row): array => array_filter($row['cells']),
                array_filter($matrix['rows'], static fn (array $row): bool => 'rule' === $row['kind']),
            ))),
        ];
    }
}
