<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkAnalysisDrawing;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkInteractionMatrix;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkInteractionSankey;
use App\Plugin\CyberpunkTCG\Deck\Build\Analysis\CyberpunkBuildAnalysis;
use App\Plugin\CyberpunkTCG\Deck\Build\Interaction\CyberpunkBuildInteractions;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

/**
 * The family « Interactions » drawn on the server — cyberpunk E6/3.3 (ADR 0637, ADR 0638, ADR 0642) — for the
 * eight reference lists `make db-test` imports: the analysis run inside a transaction rolled back after the test, the
 * graph served by `CyberpunkBuildInteractions` for the deck as it is, both passed to
 * `CyberpunkAnalysisDrawing::draw()` and written by `_analysis.html.twig`.
 *
 * What it holds: one row per served key in the served order, the served copies and no other number, a key without a
 * provider marked, the mention, the button of the matrix (cyberpunk E7/5.1, ADR 0657: the matrix served beside the
 * drawing, as the drawing context does) and no more of the graph, only classes the layer, the theme or Bootstrap
 * define, no `style=""` but a width, no word that judges.
 */
final class CyberpunkInteractionsRenderTest extends KernelTestCase
{
    private const string JUDGING = '/\b(?:best|worst|good|bad|weak|strong|too (?:few|many)|missing|lacks?)\b/i';

    private Connection $connection;

    private Game $game;

