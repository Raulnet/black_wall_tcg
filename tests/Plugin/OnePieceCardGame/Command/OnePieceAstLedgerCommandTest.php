<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Generation\CardSetIndex;
use App\Plugin\OnePieceCardGame\Ast\Guard\LedgerGuard;
use App\Plugin\OnePieceCardGame\Ast\Ledger\Attributions;
use App\Plugin\OnePieceCardGame\Ast\Ledger\CardLedger;
use App\Plugin\OnePieceCardGame\Ast\Ledger\GoldenCards;
use App\Plugin\OnePieceCardGame\Ast\Ledger\LedgerFile;
use App\Plugin\OnePieceCardGame\Ast\Ledger\LedgerQuery;
use App\Plugin\OnePieceCardGame\Ast\Ledger\LedgerRenderer;
use App\Plugin\OnePieceCardGame\Ast\Ledger\LedgerVocabulary;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstAssembler;
use App\Plugin\OnePieceCardGame\Command\OnePieceAstLedgerCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * one-piece E4/4.3.1 — the ledger on FIXTURE artifacts: one line per number of the corpus (a refused one included),
 * each state, a remainder named by its card and text or `unnamed`, an `ancestor` never counted twice, the golden
 * column; the same bytes twice; the guard — green when the file matches, red on a line edited by hand, a card missing,
 * a stale attribution, « RIEN N'EST VÉRIFIÉ » without one complete run —; and the questions, singletons included.
 */
final class OnePieceAstLedgerCommandTest extends TestCase
{
    private const SCHEMA = OnePieceAstAssembler::SCHEMA_VERSION;

