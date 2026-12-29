<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native;

use Symfony\Contracts\HttpClient\Exception\TimeoutExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * <a id="le-client"></a>
 * The PHP side of the HTTP contract of the Rust service (cyberpunk E11/1.6, `native/core/CONTRACT.md`): one client, the
 * Symfony HTTP client already a dependency of the project, its connection kept open from one request to the next
 * (curl, HTTP/1.1 keep-alive, which the service's `tiny_http` serves).
 *
 * `health()` reads `GET /health` and checks that the service speaks the versions this client writes — `contract` and
 * the content of `cyberpunk_tcg`, same major, served minor not below the one asked ([les versions](
 * ../../../../native/core/CONTRACT.md#versions)) — and returns the prefix every `200` body begins with. `post()` sends
 * a body already written and returns the status and the bytes, untouched; a route that answers only at the end of a long
 * work, `campaign`, is given its own patience there. `machine()` reads what the service says of the machine it runs on.
 * A service that does not answer, or answers out of contract, is {@see NativeEngineUnavailable}: never a gap, never a
 * count.
 *
 * <a id="plusieurs-a-la-fois"></a>
 * `postAll()` keeps several requests open at once (cyberpunk E13/3.1), for a service that serves as many
 * (`native/core/CONTRACT.md#fils`). One PHP process sends them and reads the answers one after the other: it waits for
 * all of them together, it does not work in parallel. The HTTP client it is given bounds the connections to one host,
 * six unless it was created otherwise: beyond that bound, a request waits on this side.
 */
final readonly class NativeEngineClient
{
    public const string DEFAULT_URL = 'http://engine:8080';

    /**
     * The versions this client writes in every envelope: the form of the core, the content of Cyberpunk TCG. They are
     * the LOWEST it can work with, not the ones served: what a later minor adds and this client can do without, the
     * `peakMemory` of the form 1.5, does not raise them (cyberpunk E17/2.7).
     */
    public const string CONTRACT = '1.4';
    public const string CONTENT = '3.2';

    public const string GAME = 'cyberpunk_tcg';

    /** A line of progress, whole: `{"contract":"1.4","content":"3.2","progress":{"done":12,"total":104}}`. */
    private const string PROGRESS
        = '/^\{"contract":"[\d.]+","content":"[\d.]+","progress":\{"done":(\d+),"total":(\d+)\}\}$/';

    /** @param float $timeout how long the service may stay silent, in seconds, before it is unavailable */
    public function __construct(
        private HttpClientInterface $http,
        private string $url = self::DEFAULT_URL,
        private float $timeout = 60,
    ) {
    }

    /** The opening of every request body: `{"contract":"1.4","content":"3.2"`, its keys to follow. */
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

        return sprintf('{"contract":"%s","content":"%s","result":', ...$this->versions($reply));
    }

    /**
     * The version of the content of Cyberpunk TCG the service declares, asked once: a service that does not answer is
     * unavailable at once, whoever waits behind.
     *
     * @throws NativeEngineUnavailable
     */
    public function content(): string
    {
        return $this->versions($this->send('GET', '/health', null))[1];
    }

    /**
     * The settings the service READ when it started (`document/engine/native-config.md`), its own threads under
     * `serviceThreads` first: never read from the file, which may have changed since.
     *
     * @param float|null $timeout the silence accepted, in seconds; `null`, the client's own
     *
     * @return array<string, mixed>
     *
     * @throws NativeEngineUnavailable
     */
    public function machine(?float $timeout = null): array
    {
        $reply = $this->send('GET', '/health', null, $timeout);
        $this->versions($reply);
        $health = json_decode($reply->body, true);
        $settings = $health['settings'][self::GAME] ?? null;
        if (!\is_int($health['threads'] ?? null) || !\is_array($settings)) {
            throw NativeEngineUnavailable::outOfContract($this->url, '/health ne dit pas ses réglages');
        }

        return ['serviceThreads' => $health['threads'], ...$settings];
    }

    /**
     * @return array{0: string, 1: string} the contract and the content served, both spoken by this client
     *
     * @throws NativeEngineUnavailable
     */
    private function versions(NativeEngineReply $reply): array
    {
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

        return [$contract, $content];
    }

    /**
     * @param float|null $timeout the silence accepted for this request alone, in seconds; `null`, the client's own
     *
     * @throws NativeEngineUnavailable
     */
    public function post(string $route, string $body, ?float $timeout = null): NativeEngineReply
    {
        return $this->send('POST', '/' . self::GAME . '/' . $route, $body, $timeout);
    }

    /**
     * <a id="au-fil-de-l-eau"></a>
     * The same as {@see post()} for a body that asks for its progress: the answer comes line by line
     * (`native/core/CONTRACT.md#flux`), `$tell` hears the games done and their total, and the last line is the reply,
     * its status read from its key. `$timeout` bounds the whole wait: a line that comes does not start it again.
     *
     * @param \Closure(int, int): void $tell
     *
     * @throws NativeEngineUnavailable
     */
    public function postTold(string $route, string $body, float $timeout, \Closure $tell): NativeEngineReply
    {
        $start = microtime(true);
        try {
            $response = $this->request('POST', '/' . self::GAME . '/' . $route, $body, $timeout, whole: true);
            $line = '';
            foreach ($this->http->stream($response) as $chunk) {
                if ($chunk->isFirst()) {
                    // Asked for, a status of 4xx or 5xx is an answer like another.
                    $response->getStatusCode();
                }
                $lines = explode("\n", $chunk->getContent());
                foreach ($lines as $rank => $piece) {
                    $line .= $piece;
                    if ($rank < \count($lines) - 1 && 1 === preg_match(self::PROGRESS, $line, $told)) {
                        $tell((int) $told[1], (int) $told[2]);
                        $line = '';
                    }
                }
            }

            return new NativeEngineReply(
                200 === $response->getStatusCode() ? self::status($line) : $response->getStatusCode(),
                $line,
                self::timings($response->getHeaders(false)['server-timing'] ?? []),
            );
        } catch (TransportExceptionInterface $failure) {
            throw microtime(true) - $start >= $timeout
                ? NativeEngineUnavailable::silent($this->url, $timeout)
                : NativeEngineUnavailable::unreachable($this->url, $failure->getMessage());
        }
    }

    /** The status the last line of a stream would have had alone, from the key that names its form. */
    private static function status(string $line): int
    {
        preg_match(
            '/^\{"contract":"[\d.]+",(?:"content":"[\d.]+",)?"(\w+)":(\{"code":"engine_failure")?/',
            $line,
            $form,
        );

        return match ($form[1] ?? '') {
            'refusal' => 422,
            'not_migrated' => 501,
            'error' => isset($form[2]) ? 500 : 400,
            default => 200,
        };
    }

    /**
     * The same as {@see post()} for each body, at most `$parallel` of them open at once; each reply comes as soon as it
     * is whole, under the key of its body, so in no fixed order.
     *
     * @param list<string> $bodies
     *
     * @return \Generator<int, NativeEngineReply>
     *
     * @throws NativeEngineUnavailable
     */
    public function postAll(string $route, array $bodies, int $parallel): \Generator
    {
        $open = [];
        $next = 0;
        try {
            while (true) {
                while (\count($open) < $parallel && $next < \count($bodies)) {
                    $open[$next] = $this->request('POST', '/' . self::GAME . '/' . $route, $bodies[$next]);
                    ++$next;
                }
                if ([] === $open) {
                    return;
                }
                $index = $this->firstWhole($open);
                $reply = self::reply($open[$index]);
                unset($open[$index]);
                yield $index => $reply;
            }
        } catch (TransportExceptionInterface $failure) {
            throw NativeEngineUnavailable::unreachable($this->url, $failure->getMessage());
        }
    }

    public function url(): string
    {
        return $this->url;
    }

    /** @throws NativeEngineUnavailable */
    private function send(string $method, string $path, ?string $body, ?float $timeout = null): NativeEngineReply
    {
        try {
            return self::reply($this->request($method, $path, $body, $timeout));
        } catch (TimeoutExceptionInterface) {
            throw NativeEngineUnavailable::silent($this->url, $timeout ?? $this->timeout);
        } catch (TransportExceptionInterface $failure) {
            throw NativeEngineUnavailable::unreachable($this->url, $failure->getMessage());
        }
    }

    /**
     * @param bool $whole the timeout bounds the whole exchange, not a silence alone
     *
     * @throws TransportExceptionInterface
     */
    private function request(
        string $method,
        string $path,
        ?string $body,
        ?float $timeout = null,
        bool $whole = false,
    ): ResponseInterface {
        $options = ['timeout' => $timeout ?? $this->timeout];
        if ($whole) {
            $options['max_duration'] = $options['timeout'];
        }
        if (null !== $body) {
            $options += ['body' => $body, 'headers' => ['Content-Type' => 'application/json']];
        }

        return $this->http->request($method, rtrim($this->url, '/') . $path, $options);
    }

    /** @throws TransportExceptionInterface */
    private static function reply(ResponseInterface $response): NativeEngineReply
    {
        return new NativeEngineReply(
            $response->getStatusCode(),
            $response->getContent(false),
            self::timings($response->getHeaders(false)['server-timing'] ?? []),
        );
    }

    /**
     * Waits until one of these responses is whole, and says which; the others keep what they have received.
     *
     * @param non-empty-array<int, ResponseInterface> $open
     *
     * @throws TransportExceptionInterface
     */
    private function firstWhole(array $open): int
    {
        foreach ($this->http->stream($open) as $response => $chunk) {
            if ($chunk->isFirst()) {
                // Asked for, a status of 4xx or 5xx is an answer like another; not asked for, the client throws on it.
                $response->getStatusCode();
            }
            if ($chunk->isLast()) {
                return (int) array_search($response, $open, true);
            }
        }

        throw new \LogicException('A stream of open responses ends with one of them whole.');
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
