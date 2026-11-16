<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Generation\CardSetIndex;
use App\Plugin\OnePieceCardGame\Ast\Guard\CoverageGuard;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstAssembler;
use App\Plugin\OnePieceCardGame\Ast\Report\CoverageFile;
use App\Plugin\OnePieceCardGame\Ast\Report\GapsReport;
use App\Plugin\OnePieceCardGame\Ast\Report\UnparsedReport;
use App\Plugin\OnePieceCardGame\Ast\Report\UnresolvedReport;
use App\Plugin\OnePieceCardGame\Command\OnePieceAstCoverageCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * one-piece E4/4.3 — the tracked coverage file on FIXTURE artifacts: its shape (per Set and in total, the counts of
 * the three reports as they compute them), the same bytes twice and no clock, and the guard — green when the file
 * matches, red on a value or a byte edited by hand, and « RIEN N'EST VÉRIFIÉ » (never a silent green, never a red)
 * when the artifacts are not one complete run, or were written under another schema version (E4/4.3.2).
 */
final class OnePieceAstCoverageCommandTest extends TestCase
{
    private const SCHEMA = OnePieceAstAssembler::SCHEMA_VERSION;

    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/onepiece-coverage-' . bin2hex(random_bytes(4));
        mkdir($this->root . '/ast', 0o775, true);
        file_put_contents($this->root . '/corpus.json', json_encode([
            'sets' => [['seriesId' => '569101', 'code' => 'OP-01'], ['seriesId' => '622901', 'code' => null]],
            'cards' => [
                ['number' => 'OP01-001', 'set' => '569101'], ['number' => 'OP01-002', 'set' => '569101'],
                ['number' => 'OP01-003', 'set' => '569101'], ['number' => 'P-001', 'set' => '622901'],
            ],
        ]));
        $this->write('OP01-001', [$this->node('t0', true)], []);
        $this->write('OP01-002', [$this->node('t0', false, [
            '_unparsed' => [['text' => 'rest', 'start' => 2, 'end' => 6]],
        ])], [$this->diagnostic('unparsed', 't0'), $this->diagnostic('parenthesis_dropped', null)]);
        $this->write('P-001', [$this->node('t0', true)], [$this->diagnostic('parenthesis_unexplained', null)]);
        $this->runLog(true, false);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->root . '/{,ast/}*.*', \GLOB_BRACE) ?: []);
        rmdir($this->root . '/ast');
        rmdir($this->root);
    }

    public function testTheFileCountsEverySetWithTheReportsOwnCountsAndNoClock(): void
    {
        self::assertSame(Command::SUCCESS, $this->play([]));
        $file = (string) file_get_contents($this->file());
        $document = json_decode($file, true, 512, \JSON_THROW_ON_ERROR);

        self::assertSame(['game', 'version', 'source', 'total', 'bySet'], array_keys($document));
        self::assertSame('one_piece', $document['game']);
        self::assertSame(['OP-01', '622901'], array_map('strval', array_keys($document['bySet'])));
        $op01 = $document['bySet']['OP-01'];
        self::assertSame(['numbers' => 3, 'artifacts' => 2, 'withoutDiagnostic' => 1], \array_slice($op01, 0, 3));
        self::assertSame(
            ['numbers', 'artifacts', 'withoutDiagnostic', 'unresolved', 'unparsed', 'gaps'],
            array_keys($op01),
        );
        self::assertSame(1, $op01['gaps']['missing']);
        self::assertSame(1, $op01['gaps']['parenthesis_dropped']);
        self::assertSame(1, $op01['unparsed']['fragments']);
        self::assertSame(1, $document['bySet']['622901']['gaps']['parenthesis_kept']);
        self::assertSame(4, $document['total']['numbers']);
        self::assertSame(1, $document['total']['withoutDiagnostic']);
        self::assertSame(['unresolved' => 1, 'unparsed' => 1, 'gaps' => 2], $document['total']['found']);
        self::assertStringNotContainsString('ranAt', $file);
        self::assertStringNotContainsString($this->root, $file);

        self::assertSame(Command::SUCCESS, $this->play([]));
        self::assertSame($file, file_get_contents($this->file()));
        self::assertSame(Command::SUCCESS, $this->play(['--check' => true]));
    }

    public function testTheGuardFailsOnAFileEditedByHandAndNamesWhatMoved(): void
    {
        $this->play([]);
        $file = (string) file_get_contents($this->file());
        file_put_contents($this->file(), str_replace('"withoutDiagnostic": 1,', '"withoutDiagnostic": 2,', $file));

        $tester = $this->tester();
        self::assertSame(Command::FAILURE, $tester->execute($this->input(['--check' => true])));
        self::assertStringContainsString('bySet.OP-01.withoutDiagnostic : 2 (suivi) → 1 (produit)', $tester->getDisplay());

        file_put_contents($this->file(), str_replace('    "game"', '  "game"', $file));
        self::assertSame(Command::FAILURE, $tester->execute($this->input(['--check' => true])));
        self::assertStringContainsString('octets différents', $tester->getDisplay());

        unlink($this->file());
        self::assertSame(Command::FAILURE, $this->play(['--check' => true]));
    }

    public function testWithoutOneCompleteRunNothingIsVerifiedAndNothingIsWritten(): void
    {
        $this->play([]);
        file_put_contents($this->file(), '{}');
        $tester = $this->tester();
        foreach ([[false, false], [true, true]] as [$full, $dryRun]) {
            $this->runLog($full, $dryRun);
            self::assertSame(Command::SUCCESS, $tester->execute($this->input(['--check' => true])));
            self::assertStringContainsString('RIEN N\'EST VÉRIFIÉ', $tester->getDisplay());
            self::assertSame(Command::INVALID, $this->play([]));
        }
        unlink($this->root . '/ast/_run.json');
        self::assertSame(Command::SUCCESS, $tester->execute($this->input(['--check' => true])));
        self::assertStringContainsString('aucun journal de run', $tester->getDisplay());
        self::assertSame(Command::SUCCESS, $tester->execute($this->input(['--check' => true,
            '--dir' => $this->root . '/none'])));
        self::assertStringContainsString('RIEN N\'EST VÉRIFIÉ — Aucun artefact', $tester->getDisplay());
        self::assertSame('{}', file_get_contents($this->file()));
    }

    public function testArtifactsOfAnotherSchemaVersionAreNamedStaleNeitherComparedNorRefused(): void
    {
        $this->play([]);
        $tracked = (string) file_get_contents($this->file());
        foreach (['OP01-001', 'P-001'] as $number) {
            $path = $this->root . "/ast/{$number}.json";
            file_put_contents($path, str_replace(
                '"schemaVersion":"' . self::SCHEMA . '"',
                '"schemaVersion":"1.4"',
                (string) file_get_contents($path),
            ));
        }

        $tester = $this->tester();
        self::assertSame(Command::SUCCESS, $tester->execute($this->input(['--check' => true])));
        self::assertStringContainsString(
            'RIEN N\'EST VÉRIFIÉ — artefacts d\'une autre version du schéma (1.4 : 2 artefact(s) ; le compilateur écrit '
            . self::SCHEMA . ') : régénérer',
            $tester->getDisplay(),
        );
        self::assertSame(Command::INVALID, $this->play([]));
        self::assertSame($tracked, file_get_contents($this->file()));
    }

    /**
     * @param array<string, mixed> $more
     *
     * @return array<string, mixed>
     */
    private function node(string $id, bool $resolved, array $more = []): array
    {
        return ['id' => $id, 'source' => ['text' => $id, 'start' => 0, 'end' => 1], 'resolved' => $resolved,
            'category' => 'permanent', 'instructions' => []] + $more;
    }

    /** @return array<string, mixed> */
    private function diagnostic(string $code, ?string $node): array
    {
        return ['code' => $code, 'section' => 'text', 'node' => $node,
            'source' => ['text' => '(s)', 'start' => 0, 'end' => 1], 'keyword' => 'blocker', 'symbol' => null];
    }

    /**
     * @param list<array<string, mixed>> $text
     * @param list<array<string, mixed>> $diagnostics
     */
    private function write(string $number, array $text, array $diagnostics): void
    {
        file_put_contents($this->root . "/ast/{$number}.json", json_encode(['schemaVersion' => self::SCHEMA,
            'card' => $number, 'language' => 'en', 'text' => $text, 'trigger' => [], 'diagnostics' => $diagnostics]));
    }

    private function runLog(bool $full, bool $dryRun): void
    {
        file_put_contents($this->root . '/ast/_run.json', json_encode(['version' => '1.0', 'ranAt' => 'T',
            'scope' => ['full' => $full, 'dryRun' => $dryRun], 'refused' => []]));
    }

    private function file(): string
    {
        return $this->root . '/coverage.json';
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function input(array $options): array
    {
        return ['--dir' => $this->root . '/ast', '--file' => $this->file(), ...$options];
    }

    /** @param array<string, mixed> $options */
    private function play(array $options): int
    {
        return $this->tester()->execute($this->input($options));
    }

    private function tester(): CommandTester
    {
        $sets = new CardSetIndex($this->root . '/corpus.json');
        $coverage = new CoverageFile(new UnresolvedReport(), new UnparsedReport(), new GapsReport());

        return new CommandTester(new OnePieceAstCoverageCommand(
            $this->root,
            $sets,
            $coverage,
            new CoverageGuard($sets, $coverage),
        ));
    }
}
