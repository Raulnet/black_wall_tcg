<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Command\CyberpunkPlaybookTablesCommand;
use App\Plugin\CyberpunkTCG\Playbook\BookFiles;
use App\Plugin\CyberpunkTCG\Playbook\BookReader;
use App\Plugin\CyberpunkTCG\Playbook\PlayIndex;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

/**
 * `cyberpunk:playbook:tables` (cyberpunk E17/5.1): on the tracked example of a playbook in a temporary directory, then
 * on the tracked book. No database is read.
 */
final class CyberpunkPlaybookTablesCommandTest extends KernelTestCase
{
    private const string EXAMPLES = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/document/playbook/';

    private const string PAGE = CyberpunkPlaybookTablesCommand::PAGE;

    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/playbook-tables-'.bin2hex(random_bytes(4));
        foreach ([BookFiles::LIBRARY, BookFiles::playbook('x'), self::PAGE] as $file) {
            (new Filesystem())->mkdir(\dirname($this->root.'/'.$file));
        }
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->root);
        parent::tearDown();
    }

    public function testItWritesThePageOnceAndTheCheckCorrectsNothing(): void
    {
        $this->book();
        $this->runs(Command::FAILURE, ['--check' => true], 'n\'est pas ce que le livre donne');
        self::assertFileDoesNotExist($this->root.'/'.self::PAGE);

        $this->runs(Command::SUCCESS, [], 'est écrite');
        $page = (string) file_get_contents($this->root.'/'.self::PAGE);
        self::assertStringContainsString('| `7948046ef001` | `yyr_river` | 12 |', $page);
        $this->runs(Command::SUCCESS, ['--check' => true], 'celle que le livre donne');

        file_put_contents($this->root.'/'.self::PAGE, 'retouchée', \FILE_APPEND);
        $this->runs(Command::FAILURE, ['--check' => true], 'n\'est pas ce que le livre donne');
        self::assertStringEndsWith('retouchée', (string) file_get_contents($this->root.'/'.self::PAGE));
        $this->runs(Command::SUCCESS, [], 'est écrite');
        self::assertSame($page, file_get_contents($this->root.'/'.self::PAGE));
    }

    public function testWithoutAWholeBookItWritesNothing(): void
    {
        $this->runs(Command::FAILURE, [], 'Aucun livre n\'est écrit');

        $this->book();
        unlink($this->root.'/'.BookFiles::playbook('yyr_river'));
        $this->runs(Command::FAILURE, [], 'Aucun playbook n\'est écrit');

        unlink($this->root.'/'.BookFiles::INDEX);
        $this->runs(Command::FAILURE, [], 'index.json n\'est pas écrit');

        $this->book();
        $this->book(library: 'library-example.json', indexed: false);
        $this->runs(Command::FAILURE, [], 'index.json ne sort pas de la bibliothèque écrite');

        $this->book(library: 'library-example.json');
        $this->runs(Command::FAILURE, [], 'ne sort pas de la bibliothèque écrite');
        self::assertFileDoesNotExist($this->root.'/'.self::PAGE);
    }

    /** The guard of the tracked page: after a derivation, `make cyberpunk-playbook-tables` rewrites it. */
    public function testTheTrackedPageIsTheOneOfTheTrackedBook(): void
    {
        $this->runs(Command::SUCCESS, ['--check' => true], 'celle que le livre donne', \dirname(__DIR__, 4));
    }

    private function book(string $library = 'playbook-example-library.json', bool $indexed = true): void
    {
        copy(self::EXAMPLES.$library, $this->root.'/'.BookFiles::LIBRARY);
        copy(self::EXAMPLES.'playbook-example.json', $this->root.'/'.BookFiles::playbook('yyr_river'));
        if ($indexed) {
            $of = json_decode((string) file_get_contents(self::EXAMPLES.$library), true, 512, \JSON_THROW_ON_ERROR);
            file_put_contents($this->root.'/'.BookFiles::INDEX, PlayIndex::text(PlayIndex::of($of)));
        }
    }

    /** @param array<string, mixed> $input */
    private function runs(int $code, array $input, string $said, ?string $root = null): void
    {
        $lists = static::getContainer()->get(CyberpunkCampaignLists::class);
        \assert($lists instanceof CyberpunkCampaignLists);
        $files = new BookFiles($root ?? $this->root);
        $tester = new CommandTester(new CyberpunkPlaybookTablesCommand($files, new BookReader($files, $lists)));

        self::assertSame($code, $tester->execute($input), $tester->getDisplay());
        self::assertStringContainsString($said, (string) preg_replace('/\s+/', ' ', $tester->getDisplay()));
    }
}
