<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkAnalysisDrawing;
use App\Plugin\CyberpunkTCG\Deck\Build\Analysis\CyberpunkBuildAnalysis;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

/**
 * The analysis of a Cyberpunk deck drawn on the server — cyberpunk E6/3.2 — rendered for the nine reference lists
 * `make db-test` imports: each is analysed inside a transaction rolled back after the test (`db-test` stores no
 * analysis, ADR 0162), served by `CyberpunkBuildAnalysisView`, prepared by `CyberpunkAnalysisDrawing` and written by
 * `templates/deck/cyberpunk_tcg/analysis/_analysis.html.twig`.
 *
 * What it holds: the seven families in the design's order, both seats drawn, only classes the layer or the theme
 * defines, no `style=""` but a geometry, no literal colour in the templates, no « composition » nor checklist block,
 * and no word that judges (ADR 0642).
 */
final class CyberpunkAnalysisDrawingRenderTest extends KernelTestCase
{
    private const string TEMPLATES = '/templates/deck/cyberpunk_tcg/analysis';

    private const array FAMILIES = [
        'draw' => 'Draw',
        'cost' => '€$ and cost',
        'legends' => 'Legends and RAM',
        'gigs' => 'Gigs and Street Cred',
        'effects' => 'Effects',
        'attack' => 'Attack and reaction',
        'inter' => 'Interactions',
    ];

    /** A geometry carried by a value, the only `style=""` the templates may write (ADR 0633). */
    private const string GEOMETRY = '/^(?:(?:left|width|height|bottom):-?\d+(?:\.\d+)?%'
        . '|flex:\d+(?:\.\d+)? 0 0|flex:0 0 \d+(?:\.\d+)?%|top:auto|bottom:calc\(\d+(?:\.\d+)?% \+ 2px\))'
        . '(?:;(?:left|width):-?\d+(?:\.\d+)?%|;bottom:calc\(\d+(?:\.\d+)?% \+ 2px\))*$/';

    /** Words that would judge a value; the gauge situates, it does not judge (ADR 0642). */
    private const string JUDGING = '/\b(?:(?:highest|lowest|above|below) (?:of|in|every list of) the corpus'
        . '|below every list|best|worst|good|bad|weak|strong|too (?:few|many))\b/i';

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

    public function test_the_eight_lists_draw_the_seven_families_in_order_for_both_seats(): void
    {
        $renders = $this->renders();

        self::assertCount(9, $renders);
        foreach ($renders as $name => [$drawing, $html]) {
            self::assertSame(array_keys(self::FAMILIES), array_column($drawing['families'], 'id'), $name);
            self::assertSame(array_values(self::FAMILIES), array_column($drawing['families'], 'name'), $name);
            self::assertSame(['first', 'second'], array_column($drawing['seats'], 'id'), $name);
            preg_match_all('/<section class="rb-cp-anfam" id="an-([a-z]+)"/', $html, $first);
            self::assertSame(array_keys(self::FAMILIES), $first[1], $name);
            preg_match_all('/<section class="rb-cp-anfam" id="an-second-([a-z]+)"/', $html, $second);
            self::assertSame(\array_slice(array_keys(self::FAMILIES), 0, 6), $second[1], $name);
            self::assertStringContainsString('<div data-cp-seat="first" aria-label="First player">', $html, $name);
            $second = '<div data-cp-seat="second" aria-label="Second player" hidden>';
            self::assertStringContainsString($second, $html, $name);
            self::assertSame(1, substr_count($html, 'data-cp-family="inter"'), $name);
            self::assertSame(2 * 21, substr_count($html, '<article class="rb-cp-block'), $name);
        }
    }

