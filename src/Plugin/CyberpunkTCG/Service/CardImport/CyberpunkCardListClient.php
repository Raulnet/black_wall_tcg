<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * The two requests a harvest makes (cyberpunk E1/1.1): a PAGE of the card list, and the IMAGE of a printing.
 *
 * **Nothing that identifies the project or its author leaves in a request**: a generic client name, no referer, no
 * parameter but `limit` and `offset`. **No `language` parameter**: it changes which printing the source "selects" for
 * a card and drops the cards without a printing in that language, never the printings themselves (the task's
 * relevé) — the list without it carries them all (ADR 0502).
 *
 * A refusal (401, 403, 429) is raised as such and never retried.
 */
final readonly class CyberpunkCardListClient
{
    public const LIST_URL = 'https://api.netdeck.gg/api/cards/cyberpunk';

    /** A generic client name: nothing that identifies the person running the fetch. */
    public const USER_AGENT = 'tcg-corpus-client/1.0';

    public const PAGE_SIZE = 20;

    private const REFUSALS = [401, 403, 429];

    public function __construct(private HttpClientInterface $httpClient)
    {
    }

    public function page(int $offset): string
    {
        $url = \sprintf('%s?limit=%d&offset=%d', self::LIST_URL, self::PAGE_SIZE, $offset);

        return $this->json(\sprintf('page %d', $offset), $url);
    }

    /** The body of a JSON answer of the source, under the same client name — the community decks ask through it. */
    public function json(string $what, string $url): string
    {
        return $this->body($what, $this->get($url, 'application/json'), 'application/json');
    }

    /** The bytes of an image, from the signed URL a page just served — it expires within minutes. */
    public function image(string $url): string
    {
        if (parse_url($url, \PHP_URL_SCHEME) !== 'https') {
            throw new CyberpunkCardListUnavailable('image', 'une image se demande en https');
        }

        return $this->body('image', $this->get($url, 'image/webp,image/*'), 'image/');
    }

    private function get(string $url, string $accept): ResponseInterface
    {
        return $this->httpClient->request('GET', $url, [
            'headers' => ['user-agent' => self::USER_AGENT, 'accept' => $accept],
            'max_redirects' => 0,
            'timeout' => 60,
        ]);
    }

    private function body(string $what, ResponseInterface $response, string $type): string
    {
        try {
            $status = $response->getStatusCode();
            $content = $status === 200 ? $response->getContent(false) : '';
            $contentType = (string) ($response->getHeaders(false)['content-type'][0] ?? '');
        } catch (ExceptionInterface $exception) {
            throw new CyberpunkCardListUnavailable($what, 'échec du transfert : ' . $exception->getMessage());
        }
        if (\in_array($status, self::REFUSALS, true)) {
            throw new CyberpunkCardListUnavailable(
                $what,
                \sprintf('refus de la source, statut HTTP %d', $status),
                true,
            );
        }
        if ($status !== 200) {
            throw new CyberpunkCardListUnavailable($what, \sprintf('statut HTTP %d', $status), false, $status);
        }
        if (!str_starts_with($contentType, $type) || $content === '') {
            throw new CyberpunkCardListUnavailable($what, \sprintf('réponse « %s » vide ou inattendue', $contentType));
        }

        return $content;
    }
}
