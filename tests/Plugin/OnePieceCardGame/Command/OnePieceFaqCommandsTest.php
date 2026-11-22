<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Generation\CardSetIndex;
use App\Plugin\OnePieceCardGame\Command\OnePieceFaqFetchCommand;
use App\Plugin\OnePieceCardGame\Command\OnePieceFaqShowCommand;
use App\Plugin\OnePieceCardGame\Service\Faq\FaqPdfText;
use App\Plugin\OnePieceCardGame\Service\Faq\OnePieceFaqClient;
use App\Plugin\OnePieceCardGame\Service\Faq\OnePieceFaqImporter;
use App\Plugin\OnePieceCardGame\Service\Faq\OnePieceFaqPage;
use App\Plugin\OnePieceCardGame\Service\Faq\OnePieceFaqShelf;
use App\Plugin\OnePieceCardGame\Service\Faq\OnePieceFaqTableReader;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * one-piece E4/5.4 — `onepiece:faq:fetch` and `onepiece:faq:show` on the excerpt of the real page and `pdftotext`
 * excerpts (no PDF, no network): only the missing PDFs are fetched, a second run fetches nothing and changes nothing,
 * `--force` fetches all and gives the same bytes, `--dry-run` writes nothing, a refused PDF writes nothing and fails
 * the command, an unknown card number is kept and counted; `show` finds by card, text and category, and says what to
 * run when nothing is imported.
 */
final class OnePieceFaqCommandsTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../Fixtures/faq/';
    private const SCHEMA = __DIR__ . '/../../../../src/Plugin/OnePieceCardGame/Resources/Schema/Faq.schema.json';

    private string $root;

    /** @var array<string, int> PDF name => times asked */
    private array $asked = [];

    /** @var array<string, string> PDF name => the excerpt `pdftotext` gives for it */
    private array $texts = [
        'qa_rules' => 'qa_rules-categories.xhtml',
        'faq_op15-eb04' => 'qa_st-01-st-04-full-row.xhtml',
        'qa_op06' => 'qa_op06-cards.xhtml',
    ];

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/onepiece-faq-cmd-' . bin2hex(random_bytes(4));
        mkdir($this->root, 0o775, true);
        file_put_contents($this->root . '/corpus.json', json_encode([
            'sets' => [['seriesId' => '1', 'code' => 'OP-06']],
            'cards' => array_map(
                static fn (string $number): array => ['number' => $number, 'set' => '1'],
                ['OP06-002', 'OP06-006', 'OP06-013', 'OP06-043', 'OP06-044', 'ST01-001', 'ST02-009', 'ST02-010'],
            ),
        ]));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->root . '/*/*') ?: []);
        array_map('rmdir', glob($this->root . '/*', \GLOB_ONLYDIR) ?: []);
        array_map('unlink', glob($this->root . '/*') ?: []);
        rmdir($this->root);
    }

    public function test_a_first_run_fetches_every_pdf_and_a_second_fetches_none_and_changes_nothing(): void
    {
        $first = $this->fetch([]);

        self::assertSame(Command::SUCCESS, $first->getStatusCode(), $first->getDisplay());
        self::assertSame(['qa_rules' => 1, 'faq_op15-eb04' => 1, 'qa_op06' => 1], $this->asked);
        self::assertStringContainsString('3 fichier(s), 17 entrée(s)', $first->getDisplay());
        self::assertStringContainsString('1 numéro(s) de carte inconnu(s) du corpus, gardés.', $first->getDisplay());
        self::assertStringContainsString('OP06-009 (qa_op06)', $first->getDisplay());
        $bytes = $this->files();

        $second = $this->fetch([]);
        self::assertSame(Command::SUCCESS, $second->getStatusCode());
        self::assertSame(['qa_rules' => 1, 'faq_op15-eb04' => 1, 'qa_op06' => 1], $this->asked);
        self::assertSame(3, substr_count($second->getDisplay(), 'à jour'));
        self::assertSame($bytes, $this->files());

        $forced = $this->fetch(['--force' => true]);
        self::assertSame(Command::SUCCESS, $forced->getStatusCode());
        self::assertSame(['qa_rules' => 2, 'faq_op15-eb04' => 2, 'qa_op06' => 2], $this->asked);
        self::assertSame(3, substr_count($forced->getDisplay(), 'inchangé'));
        self::assertSame($bytes, $this->files());
    }

    public function test_a_dry_run_reads_the_page_only_and_writes_nothing(): void
    {
        $tester = $this->fetch(['--dry-run' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertSame([], $this->asked);
        self::assertSame(3, substr_count($tester->getDisplay(), 'à télécharger'));
        self::assertStringContainsString('absent → 2024-04-19', $tester->getDisplay());
        self::assertDirectoryDoesNotExist($this->root . '/faq');
    }

    public function test_a_refused_pdf_writes_nothing_and_fails_once_the_others_are_written(): void
    {
        $answerless = (string) preg_replace(
            '#<word xMin="(3[7-9]|4[0-9]|5[0-9])[0-9]\.[0-9]+" yMin="1(03\.5|15\.0)[0-9]*"[^>]*>[^<]*</word>#',
            '',
            (string) file_get_contents(self::FIXTURES . 'qa_op06-cards.xhtml'),
        );
        file_put_contents($this->root . '/answerless.xhtml', $answerless);
        $this->texts['faq_op15-eb04'] = $this->root . '/answerless.xhtml';

        $tester = $this->fetch([]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('REFUSÉ', $tester->getDisplay());
        self::assertStringContainsString('faq_op15-eb04.pdf, page 1', $tester->getDisplay());
        self::assertSame(['qa_op06.json', 'qa_rules.json'], array_map('basename', glob($this->root . '/faq/*') ?: []));
    }

    public function test_a_row_the_pdf_prints_empty_is_announced_kept_apart_and_counted_by_show(): void
    {
        $this->texts['faq_op15-eb04'] = 'qa_op14_eb04-empty-row.xhtml';

        $tester = $this->fetch([]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        self::assertStringContainsString('1 ligne(s) vide(s) dans le PDF même', $tester->getDisplay());
        $display = $tester->getDisplay();
        self::assertStringContainsString('faq_op15-eb04, page 2 : « EB04-038 Rosinante & Law »', $display);
        $file = json_decode((string) file_get_contents($this->root . '/faq/faq_op15-eb04.json'), true);
        self::assertIsArray($file);
        self::assertSame([['card' => 'EB04-038', 'name' => 'Rosinante & Law', 'page' => 2]], $file['emptyRows']);
        $inventory = $this->show(['--format' => 'markdown'])->getDisplay();
        self::assertStringContainsString('| faq_op15-eb04 | 2026-03-13 | cards | 5 | 1 |', $inventory);
    }

    public function test_show_says_what_to_run_when_nothing_is_imported(): void
    {
        $tester = $this->show([]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('make onepiece-faq-fetch', $tester->getDisplay());
    }

    public function test_show_finds_by_card_text_and_category_and_lists_the_imported_pdfs(): void
    {
        $this->fetch([]);

        $card = $this->show(['--card' => 'OP06-009', '--format' => 'json']);
        $hits = json_decode($card->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($hits);
        self::assertCount(3, $hits);
        self::assertStringContainsString('at the time of activation', $hits[2]['entry']['answer']);
        self::assertStringContainsString('3 entrée(s)', $this->show(['--card' => 'OP06-009'])->getDisplay());
        $search = $this->show(['--search' => 'BASE POWER', '--format' => 'markdown'])->getDisplay();
        self::assertStringContainsString('| qa_op06 p.1 | OP06-009 Shuraiya |', $search);
        self::assertStringContainsString('2 entrée(s)', $this->show(['--category' => 'basic rules'])->getDisplay());
        $inventory = $this->show([])->getDisplay();
        self::assertStringContainsString('3 PDF, 17 entrées.', $inventory);
    }

    /** @param array<string, mixed> $options */
    private function fetch(array $options): CommandTester
    {
        $http = new MockHttpClient(function (string $method, string $url): MockResponse {
            if ($url === OnePieceFaqPage::URL) {
                return new MockResponse((string) file_get_contents(self::FIXTURES . 'faq-page-sample.html'));
            }
            $name = basename((string) parse_url($url, \PHP_URL_PATH), '.pdf');
            $this->asked[$name] = ($this->asked[$name] ?? 0) + 1;

            return new MockResponse($name);
        });
        $texts = $this->texts;
        $pdfText = new class ($texts) extends FaqPdfText {
            /** @param array<string, string> $texts */
            public function __construct(private readonly array $texts)
            {
            }

            public function of(string $file): string
            {
                $fixture = $this->texts[(string) file_get_contents($file)];

                $path = str_starts_with($fixture, '/') ? $fixture : __DIR__ . '/../Fixtures/faq/' . $fixture;

                return (string) file_get_contents($path);
            }
        };
        $client = new OnePieceFaqClient($http);
        $command = new OnePieceFaqFetchCommand(
            $client,
            new OnePieceFaqImporter($client, $pdfText, new OnePieceFaqTableReader()),
            $this->shelf(),
            new CardSetIndex($this->root . '/corpus.json'),
            new MockClock(),
        );
        $tester = new CommandTester($command);
        $tester->execute($options);

        return $tester;
    }

    /** @param array<string, mixed> $options */
    private function show(array $options): CommandTester
    {
        $tester = new CommandTester(new OnePieceFaqShowCommand($this->shelf()));
        $tester->execute($options);

        return $tester;
    }

    private function shelf(): OnePieceFaqShelf
    {
        return new OnePieceFaqShelf($this->root . '/faq', self::SCHEMA);
    }

    /** @return array<string, string> */
    private function files(): array
    {
        $files = [];
        foreach (glob($this->root . '/faq/*.json') ?: [] as $file) {
            $files[basename($file)] = (string) file_get_contents($file);
        }

        return $files;
    }
}
