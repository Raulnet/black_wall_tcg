<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Contract\NativeGameEngineInterface;
use App\Core\Game\Entity\Game;
use App\Core\Simulation\Native\NativeGameAnswer;
use App\Core\Simulation\Native\NativeGameRoute;
use App\Plugin\CyberpunkTCG\Native\CyberpunkNativeGameEngine;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use Symfony\Component\HttpClient\HttpClient;

/**
 * The Rust service a test's sessions ask, counted — cyberpunk E12/4.1: a session that would quietly play on PHP asks
 * nothing. `$instead` answers in place of the service when it returns something, or throws.
 */
final class AskedNativeEngine implements NativeGameEngineInterface
{
    /** @var array<string, int> how many questions each route got */
    public array $asked = [];

    private readonly NativeGameEngineInterface $service;

    /** @param (\Closure(NativeGameRoute, array<string, mixed>): ?NativeGameAnswer)|null $instead */
    public function __construct(public ?\Closure $instead = null, ?NativeEngineClient $client = null)
    {
        $this->service = new CyberpunkNativeGameEngine($client ?? new NativeEngineClient(HttpClient::create(), timeout: 10));
    }

    public function supports(Game $game): bool
    {
        return $this->service->supports($game);
    }

    public function ask(NativeGameRoute $route, array $request): NativeGameAnswer
    {
        $this->asked[$route->value] = ($this->asked[$route->value] ?? 0) + 1;

        return (null === $this->instead ? null : ($this->instead)($route, $request))
            ?? $this->service->ask($route, $request);
    }
}
