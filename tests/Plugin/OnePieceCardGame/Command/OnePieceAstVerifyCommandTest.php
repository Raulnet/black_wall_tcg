<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Assembly\TrackedCardCorpus;
use App\Plugin\OnePieceCardGame\Ast\Generation\ArtifactDirectory;
use App\Plugin\OnePieceCardGame\Ast\Generation\CardSetIndex;
use App\Plugin\OnePieceCardGame\Ast\Generation\OnePieceAstGenerator;
use App\Plugin\OnePieceCardGame\Ast\Generation\OnePieceAstRunLog;
use App\Plugin\OnePieceCardGame\Ast\Guard\CoverageGuard;
use App\Plugin\OnePieceCardGame\Ast\Guard\LedgerGuard;
use App\Plugin\OnePieceCardGame\Ast\Guard\RecompiledCorpus;
use App\Plugin\OnePieceCardGame\Ast\Ledger\Attributions;
use App\Plugin\OnePieceCardGame\Ast\Ledger\CardLedger;
use App\Plugin\OnePieceCardGame\Ast\Ledger\GoldenCards;
use App\Plugin\OnePieceCardGame\Ast\Ledger\LedgerFile;
use App\Plugin\OnePieceCardGame\Ast\Ledger\LedgerVocabulary;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstAssembler;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstValidator;
use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactShelf;
use App\Plugin\OnePieceCardGame\Ast\Report\CoverageFile;
use App\Plugin\OnePieceCardGame\Ast\Report\GapsReport;
use App\Plugin\OnePieceCardGame\Ast\Report\ReportScope;
use App\Plugin\OnePieceCardGame\Ast\Report\UnparsedReport;
use App\Plugin\OnePieceCardGame\Ast\Report\UnresolvedReport;
use App\Plugin\OnePieceCardGame\Command\OnePieceAstVerifyCommand;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * one-piece E4/4.3.2 — `onepiece:ast:verify` on a SMALL tracked corpus (the six cards of the sample, not the whole
 * corpus, so the suite stays fast): it recompiles in a temporary directory, compares the coverage and the ledger to
 * what that compilation gives, is green when both match and red naming each difference otherwise — a count edited by
 * hand in either file, a stale attribution —, prints the same lines twice, never reads the artifacts on disk, and
 * leaves no temporary directory behind, on a red as on a green.
 */
