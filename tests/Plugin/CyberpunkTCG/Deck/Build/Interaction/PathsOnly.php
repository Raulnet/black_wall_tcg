<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Build\Interaction;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RequestContext;

/** The two routes the view links to, written as the router writes them, without a kernel. */
final class PathsOnly implements UrlGeneratorInterface
{
    private RequestContext $context;

    public function __construct()
    {
        $this->context = new RequestContext();
    }

    /** @param array<string, mixed> $parameters */
    public function generate(string $name, array $parameters = [], int $referenceType = self::ABSOLUTE_PATH): string
    {
        return match ($name) {
            'app_rule_show' => sprintf('/rules/%s?game=%d', (string) $parameters['index'], (int) $parameters['game']),
            'app_card_show' => sprintf('/cards/%d', (int) $parameters['id']),
            default => throw new \LogicException($name),
        };
    }

    public function setContext(RequestContext $context): void
    {
        $this->context = $context;
    }

    public function getContext(): RequestContext
    {
        return $this->context;
    }
}
