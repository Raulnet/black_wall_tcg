<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkInteractionSankey;
use App\Plugin\CyberpunkTCG\Deck\Build\Interaction\CyberpunkBuildInteractions;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The Sankey of the ten reference lists `make db-test` imports — cyberpunk E7/2.2: the counts of nodes of the
 * survey (cyberpunk E7/0.1, `#mesures-cp-e7-0-1`, Hanako Control BBG 49), one link per served edge, and NO LINK THAT
 * LOOPS — every link goes from one column to the next, so the graph is acyclic and `d3-sankey` never throws its
 * « circular link ».
 */
final class CyberpunkInteractionSankeyListsTest extends KernelTestCase
{
    /** deck name => [left (cards + rules), keys, right, links] — the survey's table */
    private const array SURVEY = [
        'gig control GGY' => [14, 10, 13, 53],
        'Hanako Control BBG' => [21, 13, 15, 60],
        'IDEAL BLUE MONO BBB' => [20, 9, 11, 62],
        'OLA RRG' => [16, 13, 14, 52],
        'ola RRY' => [17, 12, 10, 46],
        'YYR River' => [19, 14, 13, 58],
        'Relic Smasher YYY' => [18, 10, 12, 48],
        'YYR' => [17, 13, 10, 46],
        'OLA RRG Jackie' => [16, 12, 12, 49],
        'BBG Heavy draw' => [22, 10, 13, 60],
    ];

    public function test_the_eight_lists_have_the_survey_s_nodes_and_no_link_that_loops(): void
    {
        $sankeys = $this->sankeys();

        self::assertSame(array_keys(self::SURVEY), array_keys($sankeys));
        foreach ($sankeys as $name => [$served, $sankey]) {
            $columns = array_count_values(array_column($sankey['nodes'], 'column'));
            self::assertSame(self::SURVEY[$name], [
                $columns[0] ?? 0, $columns[1] ?? 0, $columns[2] ?? 0, \count($sankey['links']),
            ], $name);
            self::assertCount(\count($served['edges']), $sankey['links'], $name . ': one link per served edge');
            $ids = array_column($sankey['nodes'], 'id');
            self::assertSame($ids, array_values(array_unique($ids)), $name . ': stable, unique ids');
            $column = array_column($sankey['nodes'], 'column', 'id');
            foreach ($sankey['links'] as $link) {
                self::assertArrayHasKey($link['source'], $column, $name);
                self::assertArrayHasKey($link['target'], $column, $name);
                self::assertSame($column[$link['source']] + 1, $column[$link['target']], $name . ': no loop');
                self::assertSame(1, $link['value'], $name);
            }
        }
    }

    public function test_every_served_key_is_in_the_middle_with_its_mark(): void
    {
        foreach ($this->sankeys() as $name => [$served, $sankey]) {
            $keys = array_values(array_filter($sankey['nodes'], static fn (array $n): bool => 'key' === $n['kind']));
            self::assertSame(array_column($served['keys'], 'id'), array_column($keys, 'id'), $name);
            foreach ($served['keys'] as $i => $key) {
                $flag = $key['rival'] ? 'rival' : ($key['unfed'] ? 'unfed' : null);
                self::assertSame($flag, $keys[$i]['flag'], $name . ' ' . $key['key']);
                self::assertSame(1, $keys[$i]['column'], $name . ' ' . $key['key']);
            }
        }
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: array<string, mixed>}>
     */
    private function sankeys(): array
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
        $byName = [];
        foreach ($manager->getRepository(Deck::class)->findBy(['game' => $game]) as $deck) {
            $served = $interactions->of($deck);
            $byName[(string) $deck->getName()] = [$served, (new CyberpunkInteractionSankey())->sankey($served)];
        }
        $sankeys = [];
        foreach (array_keys(self::SURVEY) as $name) {
            if (isset($byName[$name])) {
                $sankeys[$name] = $byName[$name];
            }
        }

        return $sankeys + $byName;
    }
}
