<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\Faq;

use App\Plugin\OnePieceCardGame\Service\Faq\FaqDocument;
use App\Plugin\OnePieceCardGame\Service\Faq\FaqPdfText;
use App\Plugin\OnePieceCardGame\Service\Faq\FaqTableUnreadable;
use App\Plugin\OnePieceCardGame\Service\Faq\FaqUnavailable;
use App\Plugin\OnePieceCardGame\Service\Faq\OnePieceFaqClient;
use App\Plugin\OnePieceCardGame\Service\Faq\OnePieceFaqImporter;
use App\Plugin\OnePieceCardGame\Service\Faq\OnePieceFaqPage;
use App\Plugin\OnePieceCardGame\Service\Faq\OnePieceFaqTableReader;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * one-piece E4/5.4 — the FAQ page's tiles (an excerpt of the real page), the client that asks the official host and
 * nothing else, and the importer that never keeps a PDF: its temporary file is gone whether the table reads or not.
 */
final class OnePieceFaqPageAndClientTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../Fixtures/faq/';

    public function test_the_page_lists_each_pdf_once_with_its_revision_and_title(): void
    {
        $documents = OnePieceFaqPage::documents((string) file_get_contents(self::FIXTURES . 'faq-page-sample.html'));

        self::assertEquals([
            new FaqDocument(
                'qa_rules',
                'https://en.onepiece-cardgame.com/pdf/qa_rules.pdf?20250228',
                '2025-02-28',
                'General Rules',
            ),
            new FaqDocument(
                'faq_op15-eb04',
                'https://en.onepiece-cardgame.com/pdf/faq_op15-eb04.pdf?20260313',
                '2026-03-13',
                'BOOSTER PACK -ADVENTURE ON KAMI’S ISLAND- [OP15-EB04]',
            ),
            new FaqDocument(
                'qa_op06',
                'https://en.onepiece-cardgame.com/pdf/qa_op06.pdf?20240419',
                '2024-04-19',
                'BOOSTER PACK -WINGS OF THE CAPTAIN- [OP-06]',
            ),
        ], $documents);
    }

    public function test_a_tile_whose_suffix_and_datetime_disagree_is_refused(): void
    {
        $this->expectException(\UnexpectedValueException::class);

        OnePieceFaqPage::documents('<a href="/pdf/qa_op06.pdf?20240419"><time datetime="2024-04-20">x</time></a>');
    }

    public function test_the_client_sends_a_generic_user_agent_no_cookie_and_follows_no_redirect(): void
    {
        $seen = [];
        $http = new MockHttpClient(static function (string $method, string $url, array $options) use (&$seen) {
            $seen = [$method, $url, $options];

            return new MockResponse('<html>faq</html>');
        });

        self::assertSame('<html>faq</html>', (new OnePieceFaqClient($http))->page());
        [$method, $url, $options] = $seen;
        self::assertSame(['GET', OnePieceFaqPage::URL], [$method, $url]);
        self::assertIsArray($options);
        self::assertSame(0, $options['max_redirects']);
        $headers = implode("\n", $options['headers']);
        self::assertStringContainsString('user-agent: ' . OnePieceFaqClient::USER_AGENT, $headers);
        self::assertStringNotContainsStringIgnoringCase('cookie', $headers);
    }

    public function test_the_client_refuses_another_host_and_a_status_other_than_200(): void
    {
        $client = new OnePieceFaqClient(new MockHttpClient(new MockResponse('', ['http_code' => 403])));
        try {
            $client->download('https://example.org/pdf/qa_op06.pdf', sys_get_temp_dir() . '/never');
            self::fail('another host was asked');
        } catch (FaqUnavailable $exception) {
            self::assertStringContainsString('hors de en.onepiece-cardgame.com', $exception->getMessage());
        }
        $this->expectException(FaqUnavailable::class);
        $this->expectExceptionMessage('statut HTTP 403');
        $client->page();
    }

    public function test_the_importer_deletes_its_temporary_pdf_whether_the_table_reads_or_not(): void
    {
        /** @var \ArrayObject<int, string> $files */
        $files = new \ArrayObject();
        $text = new class ($files) extends FaqPdfText {
            /** @param \ArrayObject<int, string> $files */
            public function __construct(private readonly \ArrayObject $files)
            {
            }

            public function of(string $file): string
            {
                $this->files->append($file);
                \assert(file_get_contents($file) === '%PDF-1.7 bytes');

                return \count($this->files) === 1
                    ? (string) file_get_contents(__DIR__ . '/../../Fixtures/faq/qa_rules-categories.xhtml')
                    : '<doc></doc>';
            }
        };
        $http = new MockHttpClient(static fn (): MockResponse => new MockResponse('%PDF-1.7 bytes'));
        $importer = new OnePieceFaqImporter(new OnePieceFaqClient($http), $text, new OnePieceFaqTableReader());
        $document = new FaqDocument(
            'qa_rules',
            'https://en.onepiece-cardgame.com/pdf/qa_rules.pdf?20250228',
            '2025-02-28',
            'General Rules',
        );

        self::assertCount(2, $importer->import($document)['entries']);
        try {
            $importer->import($document);
            self::fail('an empty table was read');
        } catch (FaqTableUnreadable) {
        }
        self::assertCount(2, $files);
        foreach ($files as $file) {
            self::assertFileDoesNotExist($file);
        }
    }
}
