<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Ast\Census\CyberpunkCensusCorpusReader;
use App\Plugin\CyberpunkTCG\Command\CyberpunkDiscoverKeywordsCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `cyberpunk:keywords:discover` (cyberpunk E2/1.1 to E2/1.3) on a corpus and a dictionary written here: it is green
 * when every braced term and symbol is declared, a declared variant included, undecided or a value notation, and red —
 * naming the form and its card — when one is not.
 */
final class CyberpunkDiscoverKeywordsCommandTest extends TestCase
{
    private const DICTIONARY = ['keywords' => [
        ['id' => 'play', 'printed' => '{Play}', 'variants' => []],
        ['id' => 'spend', 'printed' => '{Spend}', 'variants' => [['printed' => '{Spend}:']]],
        ['id' => 'quick', 'printed' => '{Quick}', 'variants' => []],
        ['id' => 'street_cred', 'printed' => '☆', 'variants' => []],
    ], 'undecided' => [['printed' => '€$', 'question' => 'docs/tasks/x.md#q']],
        'notations' => [['printed' => '+']]];

    private const KNOWN = [
        ['slug' => 'alpha', 'print_number' => '001', 'name' => 'Alpha', 'official_rules_text_en' => "{Play} Draw 1.\n"
            .'{Spend}: Draw 1.'],
        ['slug' => 'beta', 'print_number' => '002', 'name' => 'Beta', 'official_rules_text_en' => '{Play} '
            .'{Spend} Trash 1.'],
        ['slug' => 'gamma', 'print_number' => '003', 'name' => 'Gamma', 'official_rules_text_en' => null],
    ];

    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/cyberpunk-keywords-'.bin2hex(random_bytes(4));
        mkdir($this->dir);
        file_put_contents($this->dir.'/keywords.json', json_encode(self::DICTIONARY, \JSON_THROW_ON_ERROR));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir.'/*') ?: []);
        rmdir($this->dir);
    }

    public function testEveryBracedTermDeclaredIsGreen(): void
    {
        $tester = $this->discover(self::KNOWN, 'json');
        $report = json_decode($tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertSame(3, $report['cards']);
        self::assertSame([], $report['unknown']);
        self::assertSame(['{Quick}', '☆'], $report['unprinted']);
        self::assertSame(
            [['{Play}', 'play', 2, 2], ['{Spend}', 'spend', 1, 1], ['{Spend}:', 'spend', 1, 1]],
            array_map(
                static fn (array $t): array => [$t['printed'], $t['keyword'], $t['occurrences'], \count($t['cards'])],
                $report['terms'],
            ),
        );
    }

    public function testAnUndeclaredTermIsRedAndNamedWithItsCard(): void
    {
        $corpus = [...self::KNOWN, ['slug' => 'delta', 'print_number' => '004', 'name' => 'Delta',
            'official_rules_text_en' => '{Hack} Draw 1. {Play}: Trash 1.']];
        $tester = $this->discover($corpus, 'table');

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('{Hack} — 004 Delta', $tester->getDisplay());
        // A colon is a form of its own: `{Play}:` is not declared, though `{Play}` is.
        self::assertStringContainsString('{Play}: — 004 Delta', $tester->getDisplay());
        self::assertStringContainsString('2 terme(s)', $tester->getDisplay());
    }

    public function testADeclaredSymbolIsGreenAndAnUndecidedOneIsNamedWithoutFailing(): void
    {
        $corpus = [...self::KNOWN, ['slug' => 'delta', 'print_number' => '004', 'name' => 'Delta',
            'official_rules_text_en' => 'If you have 10 ☆ (Street Cred), play this for 1 €$.']];
        $tester = $this->discover($corpus, 'json');
        $report = json_decode($tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertSame([], $report['unknown']);
        self::assertSame(['€$'], $report['undecided']);
        self::assertContains(['printed' => '☆', 'keyword' => 'street_cred', 'occurrences' => 1,
            'cards' => ['004 Delta']], $report['terms']);
        self::assertStringContainsString('EN QUESTION', $this->discover($corpus, 'table')->getDisplay());
    }

    public function testAnUndeclaredSymbolIsRedAndNamedWithItsCard(): void
    {
        $corpus = [...self::KNOWN, ['slug' => 'delta', 'print_number' => '004', 'name' => 'Delta',
            'official_rules_text_en' => 'Give a Unit 2 ¥ power. {Quick} ☆']];
        $tester = $this->discover($corpus, 'table');

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('¥ — 004 Delta', $tester->getDisplay());
        self::assertStringContainsString('1 terme(s)', $tester->getDisplay());
    }

    /** A value notation (`+`, ADR 0541) is no term: named NOTATION, in its own field, and green. */
    public function testAValueNotationIsNamedWithoutFailing(): void
    {
        $corpus = [...self::KNOWN, ['slug' => 'delta', 'print_number' => '004', 'name' => 'Delta',
            'official_rules_text_en' => 'Give a Unit +2 power for each Gig with 8+ value.']];
        $report = json_decode($this->discover($corpus, 'json')->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);
        $table = $this->discover($corpus, 'table');

        self::assertSame([], $report['unknown']);
        self::assertSame(['+'], $report['notations']);
        self::assertSame([], $report['undecided']);
        self::assertSame(Command::SUCCESS, $table->getStatusCode());
        self::assertStringContainsString('NOTATION', $table->getDisplay());
    }

    public function testAnUnknownFormatIsRefused(): void
    {
        self::assertSame(Command::INVALID, $this->discover(self::KNOWN, 'markdown')->getStatusCode());
    }

    /** @param list<array<string, mixed>> $cards */
    private function discover(array $cards, string $format): CommandTester
    {
        file_put_contents($this->dir.'/cards.json', json_encode(['cards' => $cards], \JSON_THROW_ON_ERROR));
        $tester = new CommandTester(new CyberpunkDiscoverKeywordsCommand('/', new CyberpunkCensusCorpusReader()));
        $tester->execute([
            '--corpus' => $this->dir.'/cards.json',
            '--dictionary' => $this->dir.'/keywords.json',
            '--format' => $format,
        ]);

        return $tester;
    }
}