final class OnePieceAstVerifyCommandTest extends KernelTestCase
{
    private const PLUGIN = __DIR__ . '/../../../../src/Plugin/OnePieceCardGame';
    private const CORPUS = __DIR__ . '/../Fixtures/cards.normalized.sample.json';

    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/onepiece-verify-' . bin2hex(random_bytes(4));
        mkdir($this->root . '/work', 0o775, true);
        mkdir($this->root . '/golden/OP-16', 0o775, true);
        file_put_contents($this->root . '/golden/OP-16/OP16-001.json', '{}');
        $this->attributions([]);
        $this->writeTrackedFiles();
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->root . '/{,golden/OP-16/}*.*', \GLOB_BRACE) ?: []);
        rmdir($this->root . '/golden/OP-16');
        rmdir($this->root . '/golden');
        rmdir($this->root . '/work');
        rmdir($this->root);
        parent::tearDown();
    }

    public function testGreenWhenBothFilesAreWhatTheCompilerGivesTheSameLinesTwiceAndNothingLeftBehind(): void
    {
        $tester = $this->tester();
        self::assertSame(Command::SUCCESS, $tester->execute($this->input()));
        $display = $tester->getDisplay();
        self::assertStringContainsString('6 numéros compilés, 0 refusé(s)', $display);
        self::assertStringContainsString('(couverture) : ' . $this->root . '/coverage.json correspond au corpus'
            . ' recompilé.', $display);
        self::assertStringContainsString('(registre) : ' . $this->root . '/ledger.json correspond au corpus recompilé'
            . ' et aux attributions.', $display);
        self::assertSame([], glob($this->root . '/work/*') ?: []);

        self::assertSame(Command::SUCCESS, $tester->execute($this->input()));
        self::assertSame($display, $tester->getDisplay());
    }

    public function testRedOnACountEditedByHandInEitherFileEachDifferenceNamedAndNothingLeftBehind(): void
    {
        $coverage = (string) file_get_contents($this->root . '/coverage.json');
        file_put_contents($this->root . '/coverage.json', str_replace('"numbers": 6,', '"numbers": 7,', $coverage));
        $ledger = (string) file_get_contents($this->root . '/ledger.json');
        file_put_contents($this->root . '/ledger.json', preg_replace(
            '/"number":"OP16-001","set":"OP-16","state":"\w+"/',
            '"number":"OP16-001","set":"OP-16","state":"refused"',
            $ledger,
        ));

        $tester = $this->tester();
        self::assertSame(Command::FAILURE, $tester->execute($this->input()));
        $display = $tester->getDisplay();
        self::assertStringContainsString('ne correspond plus au corpus recompilé', $display);
        self::assertStringContainsString('total.numbers : 7 (suivi) → 6 (produit)', $display);
        self::assertStringContainsString('OP16-001 : state "refused" (suivi)', $display);
        self::assertStringContainsString('make onepiece-ast-generate, puis make onepiece-ast-ledger', $display);
        self::assertSame([], glob($this->root . '/work/*') ?: []);
    }

    public function testAStaleAttributionIsRedEvenWhenBothFilesMatch(): void
    {
        $this->attributions([['card' => 'OP16-001', 'text' => 'gone', 'families' => ['actor']]]);

        $tester = $this->tester();
        self::assertSame(Command::FAILURE, $tester->execute($this->input()));
        self::assertStringContainsString('OP16-001 « gone » : périmée', $tester->getDisplay());
    }

    /** @param list<array{card: string, text: string, families: list<string>}> $entries */
    private function attributions(array $entries): void
    {
        file_put_contents($this->root . '/attributions.json', json_encode(['version' => '1.0',
            'attributions' => $entries]));
    }

    /** The two tracked files, written from one compilation of the sample — what `make` writes for the real corpus. */
    private function writeTrackedFiles(): void
    {
        $directory = $this->root . '/artifacts';
        $this->generator()->generate(
            $this->generator()->scope([], []),
            new ArtifactDirectory($directory),
            new OnePieceAstRunLog(true, false, null, null, 'now'),
        );
        $shelf = ArtifactShelf::open($directory);
        $coverage = $this->coverage();
        file_put_contents($this->root . '/coverage.json', $coverage->encode($coverage->build(
            $shelf,
            ReportScope::of($this->sets(), []),
        )));
        file_put_contents($this->root . '/ledger.json', (new LedgerFile())->encode(
            $this->ledger()->build($shelf, $this->sets()->bySet()),
        ));
        array_map('unlink', glob($directory . '/*.json') ?: []);
        rmdir($directory);
    }

    /** @return array<string, string> */
    private function input(): array
    {
        return ['--coverage-file' => $this->root . '/coverage.json', '--ledger-file' => $this->root . '/ledger.json',
            '--work-dir' => $this->root . '/work'];
    }

    private function tester(): CommandTester
    {
        return new CommandTester(new OnePieceAstVerifyCommand(
            $this->root . '/nowhere',
            new RecompiledCorpus($this->generator()),
            new CoverageGuard($this->sets(), $this->coverage()),
            new LedgerGuard($this->sets(), $this->ledger(), new LedgerFile()),
        ));
    }

    private function generator(): OnePieceAstGenerator
    {
        self::bootKernel();
        $assembler = self::getContainer()->get(OnePieceAstAssembler::class);
        $validator = self::getContainer()->get(OnePieceAstValidator::class);
        self::assertInstanceOf(OnePieceAstAssembler::class, $assembler);
        self::assertInstanceOf(OnePieceAstValidator::class, $validator);

        return new OnePieceAstGenerator(
            new TrackedCardCorpus(self::CORPUS, self::PLUGIN . '/Resources/Dictionary'),
            $this->sets(),
            $assembler,
            $validator,
        );
    }

    private function sets(): CardSetIndex
    {
        return new CardSetIndex(self::CORPUS);
    }

    private function coverage(): CoverageFile
    {
        return new CoverageFile(new UnresolvedReport(), new UnparsedReport(), new GapsReport());
    }

    private function ledger(): CardLedger
    {
        $vocabulary = new LedgerVocabulary(self::PLUGIN . '/Resources/Dictionary/card-ledger.json');

        return new CardLedger(
            new Attributions($this->root . '/attributions.json'),
            new GoldenCards($this->root . '/golden'),
            $vocabulary,
        );
    }
}