    protected function setUp(): void
    {
        self::bootKernel();
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        $this->connection = $this->entityManager()->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    public function test_each_served_key_is_one_row_with_its_served_copies(): void
    {
        $renders = $this->renders();

        self::assertCount(8, $renders);
        foreach ($renders as $name => [$served, $html]) {
            $section = $this->section($html);
            $keys = array_column($served['keys'], 'key');
            self::assertNotEmpty($keys, $name);
            preg_match_all('/<div class="rb-cp-supply" data-cp-key="([^"]+)"/', $section, $rows);
            self::assertSame($keys, array_map('html_entity_decode', $rows[1]), $name);
            self::assertStringContainsString(
                'interactions · ' . \count($keys) . ' key' . (1 === \count($keys) ? '' : 's'),
                $section,
                $name,
            );
            $copies = [];
            foreach ($served['keys'] as $key) {
                array_push($copies, ...array_filter(
                    [$key['providers']['copies'], $key['demanders']['copies']],
                    static fn (int $n): bool => $n > 0,
                ));
            }
            preg_match_all('/<span class="rb-cp-supply__n">(\d+)<\/span>/', $section, $numbers);
            self::assertSame($copies, array_map('intval', $numbers[1]), $name);
        }
    }

    public function test_a_key_without_a_provider_is_marked_and_named(): void
    {
        foreach ($this->renders() as $name => [$served, $html]) {
            $section = html_entity_decode($this->section($html), \ENT_QUOTES);
            $unfed = array_values(array_filter($served['keys'], static fn (array $key): bool => $key['unfed']));
            $rival = array_values(array_filter($served['keys'], static fn (array $key): bool => $key['rival']));
            self::assertSame(\count($unfed), substr_count($section, 'rb-cp-supply__key--unfed'), $name);
            self::assertSame(\count($rival), substr_count($section, 'rb-cp-supply__key--rival'), $name);
            self::assertSame(\count($unfed), substr_count($section, '∅ nothing in the deck provides it'), $name);
            self::assertSame(\count($rival), substr_count($section, "not the deck's to provide"), $name);
            foreach ($unfed as $key) {
                self::assertStringContainsString($key['label'] . ' (demanded by ', $section, $name);
            }
        }
    }

    public function test_the_mention_and_the_buttons_of_the_two_views_are_drawn_once_the_graph_s_no_more(): void
    {
        foreach ($this->renders() as $name => [, $html]) {
            self::assertSame(1, substr_count($html, 'data-cp-family="inter"'), $name);
            self::assertSame(1, substr_count($html, 'Reads the deck as it is now, not the stored analysis.'), $name);
            self::assertSame(1, substr_count($html, '>Open the matrix</button>'), $name);
            $button = 'data-cp-view-open="matrix" aria-controls="an-inter-matrix"';
            self::assertSame(1, substr_count($html, $button), $name);
            self::assertSame(1, substr_count($html, 'data-cp-view-title="Cards × keys"'), $name);
            self::assertSame(1, substr_count($html, '<div id="an-inter-matrix" data-cp-view="matrix" hidden>'), $name);
            $sankey = 'data-cp-view-open="sankey" aria-controls="an-inter-sankey"';
            self::assertSame(1, substr_count($html, $sankey), $name);
            self::assertSame(1, substr_count($html, '>Open the Sankey</button>'), $name);
            self::assertStringNotContainsString('data-cp-graph', $html, $name);
            self::assertStringNotContainsString('Open the interaction graph', $html, $name);
            self::assertSame(2 * 21 + 1, substr_count($html, '<article class="rb-cp-block'), $name);
        }
    }

    public function test_the_table_writes_only_defined_classes_a_width_and_no_judging_word(): void
    {
        $sheets = '';
        foreach (glob(\dirname(__DIR__, 6) . '/public/css/*.css') ?: [] as $sheet) {
            $sheets .= (string) file_get_contents($sheet);
        }
        foreach ($this->renders() as $name => [, $html]) {
            $section = $this->section($html);
            preg_match_all('/class="([^"]*)"/', $section, $matches);
            $classes = array_unique(array_merge(...array_map(
                static fn (string $c): array => preg_split('/\s+/', trim($c)) ?: [],
                $matches[1],
            )));
            foreach (['rb-cp-supply', 'rb-cp-supply__bar', 'rb-cp-supply__who', 'rb-cp-supply__key'] as $class) {
                self::assertContains($class, $classes, $name);
            }
            foreach ($classes as $class) {
                if (str_starts_with($class, 'rb-')) {
                    $defined = '/\.' . preg_quote($class, '/') . '(?![\w-])/';
                    self::assertMatchesRegularExpression($defined, $sheets, $name . ': ' . $class);
                }
            }
            preg_match_all('/style="([^"]*)"/', $section, $styles);
            foreach (array_unique($styles[1]) as $style) {
                self::assertMatchesRegularExpression('/^width:\d+(?:\.\d+)?%$/', $style, $name);
            }
            self::assertDoesNotMatchRegularExpression(self::JUDGING, html_entity_decode(strip_tags($section)), $name);
        }
    }

    public function test_without_the_graph_the_family_keeps_its_place_and_draws_neither_table_nor_button(): void
    {
        $deck = $this->entityManager()->getRepository(Deck::class)->findOneBy(['game' => $this->game]);
        self::assertInstanceOf(Deck::class, $deck);
        $analysis = self::getContainer()->get(CyberpunkBuildAnalysis::class);
        \assert($analysis instanceof CyberpunkBuildAnalysis);

        $drawn = (new CyberpunkAnalysisDrawing())->draw($analysis->run($deck));

        self::assertNull($drawn['interactions']['table']);
        $html = $this->twig()->render('deck/cyberpunk_tcg/analysis/_analysis.html.twig', ['drawing' => $drawn]);
        self::assertStringNotContainsString('rb-cp-supply', $html);
        self::assertStringNotContainsString('data-cp-view-open', $html, 'without the matrix, no button opens it');
        self::assertStringNotContainsString('data-cp-graph', $html);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    private function renders(): array
    {
        $container = self::getContainer();
        $analysis = $container->get(CyberpunkBuildAnalysis::class);
        $interactions = $container->get(CyberpunkBuildInteractions::class);
        \assert($analysis instanceof CyberpunkBuildAnalysis && $interactions instanceof CyberpunkBuildInteractions);
        $drawing = new CyberpunkAnalysisDrawing();
        $renders = [];
        foreach ($this->entityManager()->getRepository(Deck::class)->findBy(['game' => $this->game]) as $deck) {
            $served = $interactions->of($deck);
            $drawn = $drawing->draw($analysis->run($deck), $served);
            $drawn['interactions']['matrix'] = (new CyberpunkInteractionMatrix())->matrix($served);
            $drawn['interactions']['sankey'] = (new CyberpunkInteractionSankey())->sankey($served);
            $html = $this->twig()->render('deck/cyberpunk_tcg/analysis/_analysis.html.twig', [
                'drawing' => $drawn,
                'rules_game' => $this->game->getId(),
            ]);
            $renders[(string) $deck->getName()] = [$served, $html];
        }
        ksort($renders);

        return $renders;
    }

    private function section(string $html): string
    {
        $start = strpos($html, '<section class="rb-cp-anfam" id="an-inter"');
        self::assertIsInt($start);
        // The table alone: the matrix, served beside it since cyberpunk E7/4.1, has its own test.
        $end = strpos($html, '<div id="an-inter-matrix"', $start);

        return substr($html, $start, false === $end ? null : $end - $start);
    }

    private function twig(): Environment
    {
        $twig = self::getContainer()->get(Environment::class);
        \assert($twig instanceof Environment);

        return $twig;
    }

    private function entityManager(): EntityManagerInterface
    {
        $manager = self::getContainer()->get('doctrine.orm.entity_manager');
        \assert($manager instanceof EntityManagerInterface);

        return $manager;
    }
}
