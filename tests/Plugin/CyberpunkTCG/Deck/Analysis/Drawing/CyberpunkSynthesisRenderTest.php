<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

use App\Core\Deck\Baseline\CorpusBaselineStore;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckAnalyse;
use App\Core\Deck\Legality\LegalityCheck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckAnalyse;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulationBuilder;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationAsts;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkAnalysisDrawing;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkLegalitySummary;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkSynthesis;
use App\Plugin\CyberpunkTCG\Deck\Analysis\StandsOut\CyberpunkStandOutFamily;
use App\Plugin\CyberpunkTCG\Deck\Analysis\StandsOut\CyberpunkStandsOut;
use App\Plugin\CyberpunkTCG\Deck\Build\Analysis\CyberpunkBuildAnalysisView;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckLegality;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkDeckInteractions;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionIndex;
use App\Repository\DeckCardRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

/**
 * The synthesis column and the legality summary of a Cyberpunk deck, drawn on the server — cyberpunk E6/3.4
 * (ADR 0630, ADR 0636, ADR 0639, ADR 0642, ADR 0643) — for the ten reference lists `make db-test` imports, each
 * analysed in memory (never stored), served by `CyberpunkBuildAnalysisView`, with its « What stands out » lines, its
 * checklist and the families `CyberpunkAnalysisDrawing` draws beside it.
 *
 * What it holds: the four figures served with their gauge, every line of « What stands out » leading to an anchor the
 * analysis or the legality summary carries, only classes `public/css/` defines, no `style=""` but a geometry, no
 * literal colour, no word that judges; the drawing of a deck without analysis and of an outdated one; a checklist
 * with a line not met and one to check.
 */
final class CyberpunkSynthesisRenderTest extends KernelTestCase
{
    private const string TEMPLATES = '/templates/deck/cyberpunk_tcg/analysis/';

    /** A geometry carried by a value, the only `style=""` these templates write (ADR 0633). */
    private const string GEOMETRY = '/^(?:(?:height|left):-?\d+(?:\.\d+)?%|flex:0 0 \d+(?:\.\d+)?%)$/';

    /** Words that would judge a value or a deck (ADR 0642, ADR 0643). */
    private const string JUDGING = '/\b(?:(?:highest|lowest|above|below) (?:of|in|every list of) the corpus'
        . '|below every list|best|worst|good|bad|weak|strong|too (?:few|many)|unlikely)\b/i';

    /**
     * The design's sorts of « What stands out » whose mark keeps the default colour of `.rb-cp-signal__mark`: the design
     * writes their modifier and styles none of them, `gap` and the two added sorts (`fail`, `open`) being styled.
     */
    private const array UNSTYLED = ['rb-cp-signal--top', 'rb-cp-signal--low', 'rb-cp-signal--note'];

    private Game $game;

    protected function setUp(): void
    {
        self::bootKernel();
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
    }

    public function test_the_four_figures_of_hanako_are_the_served_ones_with_their_gauge(): void
    {
        [$synthesis, $html] = $this->renders()['Hanako Control BBG'];

        self::assertSame(CyberpunkSynthesis::CURRENT, $synthesis['state']);
        self::assertSame(
            ['Unit in opening hand', 'Average cost', '€$ ceiling on T3', 'Attacker by T3'],
            array_column($synthesis['stats'], 'label'),
        );
        self::assertSame(['87.6', '3.08', '6', '94.4'], array_column($synthesis['stats'], 'value'));
        self::assertSame(['%', '€$', '€$', '%'], array_column($synthesis['stats'], 'unit'));
        self::assertSame([
            '98.5% with the mulligan',
            'main deck · printed costs',
            '3 Legends + 3 Eddies · no Legend leaves',
            '11 Units · none before T2',
        ], array_column($synthesis['stats'], 'ctx'));
        self::assertSame(['1/10', '4/10', 'all 10', '5/10'], array_map(
            static fn (array $stat): string => $stat['gauge']['text'],
            $synthesis['stats'],
        ));
        $value = '<span class="rb-stat__value">87.6<span class="rb-unit">%</span></span>';
        self::assertStringContainsString($value, $html);
        self::assertStringContainsString('Types — 40 cards', $html);
        self::assertStringContainsString('PROGRAM 29', $html);
        self::assertStringContainsString('median of the corpus: Unit 15 · Gear 10 · Program 15', $html);
        self::assertStringContainsString('cp-color--blue" style="flex:0 0 75%">BLUE 30', $html);
        self::assertStringContainsString('Full analysis ↓ · 24 KPI in 7 families', $html);
        self::assertStringContainsString('Corpus: 10 lists measured.', $html);
    }

