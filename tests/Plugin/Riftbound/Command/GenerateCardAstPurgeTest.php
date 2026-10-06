<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Command;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * **`riftbound:ast:generate` purge l'artefact dont l'id a quitté le corpus, et le nomme** —
 * `GenerateCardAstCommand#la-purge` (task-188).
 *
 * L'essai du 2026-10-06 a ajouté 140 cartes, généré, puis les a retirées : leurs 140 artefacts sont
 * restés et cinq tests les ont lus comme des cartes du corpus. Un passage COMPLET les retire et les
 * inscrit au journal ; un passage partiel (`--card-id`, `--limit`) ne voit pas le corpus et ne
 * retire rien.
 */
final class GenerateCardAstPurgeTest extends KernelTestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/cardast-purge-' . bin2hex(random_bytes(4));
        mkdir($this->dir . '/out', 0775, true);
        file_put_contents($this->dir . '/cards.json', json_encode([[
            'id' => 'ogn-001-298',
            'name' => 'Probe',
            'classification' => ['cardTypes' => [['id' => 'unit', 'label' => 'Unit']]],
            'rules' => ['format' => 'plain_text', 'text' => '', 'effectText' => null],
        ]], \JSON_THROW_ON_ERROR));
        file_put_contents($this->dir . '/out/rad-001-167.json', '{}');
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/out/*.json') ?: [] as $file) {
            unlink($file);
        }
        foreach (glob($this->dir . '/*.json') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir . '/out');
        rmdir($this->dir);
        parent::tearDown();
    }

    public function test_a_full_run_removes_the_artifact_of_a_card_that_left_the_corpus_and_journals_it(): void
    {
        $this->generate([]);

        self::assertFileDoesNotExist($this->dir . '/out/rad-001-167.json');
        self::assertFileExists($this->dir . '/out/ogn-001-298.json');
        $journal = json_decode((string) file_get_contents($this->dir . '/journal.json'), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame(['rad-001-167'], $journal['purgedArtifacts']);
    }

    public function test_a_partial_run_removes_nothing(): void
    {
        $this->generate(['--card-id' => 'ogn-001-298']);

        self::assertFileExists($this->dir . '/out/rad-001-167.json');
    }

    /**
     * @param array<string, string> $options
     */
    private function generate(array $options): void
    {
        $application = new Application(self::bootKernel());
        $tester = new CommandTester($application->find('riftbound:ast:generate'));
        $tester->execute([
            '--input' => $this->dir . '/cards.json',
            '--output-dir' => $this->dir . '/out',
            '--journal' => $this->dir . '/journal.json',
        ] + $options);

        $tester->assertCommandIsSuccessful();
    }
}
