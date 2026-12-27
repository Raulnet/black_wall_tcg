<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Measure;

use App\Plugin\CyberpunkTCG\Native\Measure\Measurement;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * A `play` that plays nothing (cyberpunk E11/4.4): it answers the fingerprint `measure.md` publishes for the seed asked,
 * two facts, and the `Server-Timing` header given — what a speed reads of an answer, without the cost of a game. A
 * request that refuses the fingerprint gets `null`, as the service writes it.
 */
final class PublishedGames
{
    public static function report(): string
    {
        $path = __DIR__ . '/../../../../../src/Plugin/CyberpunkTCG/' . Measurement::PATH;

        return (string) file_get_contents($path);
    }

    /** @param array<string, mixed> $options those of the HTTP request */
    public static function answer(array $options, ?string $timing, ?string $fingerprint = null): MockResponse
    {
        $body = json_decode((string) $options['body'], true, flags: \JSON_THROW_ON_ERROR);
        $games = (string) strstr(self::report(), '<a id="parties"></a>');
        preg_match_all('/\| (\d+) \|.*\| `([0-9a-f]{12})` \| oui \|$/m', $games, $rows);
        $published = $rows[2][$body['seed']];

        return new MockResponse(
            sprintf(
                '{"contract":"1.4","content":"1.12","result":{"facts":[{},{}],"fingerprint":%s}}',
                false === ($body['fingerprint'] ?? true)
                    ? 'null'
                    : '"' . ($fingerprint ?? $published . str_repeat('0', 52)) . '"',
            ),
            ['response_headers' => null === $timing ? [] : ['Server-Timing' => $timing]],
        );
    }
}
