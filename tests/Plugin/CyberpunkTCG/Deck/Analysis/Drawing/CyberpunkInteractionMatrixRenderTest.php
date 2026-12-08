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
use Twig\Environment;

/**
 * The matrix cards × keys written by `_matrix.html.twig` — cyberpunk E7/3.1 (ADR 0649, ADR 0650, ADR 0652,
 * ADR 0654) — for the eight reference lists `make db-test` imports, from what `CyberpunkInteractionMatrix` prepares.
 *
 * What it holds: an accessible table (caption, one `scope="col"` header per key after the corner, one
 * `scope="row"` header per row), one cell per column in every row, every cell with a sense reachable by the keyboard
 * with its served label and its served detail, the sign and the word, « printed » written, the marks and sentences
 * of the keys, the cards linked with their preview and the rules to `/rules`; only classes a sheet of `public/css/`
 * defines, no `style=""`, no literal colour, no word that judges.
 */
final class CyberpunkInteractionMatrixRenderTest extends KernelTestCase
{
    private const string TEMPLATE = 'deck/cyberpunk_tcg/analysis/_matrix.html.twig';

    private const string JUDGING = '/\b(?:best|worst|good|bad|weak|strong|too (?:few|many)|missing|lacks?)\b/i';

    public function test_the_table_is_accessible_with_one_cell_per_column_in_every_row(): void
    {
        foreach ($this->renders() as $name => [$matrix, $html]) {
            self::assertSame(1, substr_count($html, '<caption>' . $matrix['title'] . '</caption>'), $name);
            self::assertSame(1, substr_count($html, 'role="region" aria-label="' . $matrix['title'] . '"'), $name);
            self::assertSame(\count($matrix['columns']) + 1, substr_count($html, '<th scope="col"'), $name);
            self::assertSame(\count($matrix['rows']), substr_count($html, '<th scope="row"'), $name);
            preg_match_all('/<tr class="rb-cp-matrix__row--[a-z]+" data-cp-row="([^"]+)">(.*?)<\/tr>/s', $html, $rows);
            self::assertSame(array_column($matrix['rows'], 'id'), $rows[1], $name);
            foreach ($rows[2] as $row) {
                self::assertSame(\count($matrix['columns']), substr_count($row, '<td '), $name);
            }
            preg_match_all('/<th scope="col" class="rb-cp-matrix__key[^"]*" data-cp-key="([^"]+)"/', $html, $keys);
            self::assertSame(array_column($matrix['columns'], 'key'), array_map('html_entity_decode', $keys[1]), $name);
        }
    }

    public function test_each_cell_with_a_sense_carries_its_sign_word_label_and_detail(): void
    {
        foreach ($this->renders() as $name => [$matrix, $html]) {
            $cells = array_merge([], ...array_map(
                static fn (array $row): array => array_values(array_filter($row['cells'])),
                $matrix['rows'],
            ));
            $decoded = html_entity_decode($html, \ENT_QUOTES);
            self::assertSame(\count($cells), substr_count($html, '<td class="rb-cp-matrix__cell" tabindex="0"'), $name);
            $printed = 0;
            foreach ($cells as $cell) {
                self::assertStringContainsString('tabindex="0" aria-label="' . $cell['label'] . '"', $decoded, $name);
                self::assertStringContainsString(
                    '<span class="rb-cp-matrix__sign">' . $cell['sign'] . '</span> <span class="rb-cp-matrix__word">'
                    . $cell['word'] . '</span>',
                    $decoded,
                    $name,
                );
                self::assertStringContainsString(
                    '<span class="rb-cp-matrix__tip" aria-hidden="true">' . $cell['detail'] . '</span>',
                    $decoded,
                    $name,
                );
                $printed += $cell['printed'] ? 1 : 0;
            }
            self::assertSame($printed, substr_count($html, 'rb-cp-matrix__mark--printed'), $name);
            self::assertSame($printed, substr_count($html, '<span class="rb-cp-matrix__printed">printed</span></span>'), $name);
            self::assertSame(
                \count($matrix['rows']) * \count($matrix['columns']) - \count($cells),
                substr_count($html, '<td class="rb-cp-matrix__cell"></td>'),
                $name,
            );
        }
    }

