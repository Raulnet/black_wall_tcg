<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\CardImport;

use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardHarvester;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardImages;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListCache;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListClient;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListUnavailable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * The harvest, against a mocked source (cyberpunk E1/1.1): the page is cached verbatim, its images are downloaded
 * right after it, a missing one is counted without failing, a refusal stops everything, and a replay asks nothing.
 */
final class CyberpunkCardHarvesterTest extends TestCase
{
    private const PAGE = __DIR__ . '/../../Fixtures/page.sample.json';

    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/cyberpunk-harvest-' . bin2hex(random_bytes(4));
        mkdir($this->directory . '/public/images/game/cyberpunk_tcg/cards', 0o775, true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->directory));
    }

    public function test_a_page_is_cached_and_its_images_are_downloaded_after_it(): void
    {
        $requests = [];
        $images = new CyberpunkCardImages($this->directory);
        $images->write('3fc63c58-5954-4744-a5af-047bfc5cb159.webp', 'already');
        $client = new MockHttpClient(function (string $method, string $url, array $options) use (&$requests) {
            $requests[] = $url;
            self::assertContains('user-agent: ' . CyberpunkCardListClient::USER_AGENT, $options['headers']);
            if (str_starts_with($url, CyberpunkCardListClient::LIST_URL)) {
                return new MockResponse((string) file_get_contents(self::PAGE), [
                    'response_headers' => ['content-type' => 'application/json'],
                ]);
            }
            if (str_contains($url, '050e927a')) {
                return new MockResponse('', ['http_code' => 404]);
            }

            return new MockResponse('RIFF-webp', ['response_headers' => ['content-type' => 'image/webp']]);
        });
        $harvester = new CyberpunkCardHarvester(new CyberpunkCardListClient($client), $images);

        $harvest = $harvester->fetch(new CyberpunkCardListCache($this->directory . '/cache'), 0);

        self::assertSame(CyberpunkCardListClient::LIST_URL . '?limit=20&offset=0', $requests[0]);
        self::assertCount(5, $requests, 'one page, four images: the fifth is already on disk');
        self::assertFileEquals(self::PAGE, $this->directory . '/cache/page-0000.json');
        self::assertCount(3, $harvest->imagesDownloaded);
        self::assertSame(1, $harvest->imagesPresent);
        self::assertSame(['050e927a-f815-4aea-ac32-6d727d2b895a.webp'], array_keys($harvest->imagesFailed));
        self::assertTrue($images->has('1c3de235-c8a3-4d05-8f8a-7e9c12b799b2.webp'));
    }

    public function test_a_refusal_stops_the_harvest(): void
    {
        $client = new MockHttpClient(new MockResponse('', ['http_code' => 429]));
        $harvester = new CyberpunkCardHarvester(
            new CyberpunkCardListClient($client),
            new CyberpunkCardImages($this->directory),
        );

        try {
            $harvester->fetch(new CyberpunkCardListCache($this->directory . '/cache'), 0);
            self::fail('A refusal must stop the harvest.');
        } catch (CyberpunkCardListUnavailable $refused) {
            self::assertTrue($refused->refused);
            self::assertSame(1, $client->getRequestsCount());
        }
    }

    public function test_a_cache_with_pages_answers_and_no_request_is_made(): void
    {
        $cache = new CyberpunkCardListCache($this->directory . '/cache');
        $cache->write(0, (string) file_get_contents(self::PAGE));
        $client = new MockHttpClient(static fn () => throw new \LogicException('no request when the cache answers'));
        $harvester = new CyberpunkCardHarvester(
            new CyberpunkCardListClient($client),
            new CyberpunkCardImages($this->directory),
        );

        $harvest = $harvester->harvest($cache, false, 0);

        self::assertTrue($harvest->fromCache);
        self::assertCount(1, $harvest->pages);
        self::assertSame(0, $client->getRequestsCount());
        self::assertCount(5, $harvest->imagesFailed, 'every image not on disk is named');
        self::assertSame([CyberpunkCardHarvester::REFRESH_HINT], array_values(array_unique($harvest->imagesFailed)));
    }

    public function test_an_empty_cache_or_a_refresh_asks_the_source_and_overwrites_the_cache(): void
    {
        $cache = new CyberpunkCardListCache($this->directory . '/cache');
        $cache->write(0, '{"items": [], "total": 0}');
        $cache->write(20, '{"items": [], "total": 0}');
        $client = new MockHttpClient(static function (string $method, string $url): MockResponse {
            return str_starts_with($url, CyberpunkCardListClient::LIST_URL)
                ? new MockResponse((string) file_get_contents(self::PAGE), [
                    'response_headers' => ['content-type' => 'application/json'],
                ])
                : new MockResponse('RIFF-webp', ['response_headers' => ['content-type' => 'image/webp']]);
        });
        $harvester = new CyberpunkCardHarvester(
            new CyberpunkCardListClient($client),
            new CyberpunkCardImages($this->directory),
        );

        $harvest = $harvester->harvest($cache, true, 0);

        self::assertFalse($harvest->fromCache);
        self::assertSame(6, $client->getRequestsCount(), 'one page, five images');
        self::assertFileEquals(self::PAGE, $this->directory . '/cache/page-0000.json');
        self::assertFileDoesNotExist($this->directory . '/cache/page-0020.json', 'a stale page is removed');

        $empty = new CyberpunkCardListCache($this->directory . '/empty');
        self::assertFalse($harvester->harvest($empty, false, 0)->fromCache);
        self::assertSame(7, $client->getRequestsCount(), 'an empty cache asks the source; the images are on disk');
    }

    public function test_a_refresh_overwrites_an_image_already_on_disk(): void
    {
        $images = new CyberpunkCardImages($this->directory);
        $images->write('3fc63c58-5954-4744-a5af-047bfc5cb159.webp', 'already');
        $steps = 0;

        $harvest = $this->harvester($images)->harvest(
            new CyberpunkCardListCache($this->directory . '/cache'),
            true,
            0,
            static function () use (&$steps): void {
                ++$steps;
            },
        );

        self::assertSame(0, $harvest->imagesPresent);
        self::assertCount(5, $harvest->imagesDownloaded);
        self::assertSame(5, $steps, 'one step per image request');
        self::assertStringEqualsFile(
            $this->directory . '/public/images/game/cyberpunk_tcg/cards/3fc63c58-5954-4744-a5af-047bfc5cb159.webp',
            'RIFF-webp',
        );
    }

    public function test_the_mirror_downloads_only_the_wanted_images_and_writes_no_cache(): void
    {
        $images = new CyberpunkCardImages($this->directory);
        $client = $this->source();
        $harvester = new CyberpunkCardHarvester(new CyberpunkCardListClient($client), $images);
        $steps = 0;

        $harvest = $harvester->mirror(
            [
                '3fc63c58-5954-4744-a5af-047bfc5cb159' => '3fc63c58-5954-4744-a5af-047bfc5cb159.webp',
                '1c3de235-c8a3-4d05-8f8a-7e9c12b799b2' => '1c3de235-c8a3-4d05-8f8a-7e9c12b799b2.webp',
                'unknown-printing' => 'unknown-printing.webp',
            ],
            0,
            static function () use (&$steps): void {
                ++$steps;
            },
        );

        self::assertSame(3, $client->getRequestsCount(), 'one page, the two wanted images it carries');
        self::assertSame(2, $steps);
        self::assertCount(2, $harvest->imagesDownloaded);
        self::assertSame(['unknown-printing.webp'], array_keys($harvest->imagesFailed));
        self::assertTrue($images->has('1c3de235-c8a3-4d05-8f8a-7e9c12b799b2.webp'));
        self::assertFalse($images->has('3e2e228b-dbfb-484b-b82d-6972ff184aab.webp'), 'not wanted, not asked');
        self::assertDirectoryDoesNotExist($this->directory . '/cache');
    }

    public function test_the_mirror_asks_nothing_when_nothing_is_wanted(): void
    {
        $client = new MockHttpClient(static fn () => throw new \LogicException('no request when nothing is missing'));
        $harvester = new CyberpunkCardHarvester(
            new CyberpunkCardListClient($client),
            new CyberpunkCardImages($this->directory),
        );

        self::assertSame([], $harvester->mirror([], 0)->imagesDownloaded);
        self::assertSame(0, $client->getRequestsCount());
    }

    private function harvester(CyberpunkCardImages $images): CyberpunkCardHarvester
    {
        return new CyberpunkCardHarvester(new CyberpunkCardListClient($this->source()), $images);
    }

    private function source(): MockHttpClient
    {
        return new MockHttpClient(static function (string $method, string $url): MockResponse {
            return str_starts_with($url, CyberpunkCardListClient::LIST_URL)
                ? new MockResponse((string) file_get_contents(self::PAGE), [
                    'response_headers' => ['content-type' => 'application/json'],
                ])
                : new MockResponse('RIFF-webp', ['response_headers' => ['content-type' => 'image/webp']]);
        });
    }
}