    public function test_every_line_of_what_stands_out_leads_to_an_anchor_that_is_drawn(): void
    {
        $families = array_map(
            static fn (CyberpunkStandOutFamily $family): string => $family->value,
            CyberpunkStandOutFamily::cases(),
        );
        $drawing = (new CyberpunkAnalysisDrawing())->draw([]);
        $anchors = array_map(static fn (string $id): string => 'an-' . $id, array_column($drawing['families'], 'id'));
        $anchors[] = (new CyberpunkLegalitySummary())->summary([], null)['anchor'];
        self::assertSame(array_map(static fn (string $f): string => 'an-' . $f, $families), $anchors);

        foreach ($this->renders() as $name => [$synthesis, $html]) {
            $link = '/<a class="rb-cp-signal rb-cp-signal--([a-z]+)" href="#an-([a-z]+)" data-goto="([a-z]+)">/';
            preg_match_all($link, $html, $links);
            self::assertSame(array_column($synthesis['signals'], 'kind'), $links[1], $name);
            self::assertSame(array_column($synthesis['signals'], 'family'), $links[2], $name);
            self::assertSame($links[2], $links[3], $name);
            foreach ($links[2] as $family) {
                self::assertContains($family, $families, $name);
            }
        }
    }

    public function test_every_class_is_defined_and_a_style_is_only_a_geometry(): void
    {
        $sheets = '';
        foreach (glob(\dirname(__DIR__, 6) . '/public/css/*.css') ?: [] as $sheet) {
            $sheets .= (string) file_get_contents($sheet);
        }
        foreach ($this->renders() as $name => [, $html, $legality]) {
            foreach ([$html, $legality] as $fragment) {
                preg_match_all('/class="([^"]*)"/', $fragment, $matches);
                foreach (array_unique(preg_split('/\s+/', implode(' ', $matches[1])) ?: []) as $class) {
                    if (!\in_array($class, self::UNSTYLED, true)
                        && (str_starts_with($class, 'rb-') || str_starts_with($class, 'cp-'))) {
                        $defined = '/\.' . preg_quote($class, '/') . '(?![\w-])/';
                        self::assertMatchesRegularExpression($defined, $sheets, $name . ': ' . $class);
                    }
                }
                preg_match_all('/style="([^"]*)"/', $fragment, $styles);
                foreach (array_unique($styles[1]) as $style) {
                    self::assertMatchesRegularExpression(self::GEOMETRY, $style, $name);
                }
                $text = html_entity_decode(strip_tags($fragment));
                self::assertDoesNotMatchRegularExpression(self::JUDGING, $text, $name);
            }
        }
        foreach (['_synthesis', '_legality', '_legality_summary'] as $template) {
            $source = (string) file_get_contents(\dirname(__DIR__, 6) . self::TEMPLATES . $template . '.html.twig');
            $colour = '/#[0-9a-fA-F]{3,8}\b|\b(?:rgba?|hsla?|oklch)\(|var\(--/';
            self::assertDoesNotMatchRegularExpression($colour, $source);
            self::assertDoesNotMatchRegularExpression('/style="[^"{]*(?:color|background|border|font)/', $source);
        }
    }

