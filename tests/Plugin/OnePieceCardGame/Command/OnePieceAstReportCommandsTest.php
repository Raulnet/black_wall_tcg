<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Generation\CardSetIndex;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstAssembler;
use App\Plugin\OnePieceCardGame\Ast\Report\GapsReport;
use App\Plugin\OnePieceCardGame\Ast\Report\ReportRenderer;
use App\Plugin\OnePieceCardGame\Ast\Report\UnparsedReport;
use App\Plugin\OnePieceCardGame\Ast\Report\UnresolvedReport;
use App\Plugin\OnePieceCardGame\Command\OnePieceAstReportGapsCommand;
use App\Plugin\OnePieceCardGame\Command\OnePieceAstReportUnparsedCommand;
use App\Plugin\OnePieceCardGame\Command\OnePieceAstReportUnresolvedCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * one-piece E4/4.2 — the three compiler reports on FIXTURE artifacts: every category of every report, counted per Set
 * (a number counted once, in the Set of its base card), `--fail-on-find` failing when it finds a defect and only
 * then, a set-aside note counted and never found, and the same artifacts rendering the same bytes.
 *
 * The fixture corpus has two Sets — `OP-01` and a series with no code (`622901`) — and the artifacts are written by
 * hand: a report reads what is on disk and validates nothing.
 */
