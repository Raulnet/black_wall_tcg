<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Measure;

use App\Core\Simulation\Service\NativeGameEngineService;
use App\Plugin\CyberpunkTCG\Native\CyberpunkNativeGameEngine;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameMeasure;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGamePlayer;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeMeasure;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeSetupMeasure;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * The service `engine` behind a relay (cyberpunk E12/5.3): every request of the bridge goes to it as it was written, and
 * `$alter` changes a `result` before it comes back (its route, the result decoded) — an engine that errs. Without it,
 * the answers are the engine's.
 */
final readonly class RelayedEngine
{
    private HttpClientInterface $http;

    /** @param \Closure(string, array<string, mixed>): array<string, mixed>|null $alter */
    public function __construct(private ?\Closure $alter = null)
    {
        $this->http = HttpClient::create();
    }

    public function measure(): NativeGameMeasure
    {
        return self::over($this->respond(...));
    }

    public function setups(): NativeSetupMeasure
    {
        return new NativeSetupMeasure(self::player($this->respond(...)));
    }

    /** The setups and the whole games, what the command asks. */
    public function whole(): NativeMeasure
    {
        return self::wholeOver($this->respond(...));
    }

    public static function wholeOver(\Closure|MockResponse $service): NativeMeasure
    {
        $player = self::player($service);

        return new NativeMeasure(new NativeSetupMeasure($player), new NativeGameMeasure($player));
    }

    /** The measure over a simulated HTTP client. */
    public static function over(\Closure|MockResponse $service): NativeGameMeasure
    {
        return new NativeGameMeasure(self::player($service));
    }

    /** The bridge over a simulated HTTP client. */
    public static function player(\Closure|MockResponse $service): NativeGamePlayer
    {
        $client = new NativeEngineClient(new MockHttpClient($service));

        return new NativeGamePlayer(new NativeGameEngineService([new CyberpunkNativeGameEngine($client)]));
    }

    /** @param array<string, mixed> $options */
    private function respond(string $method, string $url, array $options): MockResponse
    {
        $answer = $this->http->request($method, $url, [
            'body' => $options['body'],
            'headers' => ['Content-Type' => 'application/json'],
        ]);
        $body = $answer->getContent(false);
        if (null !== $this->alter && 200 === $answer->getStatusCode()) {
            $decoded = json_decode($body, true, flags: \JSON_THROW_ON_ERROR);
            $decoded['result'] = ($this->alter)(basename($url), $decoded['result']);
            $body = json_encode($decoded, \JSON_THROW_ON_ERROR);
        }

        return new MockResponse($body, ['http_code' => $answer->getStatusCode()]);
    }
}
