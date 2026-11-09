<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Command;

use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Command\RiftboundBuildInteractionIndexCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * **Le bloc « Classification » de `riftbound:index:build`** (E2 4.1, `RiftboundBuildInteractionIndexCommand
 * #classification`) : chaque nombre affiché est celui de la section que la commande vient d'écrire, relue par
 * {@see InteractionIndex}.
 *
 * La commande lit des chemins fixes sous son `projectDir` : le test lui donne un dossier temporaire qui reproduit
 * l'arborescence — le pool des vingt fixtures de la classification en `Knowledge/CardAst/`, les trois dictionnaires
 * suivis qu'elle lit, et le corpus normalisé de fixtures de `InteractionIndexBuilderTest` (Honeyfruit absent, donc
 * dix-neuf cartes classées sur vingt indexées). Aucune base, aucun artefact régénéré, aucun changement de signature.
 */
final class RiftboundBuildInteractionIndexCommandTest extends TestCase
{
    private const KNOWLEDGE = __DIR__ . '/../../../../src/Plugin/Riftbound/Resources/Knowledge';

    private const POOL = __DIR__ . '/../Ast/Index/Classification/fixtures';

    private const CORPUS = __DIR__ . '/../Ast/Index/fixtures/cards.normalized.json';

    private string $projectDir = '';

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/index-build-' . bin2hex(random_bytes(6));
        $resources = $this->projectDir . '/src/Plugin/Riftbound/Resources';
        mkdir($resources . '/Knowledge/CardAst', 0o775, true);
        mkdir($resources . '/Cards', 0o775, true);

        foreach ((array) glob(self::POOL . '/*.json') as $artifact) {
            copy((string) $artifact, $resources . '/Knowledge/CardAst/' . basename((string) $artifact));
        }
        foreach (['EffectEventMap.json', 'EffectZoneMap.json', 'EffectDictionary.json'] as $dictionary) {
            copy(self::KNOWLEDGE . '/' . $dictionary, $resources . '/Knowledge/' . $dictionary);
        }
        copy(self::CORPUS, $resources . '/Cards/cards.normalized.json');
    }

    protected function tearDown(): void
    {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->projectDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->projectDir);
    }

    public function test_the_block_publishes_the_section_it_has_just_written(): void
    {
        $display = $this->display([]);
        $index = $this->written();

        self::assertStringContainsString('Classification', $display);
        self::assertStringContainsString((string) $index->classificationVersion(), $display);
        self::assertMatchesRegularExpression(
            sprintf('/Médiane de coût \(énergie\)\s+%d\s/u', $index->medianEnergy()),
            $display,
        );
        self::assertMatchesRegularExpression(
            sprintf('/Non classées\s+%d \/ %d\s/u', \count($index->unclassified()), $index->classifiedCards()),
            $display,
        );
        self::assertSame(19, $index->classifiedCards());

        foreach ($index->byFamily() as $family => $count) {
            self::assertMatchesRegularExpression(sprintf('/\s%s\s+%d\s/', $family, $count), $display);
        }
    }

    public function test_the_families_are_listed_by_decreasing_count_then_by_name(): void
    {
        $display = $this->display([]);
        $byFamily = $this->written()->byFamily();
        $expected = array_keys($byFamily);
        usort($expected, static fn (string $a, string $b): int => [$byFamily[$b], $a] <=> [$byFamily[$a], $b]);

        preg_match_all('/^\s*([a-z_]+)\s+(\d+)\s*$/m', (string) strstr($display, 'Famille'), $rows);
        self::assertSame($expected, $rows[1]);
        self::assertSame(array_map(static fn (string $f): string => (string) $byFamily[$f], $expected), $rows[2]);
    }

    public function test_without_the_option_no_card_is_listed(): void
    {
        $display = $this->display([]);

        self::assertStringNotContainsString('Cartes non classées', $display);
        self::assertStringNotContainsString('Blazing Scorcher', $display);
    }

    public function test_the_option_lists_every_unclassified_card_with_its_name_and_excerpt(): void
    {
        $display = $this->display(['--unclassified' => true]);
        $unclassified = $this->written()->unclassified();
        self::assertNotEmpty($unclassified);

        $names = $this->corpus();
        $block = (string) strstr($display, 'Cartes non classées');
        self::assertStringContainsString(sprintf('Cartes non classées — %d', \count($unclassified)), $block);

        $offsets = [];
        foreach ($unclassified as $cardId) {
            [$name, $excerpt] = $names[$cardId];
            self::assertMatchesRegularExpression(
                sprintf('/%s\s+%s\s+%s/u', preg_quote($cardId, '/'), preg_quote($name, '/'), preg_quote($excerpt, '/')),
                $block,
            );
            $offsets[] = strpos($block, $cardId);
        }
        $sorted = $offsets;
        sort($sorted);
        self::assertSame($sorted, $offsets, 'triée par identifiant');

        // Une carte classée n'est pas listée : Hextech Ray (`removal`).
        self::assertStringNotContainsString('ogn-009-298', $block);
    }

    public function test_an_excerpt_longer_than_sixty_characters_is_cut_with_an_ellipsis(): void
    {
        $display = $this->display(['--unclassified' => true]);

        self::assertStringContainsString(
            '[Accelerate] (You may pay :rb_energy_1::rb_rune_fury: as an…',
            $display,
        );
        // 59 caractères de la première ligne, puis « … » : la suite (« as an additional cost ») n'est jamais affichée.
        self::assertStringNotContainsString('as an additional', $display);
    }

    /** @param array<string, mixed> $input */
    private function display(array $input): string
    {
        $application = new Application();
        $application->addCommand(new RiftboundBuildInteractionIndexCommand($this->projectDir));
        $tester = new CommandTester($application->find('riftbound:index:build'));

        self::assertSame(0, $tester->execute($input));

        return $tester->getDisplay();
    }

    private function written(): InteractionIndex
    {
        return new InteractionIndex(
            $this->projectDir . '/src/Plugin/Riftbound/Resources/Knowledge/InteractionIndex.json',
        );
    }

    /**
     * Le nom et l'extrait attendus, recalculés depuis le corpus de fixtures par la règle de la commande.
     *
     * @return array<string, array{string, string}>
     */
    private function corpus(): array
    {
        $records = json_decode((string) file_get_contents(self::CORPUS), true);
        self::assertIsArray($records);

        $cards = [];
        foreach ($records as $record) {
            $line = trim(explode("\n", (string) ($record['rules']['text'] ?? ''))[0]);
            if (mb_strlen($line) > 60) {
                $line = mb_substr($line, 0, 59) . '…';
            }
            $cards[$record['id']] = [$record['name'], '' === $line ? '—' : $line];
        }

        return $cards;
    }
}
