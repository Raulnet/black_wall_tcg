<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\CardImport;

use App\Plugin\Riftbound\Service\CardImport\RiftboundCardGallery;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class RiftboundCardGalleryTest extends TestCase
{
    public function testItReadsTheCardsOfTheGalleryBladeWhateverItsRank(): void
    {
        $cards = [['id' => 'rad-001-167', 'name' => 'Agony\'s Embrace']];
        $gallery = new RiftboundCardGallery(new MockHttpClient());

        self::assertSame($cards, $gallery->extract($this->page([
            ['type' => 'riotbar'],
            ['type' => 'textMasthead'],
            ['type' => 'another'],
            ['type' => 'riftboundCardGallery', 'cards' => ['items' => $cards, 'async' => false]],
        ])));
    }

    public function testItReadsAPayloadFarLargerThanARegexWouldAllow(): void
    {
        $cards = [];
        for ($i = 0; $i < 3000; ++$i) {
            $cards[] = ['id' => 'rad-' . $i, 'text' => str_repeat('x', 1000)];
        }

        $gallery = new RiftboundCardGallery(new MockHttpClient());

        self::assertCount(3000, $gallery->extract($this->page([
            ['type' => 'riftboundCardGallery', 'cards' => ['items' => $cards]],
        ])));
    }

    public function testItRequestsTheGalleryOfTheLocale(): void
    {
        $requested = null;
        $client = new MockHttpClient(function (string $method, string $url) use (&$requested): MockResponse {
            $requested = $method . ' ' . $url;

            return new MockResponse($this->page([
                ['type' => 'riftboundCardGallery', 'cards' => ['items' => [['id' => 'rad-001-167']]]],
            ]));
        });

        self::assertSame([['id' => 'rad-001-167']], (new RiftboundCardGallery($client))->fetch('en-us'));
        self::assertSame('GET https://playriftbound.com/en-us/card-gallery/', $requested);
    }

    public function testAPageWithoutTheScriptTagIsAnErrorAndNotAnEmptyGallery(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('__NEXT_DATA__');

        (new RiftboundCardGallery(new MockHttpClient()))->extract('<html><body>Access denied</body></html>');
    }

    public function testAPageWithoutTheGalleryBladeIsAnError(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('riftboundCardGallery');

        (new RiftboundCardGallery(new MockHttpClient()))->extract($this->page([['type' => 'riotbar']]));
    }

    public function testAnHttpErrorIsNamed(): void
    {
        $client = new MockHttpClient(new MockResponse('', ['http_code' => 403]));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('403');

        (new RiftboundCardGallery($client))->fetch();
    }

    /**
     * @param list<array<string, mixed>> $blades
     */
    private function page(array $blades): string
    {
        $data = ['props' => ['pageProps' => ['page' => ['blades' => $blades]]], 'page' => '/[[...pathArray]]'];

        return '<!DOCTYPE html><html><head><script src="/_next/static/chunks/main.js" defer=""></script></head>'
            . '<body><div id="__next"></div><script id="__NEXT_DATA__" type="application/json">'
            . json_encode($data, \JSON_THROW_ON_ERROR)
            . '</script></body></html>';
    }
}