    public function test_the_eight_lists_hold_their_checklist_and_say_it_without_a_verdict(): void
    {
        foreach ($this->renders() as $name => [, , $legality]) {
            self::assertStringContainsString('<div class="rb-hud-title">Legality</div>', $legality, $name);
            self::assertStringContainsString('<details class="rb-cp-legalsum" id="an-legal">', $legality, $name);
            self::assertMatchesRegularExpression('/The \d+ lines of the checklist hold/', $legality, $name);
            $summary = (string) preg_replace('/<div class="rb-legality">.*$/s', '', $legality);
            self::assertDoesNotMatchRegularExpression('/\blegal\b/i', strip_tags($summary), $name);
            self::assertStringContainsString('href="/rules/7.3?game=' . $this->game->getId() . '"', $legality, $name);
        }
    }

    public function test_a_deck_without_analysis_and_an_outdated_one_are_drawn_without_an_invented_figure(): void
    {
        $deck = $this->decks()['Hanako Control BBG'];
        $none = (new CyberpunkSynthesis())->synthesis(null, []);
        $html = $this->twig()->render('deck/cyberpunk_tcg/analysis/_synthesis.html.twig', ['synthesis' => $none]);

        self::assertSame(CyberpunkSynthesis::NONE, $none['state']);
        self::assertStringContainsString('No analysis is stored for this deck: no figure is shown.', $html);
        self::assertStringContainsString('<div class="rb-hud-title mb-0">Analysis</div>', $html);
        self::assertStringNotContainsString('rb-stat', $html);
        self::assertStringNotContainsString('rb-bars', $html);
        self::assertStringNotContainsString('Full analysis', $html);
        self::assertStringNotContainsString('rb-cp-prov', $html);

        $stale = (new CyberpunkSynthesis())->synthesis($this->served($deck, $deck->getRevision() + 1), []);
        $html = $this->twig()->render('deck/cyberpunk_tcg/analysis/_synthesis.html.twig', ['synthesis' => $stale]);
        self::assertSame(CyberpunkSynthesis::STALE, $stale['state']);
        self::assertStringContainsString('Outdated analysis — the deck changed since it was analysed.', $html);
        self::assertStringContainsString('<div class="rb-hud-title mb-0">Analysis · 2026-12-01</div>', $html);
        self::assertSame(['87.6', '3.08', '6', '94.4'], array_column($stale['stats'], 'value'));
    }

    public function test_a_checklist_with_a_line_not_met_and_one_to_check(): void
    {
        $checks = [
            new LegalityCheck('Legends: 3 (exactly 3)', LegalityCheck::PASS, '7.3', subject: 'legends'),
            new LegalityCheck('Main deck: 38 cards (40-50)', LegalityCheck::FAIL, '7.3.2', [], 'mainSize', 38, '40-50'),
            new LegalityCheck('Sideboard: 9 card(s) (0-7, ADR 0570)', LegalityCheck::OPEN, null, [], 'sideboard', 9),
        ];
        $summary = (new CyberpunkLegalitySummary())->summary($checks, $this->game->getId(), 'dw-');
        $html = $this->twig()->render('deck/cyberpunk_tcg/analysis/_legality_summary.html.twig', [
            'legality_summary' => $summary,
        ]);

        self::assertSame(['pass' => 1, 'fail' => 1, 'open' => 1], $summary['counts']);
        $details = '<details class="rb-cp-legalsum rb-cp-legalsum--fail" id="dw-an-legal">';
        self::assertStringContainsString($details, $html);
        self::assertStringContainsString('3 lines of the checklist: 1 holds · 1 not met · 1 to check', $html);
        self::assertStringContainsString('rb-legality__row rb-legality__row--fail', $html);
        self::assertStringContainsString('rb-legality__row rb-legality__row--warn', $html);
        self::assertStringContainsString('<span class="rb-legality__rule">§20</span>', $html);
        self::assertSame(2, substr_count($html, 'class="rb-legality__rule" href="/rules/'));
        self::assertDoesNotMatchRegularExpression(self::JUDGING, html_entity_decode(strip_tags($html)));

        $lines = (new CyberpunkStandsOut())->lines([], null, $checks);
        $synthesis = (new CyberpunkSynthesis())->synthesis(null, $lines);
        $html = $this->twig()->render('deck/cyberpunk_tcg/analysis/_synthesis.html.twig', [
            'synthesis' => $synthesis,
            'prefix' => 'dw-',
            'layout' => 'tab',
        ]);
        foreach (['fail', 'open'] as $kind) {
            $link = '<a class="rb-cp-signal rb-cp-signal--' . $kind . '" href="#dw-an-legal" data-goto="legal">';
            self::assertStringContainsString($link, $html);
        }
        self::assertStringNotContainsString('rb-frame', $html);
    }

