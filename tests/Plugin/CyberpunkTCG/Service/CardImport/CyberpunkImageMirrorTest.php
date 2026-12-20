<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\CardImport;

use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardHarvester;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardImages;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListClient;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkImageMirror;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * The images a corpus names and the disk does not hold, brought after the import (ADR 0881): only the missing ones
 * are asked for, nothing is asked when none is missing or on a dry run, and a silent source fails nothing.
 */
final class CyberpunkImageMirrorTest extends TestCase
{
    private const PAGE = __DIR__ . '/../../Fixtures/page.sample.json';
    private const ON_DISK = '3fc63c58-5954-4744-a5af-047bfc5cb159';
    private const MISSING = '1c3de235-c8a3-4d05-8f8a-7e9c12b799b2';

    private string $directory;
    private CyberpunkCardImages $images;
    private BufferedOutput $output;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/cyberpunk-mirror-' . bin2hex(random_bytes(4));
        mkdir($this->directory, 0o775, true);
        $this->images = new CyberpunkCardImages($this->directory);
        $this->images->write(self::ON_DISK . '.webp', 'already');
        $this->output = new BufferedOutput();
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->directory));
    }

    public function test_only_the_missing_image_is_asked_for(): void
    {
        $client = $this->source();

        $brought = $this->mirror($client)->run($this->io(), self::corpus([self::ON_DISK, self::MISSING]), 0, false);

        self::assertSame([self::MISSING => self::MISSING . '.webp'], $brought, 'what the rows are pointed at');
        self::assertSame(2, $client->getRequestsCount(), 'one page, one image');
        self::assertTrue($this->images->has(self::MISSING . '.webp'));
        self::assertStringEqualsFile($this->path(self::ON_DISK), 'already', 'the one on disk is left as it is');
        self::assertStringContainsString('1 absente(s) du disque', $this->output->fetch());
    }

    public function test_nothing_is_asked_when_nothing_is_missing_or_on_a_dry_run(): void
    {
        $client = new MockHttpClient(static fn () => throw new \LogicException('no request expected'));

        $this->mirror($client)->run($this->io(), self::corpus([self::ON_DISK]), 0, false);
        $this->mirror($client)->run($this->io(), self::corpus([self::MISSING]), 0, true);

        self::assertSame(0, $client->getRequestsCount());
        self::assertFalse($this->images->has(self::MISSING . '.webp'));
    }

    public function test_a_source_that_refuses_fails_nothing(): void
    {
        $client = new MockHttpClient(new MockResponse('', ['http_code' => 429]));

        $this->mirror($client)->run($this->io(), self::corpus([self::MISSING]), 0, false);

        self::assertStringContainsString('la source ne répond pas', $this->output->fetch());
        self::assertFalse($this->images->has(self::MISSING . '.webp'));
    }

    public function test_a_disk_that_refuses_a_file_fails_nothing_and_stops_asking(): void
    {
        $blocked = $this->directory . '/blocked';
        mkdir($blocked);
        touch($blocked . '/public');
        $this->images = new CyberpunkCardImages($blocked);
        $client = $this->source();

        $brought = $this->mirror($client)->run($this->io(), self::corpus([self::ON_DISK, self::MISSING]), 0, false);

        self::assertSame([], $brought, 'no row is pointed at an image the disk does not hold');
        self::assertSame(2, $client->getRequestsCount(), 'one page, the first image, then no other');
        self::assertStringContainsString('le disque refuse', $this->output->fetch());
    }

    private function mirror(MockHttpClient $client): CyberpunkImageMirror
    {
        return new CyberpunkImageMirror(
            new CyberpunkCardHarvester(new CyberpunkCardListClient($client), $this->images),
            $this->images,
        );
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

    private function io(): SymfonyStyle
    {
        return new SymfonyStyle(new ArrayInput([]), $this->output);
    }

    private function path(string $printing): string
    {
        return $this->directory . '/public/images/game/cyberpunk_tcg/cards/' . $printing . '.webp';
    }

    /**
     * @param list<string> $printings
     * @return array<string, mixed>
     */
    private static function corpus(array $printings): array
    {
        return ['cards' => [['printings' => array_map(
            static fn (string $id): array => ['id' => $id, 'image' => $id . '.webp'],
            $printings,
        )]]];
    }
}
