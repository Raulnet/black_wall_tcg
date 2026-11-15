<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImageDownloader;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceImageDownloadStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * **The image of a printing, mirrored outside the repository** (one-piece E1/2.3, 3.1.1: one image per printing).
 *
 * No network: every response is a {@see MockResponse}, and the project directory is a temporary one, so nothing
 * is written under the real `public/`. The URLs are those of the OP-16 fixture (`cards.normalized.sample.json`).
 */
final class OnePieceCardImageDownloaderTest extends TestCase
{
    private const URL = 'https://fr.onepiece-cardgame.com/images/cardlist/card/OP16-001.webp?261016';

    private const MIRROR = '/public/images/game/one_piece/cards';

    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/onepiece-images-' . bin2hex(random_bytes(6));
        mkdir($this->projectDir);
    }

    protected function tearDown(): void
    {
        $this->remove($this->projectDir);
    }

    public function testItDownloadsTheImageAndReturnsTheWebPathWithoutTheVersion(): void
    {
        $requests = [];
        $client = new MockHttpClient(function (string $method, string $url, array $options) use (&$requests) {
            $requests[] = [$method, $url, $options['headers']];

            return $this->image('RIFF-webp-bytes');
        });

        $result = (new OnePieceCardImageDownloader($client, $this->projectDir))->download('OP16-001', self::URL);

        self::assertSame(OnePieceImageDownloadStatus::Downloaded, $result->status);
        self::assertSame('/images/game/one_piece/cards/OP16-001.webp', $result->publicPath);
        self::assertTrue($result->isLocal());
        self::assertNull($result->reason);
        self::assertSame('RIFF-webp-bytes', file_get_contents($this->projectDir . self::MIRROR . '/OP16-001.webp'));
        self::assertSame(['OP16-001.webp'], $this->mirrorFiles());

        self::assertCount(1, $requests);
        self::assertSame('GET', $requests[0][0]);
        self::assertSame(self::URL, $requests[0][1], 'the version parameter is sent, only the file name drops it');
        self::assertContains('user-agent: ' . OnePieceCardImageDownloader::USER_AGENT, $requests[0][2]);
        self::assertContains('referer: https://fr.onepiece-cardgame.com/cardlist/', $requests[0][2]);
    }

    /**
     * E1/4.1.1 (ADR 0199): an image of the English list is mirrored as a French one — same directory, same name, the
     * printing id —, with the referer of the English list.
     */
    public function testAnImageOfTheEnglishListIsMirroredInTheSameDirectoryWithItsOwnReferer(): void
    {
        $requests = [];
        $client = new MockHttpClient(function (string $method, string $url, array $options) use (&$requests) {
            $requests[] = [$method, $url, $options['headers']];

            return new MockResponse('PNG-en', ['response_headers' => ['content-type' => 'image/png']]);
        });
        $url = 'https://en.onepiece-cardgame.com/images/cardlist/card/OP01-001_p1.png?250101';

        $result = (new OnePieceCardImageDownloader($client, $this->projectDir))->download('OP01-001_p1', $url);

        self::assertSame(OnePieceImageDownloadStatus::Downloaded, $result->status, (string) $result->reason);
        self::assertSame('/images/game/one_piece/cards/OP01-001_p1.png', $result->publicPath);
        self::assertSame(['OP01-001_p1.png'], $this->mirrorFiles());
        self::assertSame([['GET', $url]], array_map(static fn (array $r): array => [$r[0], $r[1]], $requests));
        self::assertContains('referer: https://en.onepiece-cardgame.com/cardlist/', $requests[0][2]);
    }

    /** A file put in the mirror by hand under the printing id is the image of an English printing: nothing is asked. */
    public function testAnEnglishImageAlreadyInTheMirrorIsNotRequestedAgain(): void
    {
        $this->seed('ST01-001.png', 'by-hand');
        $client = new MockHttpClient(static fn () => throw new RuntimeException('no request expected'));
        $url = 'https://en.onepiece-cardgame.com/images/cardlist/card/ST01-001.png?250101';

        $result = (new OnePieceCardImageDownloader($client, $this->projectDir))->download('ST01-001', $url);

        self::assertSame(OnePieceImageDownloadStatus::Skipped, $result->status);
        self::assertSame('/images/game/one_piece/cards/ST01-001.png', $result->publicPath);
        self::assertSame(0, $client->getRequestsCount());
    }

    /** One image per printing (3.1.1): a parallel and a reprint are mirrored under their own id. */
    public function testAParallelAndAReprintAreMirroredUnderTheirOwnId(): void
    {
        $client = new MockHttpClient(fn () => $this->image('RIFF-webp-bytes'));
        $downloader = new OnePieceCardImageDownloader($client, $this->projectDir);

        foreach (['OP16-001_p1', 'OP16-001_r2'] as $printing) {
            $url = str_replace('OP16-001', $printing, self::URL);
            $result = $downloader->download($printing, $url);
            self::assertSame(OnePieceImageDownloadStatus::Downloaded, $result->status, $printing);
            self::assertSame("/images/game/one_piece/cards/{$printing}.webp", $result->publicPath);
        }
        self::assertSame(['OP16-001_p1.webp', 'OP16-001_r2.webp'], $this->mirrorFiles());
    }

    public function testAnImageAlreadyInTheMirrorIsNotRequestedAgain(): void
    {
        $this->seed('OP16-001.webp', 'already-here');
        $client = new MockHttpClient(static fn () => throw new RuntimeException('no request expected'));

        $result = (new OnePieceCardImageDownloader($client, $this->projectDir))->download('OP16-001', self::URL);

        self::assertSame(OnePieceImageDownloadStatus::Skipped, $result->status);
        self::assertSame('/images/game/one_piece/cards/OP16-001.webp', $result->publicPath);
        self::assertSame(0, $client->getRequestsCount());
        self::assertSame('already-here', file_get_contents($this->projectDir . self::MIRROR . '/OP16-001.webp'));
    }

    public function testForceDownloadsAnImageAlreadyInTheMirror(): void
    {
        $this->seed('OP16-001.webp', 'old');
        $client = new MockHttpClient($this->image('new'));

        $result = (new OnePieceCardImageDownloader($client, $this->projectDir))->download('OP16-001', self::URL, true);

        self::assertSame(OnePieceImageDownloadStatus::Downloaded, $result->status);
        self::assertSame(1, $client->getRequestsCount());
        self::assertSame('new', file_get_contents($this->projectDir . self::MIRROR . '/OP16-001.webp'));
    }

    /**
     * @return iterable<string, array{MockResponse, string}>
     */
    public static function failures(): iterable
    {
        yield 'a 404' => [new MockResponse('not found', ['http_code' => 404]), 'statut HTTP 404'];
        yield 'a redirect, not followed' => [
            new MockResponse('', ['http_code' => 302, 'response_headers' => ['location' => 'https://elsewhere.test/']]),
            'statut HTTP 302',
        ];
        yield 'an HTML page' => [
            new MockResponse('<html></html>', ['response_headers' => ['content-type' => 'text/html; charset=UTF-8']]),
            'type de contenu « text/html »',
        ];
        yield 'another image type than the URL names' => [
            new MockResponse('png', ['response_headers' => ['content-type' => 'image/png']]),
            'type de contenu « image/png » au lieu de « image/webp »',
        ];
        yield 'an empty body' => [
            new MockResponse('', ['response_headers' => ['content-type' => 'image/webp']]),
            'corps vide',
        ];
        yield 'a network exception' => [new MockResponse('', ['error' => 'host unreachable']), 'échec du transfert'];
    }

    #[DataProvider('failures')]
    public function testAFailureIsReportedAndLeavesNothingInTheMirror(MockResponse $response, string $reason): void
    {
        $result = (new OnePieceCardImageDownloader(new MockHttpClient($response), $this->projectDir))
            ->download('OP16-001', self::URL);

        self::assertSame(OnePieceImageDownloadStatus::Failed, $result->status);
        self::assertNull($result->publicPath);
        self::assertFalse($result->isLocal());
        self::assertStringContainsString($reason, (string) $result->reason);
        self::assertSame([], $this->mirrorFiles(), 'no image, no temporary file');
    }

    public function testATransferCutMidwayLeavesNoTruncatedImageAndKeepsTheOldOne(): void
    {
        $this->seed('OP16-001.webp', 'complete-old-image');
        $body = static function (): \Generator {
            yield 'half-of-the-';

            throw new RuntimeException('connection reset');
        };
        $response = new MockResponse($body(), ['response_headers' => ['content-type' => 'image/webp']]);
        $client = new MockHttpClient($response);

        $result = (new OnePieceCardImageDownloader($client, $this->projectDir))->download('OP16-001', self::URL, true);

        self::assertSame(OnePieceImageDownloadStatus::Failed, $result->status);
        self::assertSame(['OP16-001.webp'], $this->mirrorFiles());
        self::assertSame('complete-old-image', file_get_contents($this->projectDir . self::MIRROR . '/OP16-001.webp'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function malformedNumbers(): iterable
    {
        yield 'a traversal' => ['../../../config/OP16-001'];
        yield 'a traversal in a valid-looking number' => ['OP16-001/../../x'];
        yield 'a suffix that is neither _p nor _r' => ['OP16-001_x1'];
        yield 'a suffix without its rank' => ['OP16-001_p'];
        yield 'lower case' => ['op16-001'];
        yield 'a trailing newline' => ["OP16-001\n"];
        yield 'empty' => [''];
    }

    #[DataProvider('malformedNumbers')]
    public function testAMalformedNumberIsRefusedWithoutARequest(string $number): void
    {
        $client = new MockHttpClient(static fn () => throw new RuntimeException('no request expected'));

        $result = (new OnePieceCardImageDownloader($client, $this->projectDir))->download($number, self::URL);

        self::assertSame(OnePieceImageDownloadStatus::Refused, $result->status);
        self::assertStringContainsString('identifiant d\'impression', (string) $result->reason);
        self::assertSame(0, $client->getRequestsCount());
        self::assertFalse(is_dir($this->projectDir . '/public'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function foreignUrls(): iterable
    {
        yield 'plain http' => ['http://fr.onepiece-cardgame.com/images/cardlist/card/OP16-001.webp?261016'];
        yield 'another host' => ['https://asia-en.onepiece-cardgame.com/images/cardlist/card/OP16-001.webp'];
        yield 'the English host over http' => ['http://en.onepiece-cardgame.com/images/cardlist/card/OP16-001.webp'];
        yield 'the bare domain' => ['https://onepiece-cardgame.com/images/cardlist/card/OP16-001.webp'];
        yield 'a host that only ends like the source' => ['https://evil-fr.onepiece-cardgame.com/OP16-001.webp'];
        yield 'credentials before the host' => ['https://fr.onepiece-cardgame.com@evil.test/OP16-001.webp'];
        yield 'an explicit port' => ['https://fr.onepiece-cardgame.com:8443/images/cardlist/card/OP16-001.webp'];
        yield 'a relative URL' => ['../images/cardlist/card/OP16-001.webp?261016'];
        yield 'an extension outside the list' => ['https://fr.onepiece-cardgame.com/images/cardlist/card/OP16-001.svg'];
    }

    #[DataProvider('foreignUrls')]
    public function testAUrlOutsideTheSourceIsRefusedWithoutARequest(string $url): void
    {
        $client = new MockHttpClient(static fn () => throw new RuntimeException('no request expected'));

        $result = (new OnePieceCardImageDownloader($client, $this->projectDir))->download('OP16-001', $url);

        self::assertSame(OnePieceImageDownloadStatus::Refused, $result->status);
        self::assertNull($result->publicPath);
        self::assertSame(0, $client->getRequestsCount());
        if (str_starts_with($url, 'https://') && !str_ends_with($url, '.svg')) {
            $hosts = 'fr.onepiece-cardgame.com ou en.onepiece-cardgame.com';
            self::assertStringContainsString($hosts, (string) $result->reason);
        }
    }

    public function testEveryBasePrintingOfTheFixtureIsAccepted(): void
    {
        $fixture = __DIR__ . '/../../Fixtures/cards.normalized.sample.json';
        $corpus = json_decode((string) file_get_contents($fixture), true);
        self::assertIsArray($corpus);
        $client = new MockHttpClient(fn () => $this->image('img'));
        $downloader = new OnePieceCardImageDownloader($client, $this->projectDir);

        $paths = [];
        foreach ($corpus['cards'] as $card) {
            $base = array_values(array_filter($card['printings'], static fn (array $p): bool => $p['base']))[0];
            $paths[] = $downloader->download($card['number'], $base['image'])->publicPath;
        }

        self::assertSame(6, $client->getRequestsCount());
        self::assertContains('/images/game/one_piece/cards/OP16-022.webp', $paths);
        self::assertCount(6, $this->mirrorFiles());
    }

    private function image(string $body): MockResponse
    {
        return new MockResponse($body, ['response_headers' => ['content-type' => 'image/webp']]);
    }

    private function seed(string $file, string $content): void
    {
        mkdir($this->projectDir . self::MIRROR, 0o775, true);
        file_put_contents($this->projectDir . self::MIRROR . '/' . $file, $content);
    }

    /** @return list<string> */
    private function mirrorFiles(): array
    {
        $directory = $this->projectDir . self::MIRROR;

        $entries = is_dir($directory) ? scandir($directory) : [];

        return array_values(array_diff($entries === false ? [] : $entries, ['.', '..']));
    }

    private function remove(string $path): void
    {
        if (is_dir($path)) {
            foreach (array_diff((array) scandir($path), ['.', '..']) as $entry) {
                $this->remove($path . '/' . $entry);
            }
            rmdir($path);
        } elseif (file_exists($path)) {
            unlink($path);
        }
    }
}
