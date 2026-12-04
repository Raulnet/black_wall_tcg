<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Query;

/**
 * Reads the query string of `/cards` for Cyberpunk TCG (cyberpunk E2/5.1): one value or a list of values per
 * parameter, each accepted by a closure of the filter's whitelist — and **remembers what it set aside**, so the bar
 * says « ignored » instead of returning a grid filtered by nothing (`CardCatalogInterface::filter()`: an unknown value
 * is discarded, never an exception).
 *
 * A blank value is no value (an untouched `<select>` submits `""`), not a discarded one. A list longer than
 * {@see self::MAX_VALUES} is discarded whole: a hand-written url does not get to make the database walk ten thousand
 * values.
 */
final class CyberpunkQueryReader
{
    public const MAX_VALUES = 64;

    private const SHOWN_LENGTH = 64;

    /** @var array<string, list<string>> */
    private array $discarded = [];

    /** @param array<string, mixed> $query */
    public function __construct(private readonly array $query)
    {
    }

    /**
     * @template T
     * @param \Closure(string): (T|null) $accept
     * @return T|null
     */
    public function one(string $parameter, \Closure $accept): mixed
    {
        $raw = $this->query[$parameter] ?? null;

        return $raw === null ? null : $this->accept($parameter, $raw, $accept);
    }

    /**
     * @template T
     * @param \Closure(string): (T|null) $accept
     * @return list<T>
     */
    public function many(string $parameter, \Closure $accept): array
    {
        $raw = $this->query[$parameter] ?? null;
        if ($raw === null) {
            return [];
        }
        if (\is_array($raw) && \count($raw) > self::MAX_VALUES) {
            $this->discarded[$parameter][] = '[…]';

            return [];
        }
        $values = [];
        foreach (\is_array($raw) ? $raw : [$raw] as $candidate) {
            $value = $this->accept($parameter, $candidate, $accept);
            if ($value !== null) {
                $values[] = $value;
            }
        }

        return $values;
    }

    /** @return array<string, list<string>> parameter => the values set aside, as shown */
    public function discarded(): array
    {
        return $this->discarded;
    }

    /**
     * @template T
     * @param \Closure(string): (T|null) $accept
     * @return T|null
     */
    private function accept(string $parameter, mixed $raw, \Closure $accept): mixed
    {
        $text = match (true) {
            \is_string($raw) => trim($raw),
            \is_int($raw) => (string) $raw,
            default => null,
        };
        if ($text === '') {
            return null;
        }
        $value = $text === null ? null : $accept($text);
        if ($value === null) {
            $this->discarded[$parameter][] = self::shown($raw);
        }

        return $value;
    }

    private static function shown(mixed $raw): string
    {
        if (!\is_string($raw) && !\is_int($raw)) {
            return '[…]';
        }
        $text = (string) preg_replace('/\p{Cc}/u', '?', mb_scrub((string) $raw, 'UTF-8'));

        return mb_strlen($text) > self::SHOWN_LENGTH ? mb_substr($text, 0, self::SHOWN_LENGTH).'…' : $text;
    }
}
