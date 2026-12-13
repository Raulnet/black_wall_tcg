<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Ast\Coverage\CyberpunkAstCoverage;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstCorpus;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstRun;
use App\Plugin\CyberpunkTCG\Command\CyberpunkAstCoverageCommand;
use App\Plugin\CyberpunkTCG\Command\CyberpunkAstGenerateCommand;
use App\Plugin\CyberpunkTCG\Command\CyberpunkAstReportGapsCommand;
use App\Plugin\CyberpunkTCG\Command\CyberpunkAstReportUnparsedCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The four `cyberpunk:ast:*` commands (cyberpunk E2/2.1) on the tracked corpus: `generate --dry-run` validates every
 * artifact and writes none, `coverage --check` is the guard and is green on the tracked files, `report-gaps
 * --fail-on-find` is red while a line stays unread, and `report-unparsed` names every unread node with its question.
 */
final class CyberpunkAstCommandsTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../..';

    public function testGenerateDryRunValidatesEveryArtifactAndWritesNone(): void
    {
        $tester = new CommandTester(new CyberpunkAstGenerateCommand(self::ROOT, $this->compilation()));
        $tester->execute(['--dry-run' => true, '--set' => 'welcometonightcityretail']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertStringContainsString('140 carte(s) compilée(s), 0 refusée(s)', $tester->getDisplay());
    }

    public function testTheCoverageGuardIsGreenOnTheTrackedFiles(): void
    {
        $command = new CyberpunkAstCoverageCommand(self::ROOT, $this->compilation(), new CyberpunkAstCoverage());
        $tester = new CommandTester($command);
        $tester->execute(['--check' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
    }

    public function testTheGapReportFailsOnFindWhileALineIsUnread(): void
    {
        $tester = new CommandTester(new CyberpunkAstReportGapsCommand($this->compilation()));
        $tester->execute(['--fail-on-find' => true]);
        $path = self::ROOT.'/'.CyberpunkAstCoverage::COVERAGE;
        $coverage = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        $unread = $coverage['total']['linesUnparsed'];

        self::assertSame($unread > 0 ? Command::FAILURE : Command::SUCCESS, $tester->getStatusCode());
        self::assertStringContainsString($unread.' ligne(s) non lue(s)', $tester->getDisplay());
    }

    /**
     * Every unread node is named with its reason: the recorded question, or the terms the rulebook does not define yet
     * (`[BREACH]`, `[CHROME X]`, ADR 0805) — the two of Burn Bright, and no other.
     */
    public function testTheUnparsedReportNamesEachNodeAndItsQuestion(): void
    {
        $tester = new CommandTester(new CyberpunkAstReportUnparsedCommand($this->compilation()));
        $tester->execute(['--format' => 'json']);
        $report = json_decode($tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        $undefined = [];
        foreach ($report['unparsed'] as $row) {
            self::assertNotSame('', $row['text']);
            self::assertTrue(
                $row['question'] !== null || $row['undefined'] !== [],
                $row['card'].' : an unread node with no recorded question and no undefined term',
            );
            if ($row['undefined'] !== []) {
                $undefined[$row['slug']] = $row['undefined'];
            }
        }
        self::assertSame(['wired-reaver' => ['[BREACH]'], 'zhuo-maine-s-answer' => ['[CHROME X]']], $undefined);
    }

    private function compilation(): CyberpunkAstRun
    {
        return new CyberpunkAstRun(self::ROOT, new CyberpunkAstCorpus());
    }
}
