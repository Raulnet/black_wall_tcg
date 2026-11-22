<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Assembly\ReferenceCorpus;
use App\Plugin\OnePieceCardGame\Ast\Assembly\ReferenceTarget;

/**
 * **The reference port on a table in memory** (one-piece E4/3.1): card number => name and types, compared to the
 * letter — what a test needs to make a name or a type exist, or not, without the tracked corpus.
 */
final class InMemoryReferenceCorpus implements ReferenceCorpus
{
    /**
     * @param array<string, array{name: string, types: list<string>}> $cards
     */
    public function __construct(private readonly array $cards)
    {
    }

    public function named(string $name): ?ReferenceTarget
    {
        return $this->target(static fn (array $card): bool => $card['name'] === $name);
    }

    public function typed(string $type): ?ReferenceTarget
    {
        return $this->target(static fn (array $card): bool => \in_array($type, $card['types'], true));
    }

    public function namedIncluding(string $text): ?ReferenceTarget
    {
        return $this->target(static fn (array $card): bool => str_contains($card['name'], $text));
    }

    public function typedIncluding(string $text): ?ReferenceTarget
    {
        return $this->target(static function (array $card) use ($text): bool {
            foreach ($card['types'] as $type) {
                if (str_contains($type, $text)) {
                    return true;
                }
            }

            return false;
        });
    }

    /** @param callable(array{name: string, types: list<string>}): bool $holds */
    private function target(callable $holds): ?ReferenceTarget
    {
        $numbers = array_keys(array_filter($this->cards, $holds));
        sort($numbers);

        return $numbers === [] ? null : new ReferenceTarget(\count($numbers), (string) $numbers[0]);
    }
}
