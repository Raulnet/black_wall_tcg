<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * **The only piece of the plugin that asks the source for the text of the cards** (one-piece E1/4.1, ADR 0182).
 *
 * - **The list of Sets**: a `GET` of {@see OnePieceCardListPage::PAGE_URL} answers `302` to `./?series={latest}`, and
 *   the page it leads to carries the `<select name="series">` (measured by the 4.1, the 0.1 had only seen the `302`).
 *   One redirect is followed, and only on the source's host.
 * - **One Set**: `POST /cardlist/` with `freewords=&series={id}` (0.1), no redirect followed.
 *
 * A generic `user-agent`, the `referer` of the list, no cookie, `https` on the source's host only, 30 seconds of
 * timeout — the politeness the image downloader (2.3) was measured to need. It NEVER sleeps: the pause between two
 * calls is {@see OnePieceCardListHarvester}'s. A status other than 200, a page off the host, or a Set page without
 * a single `<dl class="modalCol">` block is a {@see CardListUnavailable}.
 */
final readonly class OnePieceCardListClient implements CardListPages
{
    /** A generic client name: nothing that identifies the person running the fetch. */
    public const USER_AGENT = 'Mozilla/5.0 (compatible; card-list-fetch)';

    private const TIMEOUT = 30;
    private const SERIES_ID = '/^[0-9]+$/D';
    private const BLOCK = '/<dl\s[^>]*class="[^"]*\bmodalCol\b/i';

    public function __construct(private HttpClientInterface $httpClient)
    {
    }

    public function index(): string
    {
        return $this->body('index', $this->httpClient->request('GET', OnePieceCardListPage::PAGE_URL, [
            'headers' => $this->headers(),
            'max_redirects' => 1,
            'timeout' => self::TIMEOUT,
        ]));
    }

    public function series(string $seriesId): string
    {
        if (preg_match(self::SERIES_ID, $seriesId) !== 1) {
            throw new CardListUnavailable($seriesId, 'un identifiant de série est fait de chiffres');
        }
        $html = $this->body($seriesId, $this->httpClient->request('POST', OnePieceCardListPage::PAGE_URL, [
            'headers' => $this->headers(),
            'body' => ['freewords' => '', 'series' => $seriesId],
            'max_redirects' => 0,
            'timeout' => self::TIMEOUT,
        ]));
        if (preg_match(self::BLOCK, $html) !== 1) {
            throw new CardListUnavailable($seriesId, 'la page ne porte aucun bloc <dl class="modalCol">');
        }

        return $html;
    }

    public function isRemote(): bool
    {
        return true;
    }

    public function retrievedOn(): ?string
    {
        return null;
    }

    /**
     * @return array<string, string>
     */
    private function headers(): array
    {
        return ['user-agent' => self::USER_AGENT, 'referer' => OnePieceCardListPage::PAGE_URL];
    }

    private function body(string $page, ResponseInterface $response): string
    {
        try {
            $status = $response->getStatusCode();
            $url = (string) $response->getInfo('url');
            $content = $status === 200 ? $response->getContent(false) : '';
        } catch (ExceptionInterface $exception) {
            throw new CardListUnavailable($page, 'échec du transfert : ' . $exception->getMessage());
        }
        if ($status !== 200) {
            throw new CardListUnavailable($page, \sprintf('statut HTTP %d', $status));
        }
        $parts = parse_url($url);
        $source = parse_url(OnePieceCardListPage::PAGE_URL, \PHP_URL_HOST);
        if (!\is_array($parts) || ($parts['scheme'] ?? null) !== 'https' || ($parts['host'] ?? null) !== $source) {
            throw new CardListUnavailable($page, \sprintf('la réponse vient de « %s », hors de la source', $url));
        }
        if ($content === '') {
            throw new CardListUnavailable($page, 'corps vide');
        }

        return $content;
    }
}