final class OnePieceAstReportCommandsTest extends TestCase
{
    private const SCHEMA = OnePieceAstAssembler::SCHEMA_VERSION;

    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/onepiece-report-' . bin2hex(random_bytes(4));
        mkdir($this->root . '/ast', 0o775, true);
        file_put_contents($this->root . '/corpus.json', json_encode([
            'sets' => [['seriesId' => '569101', 'code' => 'OP-01'], ['seriesId' => '622901', 'code' => null]],
            'cards' => [
                ['number' => 'OP01-001', 'set' => '569101'], ['number' => 'OP01-002', 'set' => '569101'],
                ['number' => 'OP01-003', 'set' => '569101'], ['number' => 'OP01-004', 'set' => '569101'],
                ['number' => 'P-001', 'set' => '622901'],
            ],
        ]));
        $this->artifacts();
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->root . '/{,ast/}*.*', \GLOB_BRACE) ?: []);
        rmdir($this->root . '/ast');
        rmdir($this->root);
    }

    public function testTheUnresolvedReportReadsResolvedAndClassesEveryNode(): void
    {
        [$exit, $report] = $this->json(OnePieceAstReportUnresolvedCommand::class);

        self::assertSame(Command::SUCCESS, $exit);
        self::assertSame(['cards' => 2, 'with_text' => 2, 'all_resolved' => 1, 'cards_unresolved' => 1, 'nodes' => 6,
            'cause' => 2, 'unparsed' => 1, 'ancestor' => 2, 'silent' => 1, 'anonymous' => 1, 'no_category' => 1,
            'no_face' => 0], $report['bySet']['OP-01']);
        self::assertSame(1, $report['bySet']['622901']['no_face']);
        self::assertSame(1, $report['bySet']['622901']['cards_unresolved']);
        self::assertSame(8, $report['found']);
        $rows = array_values(array_map(
            static fn (array $r): string => "{$r['card']} {$r['node']} {$r['class']}",
            $report['rows'],
        ));
        self::assertSame(['OP01-002 t0 cause', 'OP01-002 t1.i0.target cause', 'OP01-002 t2 silent',
            'P-001 - no_face'], $this->sorted($rows));
        $seen = implode("\n", $report['seen']);
        self::assertStringContainsString('Nœuds `resolved: false` : 6, dont 4 sans diagnostic', $seen);
        self::assertStringContainsString('1 artefact(s) d\'un numéro hors du corpus, non lus : ZZ-999.', $seen);
        self::assertSame(['filter' => 1], $report['breakdowns']['Nœuds sans identifiant non résolus, par genre']);
        self::assertNotSame([], $report['cannotSee']);
        self::assertSame(Command::FAILURE, $this->exit(OnePieceAstReportUnresolvedCommand::class, ['--fail-on-find']));
    }

    public function testTheUnparsedReportCountsEveryFragmentOnItsNode(): void
    {
        [$exit, $report] = $this->json(OnePieceAstReportUnparsedCommand::class);

        self::assertSame(Command::SUCCESS, $exit);
        self::assertSame(
            ['cards' => 2, 'cards_unparsed' => 1, 'fragments' => 2, 'characters' => 8],
            $report['bySet']['OP-01'],
        );
        self::assertSame(0, $report['bySet']['622901']['fragments']);
        self::assertSame(
            ['instruction' => 1, 'selector' => 1],
            $report['breakdowns']['Fragments, par genre du nœud qui les porte'],
        );
        self::assertSame(['rest' => 2], $report['rankings']['Fragments les plus fréquents (texte exact)']);
        self::assertStringContainsString('diagnostics `unparsed` : 1 — ÉCART', implode("\n", $report['seen']));
        self::assertSame(Command::FAILURE, $this->exit(OnePieceAstReportUnparsedCommand::class, ['--fail-on-find']));
    }

    public function testTheGapsReportNamesEveryCategoryAndOnlyCountsTheDroppedNotes(): void
    {
        [$exit, $report] = $this->json(OnePieceAstReportGapsCommand::class);

        self::assertSame(Command::SUCCESS, $exit);
        self::assertSame(
            ['abandoned' => 1, 'missing' => 1, 'no_face' => 0, 'dangling_reference' => 0,
            'parenthesis_kept' => 0, 'consumed_unrepresented' => 0, 'parenthesis_dropped' => 1],
            $report['bySet']['OP-01'],
        );
        self::assertSame(
            ['abandoned' => 0, 'missing' => 0, 'no_face' => 1, 'dangling_reference' => 1,
            'parenthesis_kept' => 1, 'consumed_unrepresented' => 1, 'parenthesis_dropped' => 0],
            $report['bySet']['622901'],
        );
        self::assertSame(6, $report['found']);
        self::assertSame(['blocker' => 1], $report['breakdowns']['Notes écartées, par mot-clef ou symbole expliqué']);
        $categories = array_column($report['rows'], 'category');
        self::assertNotContains('parenthesis_dropped', $categories);
        self::assertStringContainsString('[required] $.text: missing', $report['rows'][0]['detail']);
        self::assertSame(Command::FAILURE, $this->exit(OnePieceAstReportGapsCommand::class, ['--fail-on-find']));
    }

    public function testADroppedNoteAloneIsNoFindAndASetIsNamedByCodeOrSeries(): void
    {
        [, $report] = $this->json(OnePieceAstReportUnresolvedCommand::class, ['--set' => ['622901']]);
        self::assertSame(['622901'], array_map('strval', array_keys($report['bySet'])));
        self::assertSame(1, $report['total']['cards']);
        self::assertSame(Command::INVALID, $this->exit(OnePieceAstReportGapsCommand::class, ['--set' => ['OP-99']]));
        self::assertSame(Command::INVALID, $this->exit(OnePieceAstReportGapsCommand::class, ['--format' => 'csv']));
        self::assertSame(Command::INVALID, $this->exit(
            OnePieceAstReportGapsCommand::class,
            ['--dir' => $this->root . '/none'],
        ));
        // the refusal and the number without an artifact forgotten: one set-aside note is left, and no finding
        self::assertSame(Command::SUCCESS, $this->exit(OnePieceAstReportGapsCommand::class, ['--fail-on-find',
            '--set' => ['OP-01']], ['OP01-003', 'OP01-004']));
    }

    public function testTheSameArtifactsRenderTheSameBytesAndTheLimitCutsOnlyTheRows(): void
    {
        foreach (['text', 'markdown', 'json'] as $format) {
            $first = $this->display(OnePieceAstReportUnresolvedCommand::class, ['--format' => $format]);
            $second = $this->display(OnePieceAstReportUnresolvedCommand::class, ['--format' => $format]);
            self::assertSame($first, $second);
        }
        [, $cut] = $this->json(OnePieceAstReportUnresolvedCommand::class, ['--limit' => '1']);
        self::assertCount(1, $cut['rows']);
        self::assertSame(4, $cut['rowsTotal']);
        self::assertSame(6, $cut['total']['nodes']);
        $markdown = $this->display(OnePieceAstReportGapsCommand::class, ['--format' => 'markdown']);
        self::assertStringContainsString('## Ce que ce rapport ne voit pas', $markdown);
        self::assertStringContainsString('| total | 1 | 1 | 1 | 1 | 1 | 1 | 1 |', $markdown);
        $file = $this->root . '/report.md';
        self::assertSame(Command::SUCCESS, $this->exit(OnePieceAstReportGapsCommand::class, ['--format' => 'markdown',
            '--output' => $file]));
        self::assertSame($markdown, file_get_contents($file));
    }

    /** The artifacts, by hand: what each category of each report must find. */
    private function artifacts(): void
    {
        $node = static fn (string $id, bool $resolved, array $more = []): array => ['id' => $id,
            'source' => ['text' => $id, 'start' => 0, 'end' => 1], 'resolved' => $resolved] + $more;
        $diagnostic = static fn (string $code, ?string $node, ?string $text = null, ?string $keyword = null): array => [
            'code' => $code, 'section' => 'text', 'node' => $node,
            'source' => $text === null ? null : ['text' => $text, 'start' => 0, 'end' => 1], 'keyword' => $keyword,
            'symbol' => null,
        ];
        $this->write('OP01-001', [$node('t0', true, ['category' => 'permanent', 'instructions' => []])], [
            $diagnostic('parenthesis_dropped', null, '(note)', 'blocker'),
        ]);
        $this->write('OP01-002', [
            // the effect's own failure (no category), and an instruction built with a remainder
            $node('t0', false, ['category' => null, 'instructions' => [
                $node('t0.i0', false, ['_unparsed' => [['text' => 'rest', 'start' => 2, 'end' => 6]]]),
            ]]),
            // an ancestor of the cause, and an anonymous filter reported on its selector
            $node('t1', false, ['category' => 'automatic', 'instructions' => [
                $node('t1.i0', false, ['target' => $node('t1.i0.target', false, [
                    'filters' => [['filter' => 'type', 'resolved' => false, 'source' => null]],
                    '_unparsed' => [['text' => 'rest', 'start' => 9, 'end' => 13]],
                ])]),
            ]]),
            // unresolved and reported nowhere
            $node('t2', false, ['category' => 'permanent', 'instructions' => []]),
        ], [
            $diagnostic('unresolved', 't0', 't0'),
            $diagnostic('unparsed', 't0.i0', 'rest'),
            $diagnostic('unresolved', 't1.i0.target', 'target'),
        ]);
        $this->write('P-001', [], [
            $diagnostic('no_face', null),
            $diagnostic('dangling_reference', 't0.i0.target', '[Nobody]'),
            $diagnostic('parenthesis_unexplained', null, '(s)'),
            $diagnostic('consumed_unrepresented', 't0.i0', 'and'),
        ]);
        $this->write('ZZ-999', [], []);
        file_put_contents($this->root . '/ast/_run.json', json_encode(['version' => '1.0', 'ranAt' => 'T',
            'scope' => ['full' => true, 'dryRun' => false], 'refused' => [['card' => 'OP01-003', 'violations' => [
                ['path' => '$.text', 'rule' => 'required', 'message' => 'missing'],
            ]]]]));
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

    /**
     * @param class-string<Command> $class
     * @param array<string, mixed>  $options
     *
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function json(string $class, array $options = []): array
    {
        $tester = $this->tester($class);
        $exit = $tester->execute(['--dir' => $this->root . '/ast', '--format' => 'json', '--limit' => '0',
            ...$options]);

        return [$exit, json_decode($tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR)];
    }

    /**
     * @param class-string<Command> $class
     * @param array<int|string, mixed> $options a bare string is a flag
     * @param list<string>          $remove   artifacts and refusals to forget first
     */
    private function exit(string $class, array $options, array $remove = []): int
    {
        if ($remove !== []) {
            file_put_contents($this->root . '/ast/_run.json', json_encode(['version' => '1.0', 'refused' => []]));
            file_put_contents($this->root . '/corpus.json', json_encode([
                'sets' => [['seriesId' => '569101', 'code' => 'OP-01']],
                'cards' => [['number' => 'OP01-001', 'set' => '569101']],
            ]));
        }
        $input = ['--dir' => $this->root . '/ast'];
        foreach ($options as $key => $value) {
            \is_int($key) ? $input[(string) $value] = true : $input[$key] = $value;
        }

        return $this->tester($class)->execute($input);
    }

    /**
     * @param class-string<Command> $class
     * @param array<string, mixed>  $options
     */
    private function display(string $class, array $options): string
    {
        $tester = $this->tester($class);
        $tester->execute(['--dir' => $this->root . '/ast', ...$options]);

        return $tester->getDisplay();
    }

    /** @param class-string<Command> $class */
    private function tester(string $class): CommandTester
    {
        $sets = new CardSetIndex($this->root . '/corpus.json');
        $renderer = new ReportRenderer();

        return new CommandTester(match ($class) {
            OnePieceAstReportUnresolvedCommand::class => new OnePieceAstReportUnresolvedCommand(
                $this->root,
                $sets,
                $renderer,
                new UnresolvedReport(),
            ),
            OnePieceAstReportUnparsedCommand::class => new OnePieceAstReportUnparsedCommand(
                $this->root,
                $sets,
                $renderer,
                new UnparsedReport(),
            ),
            default => new OnePieceAstReportGapsCommand($this->root, $sets, $renderer, new GapsReport()),
        });
    }

    /**
     * @param list<string> $rows
     *
     * @return list<string>
     */
    private function sorted(array $rows): array
    {
        sort($rows);

        return $rows;
    }
}
