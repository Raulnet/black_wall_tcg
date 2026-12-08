<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkAnalysisDrawing;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkInteractionMatrix;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkInteractionSankey;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Environment;

/**
 * The two hidden views of « Interactions » — cyberpunk E7/4.1 (ADR 0655): `_interactions.html.twig` writes the matrix
 * in `[data-cp-view="matrix"]` and the Sankey's data in `script[data-cp-sankey]` beside `[data-cp-view="sankey"]`,
 * when the family carries them; never without. A served name cannot close the script nor open a tag: the JSON is
 * written with every HTML-significant character as a `\u` escape, and still decodes to the served value. With the
 * matrix comes its button (cyberpunk E7/5.1, ADR 0657), and the graph's place is no longer drawn; with the Sankey
 * comes its own, beside it (cyberpunk E7/5.2, ADR 0648).
 */
final class CyberpunkInteractionViewsRenderTest extends KernelTestCase
{
    private const string HOSTILE = '</script><script>alert("x")</script> & <!-- \'Co\'';

    public function test_a_hostile_name_neither_closes_the_script_nor_changes_the_data(): void
    {
        $served = $this->served();
        $sankey = (new CyberpunkInteractionSankey())->sankey($served);

        $html = $this->render($served, true);

        $family = (new Crawler($html))->filter('[data-cp-family="inter"]');
        self::assertSame(1, substr_count($html, '</script>'));
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringNotContainsString('<!--', $html);
        $script = $family->filter('script[type="application/json"][data-cp-sankey]');
        self::assertCount(1, $script);
        self::assertDoesNotMatchRegularExpression('/[<>&\']/', $script->text(), 'every one is a \u escape');
        self::assertSame($sankey, json_decode($script->text(), true, flags: \JSON_THROW_ON_ERROR));
        self::assertContains(self::HOSTILE . ' ×2', array_column($sankey['nodes'], 'label'));
        self::assertCount(1, $family->filter('#an-inter-matrix[data-cp-view="matrix"][hidden] [data-cp-matrix]'));
        self::assertCount(1, $family->filter('#an-inter-sankey[data-cp-view="sankey"][hidden]'));
        $buttons = $family->filter('button[data-cp-view-open]');
        self::assertCount(2, $buttons, 'one button per view, side by side (ADR 0648)');
        $open = $buttons->eq(0);
        self::assertSame('matrix', $open->attr('data-cp-view-open'));
        self::assertSame('an-inter-matrix', $open->attr('aria-controls'));
        self::assertSame('false', $open->attr('aria-expanded'));
        self::assertSame('Cards × keys', $open->attr('data-cp-view-title'));
        self::assertSame('Open the matrix', $open->text());
        $sankeyButton = $buttons->eq(1);
        self::assertSame('sankey', $sankeyButton->attr('data-cp-view-open'));
        self::assertSame('an-inter-sankey', $sankeyButton->attr('aria-controls'));
        self::assertSame('false', $sankeyButton->attr('aria-expanded'));
        self::assertSame('Cards → keys → cards', $sankeyButton->attr('data-cp-view-title'));
        self::assertSame('Open the Sankey', $sankeyButton->text());
        self::assertSame($open->ancestors()->first()->html(), $sankeyButton->ancestors()->first()->html());
        self::assertSame(
            self::HOSTILE,
            $family->filter('[data-cp-matrix] th[scope="row"] [data-card-name]')->attr('data-card-name'),
        );
    }

    public function test_without_the_views_the_family_draws_neither(): void
    {
        $html = $this->render($this->served(), false);

        self::assertStringNotContainsString('data-cp-view', $html);
        self::assertStringNotContainsString('data-cp-sankey', $html);
        self::assertStringNotContainsString('data-cp-view-open', $html);
        self::assertStringNotContainsString('data-cp-graph', $html);
    }

    public function test_the_sankey_alone_draws_its_button_alone(): void
    {
        $served = $this->served();
        $family = (new CyberpunkAnalysisDrawing())->draw([], $served)['interactions'];
        $family['sankey'] = (new CyberpunkInteractionSankey())->sankey($served);
        $twig = self::getContainer()->get(Environment::class);
        \assert($twig instanceof Environment);
        $html = $twig->render('deck/cyberpunk_tcg/analysis/_interactions.html.twig', [
            'family' => $family,
            'anchor' => 'an-inter',
        ]);

        $open = (new Crawler($html))->filter('button[data-cp-view-open]');
        self::assertCount(1, $open);
        self::assertSame('sankey', $open->attr('data-cp-view-open'));
        self::assertStringNotContainsString('data-cp-view="matrix"', $html);
    }

    /**
     * @param array<string, mixed> $served
     */
    private function render(array $served, bool $views): string
    {
        $family = (new CyberpunkAnalysisDrawing())->draw([], $served)['interactions'];
        if ($views) {
            $family['matrix'] = (new CyberpunkInteractionMatrix())->matrix($served);
            $family['sankey'] = (new CyberpunkInteractionSankey())->sankey($served);
        }
        $twig = self::getContainer()->get(Environment::class);
        \assert($twig instanceof Environment);

        return $twig->render('deck/cyberpunk_tcg/analysis/_interactions.html.twig', [
            'family' => $family,
            'anchor' => 'an-inter',
        ]);
    }

    /** @return array<string, mixed> */
    private function served(): array
    {
        return [
            'keys' => [['id' => 'key:gig:different', 'kind' => 'key', 'key' => 'gig:different',
                'label' => 'Different <Gig> values', 'rival' => false, 'unfed' => false]],
            'cards' => [
                ['id' => 'card:x', 'kind' => 'card', 'name' => self::HOSTILE, 'copies' => 2, 'section' => 'main',
                    'printing_id' => 10, 'path' => '/cards/10', 'preview' => '/cards/10/preview'],
                ['id' => 'card:y', 'kind' => 'card', 'name' => 'Peace Offering', 'copies' => 3, 'section' => 'main',
                    'printing_id' => 11, 'path' => '/cards/11', 'preview' => '/cards/11/preview'],
            ],
            'rules' => [],
            'edges' => [
                ['from' => 'card:x', 'to' => 'key:gig:different', 'role' => 'provides', 'origins' => ['text'],
                    'sides' => [], 'forms' => []],
                ['from' => 'key:gig:different', 'to' => 'card:y', 'role' => 'demands', 'origins' => [],
                    'sides' => ['own'], 'forms' => []],
            ],
        ];
    }
}