    private const VOCABULARY = __DIR__ . '/../../../../src/Plugin/OnePieceCardGame/Resources/Dictionary/'
        . 'card-ledger.json';

    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/onepiece-ledger-' . bin2hex(random_bytes(4));
        mkdir($this->root . '/ast', 0o775, true);
        mkdir($this->root . '/golden/OP-01', 0o775, true);
        file_put_contents($this->root . '/golden/OP-01/OP01-001.json', '{}');
        file_put_contents($this->root . '/corpus.json', json_encode([
            'sets' => [['seriesId' => '569101', 'code' => 'OP-01'], ['seriesId' => '569102', 'code' => 'OP-02']],
            'cards' => array_map(static fn (string $n): array => ['number' => $n, 'set' => str_starts_with($n, 'OP01')
                ? '569101' : '569102'], ['OP01-001', 'OP01-002', 'OP01-003', 'OP01-004', 'OP02-001', 'OP02-002']),
        ]));
        $this->artifact('OP01-001', [$this->effect('t0', true)], []);
        $this->artifact('OP01-002', [$this->effect('t0', true), $this->effect('t1', false, [
            'instructions' => [['id' => 't1.i0', 'resolved' => false, 'source' => ['text' => 'x', 'start' => 9],
                '_unparsed' => [['text' => 'Your opponent', 'start' => 9, 'end' => 22]]]],
        ])], [$this->diagnostic('unparsed', 't1.i0')]);
        $this->artifact('OP01-003', [$this->effect('t0', false)], [$this->diagnostic('unresolved', 't0')]);
        $this->artifact('OP01-004', [], []);
        $this->artifact('OP02-001', [$this->effect('t0', false, [
            '_unparsed' => [['text' => 'your opponent', 'start' => 0, 'end' => 13]],
        ])], [$this->diagnostic('unparsed', 't0')]);
        $this->attributions([['card' => 'OP01-002', 'text' => 'Your opponent', 'families' => ['actor']]]);
        $this->runLog(true);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->root . '/{,ast/,golden/OP-01/}*.*', \GLOB_BRACE) ?: []);
        rmdir($this->root . '/golden/OP-01');
        rmdir($this->root . '/golden');
        rmdir($this->root . '/ast');
        rmdir($this->root);
    }

    public function testOneLinePerNumberEachStateAndEachRemainderNamedOrUnnamed(): void
    {
        self::assertSame(Command::SUCCESS, $this->play([]));
        $document = json_decode((string) file_get_contents($this->file()), true, 512, \JSON_THROW_ON_ERROR);
        $lines = array_column($document['cards'], null, 'number');

        self::assertSame(['OP01-001', 'OP01-002', 'OP01-003', 'OP01-004', 'OP02-001', 'OP02-002'], array_keys($lines));
        self::assertSame(
            ['treated', 'partial', 'unread', 'no_text', 'unread', 'refused'],
            array_column($document['cards'], 'state'),
        );
        self::assertSame(6, array_sum($document['total']['states']));
        self::assertTrue($lines['OP01-001']['golden']);
        self::assertSame(['section' => 'text', 'node' => 't1.i0', 'kind' => 'fragment', 'text' => 'Your opponent',
            'families' => ['actor']], $lines['OP01-002']['remainders'][0]);
        self::assertCount(1, $lines['OP01-002']['remainders'], 'the ancestor t1 is not a second remainder');
        self::assertSame(2, $lines['OP01-002']['unresolved']);
        self::assertSame('cause', $lines['OP01-003']['remainders'][0]['kind']);
        self::assertSame('unnamed', $lines['OP01-003']['remainders'][0]['families']);
        self::assertNull($lines['OP02-002']['effects']);
        self::assertSame(
            ['remainders' => 3, 'named' => 1, 'unnamed' => 2],
            array_intersect_key($document['total'], ['remainders' => 0, 'named' => 0, 'unnamed' => 0]),
        );
        self::assertSame(0, $document['bySet']['OP-01']['states']['refused']);
    }

    public function testTheSameBytesTwiceAndTheGuardFailsOnALineACardOrAnAttribution(): void
    {
        $this->play([]);
        $file = (string) file_get_contents($this->file());
        self::assertStringNotContainsString($this->root, $file);
        $this->play([]);
        self::assertSame($file, file_get_contents($this->file()));
        self::assertSame(Command::SUCCESS, $this->play(['--check' => true]));

        file_put_contents($this->file(), str_replace(
            '"number":"OP01-001","set":"OP-01","state":"treated"',
            '"number":"OP01-001","set":"OP-01","state":"partial"',
            $file,
        ));
        self::assertStringContainsString('OP01-001 : state "partial" (suivi) → "treated" (produit)', $this->failing());

        file_put_contents($this->file(), (string) preg_replace('/^.*"OP02-001".*\n/m', '', $file));
        self::assertStringContainsString('OP02-001 : carte manquante au registre suivi', $this->failing());

        file_put_contents($this->file(), $file);
        $this->attributions([['card' => 'OP01-002', 'text' => 'Your opponent', 'families' => ['actor']],
            ['card' => 'OP01-003', 'text' => 'gone', 'families' => ['cause']]]);
        self::assertStringContainsString('OP01-003 « gone » : périmée', $this->failing());
        self::assertSame(Command::FAILURE, $this->play([]), 'writing names the stale attribution too');
    }

    public function testANewRemainderWithoutAttributionIsNamedUnnamed(): void
    {
        $this->play([]);
        $this->artifact('OP01-001', [$this->effect('t0', false, [
            '_unparsed' => [['text' => 'new', 'start' => 0, 'end' => 3]],
        ])], [$this->diagnostic('unparsed', 't0')]);

        self::assertStringContainsString('OP01-001 : reste nouveau sans attribution (unnamed)', $this->failing());
    }

    public function testWithoutOneCompleteRunNothingIsVerifiedAndNothingIsWritten(): void
    {
        file_put_contents($this->file(), '{}');
        $this->runLog(false);
        $tester = $this->tester();
        self::assertSame(Command::SUCCESS, $tester->execute($this->input(['--check' => true])));
        self::assertStringContainsString('RIEN N\'EST VÉRIFIÉ', $tester->getDisplay());
        self::assertSame(Command::INVALID, $this->play([]));
        self::assertSame('{}', file_get_contents($this->file()));
    }

    public function testTheQuestionsWriteNothing(): void
    {
        $tester = $this->tester();
        self::assertSame(Command::SUCCESS, $tester->execute($this->input(['--unnamed' => true])));
        self::assertStringContainsString('2 ligne(s) sur 6', $tester->getDisplay());
        self::assertFileDoesNotExist($this->file());

        $tester->execute($this->input(['--singletons' => true, '--format' => 'json']));
        $singletons = json_decode($tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR)['singletons'];
        self::assertSame(
            [['card' => 'OP01-003', 'text' => 't0', 'families' => 'unnamed']],
            $singletons['forms'],
            '« Your opponent » and « your opponent » are one form on two cards',
        );
        self::assertSame([['family' => 'actor', 'card' => 'OP01-002']], $singletons['families']);

        $refused = ['--status' => 'refused', '--set' => 'OP-02'];
        self::assertSame(Command::SUCCESS, $tester->execute($this->input($refused)));
        self::assertStringContainsString('OP02-002', $tester->getDisplay());
        self::assertSame(Command::INVALID, $tester->execute($this->input(['--family' => 'nothing'])));
    }

    private function failing(): string
    {
        $tester = $this->tester();
        self::assertSame(Command::FAILURE, $tester->execute($this->input(['--check' => true])));

        return $tester->getDisplay();
    }

    /**
     * @param array<string, mixed> $more
     *
     * @return array<string, mixed>
     */
    private function effect(string $id, bool $resolved, array $more = []): array
    {
        return $more + ['id' => $id, 'source' => ['text' => $id, 'start' => 0, 'end' => 1], 'resolved' => $resolved,
            'category' => 'permanent', 'instructions' => []];
    }

    /** @return array<string, mixed> */
    private function diagnostic(string $code, ?string $node): array
    {
        return ['code' => $code, 'section' => 'text', 'node' => $node, 'source' => null, 'keyword' => null,
            'symbol' => null];
    }

    /**
     * @param list<array<string, mixed>> $text
     * @param list<array<string, mixed>> $diagnostics
     */
    private function artifact(string $number, array $text, array $diagnostics): void
    {
        file_put_contents($this->root . "/ast/{$number}.json", json_encode(['schemaVersion' => self::SCHEMA,
            'card' => $number, 'language' => 'en', 'text' => $text, 'trigger' => [], 'diagnostics' => $diagnostics]));
    }

    /** @param list<array<string, mixed>> $entries */
    private function attributions(array $entries): void
    {
        file_put_contents($this->root . '/attributions.json', json_encode(['version' => '1.0',
            'attributions' => $entries]));
    }

    private function runLog(bool $full): void
    {
        file_put_contents($this->root . '/ast/_run.json', json_encode(['version' => '1.0', 'ranAt' => 'T',
            'scope' => ['full' => $full, 'dryRun' => false], 'refused' => []]));
    }

    private function file(): string
    {
        return $this->root . '/ledger.json';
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
        $vocabulary = new LedgerVocabulary(self::VOCABULARY);

        $sets = new CardSetIndex($this->root . '/corpus.json');
        $ledger = new CardLedger(
            new Attributions($this->root . '/attributions.json'),
            new GoldenCards($this->root . '/golden'),
            $vocabulary,
        );

        return new CommandTester(new OnePieceAstLedgerCommand(
            $this->root,
            $sets,
            $ledger,
            new LedgerFile(),
            new LedgerQuery(),
            new LedgerRenderer(),
            $vocabulary,
            new LedgerGuard($sets, $ledger, new LedgerFile()),
        ));
    }
}
