<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Effect\ConditionHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;

/**
 * <a id="all-any"></a>
 * « If you control a Gig with an even value and a Gig with an odd value » (`all`), « If that Legend is ARASAKA or has
 * {Go Solo} » (`any`) — cyberpunk E8/2.20: the conditions it joins, each read by its own handler; read when every one
 * of them is.
 */
final readonly class CombinedCondition implements ConditionHandler
{
    /** @var array<string, ConditionHandler> */
    private array $leaves;

    /** @param list<ConditionHandler> $leaves */
    public function __construct(private string $test, array $leaves)
    {
        if (!\in_array($test, ['all', 'any'], true)) {
            throw new \InvalidArgumentException(sprintf('A combined condition is all or any, not « %s ».', $test));
        }
        $byTest = [];
        foreach ($leaves as $leaf) {
            $byTest[$leaf->test()] = $leaf;
        }
        $this->leaves = $byTest;
    }

    public function test(): string
    {
        return $this->test;
    }

    public function unread(array $condition): ?string
    {
        $parts = $condition['conditions'] ?? null;
        if (!\is_array($parts) || [] === $parts) {
            return sprintf('%s: its conditions', $this->test);
        }
        foreach ($parts as $part) {
            $test = \is_array($part) ? ($part['test'] ?? null) : null;
            if (!\is_string($test) || !isset($this->leaves[$test])) {
                return sprintf('the condition « %s »', \is_string($test) ? $test : '?');
            }
            $unread = $this->leaves[$test]->unread(self::node($part));
            if (null !== $unread) {
                return $unread;
            }
        }

        return null;
    }

    public function holds(Resolving $context, array $condition): bool
    {
        foreach ((array) $condition['conditions'] as $part) {
            $node = self::node((array) $part);
            $holds = $this->leaves[(string) $node['test']]->holds($context, $node);
            if ($holds === ('any' === $this->test)) {
                return $holds;
            }
        }

        return 'all' === $this->test;
    }

    /**
     * @param array<mixed> $node
     *
     * @return array<string, mixed>
     */
    private static function node(array $node): array
    {
        $fields = [];
        foreach ($node as $key => $value) {
            $fields[(string) $key] = $value;
        }

        return $fields;
    }
}
