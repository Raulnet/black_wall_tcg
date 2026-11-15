<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Service\CardImport\CachedCardListPages;
use App\Plugin\OnePieceCardGame\Service\CardImport\CardListUnavailable;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardListClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * The one client of the plugin that asks the source for card text (one-piece E1/4.1), on a {@see MockHttpClient}:
 * what it sends, and every page it refuses by name rather than taking for an empty Set.
 */
final class OnePieceCardListClientTest extends TestCase
{
    private const PAGE = __DIR__ . '/../../Fixtures/cardlist-op16-sample.html';

    public function test_a_set_is_one_form_post_with_a_generic_user_agent_the_referer_and_no_cookie(): void
    {
        $seen = [];
        $client = new MockHttpClient(static function (string $method, string $url, array $options) use (&$seen) {
            $seen = [$method, $url, $options];

            return new MockResponse((string) file_get_contents(self::PAGE));
        });

        $html = (new OnePieceCardListClient($client))->series('622116');

        self::assertStringContainsString('class="modalCol"', $html);
        [$method, $url, $options] = $seen;
        self::assertSame(['POST', 'https://fr.onepiece-cardgame.com/cardlist/'], [$method, $url]);
        self::assertIsArray($options);
        self::assertSame('freewords=&series=622116', $options['body'] ?? null);
        self::assertSame(0, $options['max_redirects']);
        $headers = implode("\n", $options['headers']);
        self::assertStringContainsString('user-agent: ' . OnePieceCardListClient::USER_AGENT, $headers);
        self::assertStringContainsString('referer: https://fr.onepiece-cardgame.com/cardlist/', $headers);
        self::assertStringContainsString('application/x-www-form-urlencoded', $headers);
        self::assertStringNotContainsStringIgnoringCase('cookie', $headers);
    }

    public function test_the_index_is_a_get_that_follows_one_redirect(): void
    {
        $seen = [];
        $client = new MockHttpClient(static function (string $method, string $url, array $options) use (&$seen) {
            $seen = [$method, $options['max_redirects']];

            return new MockResponse((string) file_get_contents(self::PAGE));
        });

        self::assertStringContainsString('name="series"', (new OnePieceCardListClient($client))->index());
        self::assertSame(['GET', 1], $seen);
    }

    /**
     * E1/4.1.1 (ADR 0199): the English list is asked at its own address, with its own referer, a ten-minute timeout,
     * and the redirect its `POST` answers by followed once.
     */
    public function test_the_english_list_is_asked_at_its_address_with_a_long_timeout_and_one_redirect(): void
    {
        $seen = [];
        $client = new MockHttpClient(static function (string $method, string $url, array $options) use (&$seen) {
            $seen[] = [$method, $url, $options];

            return new MockResponse((string) file_get_contents(self::PAGE));
        });
        $english = (new OnePieceCardListClient($client))->inLanguage('en');

        $english->index();
        $english->series('569101');

        self::assertSame(
            [
                ['GET', 'https://en.onepiece-cardgame.com/cardlist/', 1],
                ['POST', 'https://en.onepiece-cardgame.com/cardlist/', 1],
            ],
            array_map(static fn (array $call): array => [$call[0], $call[1], $call[2]['max_redirects']], $seen),
        );
        self::assertSame('freewords=&series=569101', $seen[1][2]['body']);
        self::assertSame(600.0, (float) $seen[1][2]['timeout']);
        self::assertStringContainsString(
            'referer: https://en.onepiece-cardgame.com/cardlist/',
            implode("\n", $seen[1][2]['headers']),
        );
        self::assertTrue($english->isRemote('569101'));
    }

    public function test_a_language_without_a_list_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new OnePieceCardListClient(new MockHttpClient([]), 'jp');
    }

    /**
     * @return iterable<string, array{MockResponse, string}>
     */
    public static function refusedPages(): iterable
    {
        yield 'a redirect' => [new MockResponse('', ['http_code' => 302]), 'statut HTTP 302'];
        yield 'a server error' => [new MockResponse('oops', ['http_code' => 503]), 'statut HTTP 503'];
        yield 'an empty body' => [new MockResponse(''), 'corps vide'];
        yield 'a page without a block' => [new MockResponse('<html><select name="series"></select></html>'),
            'aucun bloc <dl class="modalCol">'];
        yield 'a transport failure' => [new MockResponse('', ['error' => 'host unreachable']), 'échec du transfert'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('refusedPages')]
    public function test_a_page_that_is_not_a_set_is_an_error_named(MockResponse $response, string $reason): void
    {
        try {
            (new OnePieceCardListClient(new MockHttpClient($response)))->series('622116');
            self::fail('une page refusée doit lever');
        } catch (CardListUnavailable $unavailable) {
            self::assertSame('622116', $unavailable->page);
            self::assertStringContainsString($reason, $unavailable->getMessage());
        }
    }

    public function test_a_series_id_is_digits_and_nothing_is_asked_otherwise(): void
    {
        $client = new MockHttpClient(static fn () => throw new \LogicException('aucun appel attendu'));

        $this->expectException(CardListUnavailable::class);
        (new OnePieceCardListClient($client))->series('622116&freewords=x');
    }

    public function test_a_cached_page_missing_is_an_error_named_and_the_cache_is_never_remote(): void
    {
        $directory = sys_get_temp_dir() . '/onepiece-cache-' . bin2hex(random_bytes(4));
        mkdir($directory);
        try {
            $pages = new CachedCardListPages($directory);
            self::assertFalse($pages->isRemote('622116'));
            $this->expectException(CardListUnavailable::class);
            $this->expectExceptionMessage('absente du cache');
            $pages->series('622116');
        } finally {
            rmdir($directory);
        }
    }
}
