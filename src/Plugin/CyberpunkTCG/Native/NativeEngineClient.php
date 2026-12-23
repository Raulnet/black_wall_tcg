<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native;

use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * <a id="le-client"></a>
 * The PHP side of the HTTP contract of the Rust service (cyberpunk E11/1.6, `native/core/CONTRACT.md`): one client, the
 * Symfony HTTP client already a dependency of the project, its connection kept open from one request to the next
 * (curl, HTTP/1.1 keep-alive, which the service's `tiny_http` serves).
 *
 * `health()` reads `GET /health` and checks that the service speaks the versions this client writes — `contract` and
 * the content of `cyberpunk_tcg`, same major, served minor not below the one asked ([les versions](
 * ../../../../native/core/CONTRACT.md#versions)) — and returns the prefix every `200` body begins with. `post()` sends
 * a body already written and returns the status and the bytes, untouched. A service that does not answer, or answers
 * out of contract, is {@see NativeEngineUnavailable}: never a gap, never a count.
 */
final readonly class NativeEngineClient
{
    public const string DEFAULT_URL = 'http://engine:8080';

    /** The versions this client writes in every envelope: the form of the core, the content of Cyberpunk TCG. */
    public const string CONTRACT = '1.0';
    public const string CONTENT = '1.0';

    public const string GAME = 'cyberpunk_tcg';

    public function __construct(private HttpClientInterface $http, private string $url = self::DEFAULT_URL)
    {
    }

    /** The opening of every request body: `{"contract":"1.0","content":"1.0"`, its keys to follow. */
    public static function envelope(): string
    {
        return sprintf('{"contract":"%s","content":"%s"', self::CONTRACT, self::CONTENT);
    }

    /**
     * The service checked, a few attempts apart while it is starting (`docker compose up -d engine` returns before it
     * listens); the prefix of its `200` bodies, `{"contract":"…","content":"…","result":`.
     *
     * @throws NativeEngineUnavailable
     */
    public function health(int $attempts = 20): string
    {
        $why = '';
        for ($attempt = 0; $attempt < $attempts; ++$attempt) {
            try {
                $reply = $this->send('GET', '/health', null);
                break;
            } catch (NativeEngineUnavailable $unavailable) {
                $why = $unavailable->getMessage();
                $attempt + 1 < $attempts && usleep(250_000);
            }
        }
        if (!isset($reply)) {
            throw new NativeEngineUnavailable($why);
        }
        $health = json_decode($reply->body, true);
        if (200 !== $reply->status || !\is_array($health)) {
            throw NativeEngineUnavailable::outOfContract($this->url, sprintf('/health rend %d', $reply->status));
        }
        $contract = (string) ($health['contract'] ?? '');
        $content = (string) ($health['games'][self::GAME] ?? '');
        $refused = self::accepts('contract', $contract, self::CONTRACT)
            ?? self::accepts('content', $content, self::CONTENT);
        if (null !== $refused) {
            throw NativeEngineUnavailable::outOfContract($this->url, $refused);
        }

        return sprintf('{"contract":"%s","content":"%s","result":', $contract, $content);
    }

    /** @throws NativeEngineUnavailable */
    public function post(string $route, string $body): NativeEngineReply
    {
        return $this->send('POST', '/' . self::GAME . '/' . $route, $body);
    }

    public function url(): string
    {
        return $this->url;
    }

    /** @throws NativeEngineUnavailable */
    private function send(string $method, string $path, ?string $body): NativeEngineReply
    {
        $options = ['timeout' => 60];
        if (null !== $body) {
            $options += ['body' => $body, 'headers' => ['Content-Type' => 'application/json']];
        }
        try {
            $response = $this->http->request($method, rtrim($this->url, '/') . $path, $options);

            return new NativeEngineReply(
                $response->getStatusCode(),
                $response->getContent(false),
                self::timings($response->getHeaders(false)['server-timing'] ?? []),
            );
        } catch (TransportExceptionInterface $failure) {
            throw NativeEngineUnavailable::unreachable($this->url, $failure->getMessage());
        }
    }

    /**
     * The `Server-Timing` header (`engine;dur=4.213, service;dur=15.02`, milliseconds) in nanoseconds by name; a metric
     * without a readable duration is left out, for whoever needs it to miss it.
     *
     * @param array<string> $headers
     *
     * @return array<string, int>
     */
    private static function timings(array $headers): array
    {
        preg_match_all('/([a-z_]+);dur=(\d+(?:\.\d+)?)(?=\s*(?:,|$))/', implode(', ', $headers), $metrics);

        return array_map(
            static fn (string $milliseconds): int => (int) round((float) $milliseconds * 1e6),
            array_combine($metrics[1], $metrics[2]),
        );
    }

    /** `null` when the service serves `$asked` (`MAJEUR.MINEUR`, same major, its minor not below), else why not. */
    private static function accepts(string $what, string $served, string $asked): ?string
    {
        if (1 !== preg_match('/^(\d+)\.(\d+)$/', $served, $s)) {
            return sprintf('« %s » illisible (%s)', $what, '' === $served ? 'absent' : $served);
        }
        [, $major, $minor] = explode('.', '.' . $asked);

        return $s[1] === $major && (int) $s[2] >= (int) $minor
            ? null
            : sprintf('le service sert « %s » en %s, ce client écrit %s', $what, $served, $asked);
    }
}