    public function test_the_keys_carry_their_marks_and_the_rows_their_links(): void
    {
        foreach ($this->renders() as $name => [$matrix, $html]) {
            $decoded = html_entity_decode($html, \ENT_QUOTES);
            foreach (['unfed', 'rival'] as $flag) {
                $flagged = array_values(array_filter(
                    $matrix['columns'],
                    static fn (array $column): bool => $flag === $column['flag'],
                ));
                self::assertSame(\count($flagged), substr_count($html, 'rb-cp-matrix__key--' . $flag), $name);
                foreach ($flagged as $column) {
                    self::assertStringContainsString(
                        '<span class="rb-cp-matrix__flag" aria-hidden="true">' . $column['mark'] . '</span> '
                        . $column['label'] . '<span class="visually-hidden"> — ' . $column['title'] . '</span>',
                        $decoded,
                        $name,
                    );
                }
            }
            foreach ($matrix['rows'] as $row) {
                if ('rule' === $row['kind']) {
                    self::assertStringStartsWith('/rules', (string) $row['path'], $name);
                    self::assertStringContainsString('href="' . $row['path'] . '"', $decoded, $name);
                    continue;
                }
                self::assertNotNull($row['path'], $name . ': ' . $row['name']);
                self::assertNotNull($row['preview'], $name . ': ' . $row['name']);
                self::assertStringContainsString(
                    'href="' . $row['path'] . '" data-card-id="' . $row['printing_id'] . '" data-card-preview="'
                    . $row['preview'] . '" data-card-name="' . $row['name'] . '">' . $row['name'] . '</a> '
                    . '<span class="rb-cp-matrix__n">×' . $row['copies'] . '</span>',
                    $decoded,
                    $name,
                );
            }
        }
    }

    public function test_only_defined_classes_no_style_no_literal_colour_and_no_judging_word(): void
    {
        $root = \dirname(__DIR__, 6);
        $sheets = '';
        foreach (glob($root . '/public/css/*.css') ?: [] as $sheet) {
            $sheets .= (string) file_get_contents($sheet);
        }
        $source = (string) file_get_contents($root . '/templates/' . self::TEMPLATE);
        self::assertDoesNotMatchRegularExpression('/#[0-9A-Fa-f]{3,8}\b|\b(?:rgba?|hsla?|oklch)\(/', $source);
        foreach ($this->renders() as $name => [, $html]) {
            self::assertStringNotContainsString('style=', $html, $name);
            preg_match_all('/class="([^"]*)"/', $html, $matches);
            $classes = array_unique(array_merge(...array_map(
                static fn (string $c): array => preg_split('/\s+/', trim($c)) ?: [],
                $matches[1],
            )));
            foreach ($classes as $class) {
                if (str_starts_with($class, 'rb-')) {
                    $defined = '/\.' . preg_quote($class, '/') . '(?![\w-])/';
                    self::assertMatchesRegularExpression($defined, $sheets, $name . ': ' . $class);
                }
            }
            self::assertDoesNotMatchRegularExpression(self::JUDGING, html_entity_decode(strip_tags($html)), $name);
        }
    }

    public function test_an_empty_matrix_draws_a_note_and_no_table(): void
    {
        self::bootKernel();
        $html = $this->twig()->render(self::TEMPLATE, [
            'matrix' => (new CyberpunkInteractionMatrix())->matrix(['keys' => [], 'cards' => [], 'edges' => []]),
        ]);

        self::assertStringNotContainsString('<table', $html);
        self::assertStringContainsString('No interaction key is served for this deck.', $html);
    }

    /**
     * @return array<string, array{0: array{title: string, columns: list<array<string, mixed>>,
     *     rows: list<array<string, mixed>>}, 1: string}>
     */
    private function renders(): array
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
        $renders = [];
        foreach ($manager->getRepository(Deck::class)->findBy(['game' => $game]) as $deck) {
            $matrix = (new CyberpunkInteractionMatrix())->matrix($interactions->of($deck));
            $renders[(string) $deck->getName()] = [$matrix, $this->twig()->render(self::TEMPLATE, ['matrix' => $matrix])];
        }
        ksort($renders);
        self::assertCount(8, $renders);

        return $renders;
    }

    private function twig(): Environment
    {
        $twig = self::getContainer()->get(Environment::class);
        \assert($twig instanceof Environment);

        return $twig;
    }
}
