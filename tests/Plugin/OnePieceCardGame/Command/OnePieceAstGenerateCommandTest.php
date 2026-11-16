<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Assembly\TrackedCardCorpus;
use App\Plugin\OnePieceCardGame\Ast\Generation\ArtifactDirectory;
use App\Plugin\OnePieceCardGame\Ast\Generation\CardSetIndex;
use App\Plugin\OnePieceCardGame\Ast\Generation\OnePieceAstGenerator;
use App\Plugin\OnePieceCardGame\Ast\Generation\OnePieceAstRunLog;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstAssembler;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstValidator;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * one-piece E4/4.1 — `onepiece:ast:generate` compiles the tracked corpus into one artifact per card NUMBER (a number
 * printed several times has one artifact, ADR 0206), writes the same bytes twice, scopes by number or Set, writes
 * nothing on `--dry-run`, and never writes an artifact the validator refuses. No database, no network: the kernel is
 * booted only for its services, and the artifacts go to a temporary `--output-dir`.
 */
final class OnePieceAstGenerateCommandTest extends KernelTestCase
{
    private const PLUGIN = __DIR__ . '/../../../../src/Plugin/OnePieceCardGame';
    private const CORPUS = self::PLUGIN . '/Cards/cards.normalized.json';

    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/onepiece-ast-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir . '/{,.}*.json', \GLOB_BRACE) ?: []);
        is_dir($this->dir) && rmdir($this->dir);
        parent::tearDown();
    }

    public function testTheWholeCorpusIsOneArtifactPerNumberAndTheSameBytesTwice(): void
    {
        $corpus = json_decode((string) file_get_contents(self::CORPUS), true, 512, \JSON_THROW_ON_ERROR);
        $numbers = array_column($corpus['cards'], 'number');

        self::assertSame(Command::SUCCESS, $this->generate([]));
        $first = $this->hashes();
        self::assertCount(\count($numbers), $first);
        self::assertSame([], array_diff($numbers, array_keys($first)));
        $multi = array_values(array_filter(
            $corpus['cards'],
            static fn (array $card): bool => \count($card['printings']) > 1,
        ));
        self::assertNotSame([], $multi);
        self::assertCount(1, glob($this->dir . '/' . $multi[0]['number'] . '*.json') ?: []);
        $log = $this->log();
        self::assertSame(\count($numbers), $log['counts']['compiled']);
        self::assertSame(\count($numbers), $log['counts']['written']);
        self::assertSame(0, $log['counts']['refused']);

        self::assertSame(Command::SUCCESS, $this->generate([]));
        self::assertSame($first, $this->hashes());
        self::assertSame(0, $this->log()['counts']['written']);
        self::assertSame(\count($numbers), $this->log()['counts']['unchanged']);
    }

    public function testASetIsNamedByItsCodeOrItsSeriesAndADryRunWritesNothing(): void
    {
        $tester = $this->tester();
        self::assertSame(Command::SUCCESS, $tester->execute(['--set' => ['OP-01'], '--dry-run' => true,
            '--output-dir' => $this->dir]));
        self::assertDirectoryDoesNotExist($this->dir);
        self::assertStringContainsString('dry-run', $tester->getDisplay());

        self::assertSame(Command::SUCCESS, $this->generate(['--set' => ['569101']]));
        self::assertCount(121, $this->hashes());
        self::assertArrayHasKey('OP01-001', $this->hashes());
        self::assertSame(['569101'], $this->log()['scope']['sets']);
    }

    public function testAPartialRunRemovesNoOtherArtifactAndAFullRunRemovesAnOrphan(): void
    {
        mkdir($this->dir);
        file_put_contents($this->dir . '/ZZ99-999.json', "{}\n");

        self::assertSame(Command::SUCCESS, $this->generate(['--card-number' => ['OP01-001']]));
        self::assertFileExists($this->dir . '/ZZ99-999.json');
        self::assertSame([], $this->log()['removed']);

        self::assertSame(Command::SUCCESS, $this->generate([]));
        self::assertFileDoesNotExist($this->dir . '/ZZ99-999.json');
        self::assertSame(['ZZ99-999'], $this->log()['removed']);
    }

    public function testAnUnknownNumberOrSetIsRefused(): void
    {
        self::assertSame(Command::INVALID, $this->generate(['--card-number' => ['XX00-000']]));
        self::assertSame(Command::INVALID, $this->generate(['--set' => ['NOPE-99']]));
        self::assertDirectoryDoesNotExist($this->dir);
    }

    public function testShowDiagnosticsPrintsOneLinePerDiagnostic(): void
    {
        $tester = $this->tester();
        $tester->execute(['--card-number' => ['OP01-001'], '--show-diagnostics' => true, '--output-dir' => $this->dir]);
        $artifact = json_decode((string) file_get_contents($this->dir . '/OP01-001.json'), true);
        foreach ($artifact['diagnostics'] as $diagnostic) {
            self::assertStringContainsString("OP01-001 {$diagnostic['code']}", $tester->getDisplay());
        }
        self::assertStringContainsString('compiled', $tester->getDisplay());
    }

    public function testARefusedArtifactIsNotWrittenAndRemovesThePreviousOne(): void
    {
        self::bootKernel();
        $assembler = self::getContainer()->get(OnePieceAstAssembler::class);
        self::assertInstanceOf(OnePieceAstAssembler::class, $assembler);
        $schema = json_decode((string) file_get_contents(self::PLUGIN . '/Resources/Schema/CardAst.schema.json'), true);
        $schema['required'][] = 'neverAssembled';
        $schemaFile = sys_get_temp_dir() . '/onepiece-ast-schema-' . bin2hex(random_bytes(4)) . '.json';
        file_put_contents($schemaFile, json_encode($schema, \JSON_THROW_ON_ERROR));
        $generator = new OnePieceAstGenerator(
            new TrackedCardCorpus(self::CORPUS, self::PLUGIN . '/Resources/Dictionary'),
            new CardSetIndex(self::CORPUS),
            $assembler,
            new OnePieceAstValidator($schemaFile, self::PLUGIN . '/Resources/Dictionary/modifiers.json'),
        );
        mkdir($this->dir);
        file_put_contents($this->dir . '/OP01-001.json', "{}\n");

        $log = $generator->generate(
            ['OP01-001'],
            new ArtifactDirectory($this->dir),
            new OnePieceAstRunLog(false, false, ['OP01-001'], null, 'now'),
        );
        unlink($schemaFile);

        self::assertSame(['OP01-001'], array_keys($log->refused));
        self::assertNotSame([], $log->refused['OP01-001']);
        self::assertSame(0, $log->written);
        self::assertFileDoesNotExist($this->dir . '/OP01-001.json');
        self::assertSame(1, $this->log()['counts']['refused']);
    }

    /** @param array<string, mixed> $options */
    private function generate(array $options): int
    {
        return $this->tester()->execute([...$options, '--output-dir' => $this->dir]);
    }

    private function tester(): CommandTester
    {
        return new CommandTester((new Application(self::bootKernel()))->find('onepiece:ast:generate'));
    }

    /** @return array<string, string> number => sha1 of the artifact's bytes */
    private function hashes(): array
    {
        $hashes = [];
        foreach (glob($this->dir . '/*.json') ?: [] as $file) {
            if (basename($file) !== ArtifactDirectory::RUN_LOG) {
                $hashes[basename($file, '.json')] = (string) sha1_file($file);
            }
        }
        ksort($hashes);

        return $hashes;
    }

    /** @return array<string, mixed> */
    private function log(): array
    {
        return json_decode(
            (string) file_get_contents($this->dir . '/' . ArtifactDirectory::RUN_LOG),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );
    }
}
