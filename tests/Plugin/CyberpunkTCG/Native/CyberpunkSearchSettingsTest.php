<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native;

use App\Plugin\CyberpunkTCG\Native\CyberpunkSearchSettings;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * The budget of the board — cyberpunk E15/4.2: the service's, and the one of the Playwright servers when, and only when,
 * they were given it ([why](../../../../src/Plugin/CyberpunkTCG/Native/CyberpunkSearchSettings.php#budget-e2e)).
 */
final class CyberpunkSearchSettingsTest extends TestCase
{
    /** @return iterable<string, array{int|null, string|null, int|null}> */
    public static function budgets(): iterable
    {
        yield 'the service alone' => [1000, null, 1000];
        yield 'a variable left empty' => [1000, '', 1000];
        yield 'the service sets none' => [null, null, null];
        yield 'a Playwright server' => [1000, '12', 12];
        yield 'a Playwright server, the service setting none' => [null, '12', 12];
    }

    #[DataProvider('budgets')]
    public function test_the_budget_of_the_board(?int $service, ?string $e2e, ?int $expected): void
    {
        $health = json_encode([
            'contract' => NativeEngineClient::CONTRACT,
            'games' => [NativeEngineClient::GAME => NativeEngineClient::CONTENT],
            'threads' => 1,
            'settings' => [NativeEngineClient::GAME => ['search' => ['exploration' => 1.5, 'playouts' => $service]]],
        ], \JSON_THROW_ON_ERROR);
        $client = new NativeEngineClient(new MockHttpClient(new MockResponse($health)));

        self::assertSame(
            null === $expected ? null : ['playouts' => $expected, 'exploration' => 1.5],
            (new CyberpunkSearchSettings($client, $e2e))->board(),
        );
    }
}
