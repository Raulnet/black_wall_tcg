<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Census\OnePieceCensusCorpusReader;
use App\Plugin\OnePieceCardGame\Command\OnePieceAstCensusCommand;
use App\Plugin\OnePieceCardGame\Service\CardImport\CardListUnavailable;
use App\Tests\Plugin\OnePieceCardGame\Ast\Census\CensusFixture;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * one-piece E4/0.2 — `onepiece:ast:census` reads a cache of the English list and nothing else: on a cache of one page
 * (the English sample page, six blocks), every format answers, `--family` cuts the report to one family, and a page
 * the selector names but the cache lacks fails the command instead of measuring part of the list.
 */
final class OnePieceAstCensusCommandTest extends TestCase
{
    private const ENGLISH_PAGE = __DIR__ . '/../Fixtures/cardlist-en-sample.html';
    private const SELECTOR = '<select name="series"><option value="">ALL</option>%s</select>';

    private const OPTION = '<option value="%s">%s</option>';

    private string $cache;

    protected function setUp(): void
    {
        $this->cache = sys_get_temp_dir() . '/onepiece-census-' . bin2hex(random_bytes(4));
        mkdir($this->cache);
        file_put_contents($this->cache . '/569302.html', (string) file_get_contents(self::ENGLISH_PAGE));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->cache . '/*') ?: []);
        rmdir($this->cache);
    }

    public function testEveryFormatReadsTheCache(): void
    {
        $this->selector(['569302' => 'PREMIUM BOOSTER [PRB-02]']);
        $json = $this->tester();

        self::assertSame(Command::SUCCESS, $json->execute(['--from-cache-en' => $this->cache, '--format' => 'json']));
        $report = json_decode($json->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame(6, $report['synthesis']['printings']);
        self::assertGreaterThan(0, $report['synthesis']['numbers']);
        self::assertArrayHasKey('verbs', $report['families']);

        $markdown = $this->tester();
        $markdown->execute(['--from-cache-en' => $this->cache, '--format' => 'markdown', '--family' => 'verbs']);
        self::assertStringContainsString('## Synthèse', $markdown->getDisplay());
        self::assertStringContainsString('`verbs`', $markdown->getDisplay());
        self::assertStringNotContainsString('`selectors`', $markdown->getDisplay());

        self::assertSame(Command::SUCCESS, $this->tester()->execute(['--from-cache-en' => $this->cache]));
    }

    public function testAnUnknownFamilyIsRefused(): void
    {
        $this->selector(['569302' => 'PREMIUM BOOSTER [PRB-02]']);

        self::assertSame(Command::INVALID, $this->tester()->execute([
            '--from-cache-en' => $this->cache,
            '--family' => 'nope',
        ]));
    }

    public function testAPageMissingFromTheCacheFailsTheCensus(): void
    {
        $this->selector(['569302' => 'PREMIUM BOOSTER [PRB-02]', '569301' => 'PREMIUM BOOSTER [PRB-01]']);

        $this->expectException(CardListUnavailable::class);
        $this->tester()->execute(['--from-cache-en' => $this->cache]);
    }

    /**
     * @param array<int|string, string> $sets
     */
    private function selector(array $sets): void
    {
        $options = implode('', array_map(
            static fn (int|string $id, string $label): string => \sprintf(self::OPTION, $id, $label),
            array_keys($sets),
            $sets,
        ));
        file_put_contents($this->cache . '/_selector.html', \sprintf(self::SELECTOR, $options));
    }

    private function tester(): CommandTester
    {
        return new CommandTester(new OnePieceAstCensusCommand(
            '/nowhere',
            new OnePieceCensusCorpusReader(),
            CensusFixture::census(),
        ));
    }
}