    public function test_a_deck_without_any_fact_says_its_list_is_empty(): void
    {
        $synthesis = (new CyberpunkSynthesis())->synthesis(null, []);
        $html = $this->twig()->render('deck/cyberpunk_tcg/analysis/_synthesis.html.twig', ['synthesis' => $synthesis]);

        self::assertStringContainsString('<p class="rb-cp-block__note mb-0">' . $synthesis['empty'] . '</p>', $html);
        self::assertStringNotContainsString('rb-cp-signals', $html);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string, 2: string}>
     */
    private function renders(): array
    {
        $container = self::getContainer();
        $legality = $container->get(CyberpunkDeckLegality::class);
        $cards = $container->get(DeckCardRepository::class);
        \assert($legality instanceof CyberpunkDeckLegality && $cards instanceof DeckCardRepository);
        $root = $container->getParameter('kernel.project_dir');
        \assert(\is_string($root));
        $builder = new CyberpunkDeckPopulationBuilder(new CyberpunkPopulationAsts($root));
        $interactions = new CyberpunkDeckInteractions(CyberpunkInteractionIndex::fromProjectDir($root));
        $renders = [];
        foreach ($this->decks() as $name => $deck) {
            $served = $this->served($deck, $deck->getRevision());
            $sections = $cards->findByDeckGroupedBySection($deck);
            $checks = $legality->checks($deck, $sections);
            /** @var list<array<string, mixed>> $kpis */
            $kpis = $served['kpis'];
            $lines = (new CyberpunkStandsOut())->lines($kpis, $interactions->of($builder->of($sections)), $checks);
            $synthesis = (new CyberpunkSynthesis())->synthesis(
                $served,
                $lines,
                (new CyberpunkAnalysisDrawing())->draw($served)['families'],
            );
            $renders[$name] = [
                $synthesis,
                $this->twig()->render('deck/cyberpunk_tcg/analysis/_synthesis.html.twig', ['synthesis' => $synthesis]),
                $this->twig()->render('deck/cyberpunk_tcg/analysis/_legality.html.twig', [
                    'legality_summary' => (new CyberpunkLegalitySummary())->summary($checks, $this->game->getId()),
                ]),
            ];
        }

        return $renders;
    }

    /** @return array<string, mixed> the analysis computed in memory, never stored, as the view serves it */
    private function served(Deck $deck, int $analysedRevision): array
    {
        $container = self::getContainer();
        $analyser = $container->get(CyberpunkDeckAnalyse::class);
        $view = $container->get(CyberpunkBuildAnalysisView::class);
        $baselines = $container->get(CorpusBaselineStore::class);
        \assert($analyser instanceof CyberpunkDeckAnalyse && $view instanceof CyberpunkBuildAnalysisView);
        \assert($baselines instanceof CorpusBaselineStore);
        $result = $analyser->analyse($deck);
        $analysis = (new DeckAnalyse())->setVersion(1)->setAlgorithmVersion($analyser->algorithmVersion())
            ->setCards($result->cards)->setParameters($result->parameters)->setPayloads($result->payloads)
            ->setComputedAt(new \DateTimeImmutable('2026-12-01T10:00:00+00:00'))->setDeckRevision($analysedRevision);

        return $view->view($deck, $analysis, $baselines->load(CyberpunkGame::SLUG), $analyser->algorithmVersion());
    }

    /** @return array<string, Deck> */
    private function decks(): array
    {
        $decks = [];
        foreach ($this->entityManager()->getRepository(Deck::class)->findBy(['game' => $this->game]) as $deck) {
            $decks[(string) $deck->getName()] = $deck;
        }
        ksort($decks);
        self::assertCount(10, $decks);

        return $decks;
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
