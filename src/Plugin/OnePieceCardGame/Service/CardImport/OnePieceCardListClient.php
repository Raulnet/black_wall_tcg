<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * **The only piece of the plugin that asks the source for the text of the cards** (one-piece E1/4.1, ADR 0182), in
 * the language of the list it reads ({@see self::inLanguage()}, 4.1.1, ADR 0199): `fr` by default, `en` for the
 * English supplement, `asia-en` for the Asian English one (4.1.2 — its `GET` is redirected once like the others, its
 * `POST` answered directly in seconds, measured on 2026-11-22: one minute of timeout).
 *
 * - **The list of Sets**: a `GET` of the list's page ({@see OnePieceCardListPage::PAGE_URLS}) answers `302` to
 *   `./?series={latest}`, and the page it leads to carries the `<select name="series">` (measured by the 4.1, the 0.1
 *   had only seen the `302`). One redirect is followed, and only on the source's host.
 * - **One Set**: `POST /cardlist/` with `freewords=&series={id}` (0.1). The French list answers it directly, no
 *   redirect followed; the English one answers by a redirect, which is followed once ({@see self::POST_REDIRECTS}).
 *
 * A generic `user-agent`, the `referer` of the list, no cookie, `https` on the list's host only, and a timeout per
 * language: 30 seconds for the French list — the politeness the image downloader (2.3) was measured to need —, ten
 * minutes for the English one, which can take minutes to answer (ADR 0199). It NEVER sleeps: the pause between two
 * calls is {@see OnePieceCardListHarvester}'s. A status other than 200, a page off the host, or a Set page without
 * a single `<dl class="modalCol">` block is a {@see CardListUnavailable}.
 */
final readonly class OnePieceCardListClient implements CardListPages
{
    /** A generic client name: nothing that identifies the person running the fetch. */
    public const USER_AGENT = 'Mozilla/5.0 (compatible; card-list-fetch)';

    /** Seconds without a byte before a call is given up, per language: the English site is slow (ADR 0199). */
    public const TIMEOUTS = ['fr' => 30, 'en' => 600, 'asia-en' => 60];

    /** The redirects a Set's `POST` follows, per language: the English list answers it by one. */
    public const POST_REDIRECTS = ['fr' => 0, 'en' => 1, 'asia-en' => 0];

    private const SERIES_ID = '/^[0-9]+$/D';
    private const BLOCK = '/<dl\s[^>]*class="[^"]*\bmodalCol\b/i';

    public function __construct(
        private HttpClientInterface $httpClient,
        private string $language = OnePieceCardListPage::LANGUAGE,
    ) {
        if (!isset(OnePieceCardListPage::PAGE_URLS[$language], self::TIMEOUTS[$language])) {
            throw new \InvalidArgumentException(\sprintf('Aucune liste officielle en « %s ».', $language));
        }
    }

    /** The same client asking the list of that language (`en`: the English supplement, 4.1.1). */
    public function inLanguage(string $language): self
    {
        return new self($this->httpClient, $language);
    }

    public function index(): string
    {
        return $this->body('index', $this->httpClient->request('GET', $this->pageUrl(), [
            'headers' => $this->headers(),
            'max_redirects' => 1,
            'timeout' => self::TIMEOUTS[$this->language],
        ]));
    }

    public function series(string $seriesId): string
    {
        if (preg_match(self::SERIES_ID, $seriesId) !== 1) {
            throw new CardListUnavailable($seriesId, 'un identifiant de série est fait de chiffres');
        }
        $html = $this->body($seriesId, $this->httpClient->request('POST', $this->pageUrl(), [
            'headers' => $this->headers(),
            'body' => ['freewords' => '', 'series' => $seriesId],
            'max_redirects' => self::POST_REDIRECTS[$this->language],
            'timeout' => self::TIMEOUTS[$this->language],
        ]));
        if (preg_match(self::BLOCK, $html) !== 1) {
            throw new CardListUnavailable($seriesId, 'la page ne porte aucun bloc <dl class="modalCol">');
        }

        return $html;
    }

    public function isRemote(string $page): bool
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
        return ['user-agent' => self::USER_AGENT, 'referer' => $this->pageUrl()];
    }

    private function pageUrl(): string
    {
        return OnePieceCardListPage::PAGE_URLS[$this->language];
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
        $source = parse_url($this->pageUrl(), \PHP_URL_HOST);
        if (!\is_array($parts) || ($parts['scheme'] ?? null) !== 'https' || ($parts['host'] ?? null) !== $source) {
            throw new CardListUnavailable($page, \sprintf('la réponse vient de « %s », hors de la source', $url));
        }
        if ($content === '') {
            throw new CardListUnavailable($page, 'corps vide');
        }

        return $content;
    }
}
