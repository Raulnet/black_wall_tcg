<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Faq;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * **The only piece of the plugin that asks the official site for its FAQ** (one-piece E4/5.4): a `GET` of the FAQ page,
 * and a `GET` of one of the PDFs it links, streamed into a file the caller owns and deletes. `https` on
 * {@see OnePieceFaqPage::HOST} only, no redirect, a generic `user-agent`, the page as `referer`, no cookie, nothing of
 * the person running it. It NEVER sleeps: the pause between two PDFs is the command's.
 */
final readonly class OnePieceFaqClient
{
    /** A generic client name: nothing that identifies the person running the fetch. */
    public const USER_AGENT = 'Mozilla/5.0 (compatible; faq-fetch)';

    private const TIMEOUT = 60;

    public function __construct(private HttpClientInterface $httpClient)
    {
    }

    public function page(): string
    {
        $handle = fopen('php://memory', 'w+b');
        if ($handle === false) {
            throw new \RuntimeException('Impossible d\'ouvrir un tampon mémoire.');
        }
        $this->fetch(OnePieceFaqPage::URL, $handle);
        rewind($handle);
        $html = (string) stream_get_contents($handle);
        fclose($handle);

        return $html;
    }

    /** Streams the PDF at that URL into the file, which must be the caller's to delete. */
    public function download(string $url, string $file): void
    {
        $handle = fopen($file, 'wb');
        if ($handle === false) {
            throw new \RuntimeException(\sprintf('Impossible d\'écrire %s.', $file));
        }
        try {
            $this->fetch($url, $handle);
        } finally {
            fclose($handle);
        }
    }

    /** @param resource $handle */
    private function fetch(string $url, $handle): void
    {
        if (parse_url($url, \PHP_URL_SCHEME) !== 'https' || parse_url($url, \PHP_URL_HOST) !== OnePieceFaqPage::HOST) {
            throw new FaqUnavailable($url, 'hors de ' . OnePieceFaqPage::HOST);
        }
        try {
            $response = $this->httpClient->request('GET', $url, [
                'headers' => ['user-agent' => self::USER_AGENT, 'referer' => OnePieceFaqPage::URL],
                'max_redirects' => 0,
                'timeout' => self::TIMEOUT,
            ]);
            if (($status = $response->getStatusCode()) !== 200) {
                throw new FaqUnavailable($url, \sprintf('statut HTTP %d', $status));
            }
            foreach ($this->httpClient->stream($response) as $chunk) {
                fwrite($handle, $chunk->getContent());
            }
        } catch (ExceptionInterface $exception) {
            throw new FaqUnavailable($url, 'échec du transfert : ' . $exception->getMessage());
        }
    }
}
