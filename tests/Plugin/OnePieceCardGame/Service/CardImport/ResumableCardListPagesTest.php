<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Service\CardImport\CardListUnavailable;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardListClient;
use App\Plugin\OnePieceCardGame\Service\CardImport\ResumableCardListPages;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * A fetch that resumes on its own cache (one-piece E1/4.1.1), on a {@see MockHttpClient}: a page held costs no call,
 * a page fetched is written at once, a page refused is never written.
 */
final class ResumableCardListPagesTest extends TestCase
{
    private const PAGE = __DIR__ . '/../../Fixtures/cardlist-en-sample.html';

    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/onepiece-resume-' . bin2hex(random_bytes(4)) . '/en';
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->directory);
        rmdir(\dirname($this->directory));
    }

    public function test_a_page_held_costs_no_call_and_a_page_fetched_is_kept_with_the_day(): void
    {
        $client = new MockHttpClient(static fn () => new MockResponse((string) file_get_contents(self::PAGE)));
        $pages = $this->pages($client);
        file_put_contents($this->directory . '/_selector.html', (string) file_get_contents(self::PAGE));

        self::assertFalse($pages->isRemote('index'));
        $pages->index();
        self::assertNull($pages->retrievedOn(), 'nothing fetched yet: the cache says no day');
        self::assertTrue($pages->isRemote('569101'));
        $pages->series('569101');

        self::assertSame(1, $client->getRequestsCount());
        self::assertFalse($pages->isRemote('569101'));
        self::assertFileExists($this->directory . '/569101.html');
        self::assertFileDoesNotExist($this->directory . '/index.html');
        self::assertSame('2026-11-15', $pages->retrievedOn());
        $pages->series('569101');
        self::assertSame(1, $client->getRequestsCount(), 'read back from the cache');
    }

    public function test_a_page_the_source_refuses_is_not_written(): void
    {
        $pages = $this->pages(new MockHttpClient(new MockResponse('busy', ['http_code' => 503])));

        try {
            $pages->series('569101');
            self::fail('une page refusée doit lever');
        } catch (CardListUnavailable $unavailable) {
            self::assertStringContainsString('statut HTTP 503', $unavailable->getMessage());
        }
        self::assertSame([], glob($this->directory . '/*'));
        self::assertTrue($pages->isRemote('569101'), 'the next run asks it again');
    }

    private function pages(MockHttpClient $client): ResumableCardListPages
    {
        return new ResumableCardListPages(
            (new OnePieceCardListClient($client))->inLanguage('en'),
            $this->directory,
            new MockClock('2026-11-15 10:00:00'),
        );
    }
}