    public function test_every_class_drawn_is_defined_by_the_layer_the_theme_or_bootstrap(): void
    {
        $sheets = '';
        foreach (glob(\dirname(__DIR__, 6) . '/public/css/*.css') ?: [] as $sheet) {
            $sheets .= (string) file_get_contents($sheet);
        }
        $expected = ['rb-cp-anhead', 'rb-cp-prov', 'rb-cp-block', 'rb-cp-grounds', 'rb-cp-rank', 'rb-cp-rank--flat',
            'rb-cp-lines', 'rb-cp-curve', 'rb-cp-stack', 'rb-cp-hbar', 'rb-cp-range', 'rb-cp-ram', 'rb-cp-mults',
            'rb-cp-count', 'rb-cp-cardchip', 'rb-health', 'rb-params'];
        foreach ($this->renders() as $name => [, $html]) {
            preg_match_all('/class="([^"]*)"/', $html, $matches);
            $classes = array_unique(array_merge(...array_map(
                static fn (string $c): array => preg_split('/\s+/', trim($c)) ?: [],
                $matches[1],
            )));
            foreach ($expected as $class) {
                self::assertContains($class, $classes, $name);
            }
            foreach ($classes as $class) {
                if (str_starts_with($class, 'rb-')) {
                    $defined = '/\.' . preg_quote($class, '/') . '(?![\w-])/';
                    self::assertMatchesRegularExpression($defined, $sheets, $name . ': ' . $class);
                }
            }
        }
    }

    public function test_a_style_is_only_a_geometry_and_no_template_writes_a_colour(): void
    {
        foreach ($this->renders() as $name => [, $html]) {
            preg_match_all('/style="([^"]*)"/', $html, $styles);
            self::assertNotEmpty($styles[1], $name);
            foreach (array_unique($styles[1]) as $style) {
                self::assertMatchesRegularExpression(self::GEOMETRY, $style, $name);
            }
        }
        $templates = glob(\dirname(__DIR__, 6) . self::TEMPLATES . '/{,parts/}*.twig', \GLOB_BRACE) ?: [];
        self::assertGreaterThanOrEqual(17, \count($templates));
        foreach ($templates as $template) {
            $source = (string) file_get_contents($template);
            $colour = '/#[0-9a-fA-F]{3,8}\b|\b(?:rgba?|hsla?|oklch)\(|var\(--/';
            self::assertDoesNotMatchRegularExpression($colour, $source, $template);
            $appearance = '/style="[^"{]*(?:color|background|border|font)/';
            self::assertDoesNotMatchRegularExpression($appearance, $source, $template);
        }
    }

    public function test_the_served_figures_are_drawn_and_nothing_else(): void
    {
        foreach ($this->renders() as $name => [$drawing, $html]) {
            $text = html_entity_decode(strip_tags($html));
            self::assertDoesNotMatchRegularExpression(self::JUDGING, $text, $name);
            self::assertStringNotContainsString('rb-cp-block__key">composition', $html, $name);
            self::assertStringNotContainsString('rb-cp-block__key">legality', $html, $name);
            self::assertStringNotContainsString('Not in this analysis.', $html, $name);
            preg_match_all('/<span class="rb-cp-rank__n">([^<]*)<\/span>/', $html, $ranks);
            foreach (array_unique($ranks[1]) as $rank) {
                self::assertMatchesRegularExpression('/^(?:\d+\/\d+|all \d+|all|outside)$/', $rank, $name);
            }
            self::assertSame(6, \count($drawing['seats'][0]['families']), $name);
            self::assertSame([5, 6, 2, 4, 4, 3], array_column($drawing['seats'][0]['families'], 'count'), $name);
        }
    }

    public function test_a_legend_gone_to_the_field_is_drawn_beside_the_legends_kept(): void
    {
        $renders = $this->renders();

        self::assertStringContainsString('No « Legend gone to the field » table', $renders['Hanako Control BBG'][1]);
        self::assertStringContainsString('V: Streetkid (cost 5) goes to the field on turn 2.', $renders['OLA RRG'][1]);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    private function renders(): array
    {
        $container = self::getContainer();
        $analysis = $container->get(CyberpunkBuildAnalysis::class);
        $drawing = new CyberpunkAnalysisDrawing();
        $twig = $container->get(Environment::class);
        \assert($analysis instanceof CyberpunkBuildAnalysis && $twig instanceof Environment);
        $renders = [];
        foreach ($this->entityManager()->getRepository(Deck::class)->findBy(['game' => $this->game]) as $deck) {
            $drawn = $drawing->draw($analysis->run($deck));
            $html = $twig->render('deck/cyberpunk_tcg/analysis/_analysis.html.twig', [
                'drawing' => $drawn,
                'rules_game' => $this->game->getId(),
            ]);
            $renders[(string) $deck->getName()] = [$drawn, $html];
        }
        ksort($renders);

        return $renders;
    }

    private function entityManager(): EntityManagerInterface
    {
        $manager = self::getContainer()->get('doctrine.orm.entity_manager');
        \assert($manager instanceof EntityManagerInterface);

        return $manager;
    }
}
