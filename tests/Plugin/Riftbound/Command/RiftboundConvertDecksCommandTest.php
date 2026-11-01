<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Command;

use App\Plugin\Riftbound\Service\DeckImport\RiftboundGgDeckListConverter;
use App\Repository\GameRepository;
use App\Tests\Plugin\Riftbound\Service\DeckImport\RiftboundGgDeckListReaderTest;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Task-236 T3 — the command writes, byte for byte, what the converter returns; a refused list
 * writes nothing; `--from` knows one format and says so.
 */
final class RiftboundConvertDecksCommandTest extends KernelTestCase
{
    private string $folder = '';

    private CommandTester $tester;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        if ($this->service(GameRepository::class)->findOneBy(['slug' => 'riftbound']) === null) {
            self::markTestSkipped('No Riftbound corpus in the database — run `make db-test` first.');
        }

        $this->folder = sys_get_temp_dir() . '/decks-convert-' . bin2hex(random_bytes(6));
        mkdir($this->folder . '/out', 0o775, true);
        $this->tester = new CommandTester((new Application($kernel))->find('riftbound:decks:convert'));
    }

    protected function tearDown(): void
    {
        foreach ([...glob($this->folder . '/out/*') ?: [], ...glob($this->folder . '/*.txt') ?: []] as $file) {
            unlink($file);
        }

        if (is_dir($this->folder . '/out')) {
            rmdir($this->folder . '/out');
            rmdir($this->folder);
        }

        parent::tearDown();
    }

    public function test_a_converted_list_is_written_byte_for_byte_under_its_name(): void
    {
        $source = $this->source('viktor_top_2_utrecht_rq', RiftboundGgDeckListReaderTest::VIKTOR);

        $status = $this->tester->execute([
            'files' => [$source],
            '--from' => 'riftbound.gg',
            '--out' => $this->folder . '/out',
            '--name' => 'utrecht_rq_2_viktor',
        ]);

        $game = $this->service(GameRepository::class)->findOneBy(['slug' => 'riftbound']);
        self::assertNotNull($game);
        $expected = $this->service(RiftboundGgDeckListConverter::class)
            ->convert($game, RiftboundGgDeckListReaderTest::VIKTOR)->text;

        self::assertSame(Command::SUCCESS, $status);
        self::assertSame($expected, file_get_contents($this->folder . '/out/utrecht_rq_2_viktor.txt'));
    }

    public function test_a_refused_list_writes_nothing_and_fails(): void
    {
        $source = $this->source('broken', RiftboundGgDeckListReaderTest::VIKTOR . "\n1 Nowhere (ZZZ-999)\n");

        $status = $this->tester->execute(['files' => [$source], '--from' => 'riftbound.gg', '--out' => $this->folder . '/out']);

        self::assertSame(Command::FAILURE, $status);
        self::assertStringContainsString('matches no imported card', $this->tester->getDisplay());
        self::assertFileDoesNotExist($this->folder . '/out/broken.txt');
    }

    public function test_an_unknown_format_is_refused_rather_than_detected(): void
    {
        $source = $this->source('viktor', RiftboundGgDeckListReaderTest::VIKTOR);

        $status = $this->tester->execute(['files' => [$source], '--from' => 'piltover.gg', '--out' => $this->folder . '/out']);

        self::assertSame(Command::FAILURE, $status);
        self::assertStringContainsString('--from must be one of: riftbound.gg', $this->tester->getDisplay());
        self::assertSame([], glob($this->folder . '/out/*'));
    }

    public function test_a_dry_run_prints_the_list_and_writes_nothing(): void
    {
        $source = $this->source('annie', RiftboundGgDeckListReaderTest::ANNIE);

        $status = $this->tester->execute(['files' => [$source], '--from' => 'riftbound.gg', '--dry-run' => true]);

        self::assertSame(Command::SUCCESS, $status);
        self::assertStringContainsString('1 Annie, Dark Child', $this->tester->getDisplay());
        self::assertSame([], glob($this->folder . '/out/*'));
    }

    private function source(string $slug, string $contents): string
    {
        $path = $this->folder . '/' . $slug . '.txt';
        file_put_contents($path, $contents);

        return $path;
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private function service(string $class): object
    {
        $service = static::getContainer()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
